import { prisma } from "../../lib/prisma.ts";
import { invalid, notFound } from "../../lib/errors.ts";
import { audit } from "../../lib/audit.ts";
import type { Actor } from "../../lib/context.ts";
import { ZERO, dec, toNum, type Money } from "../../lib/money.ts";
import { addMonths, formatMonth, monthRange, todayUtc } from "../../lib/dates.ts";
import { AuditAction, CategoryKind, NotificationType, TxnKind } from "../../generated/prisma/enums.ts";
import { recordTombstone } from "../../lib/sync.ts";
import { entitlements } from "../billing/entitlements.service.ts";
import { notificationsService } from "../notifications/notifications.service.ts";
import { categoryPaths, subtreeIds } from "../categories/categories.service.ts";

export interface BudgetInput {
  categoryId: number;
  amount: string;
  alertThreshold: number;
  rollover: boolean;
  isActive: boolean;
  clientId?: string;
}

/** Σ expenses per category for one month — single grouped query. */
async function spentByCategory(userId: number, month: Date): Promise<Map<number, Money>> {
  const [from, to] = monthRange(month);
  const rows = await prisma.transaction.groupBy({
    by: ["categoryId"],
    where: { userId, kind: TxnKind.EXPENSE, txnDate: { gte: from, lt: to }, categoryId: { not: null } },
    _sum: { amount: true },
  });
  return new Map(rows.map((r) => [r.categoryId!, r._sum.amount ?? ZERO]));
}

const maxZero = (v: Money) => (v.gt(0) ? v : dec(0));
const sumSubtree = (spent: Map<number, Money>, ids: number[]) => ids.reduce((acc, id) => acc.add(spent.get(id) ?? ZERO), ZERO);

async function validateCategory(userId: number, categoryId: number) {
  const cat = await prisma.category.findFirst({ where: { id: categoryId, userId, archivedAt: null } });
  if (!cat) throw invalid("categoryId", "Category not found");
  if (cat.kind !== CategoryKind.EXPENSE) throw invalid("categoryId", "Budgets can only be set on expense categories");
}

export const budgetsService = {
  /** Budgets with spent / remaining for `month` (default: current month). */
  async list(userId: number, month: Date = todayUtc()) {
    const [budgets, categories, spent, prevSpent] = await Promise.all([
      prisma.budget.findMany({ where: { userId }, include: { category: true }, orderBy: { category: { name: "asc" } } }),
      prisma.category.findMany({ where: { userId }, select: { id: true, parentId: true, name: true } }),
      spentByCategory(userId, month),
      spentByCategory(userId, addMonths(month, -1)),
    ]);
    const paths = categoryPaths(categories);
    const items = budgets.map((b) => {
      const ids = subtreeIds(categories, b.categoryId);
      const used = sumSubtree(spent, ids);
      // Rollover: unspent budget from last month adds to this month's limit.
      const carry = b.rollover ? maxZero(b.amount.sub(sumSubtree(prevSpent, ids))) : ZERO;
      const limit = b.amount.add(carry);
      const pct = limit.gt(0) ? used.div(limit).mul(100).toNumber() : 0;
      return {
        ...b,
        categoryPath: paths.get(b.categoryId),
        month: formatMonth(month),
        carryOver: toNum(carry),
        limit: toNum(limit),
        spent: toNum(used),
        remaining: toNum(limit.sub(used)),
        percentage: Math.round(pct),
        status: pct >= 100 ? "exceeded" : pct >= b.alertThreshold ? "warning" : "ok",
      };
    });
    const active = items.filter((i) => i.isActive);
    return {
      month: formatMonth(month),
      items,
      totals: {
        limit: active.reduce((a, i) => a + i.limit, 0),
        spent: active.reduce((a, i) => a + i.spent, 0),
      },
    };
  },

  async create(actor: Actor, input: BudgetInput) {
    if (input.clientId) {
      const existing = await prisma.budget.findUnique({
        where: { userId_clientId: { userId: actor.userId, clientId: input.clientId } },
      });
      if (existing) return existing;
    }
    await entitlements.assertCanCreate(actor.userId, "budgets");
    await validateCategory(actor.userId, input.categoryId);
    const budget = await prisma.budget.create({ data: { ...input, userId: actor.userId } });
    await audit(actor, AuditAction.CREATE, "Budget", budget.id, { after: budget });
    return budget;
  },

  async update(actor: Actor, id: number, input: BudgetInput) {
    const before = await prisma.budget.findFirst({ where: { id, userId: actor.userId } });
    if (!before) throw notFound("Budget");
    if (input.categoryId !== before.categoryId) await validateCategory(actor.userId, input.categoryId);
    const { clientId: _ignored, ...updateData } = input;
    const budget = await prisma.budget.update({ where: { id }, data: updateData });
    await audit(actor, AuditAction.UPDATE, "Budget", id, { before, after: budget });
    return budget;
  },

  async remove(actor: Actor, id: number) {
    const before = await prisma.budget.findFirst({ where: { id, userId: actor.userId } });
    if (!before) throw notFound("Budget");
    await prisma.budget.delete({ where: { id } });
    await recordTombstone(actor.userId, "budget", id);
    await audit(actor, AuditAction.DELETE, "Budget", id, { before });
  },

  /**
   * After expense writes: notify once per budget per month when the warning
   * threshold or the limit is crossed. Only the current month is checked.
   */
  async checkAlerts(userId: number, touched: Array<{ categoryId: number | null; txnDate: Date; kind: TxnKind }>) {
    const now = todayUtc();
    const thisMonth = formatMonth(now);
    const relevant = touched.filter((t) => t.kind === TxnKind.EXPENSE && t.categoryId && formatMonth(t.txnDate) === thisMonth);
    if (relevant.length === 0) return;
    const { items } = await budgetsService.list(userId, now);
    const categories = await prisma.category.findMany({ where: { userId }, select: { id: true, parentId: true } });
    const touchedIds = new Set(relevant.map((t) => t.categoryId!));
    for (const b of items) {
      if (!b.isActive || b.status === "ok") continue;
      if (!subtreeIds(categories, b.categoryId).some((id) => touchedIds.has(id))) continue;
      const exceeded = b.status === "exceeded";
      await notificationsService.notify(userId, {
        type: exceeded ? NotificationType.BUDGET_EXCEEDED : NotificationType.BUDGET_THRESHOLD,
        title: exceeded
          ? `Budget exceeded: ${b.categoryPath} (${b.percentage}%)`
          : `Budget warning: ${b.categoryPath} is at ${b.percentage}%`,
        body: `Spent ${b.spent.toFixed(2)} of ${b.limit.toFixed(2)} this month.`,
        link: "/budgets",
        dedupeKey: `budget:${b.id}:${thisMonth}:${exceeded ? "over" : "warn"}`,
      });
    }
  },
};

