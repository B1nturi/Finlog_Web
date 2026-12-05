import { prisma, type Tx } from "../../lib/prisma.ts";
import { invalid, notFound } from "../../lib/errors.ts";
import { audit } from "../../lib/audit.ts";
import type { Actor } from "../../lib/context.ts";
import { toNum } from "../../lib/money.ts";
import { addMonths, todayUtc } from "../../lib/dates.ts";
import { recordTombstone } from "../../lib/sync.ts";
import { AuditAction, RecurrenceFrequency, TxnKind, type DepositSchemeType } from "../../generated/prisma/enums.ts";
import type { DepositScheme } from "../../generated/prisma/client.ts";
import { transactionsRepository } from "../transactions/transactions.repository.ts";

export interface DepositInput {
  name: string;
  type: DepositSchemeType;
  institution?: string | null;
  principal: string;
  monthlyInstallment?: string | null;
  profitRate?: string | null;
  startDate: Date;
  maturityDate?: Date | null;
  maturityAmount?: string | null;
  accountId?: number | null;
  autoDeduct: boolean;
  notes?: string | null;
  isActive: boolean;
  clientId?: string;
}

export interface DepositContributeInput {
  amount: string;
  deductFromAccount?: boolean;
  accountId?: number | null;
}

async function validateAccount(userId: number, accountId?: number | null) {
  if (!accountId) return;
  const acc = await prisma.account.findFirst({ where: { id: accountId, userId, archivedAt: null } });
  if (!acc) throw invalid("accountId", "Account not found");
}

function validateInput(input: DepositInput) {
  if (input.maturityDate && input.maturityDate < input.startDate) {
    throw invalid("maturityDate", "Maturity date cannot be before start date");
  }
  if (input.autoDeduct) {
    if (!input.accountId) throw invalid("accountId", "Select a linked account to enable monthly auto-deduction");
    if (!input.monthlyInstallment || Number(input.monthlyInstallment) <= 0) {
      throw invalid("monthlyInstallment", "Enter a monthly installment greater than 0 for auto-deduction");
    }
  }
}

/** Computes the next monthly installment date >= today (or null if already matured). */
function nextMonthlyRun(startDate: Date, endDate: Date | null): Date | null {
  const today = todayUtc();
  let next = startDate;
  let guard = 0;
  while (next < today && guard++ < 600) {
    next = addMonths(next, 1);
  }
  if (endDate && next > endDate) return null;
  return next;
}

/** Keeps the linked monthly RecurringRule in sync with `DepositScheme.autoDeduct`. */
async function syncAutoDeductRule(tx: Tx, deposit: DepositScheme) {
  const existing = await tx.recurringRule.findFirst({ where: { depositSchemeId: deposit.id } });
  const shouldBeActive =
    deposit.autoDeduct &&
    deposit.isActive &&
    deposit.accountId != null &&
    deposit.monthlyInstallment != null &&
    deposit.monthlyInstallment.gt(0);

  if (!shouldBeActive) {
    if (existing && existing.isActive) {
      await tx.recurringRule.update({ where: { id: existing.id }, data: { isActive: false } });
    }
    return;
  }

  const ruleData = {
    name: `${deposit.name} (Installment)`.slice(0, 120),
    kind: TxnKind.EXPENSE,
    amount: deposit.monthlyInstallment!,
    accountId: deposit.accountId!,
    toAccountId: null,
    notes: deposit.institution ? `Auto DPS/Somiti installment · ${deposit.institution}` : "Auto DPS/Somiti installment",
    frequency: RecurrenceFrequency.MONTHLY,
    interval: 1,
    startDate: deposit.startDate,
    endDate: deposit.maturityDate,
    isActive: true,
  };

  if (existing) {
    await tx.recurringRule.update({
      where: { id: existing.id },
      data: {
        ...ruleData,
        nextRunDate: existing.nextRunDate ?? nextMonthlyRun(deposit.startDate, deposit.maturityDate),
      },
    });
  } else {
    await tx.recurringRule.create({
      data: {
        ...ruleData,
        userId: deposit.userId,
        depositSchemeId: deposit.id,
        nextRunDate: nextMonthlyRun(deposit.startDate, deposit.maturityDate),
      },
    });
  }
}

