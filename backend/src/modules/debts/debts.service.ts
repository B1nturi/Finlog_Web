import { prisma } from "../../lib/prisma.ts";
import { ZERO, toNum, type Money } from "../../lib/money.ts";
import { addDays, formatDate, todayUtc } from "../../lib/dates.ts";
import { NotificationType, TxnKind } from "../../generated/prisma/enums.ts";
import { notificationsService } from "../notifications/notifications.service.ts";

export interface DebtSummary {
  totalLent: number;
  totalCollected: number;
  outstandingLent: number;
  totalBorrowed: number;
  totalRepaid: number;
  outstandingBorrowed: number;
  /** > 0 → they owe you; < 0 → you owe them. */
  net: number;
  status: "they_owe" | "you_owe" | "settled";
  transactionCount: number;
}

const maxDec = (a: Money, b: Money) => (a.gt(b) ? a : b);

function summarize(sums: Partial<Record<TxnKind, Money>>, count: number): DebtSummary {
  const g = (k: TxnKind) => sums[k] ?? ZERO;
  const outLent = maxDec(ZERO, g(TxnKind.LEND).sub(g(TxnKind.COLLECT)));
  const outBorrowed = maxDec(ZERO, g(TxnKind.BORROW).sub(g(TxnKind.REPAY)));
  const net = outLent.sub(outBorrowed);
  return {
    totalLent: toNum(g(TxnKind.LEND)),
    totalCollected: toNum(g(TxnKind.COLLECT)),
    outstandingLent: toNum(outLent),
    totalBorrowed: toNum(g(TxnKind.BORROW)),
    totalRepaid: toNum(g(TxnKind.REPAY)),
    outstandingBorrowed: toNum(outBorrowed),
    net: toNum(net),
    status: net.gt(0) ? "they_owe" : net.lt(0) ? "you_owe" : "settled",
    transactionCount: count,
  };
}

