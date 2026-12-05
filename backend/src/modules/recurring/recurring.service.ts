import { prisma } from "../../lib/prisma.ts";
import { AppError, invalid, notFound } from "../../lib/errors.ts";
import { audit } from "../../lib/audit.ts";
import type { Actor } from "../../lib/context.ts";
import { addDays, formatDate, formatMonth, todayUtc } from "../../lib/dates.ts";
import { logger } from "../../lib/logger.ts";
import { PrismaClientKnownRequestError } from "../../generated/prisma/internal/prismaNamespace.ts";
import { AuditAction, NotificationType, type RecurrenceFrequency, TxnKind } from "../../generated/prisma/enums.ts";
import type { RecurringRule } from "../../generated/prisma/client.ts";
import { entitlements } from "../billing/entitlements.service.ts";
import { notificationsService } from "../notifications/notifications.service.ts";
import { budgetsService } from "../budgets/budgets.service.ts";
import { loadRefs, normalizeTxn, type Refs } from "../transactions/transactions.rules.ts";
import { transactionsRepository } from "../transactions/transactions.repository.ts";
import { firstOccurrenceFrom, nextOccurrenceAfter, upcoming } from "./schedule.ts";

export interface RuleInput {
  name: string;
  kind: TxnKind;
  amount: string;
  accountId: number;
  toAccountId?: number | null;
  categoryId?: number | null;
  notes?: string | null;
  frequency: RecurrenceFrequency;
  interval: number;
  startDate: Date;
  endDate?: Date | null;
  isActive: boolean;
}

const RULE_KINDS: TxnKind[] = [TxnKind.INCOME, TxnKind.EXPENSE, TxnKind.TRANSFER];
const MAX_CATCH_UP = 62; // per rule per run

const include = {
  account: { select: { id: true, name: true } },
  toAccount: { select: { id: true, name: true } },
  category: { select: { id: true, name: true } },
} as const;

/** Validate a rule exactly like a transaction would be validated. */
async function validate(userId: number, input: RuleInput, refs?: Refs, existing?: RecurringRule) {
  if (!RULE_KINDS.includes(input.kind)) throw invalid("kind", "Recurring rules support income, expense and transfer only");
  if (input.endDate && input.endDate < input.startDate) throw invalid("endDate", "End date must be after the start date");
  const n = await normalizeTxn(
    { ...input, txnDate: input.startDate, tagIds: [], contactId: null, dueDate: null, loanId: null, toAccountId: input.toAccountId ?? null, categoryId: input.categoryId ?? null },
    refs ?? (await loadRefs(userId)),
    existing ? { existing: { id: 0, accountId: existing.accountId, toAccountId: existing.toAccountId, categoryId: existing.categoryId, contactId: null, kind: existing.kind } } : {},
  );
  return n.data;
}

function computeNextRun(input: Pick<RuleInput, "startDate" | "frequency" | "interval" | "endDate">, from = todayUtc()) {
  const next = firstOccurrenceFrom(input.startDate, input.frequency, input.interval, input.startDate > from ? input.startDate : from);
  return input.endDate && next > input.endDate ? null : next;
}