export const depositsService = {
  async list(userId: number) {
    const today = todayUtc();
    const rows = await prisma.depositScheme.findMany({
      where: { userId },
      include: {
        account: { select: { id: true, name: true, color: true } },
        recurringRules: { select: { id: true, nextRunDate: true, isActive: true }, take: 1 },
      },
      orderBy: [{ isActive: "desc" }, { maturityDate: "asc" }, { createdAt: "desc" }],
    });
    const items = rows.map(({ recurringRules, ...d }) => {
      const daysToMaturity = d.maturityDate ? Math.ceil((d.maturityDate.getTime() - today.getTime()) / 86_400_000) : null;
      const rule = recurringRules[0];
      return {
        ...d,
        nextAutoDeductDate: rule?.isActive ? rule.nextRunDate : null,
        daysToMaturity,
        isMatured: d.maturityDate != null && d.maturityDate <= today,
      };
    });
    const active = items.filter((d) => d.isActive);
    return {
      items,
      totals: {
        principal: active.reduce((s, d) => s + toNum(d.principal), 0),
        monthlyInstallment: active.reduce((s, d) => s + toNum(d.monthlyInstallment), 0),
        maturityAmount: active.reduce((s, d) => s + toNum(d.maturityAmount ?? d.principal), 0),
      },
    };
  },

  async create(actor: Actor, input: DepositInput) {
    if (input.clientId) {
      const existing = await prisma.depositScheme.findUnique({
        where: { userId_clientId: { userId: actor.userId, clientId: input.clientId } },
      });
      if (existing) return existing;
    }
    await validateAccount(actor.userId, input.accountId);
    validateInput(input);
    const deposit = await prisma.$transaction(async (tx) => {
      const created = await tx.depositScheme.create({
        data: {
          userId: actor.userId,
          name: input.name,
          type: input.type,
          institution: input.institution ?? null,
          principal: input.principal,
          monthlyInstallment: input.monthlyInstallment ?? null,
          profitRate: input.profitRate ?? null,
          startDate: input.startDate,
          maturityDate: input.maturityDate ?? null,
          maturityAmount: input.maturityAmount ?? null,
          accountId: input.accountId ?? null,
          autoDeduct: input.autoDeduct,
          notes: input.notes ?? null,
          isActive: input.isActive,
          clientId: input.clientId ?? null,
        },
      });
      await syncAutoDeductRule(tx, created);
      return created;
    });
    await audit(actor, AuditAction.CREATE, "DepositScheme", deposit.id, { after: deposit });
    return deposit;
  },

  async update(actor: Actor, id: number, input: DepositInput) {
    const before = await prisma.depositScheme.findFirst({ where: { id, userId: actor.userId } });
    if (!before) throw notFound("Deposit scheme");
    await validateAccount(actor.userId, input.accountId);
    validateInput(input);
    const deposit = await prisma.$transaction(async (tx) => {
      const updated = await tx.depositScheme.update({
        where: { id },
        data: {
          name: input.name,
          type: input.type,
          institution: input.institution ?? null,
          principal: input.principal,
          monthlyInstallment: input.monthlyInstallment ?? null,
          profitRate: input.profitRate ?? null,
          startDate: input.startDate,
          maturityDate: input.maturityDate ?? null,
          maturityAmount: input.maturityAmount ?? null,
          accountId: input.accountId ?? null,
          autoDeduct: input.autoDeduct,
          notes: input.notes ?? null,
          isActive: input.isActive,
        },
      });
      await syncAutoDeductRule(tx, updated);
      return updated;
    });
    await audit(actor, AuditAction.UPDATE, "DepositScheme", id, { before, after: deposit });
    return deposit;
  },

  /** Add a monthly DPS/Somiti installment (optionally auto-deducting from linked account). */
  async contribute(actor: Actor, id: number, input: DepositContributeInput) {
    const before = await prisma.depositScheme.findFirst({ where: { id, userId: actor.userId } });
    if (!before) throw notFound("Deposit scheme");
    const next = before.principal.add(input.amount);
    if (next.lt(0)) throw invalid("amount", "Principal cannot become negative");

    const deductAccountId = input.deductFromAccount ? (input.accountId ?? before.accountId) : null;
    if (input.deductFromAccount && Number(input.amount) > 0) {
      if (!deductAccountId) throw invalid("accountId", "Link an account to auto-deduct installments");
      await validateAccount(actor.userId, deductAccountId);
    }

    const deposit = await prisma.$transaction(async (tx) => {
      const updated = await tx.depositScheme.update({ where: { id }, data: { principal: next } });
      if (deductAccountId && Number(input.amount) > 0) {
        await transactionsRepository.create(
          tx,
          {
            userId: actor.userId,
            kind: TxnKind.EXPENSE,
            amount: input.amount,
            feeAmount: "0",
            txnDate: todayUtc(),
            accountId: deductAccountId,
            notes: `${before.name} installment`,
          },
          [],
        );
      }
      return updated;
    });
    await audit(actor, AuditAction.UPDATE, "DepositScheme", id, { before, after: deposit });
    return deposit;
  },

  async remove(actor: Actor, id: number) {
    const before = await prisma.depositScheme.findFirst({ where: { id, userId: actor.userId } });
    if (!before) throw notFound("Deposit scheme");
    await prisma.depositScheme.delete({ where: { id } });
    await recordTombstone(actor.userId, "deposit", id);
    await audit(actor, AuditAction.DELETE, "DepositScheme", id, { before });
  },
};