export const debtsService = {
  /** Debt summary for every contact of the user — one grouped query. */
  async summariesByContact(userId: number, contactId?: number): Promise<Map<number, DebtSummary>> {
    const rows = await prisma.transaction.groupBy({
      by: ["contactId", "kind"],
      where: { userId, contactId: contactId ?? { not: null } },
      _sum: { amount: true },
      _count: { _all: true },
    });
    const acc = new Map<number, { sums: Partial<Record<TxnKind, Money>>; count: number }>();
    for (const r of rows) {
      if (r.contactId == null) continue;
      const e = acc.get(r.contactId) ?? { sums: {}, count: 0 };
      e.sums[r.kind] = r._sum.amount ?? ZERO;
      e.count += r._count._all;
      acc.set(r.contactId, e);
    }
    return new Map([...acc].map(([id, e]) => [id, summarize(e.sums, e.count)]));
  },

  emptySummary: (): DebtSummary => summarize({}, 0),

  /** Totals across all contacts (dashboard). */
  async totals(userId: number) {
    const map = await debtsService.summariesByContact(userId);
    let receivable = 0;
    let payable = 0;
    for (const s of map.values()) {
      receivable += s.outstandingLent;
      payable += s.outstandingBorrowed;
    }
    return { receivable, payable, net: receivable - payable };
  },

  /**
   * Individual BORROW/LEND records with how much has been settled against each
   * (via REPAY/COLLECT.loanId or a multi-loan allocation). Unlinked repayments
   * count toward the contact balance but not toward a specific loan.
   */
  async loans(userId: number, opts: { contactId?: number; openOnly?: boolean } = {}) {
    const loans = await prisma.transaction.findMany({
      where: { userId, kind: { in: [TxnKind.BORROW, TxnKind.LEND] }, ...(opts.contactId ? { contactId: opts.contactId } : {}) },
      include: { contact: { select: { id: true, name: true } }, account: { select: { id: true, name: true } } },
      orderBy: [{ dueDate: "asc" }, { txnDate: "asc" }],
    });
    if (loans.length === 0) return [];
    const loanIds = loans.map((l) => l.id);
    const [settled, allocated] = await Promise.all([
      prisma.transaction.groupBy({
        by: ["loanId"],
        where: { userId, loanId: { in: loanIds } },
        _sum: { amount: true },
      }),
      prisma.loanSettlementAllocation.groupBy({
        by: ["loanId"],
        where: { loanId: { in: loanIds } },
        _sum: { amount: true },
      }),
    ]);
    const settledMap = new Map(settled.map((s) => [s.loanId!, s._sum.amount ?? ZERO]));
    for (const allocation of allocated) {
      settledMap.set(allocation.loanId, (settledMap.get(allocation.loanId) ?? ZERO).add(allocation._sum.amount ?? ZERO));
    }
    const today = todayUtc();
    const result = loans.map((l) => {
      const s = settledMap.get(l.id) ?? ZERO;
      const outstanding = maxDec(ZERO, l.amount.sub(s));
      return {
        ...l,
        settled: toNum(s),
        outstanding: toNum(outstanding),
        isSettled: outstanding.lte(0),
        isOverdue: !!l.dueDate && l.dueDate < today && outstanding.gt(0),
        direction: l.kind === TxnKind.LEND ? ("receivable" as const) : ("payable" as const),
      };
    });
    return opts.openOnly ? result.filter((l) => !l.isSettled) : result;
  },

  /** Outstanding amount on one loan (for validating REPAY/COLLECT). */
  async outstandingOf(loanId: number, excludeTxnId?: number): Promise<Money> {
    const loan = await prisma.transaction.findUnique({ where: { id: loanId }, select: { amount: true } });
    if (!loan) return ZERO;
    const [legacy, allocated] = await Promise.all([
      prisma.transaction.aggregate({
        where: { loanId, ...(excludeTxnId ? { NOT: { id: excludeTxnId } } : {}) },
        _sum: { amount: true },
      }),
      prisma.loanSettlementAllocation.aggregate({
        where: { loanId, ...(excludeTxnId ? { NOT: { settlementId: excludeTxnId } } : {}) },
        _sum: { amount: true },
      }),
    ]);
    return loan.amount.sub(legacy._sum.amount ?? ZERO).sub(allocated._sum.amount ?? ZERO);
  },

  /** Scheduler: "due in ≤ 3 days" and "overdue" reminders, each sent once per loan. */
  async sendReminders() {
    const today = todayUtc();
    const soon = addDays(today, 3);
    const candidates = await prisma.transaction.findMany({
      where: { kind: { in: [TxnKind.BORROW, TxnKind.LEND] }, dueDate: { not: null, lte: soon } },
      select: { id: true, userId: true, kind: true, amount: true, dueDate: true, contactId: true, contact: { select: { name: true } } },
      take: 2000,
    });
    if (candidates.length === 0) return 0;
    const loanIds = candidates.map((c) => c.id);
    const [settled, allocated] = await Promise.all([
      prisma.transaction.groupBy({
        by: ["loanId"],
        where: { loanId: { in: loanIds } },
        _sum: { amount: true },
      }),
      prisma.loanSettlementAllocation.groupBy({
        by: ["loanId"],
        where: { loanId: { in: loanIds } },
        _sum: { amount: true },
      }),
    ]);
    const settledMap = new Map(settled.map((s) => [s.loanId!, s._sum.amount ?? ZERO]));
    for (const allocation of allocated) {
      settledMap.set(allocation.loanId, (settledMap.get(allocation.loanId) ?? ZERO).add(allocation._sum.amount ?? ZERO));
    }
    let sent = 0;
    for (const loan of candidates) {
      const outstanding = loan.amount.sub(settledMap.get(loan.id) ?? ZERO);
      if (outstanding.lte(0)) continue;
      const overdue = loan.dueDate! < today;
      const who = loan.contact?.name ?? "contact";
      const what = loan.kind === TxnKind.LEND ? `${who} owes you ${outstanding.toFixed(2)}` : `You owe ${who} ${outstanding.toFixed(2)}`;
      const created = await notificationsService.notify(loan.userId, {
        type: overdue ? NotificationType.LOAN_OVERDUE : NotificationType.LOAN_DUE_SOON,
        title: overdue ? `Overdue: ${what}` : `Due ${formatDate(loan.dueDate!)}: ${what}`,
        link: loan.contactId ? `/debts?contact=${loan.contactId}&loan=${loan.id}` : `/debts?loan=${loan.id}`,
        dedupeKey: `loan:${loan.id}:${overdue ? "overdue" : "due"}`,
      });
      if (created) sent++;
    }
    return sent;
  },
};
