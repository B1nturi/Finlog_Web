import { prisma } from "../../lib/prisma.ts";
import { ZERO, dec, toNum, type Money } from "../../lib/money.ts";
import { addMonths, addYears, formatMonth, monthRange, startOfMonth, todayInZone } from "../../lib/dates.ts";
import { TxnKind } from "../../generated/prisma/enums.ts";
import { accountsService } from "../accounts/accounts.service.ts";
import { debtsService } from "../debts/debts.service.ts";
import { budgetsService } from "../budgets/budgets.service.ts";
import { goalsService } from "../goals/goals.service.ts";
import { recurringService } from "../recurring/recurring.service.ts";
import { entitlements } from "../billing/entitlements.service.ts";
import { dashboardRepository as repo, type BucketRow } from "./dashboard.repository.ts";

export type Period = "6m" | "1y" | "5y" | "custom";

const MONTH_LABEL = new Intl.DateTimeFormat("en", { month: "short", year: "2-digit", timeZone: "UTC" });

function buckets(period: Period, from: Date, to: Date) {
  const out: Array<{ key: string; label: string }> = [];
  if (period === "5y") {
    for (let y = from.getUTCFullYear(); y <= to.getUTCFullYear(); y++) out.push({ key: String(y), label: String(y) });
    return out;
  }
  for (let d = from; d <= to; d = addMonths(d, 1)) out.push({ key: formatMonth(d), label: MONTH_LABEL.format(d) });
  return out;
}

function resolveRange(period: Period, today: Date, fromMonth?: Date, toMonth?: Date): { from: Date; to: Date } {
  const current = startOfMonth(today);
  switch (period) {
    case "6m":
      return { from: addMonths(current, -5), to: current };
    case "1y":
      return { from: addMonths(current, -11), to: current };
    case "5y":
      return { from: new Date(Date.UTC(current.getUTCFullYear() - 4, 0, 1)), to: current };
    case "custom": {
      let from = fromMonth ?? addMonths(current, -5);
      let to = toMonth ?? current;
      if (from > to) [from, to] = [to, from];
      if (addMonths(from, 60) < to) from = addMonths(to, -60); // cap at 5 years
      return { from, to };
    }
  }
}

const sumOf = (rows: Array<{ kind: TxnKind; _sum: { amount: Money | null; feeAmount: Money | null } }>, kind: TxnKind) =>
  rows.find((r) => r.kind === kind)?._sum.amount ?? ZERO;

const sumFees = (rows: Array<{ _sum: { feeAmount: Money | null } }>) =>
  rows.reduce<Money>((acc, r) => acc.add(r._sum.feeAmount ?? ZERO), ZERO);