export const recurringService = {
  async list(userId: number) {
    const rules = await prisma.recurringRule.findMany({ where: { userId }, include, orderBy: [{ isActive: "desc" }, { nextRunDate: "asc" }] });
    const horizon = addDays(todayUtc(), 60);
    return rules.map((r) => ({ ...r, upcoming: r.isActive ? upcoming(r, horizon, 5).map(formatDate) : [] }));
  },

  /** Projected occurrences for all active rules in the next `days` days (dashboard/calendar). */
  async forecast(userId: number, days = 30) {
    const rules = await prisma.recurringRule.findMany({ where: { userId, isActive: true }, include });
    const horizon = addDays(todayUtc(), days);
    return rules
      .flatMap((r) => upcoming(r, horizon, 31).map((d) => ({ date: formatDate(d), ruleId: r.id, name: r.name, kind: r.kind, amount: r.amount, account: r.account, category: r.category })))
      .sort((a, b) => a.date.localeCompare(b.date));
  },

  async create(actor: Actor, input: RuleInput) {
    await entitlements.assertCanCreate(actor.userId, "recurringRules");
    const data = await validate(actor.userId, input);
    const rule = await prisma.recurringRule.create({
      data: {
        userId: actor.userId,
        name: input.name,
        kind: input.kind,
        amount: input.amount,
        accountId: data.accountId,
        toAccountId: data.toAccountId,
        categoryId: data.categoryId,
        notes: input.notes ?? null,
        frequency: input.frequency,
        interval: input.interval,
        startDate: input.startDate,
        endDate: input.endDate ?? null,
        isActive: input.isActive,
        nextRunDate: computeNextRun(input),
      },
      include,
    });
    await audit(actor, AuditAction.CREATE, "RecurringRule", rule.id, { after: rule });
    // Post anything due today immediately.
    if (rule.isActive) await recurringService.runRule(rule.id).catch((err) => logger.warn({ err }, "initial recurring run failed"));
    return rule;
  },

  async update(actor: Actor, id: number, input: RuleInput) {
    const before = await prisma.recurringRule.findFirst({ where: { id, userId: actor.userId } });
    if (!before) throw notFound("Recurring rule");
    if (input.isActive && !before.isActive) await entitlements.assertCanCreate(actor.userId, "recurringRules");
    const data = await validate(actor.userId, input, undefined, before);
    const scheduleChanged =
      +before.startDate !== +input.startDate || before.frequency !== input.frequency || before.interval !== input.interval;
    const resumeFrom = before.lastRunAt ? addDays(todayUtc(), 1) : todayUtc();
    let nextRunDate =
      scheduleChanged || (input.isActive && (!before.isActive || !before.nextRunDate))
        ? computeNextRun(input, resumeFrom)
        : before.nextRunDate;
    if (nextRunDate && input.endDate && nextRunDate > input.endDate) nextRunDate = null;
    const rule = await prisma.recurringRule.update({
      where: { id },
      data: {
        name: input.name,
        kind: input.kind,
        amount: input.amount,
        accountId: data.accountId,
        toAccountId: data.toAccountId,
        categoryId: data.categoryId,
        notes: input.notes ?? null,
        frequency: input.frequency,
        interval: input.interval,
        startDate: input.startDate,
        endDate: input.endDate ?? null,
        isActive: input.isActive,
        nextRunDate,
      },
      include,
    });
    await audit(actor, AuditAction.UPDATE, "RecurringRule", id, { before, after: rule });
    return rule;
  },

  /** Skip the next occurrence without posting it. */
  async skipNext(actor: Actor, id: number) {
    const rule = await prisma.recurringRule.findFirst({ where: { id, userId: actor.userId } });
    if (!rule || !rule.nextRunDate) throw notFound("Upcoming occurrence");
    const next = nextOccurrenceAfter(rule.startDate, rule.frequency, rule.interval, rule.nextRunDate);
    const updated = await prisma.recurringRule.update({
      where: { id },
      data: { nextRunDate: rule.endDate && next > rule.endDate ? null : next },
      include,
    });
    await audit(actor, AuditAction.UPDATE, "RecurringRule", id, { before: rule, after: updated });
    return updated;
  },

  async remove(actor: Actor, id: number) {
    const before = await prisma.recurringRule.findFirst({ where: { id, userId: actor.userId } });
    if (!before) throw notFound("Recurring rule");
    // Posted transactions are kept (recurring_rule_id → NULL).
    await prisma.recurringRule.delete({ where: { id } });
    await audit(actor, AuditAction.DELETE, "RecurringRule", id, { before });
  },

  /** Post all due occurrences of one rule. Idempotent via UNIQUE(rule, occurrence). */
  async runRule(ruleId: number, refsCache = new Map<number, Refs>()) {
    const rule = await prisma.recurringRule.findUnique({ where: { id: ruleId } });
    if (!rule || !rule.isActive || !rule.nextRunDate) return 0;
    const today = todayUtc();
    let next: Date | null = rule.nextRunDate;
    let posted = 0;
    const touched: Array<{ categoryId: number | null; txnDate: Date; kind: TxnKind }> = [];

    if (!refsCache.has(rule.userId)) refsCache.set(rule.userId, await loadRefs(rule.userId));
    const refs = refsCache.get(rule.userId)!;

    while (next && next <= today && (!rule.endDate || next <= rule.endDate) && posted < MAX_CATCH_UP) {
      try {
        await entitlements.assertCanCreate(rule.userId, "transactions");
        const n = await normalizeTxn(
          {
            kind: rule.kind,
            amount: rule.amount.toString(),
            feeAmount: rule.feeAmount.toString(),
            txnDate: next,
            accountId: rule.accountId,
            toAccountId: rule.toAccountId,
            categoryId: rule.categoryId,
            contactId: null,
            notes: rule.notes,
            dueDate: null,
            loanId: null,
            tagIds: [],
          },
          refs,
        );
        const occurrenceDate = next;
        await prisma.$transaction(async (tx) => {
          await transactionsRepository.create(tx, { ...n.data, userId: rule.userId, recurringRuleId: rule.id, occurrenceDate }, []);
          await tx.recurringRule.update({ where: { id: rule.id }, data: { lastRunAt: new Date() } });
          if (rule.depositSchemeId) {
            await tx.depositScheme.update({
              where: { id: rule.depositSchemeId },
              data: { principal: { increment: rule.amount } },
            });
          }
        });
        posted++;
        touched.push({ categoryId: n.data.categoryId ?? null, txnDate: occurrenceDate, kind: rule.kind });
      } catch (err) {
        if (err instanceof PrismaClientKnownRequestError && err.code === "P2002") {
          // Already posted by another instance/run — just advance.
        } else if (err instanceof AppError && err.code === "PLAN_LIMIT") {
          await notificationsService.notify(rule.userId, {
            type: NotificationType.SYSTEM,
            title: `"${rule.name}" could not be posted — monthly transaction limit reached`,
            body: "It will be posted automatically once you have room (next month or after upgrading).",
            link: "/subscription",
            dedupeKey: `rule:${rule.id}:quota:${formatMonth(today)}`,
          });
          break; // retry later; don't advance
        } else if (err instanceof AppError) {
          // Account/category became invalid (e.g. archived) → pause the rule.
          await prisma.recurringRule.update({ where: { id: rule.id }, data: { isActive: false } });
          await notificationsService.notify(rule.userId, {
            type: NotificationType.SYSTEM,
            title: `Recurring rule "${rule.name}" was paused`,
            body: err.message,
            link: "/recurring",
            dedupeKey: `rule:${rule.id}:paused:${formatDate(next)}`,
          });
          return posted;
        } else {
          throw err;
        }
      }
      next = nextOccurrenceAfter(rule.startDate, rule.frequency, rule.interval, next);
      if (rule.endDate && next > rule.endDate) next = null;
      await prisma.recurringRule.update({ where: { id: rule.id }, data: { nextRunDate: next, ...(next ? {} : { isActive: false }) } });
    }

    if (posted > 0) {
      await notificationsService.notify(rule.userId, {
        type: NotificationType.RECURRING_POSTED,
        title: posted === 1 ? `Posted "${rule.name}"` : `Posted ${posted} occurrences of "${rule.name}"`,
        link: "/transactions",
      });
      await budgetsService.checkAlerts(rule.userId, touched).catch(() => undefined);
    }
    return posted;
  },

  /** Scheduler entry point. */
  async runDue() {
    const due = await prisma.recurringRule.findMany({
      where: { isActive: true, nextRunDate: { lte: todayUtc() } },
      select: { id: true },
      orderBy: { nextRunDate: "asc" },
      take: 1000,
    });
    const cache = new Map<number, Refs>();
    let total = 0;
    for (const r of due) {
      try {
        total += await recurringService.runRule(r.id, cache);
      } catch (err) {
        logger.error({ err, ruleId: r.id }, "recurring rule failed");
      }
    }
    return total;
  },
};