export const dashboardService = {
  async overview(userId: number, period: Period, fromMonth?: Date, toMonth?: Date) {
    const user = await prisma.user.findUnique({ where: { id: userId }, select: { timezone: true } });
    const today = todayInZone(user?.timezone);
    const [mFrom, mTo] = monthRange(today);
    const range = resolveRange(period, today, fromMonth, toMonth);
    const granularity = period === "5y" ? "year" : "month";
    const rangeEnd = granularity === "year" ? addYears(new Date(Date.UTC(range.to.getUTCFullYear(), 0, 1)), 1) : addMonths(range.to, 1);

    const [accounts, monthSums, allSums, trendRows, catRows, categories, recent, debts, budgets, goals, forecast, loans] =
      await Promise.all([
        accountsService.list(userId),
        repo.sumsByKind(userId, mFrom, mTo),
        repo.sumsByKind(userId),
        repo.trend(userId, range.from, rangeEnd, granularity),
        repo.expenseByCategory(userId, mFrom, mTo),
        prisma.category.findMany({ where: { userId }, select: { id: true, parentId: true, name: true, color: true, icon: true } }),
        repo.recent(userId),
        debtsService.totals(userId),
        budgetsService.list(userId, today),
        goalsService.list(userId),
        recurringService.forecast(userId, 14),
        debtsService.loans(userId, { openOnly: true }),
      ]);

    // Trend — fill empty buckets with zeros.
    const byBucket = new Map<string, { income: Money; expense: Money }>();
    for (const r of trendRows as BucketRow[]) {
      const e = byBucket.get(r.bucket) ?? { income: ZERO, expense: ZERO };
      if (r.kind === "INCOME") e.income = e.income.add(dec(r.total));
      else e.expense = e.expense.add(dec(r.total));
      byBucket.set(r.bucket, e);
    }
    const trend = buckets(period, range.from, range.to).map((b) => {
      const e = byBucket.get(b.key);
      const income = toNum(e?.income);
      const expense = toNum(e?.expense);
      return { key: b.key, label: b.label, income, expense, net: income - expense };
    });

    // Expense breakdown rolled up to top-level categories.
    const byId = new Map(categories.map((c) => [c.id, c]));
    const rootOf = (id: number) => {
      let c = byId.get(id);
      let guard = 0;
      while (c?.parentId != null && guard++ < 10) c = byId.get(c.parentId) ?? c;
      return c;
    };
    const rolled = new Map<string, { name: string; color: string | null; icon: string | null; amount: Money }>();
    for (const r of catRows) {
      const root = r.categoryId != null ? rootOf(r.categoryId) : undefined;
      const key = root ? String(root.id) : "none";
      const e = rolled.get(key) ?? { name: root?.name ?? "Uncategorized", color: root?.color ?? null, icon: root?.icon ?? null, amount: ZERO };
      e.amount = e.amount.add(r._sum.amount ?? ZERO);
      rolled.set(key, e);
    }
    const sorted = [...rolled.values()].sort((a, b) => b.amount.cmp(a.amount));
    const top = sorted.slice(0, 6).map((e) => ({ ...e, amount: toNum(e.amount) }));
    const rest = sorted.slice(6).reduce((acc, e) => acc.add(e.amount), ZERO);
    if (rest.gt(0)) top.push({ name: "Other", color: null, icon: null, amount: toNum(rest) });

    // Only true INCOME/EXPENSE (+ MFS/bank transaction fees) count as cash-flow.
    const monthIncome = sumOf(monthSums, TxnKind.INCOME);
    const monthExpense = sumOf(monthSums, TxnKind.EXPENSE).add(sumFees(monthSums));
    const allTimeExpense = sumOf(allSums, TxnKind.EXPENSE).add(sumFees(allSums));

    return {
      period,
      range: { from: formatMonth(range.from), to: formatMonth(range.to) },
      totals: {
        balance: accounts.totalBalance,
        monthIncome: toNum(monthIncome),
        monthExpense: toNum(monthExpense),
        monthNet: toNum(monthIncome.sub(monthExpense)),
        savingsRate: monthIncome.gt(0) ? Math.round(monthIncome.sub(monthExpense).div(monthIncome).mul(1000).toNumber()) / 10 : 0,
        allTimeIncome: toNum(sumOf(allSums, TxnKind.INCOME)),
        allTimeExpense: toNum(allTimeExpense),
        receivable: debts.receivable,
        payable: debts.payable,
      },
      accounts: accounts.items.filter((a) => !a.archivedAt),
      trend,
      expenseBreakdown: top,
      recent,
      budgets: budgets.items.filter((b) => b.isActive).sort((a, b) => b.percentage - a.percentage).slice(0, 5),
      goals: goals.filter((g) => !g.achievedAt).slice(0, 4),
      upcoming: forecast.slice(0, 6),
      loansDue: loans.filter((l) => l.dueDate).slice(0, 5),
    };
  },

  /** Advanced analytics (plan-gated): 12-month expense matrix by top-level category. */
  async analytics(userId: number) {
    await entitlements.assertFeature(userId, "advancedAnalytics");
    const user = await prisma.user.findUnique({ where: { id: userId }, select: { timezone: true } });
    const current = startOfMonth(todayInZone(user?.timezone));
    const from = addMonths(current, -11);
    const [rows, categories] = await Promise.all([
      repo.expenseByMonthCategory(userId, from, addMonths(current, 1)),
      prisma.category.findMany({ where: { userId }, select: { id: true, parentId: true, name: true, color: true } }),
    ]);
    const byId = new Map(categories.map((c) => [c.id, c]));
    const rootOf = (id: number | null) => {
      if (id == null) return { id: 0, name: "Uncategorized", color: null as string | null };
      let c = byId.get(id);
      let guard = 0;
      while (c?.parentId != null && guard++ < 10) c = byId.get(c.parentId) ?? c;
      return c ?? { id: 0, name: "Uncategorized", color: null };
    };
    const months = buckets("1y", from, current);
    const series = new Map<number, { id: number; name: string; color: string | null; values: number[]; total: number }>();
    for (const r of rows) {
      const root = rootOf(r.categoryId);
      const s = series.get(root.id) ?? { id: root.id, name: root.name, color: root.color, values: months.map(() => 0), total: 0 };
      const idx = months.findIndex((m) => m.key === r.bucket);
      const v = toNum(dec(r.total));
      if (idx >= 0) s.values[idx] += v;
      s.total += v;
      series.set(root.id, s);
    }
    const list = [...series.values()].sort((a, b) => b.total - a.total);
    const monthTotals = months.map((_, i) => list.reduce((a, s) => a + s.values[i], 0));
    return {
      months: months.map((m) => m.label),
      series: list,
      monthTotals,
      averageMonthlyExpense: monthTotals.reduce((a, b) => a + b, 0) / months.length,
    };
  },
};
