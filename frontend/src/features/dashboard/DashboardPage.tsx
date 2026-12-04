import { useState } from "react";
import { Link } from "react-router";
import { useQuery } from "@tanstack/react-query";
import { Bar, BarChart, CartesianGrid, Cell, Legend, Pie, PieChart, ResponsiveContainer, Tooltip, XAxis, YAxis } from "recharts";
import { AlertTriangle, ArrowRight, CalendarClock, Plus } from "lucide-react";
import { api } from "@/lib/api";
import { keys } from "@/lib/hooks";
import { COLORS, KIND_LABEL, KIND_STYLE, money, prettyDate } from "@/lib/format";
import type { Budget, Goal, Loan, Transaction, TxnKind, Account } from "@/lib/types";
import { useAuth } from "@/auth/AuthProvider";
import { Button, Card, ColorDot, EmptyState, Loading, Money, PageHeader, ProgressBar, Stat, Tabs } from "@/components/ui/ui";
import { Input } from "@/components/ui/form";
import { TransactionForm } from "../transactions/TransactionForm";

type Period = "6m" | "1y" | "5y" | "custom";
interface Overview {
  totals: {
    balance: number; monthIncome: number; monthExpense: number; monthNet: number; savingsRate: number;
    allTimeIncome: number; allTimeExpense: number; receivable: number; payable: number;
  };
  accounts: Account[];
  trend: Array<{ key: string; label: string; income: number; expense: number; net: number }>;
  expenseBreakdown: Array<{ name: string; color: string | null; amount: number }>;
  recent: Transaction[];
  budgets: Budget[];
  goals: Goal[];
  upcoming: Array<{ date: string; ruleId: number; name: string; kind: TxnKind; amount: number }>;
  loansDue: Loan[];
}
interface Analytics {
  months: string[];
  series: Array<{ id: number; name: string; color: string | null; values: number[]; total: number }>;
  averageMonthlyExpense: number;
}

export default function DashboardPage() {
  const { user, plan } = useAuth();
  const currency = user?.baseCurrency ?? "BDT";
  const [period, setPeriod] = useState<Period>("6m");
  const [range, setRange] = useState({ from: "", to: "" });
  const [quickAdd, setQuickAdd] = useState(false);

  const q = { period, ...(period === "custom" ? range : {}) };
  const data = useQuery({ queryKey: [...keys.dashboard, q], queryFn: () => api.get<Overview>("/dashboard", q) });
  const analytics = useQuery({
    queryKey: [...keys.dashboard, "analytics"],
    queryFn: () => api.get<Analytics>("/dashboard/analytics"),
    enabled: !!plan?.hasAdvancedAnalytics,
  });

  if (data.isPending) return <Loading />;
  if (!data.data) return <EmptyState title="Could not load the dashboard">Please refresh the page.</EmptyState>;
  const d = data.data;
  const fmt = (v: number) => money(v, currency, { compact: true });

  const analyticsRows = analytics.data?.months.map((m, i) => ({
    label: m,
    ...Object.fromEntries(analytics.data!.series.slice(0, 6).map((s) => [`cat_${s.id}`, s.values[i]])),
  }));

  return (
    <>
      <PageHeader
        title={`Hello, ${user?.name.split(" ")[0] ?? ""}`}
        subtitle="Here's where your money stands"
        actions={<Button icon={<Plus className="size-4" />} onClick={() => setQuickAdd(true)}>Add transaction</Button>}
      />

      <div className="grid grid-cols-2 gap-3 lg:grid-cols-4">
        <Stat label="Total balance" value={<Money value={d.totals.balance} />} hint={`${d.accounts.length} accounts`} />
        <Stat label="Income this month" value={<Money value={d.totals.monthIncome} />} tone="pos" />
        <Stat label="Expenses this month" value={<Money value={d.totals.monthExpense} />} tone="neg" />
        <Stat label="Savings rate" value={`${d.totals.savingsRate}%`} hint={<>Net <Money value={d.totals.monthNet} sign /></>} tone={d.totals.monthNet >= 0 ? "pos" : "neg"} />
      </div>

      <div className="mt-6 grid gap-6 xl:grid-cols-3">
        <Card
          className="xl:col-span-2"
          title="Cash flow"
          action={
            <div className="flex flex-wrap items-center gap-2">
              {period === "custom" && (
                <>
                  <Input type="month" className="w-36 py-1" value={range.from} onChange={(e) => setRange((r) => ({ ...r, from: e.target.value }))} aria-label="From month" />
                  <Input type="month" className="w-36 py-1" value={range.to} onChange={(e) => setRange((r) => ({ ...r, to: e.target.value }))} aria-label="To month" />
                </>
              )}
              <Tabs value={period} onChange={setPeriod} items={[{ value: "6m", label: "6M" }, { value: "1y", label: "1Y" }, { value: "5y", label: "5Y" }, { value: "custom", label: "Custom" }]} />
            </div>
          }
        >
          <div className="h-72 p-4">
            <ResponsiveContainer>
              <BarChart data={d.trend} barGap={2}>
                <CartesianGrid strokeDasharray="3 3" vertical={false} stroke="#e2e8f0" />
                <XAxis dataKey="label" tickLine={false} axisLine={false} fontSize={12} />
                <YAxis tickFormatter={fmt} tickLine={false} axisLine={false} fontSize={12} width={70} />
                <Tooltip formatter={(v) => money(Number(v), currency)} cursor={{ fill: "#f1f5f9" }} />
                <Legend iconType="circle" />
                <Bar dataKey="income" name="Income" fill="#10b981" radius={[4, 4, 0, 0]} />
                <Bar dataKey="expense" name="Expense" fill="#f43f5e" radius={[4, 4, 0, 0]} />
              </BarChart>
            </ResponsiveContainer>
          </div>
        </Card>

        <Card title="Spending this month">
          {d.expenseBreakdown.length === 0 ? (
            <EmptyState title="No expenses yet this month" />
          ) : (
            <div className="p-4">
              <div className="h-44">
                <ResponsiveContainer>
                  <PieChart>
                    <Pie data={d.expenseBreakdown} dataKey="amount" nameKey="name" innerRadius={45} outerRadius={75} paddingAngle={2}>
                      {d.expenseBreakdown.map((e, i) => <Cell key={e.name} fill={e.color ?? COLORS[i % COLORS.length]} />)}
                    </Pie>
                    <Tooltip formatter={(v) => money(Number(v), currency)} />
                  </PieChart>
                </ResponsiveContainer>
              </div>
              <ul className="mt-2 space-y-1.5 text-sm">
                {d.expenseBreakdown.map((e, i) => (
                  <li key={e.name} className="flex items-center justify-between gap-2">
                    <span className="flex items-center gap-2 truncate"><ColorDot color={e.color ?? COLORS[i % COLORS.length]} />{e.name}</span>
                    <Money value={e.amount} className="font-medium" />
                  </li>
                ))}
              </ul>
            </div>
          )}
        </Card>
      </div>

      <div className="mt-6 grid gap-6 lg:grid-cols-2 xl:grid-cols-3">
        <Card title="Accounts" action={<Link to="/accounts" className="text-xs font-medium text-brand-600">Manage</Link>}>
          <ul className="divide-y divide-slate-100">
            {d.accounts.length === 0 && <li className="px-5 py-6 text-sm text-slate-500">No accounts yet. <Link to="/accounts" className="text-brand-600">Add one</Link></li>}
            {d.accounts.map((a) => (
              <li key={a.id} className="flex items-center justify-between px-5 py-2.5 text-sm">
                <span className="flex items-center gap-2"><ColorDot color={a.color} />{a.name}{a.excludeFromTotal && <span className="text-xs text-slate-400">(excluded)</span>}</span>
                <Money value={a.balance} currency={a.currency} className={a.balance < 0 ? "font-medium text-rose-600" : "font-medium"} />
              </li>
            ))}
          </ul>
        </Card>

        <Card title="Budgets" action={<Link to="/budgets" className="text-xs font-medium text-brand-600">View all</Link>}>
          <ul className="space-y-4 p-5">
            {d.budgets.length === 0 && <li className="text-sm text-slate-500">No budgets set. <Link to="/budgets" className="text-brand-600">Create one</Link></li>}
            {d.budgets.map((b) => (
              <li key={b.id}>
                <div className="mb-1 flex justify-between text-sm">
                  <span className="truncate font-medium">{b.categoryPath}</span>
                  <span className="tabular text-slate-500"><Money value={b.spent} /> / <Money value={b.limit} /></span>
                </div>
                <ProgressBar value={b.percentage} tone={b.status} />
              </li>
            ))}
          </ul>
        </Card>

        <Card title="Savings goals" action={<Link to="/goals" className="text-xs font-medium text-brand-600">View all</Link>}>
          <ul className="space-y-4 p-5">
            {d.goals.length === 0 && <li className="text-sm text-slate-500">No active goals. <Link to="/goals" className="text-brand-600">Set a goal</Link></li>}
            {d.goals.map((g) => (
              <li key={g.id}>
                <div className="mb-1 flex justify-between text-sm">
                  <span className="truncate font-medium">{g.name}</span>
                  <span className="text-slate-500">{g.percentage}%</span>
                </div>
                <ProgressBar value={g.percentage} />
                <p className="mt-1 text-xs text-slate-500"><Money value={g.current} /> of <Money value={g.targetAmount} />{g.targetDate && ` · by ${prettyDate(g.targetDate)}`}</p>
              </li>
            ))}
          </ul>
        </Card>

        <Card title="Coming up" action={<Link to="/recurring" className="text-xs font-medium text-brand-600">Recurring</Link>}>
          <ul className="divide-y divide-slate-100">
            {d.upcoming.length === 0 && d.loansDue.length === 0 && <li className="px-5 py-6 text-sm text-slate-500">Nothing scheduled in the next two weeks.</li>}
            {d.loansDue.map((l) => (
              <li key={`loan-${l.id}`} className="flex items-center justify-between px-5 py-2.5 text-sm">
                <span className="flex items-center gap-2">
                  <AlertTriangle className={l.isOverdue ? "size-4 text-rose-500" : "size-4 text-amber-500"} />
                  {l.kind === "LEND" ? `${l.contact?.name} owes you` : `You owe ${l.contact?.name}`}
                  <span className="text-xs text-slate-500">{l.isOverdue ? "overdue" : "due"} {prettyDate(l.dueDate)}</span>
                </span>
                <Money value={l.outstanding} className="font-medium" />
              </li>
            ))}
            {d.upcoming.map((u) => (
              <li key={`${u.ruleId}-${u.date}`} className="flex items-center justify-between px-5 py-2.5 text-sm">
                <span className="flex items-center gap-2"><CalendarClock className="size-4 text-slate-400" />{u.name}<span className="text-xs text-slate-500">{prettyDate(u.date)}</span></span>
                <Money value={u.amount} className={`font-medium ${KIND_STYLE[u.kind].text}`} />
              </li>
            ))}
          </ul>
        </Card>

        <Card className="lg:col-span-2" title="Recent activity" action={<Link to="/transactions" className="inline-flex items-center gap-1 text-xs font-medium text-brand-600">All transactions <ArrowRight className="size-3" /></Link>}>
          <ul className="divide-y divide-slate-100">
            {d.recent.length === 0 && <li className="px-5 py-6 text-sm text-slate-500">No transactions yet.</li>}
            {d.recent.map((t) => (
              <li key={t.id} className="flex items-center justify-between gap-3 px-5 py-2.5 text-sm">
                <span className="min-w-0">
                  <span className="block truncate font-medium">{t.category?.name ?? t.contact?.name ?? KIND_LABEL[t.kind]}</span>
                  <span className="text-xs text-slate-500">{prettyDate(t.txnDate)} · {t.account.name}{t.toAccount ? ` → ${t.toAccount.name}` : ""}</span>
                </span>
                <span className={`font-semibold whitespace-nowrap ${KIND_STYLE[t.kind].text}`}>
                  {KIND_STYLE[t.kind].sign === -1 ? "−" : KIND_STYLE[t.kind].sign === 1 ? "+" : ""}<Money value={t.amount} />
                </span>
              </li>
            ))}
          </ul>
        </Card>
      </div>

      <Card className="mt-6" title="Spending by category — last 12 months">
        {!plan?.hasAdvancedAnalytics ? (
          <EmptyState title="Advanced analytics" action={<Link to="/subscription" className="text-sm font-medium text-brand-600">See plans</Link>}>
            Category trends over time are included in Pro and Enterprise.
          </EmptyState>
        ) : analytics.isPending ? (
          <Loading />
        ) : (
          <div className="p-4">
            <p className="mb-2 text-sm text-slate-500">Average monthly spend: <Money value={analytics.data?.averageMonthlyExpense ?? 0} className="font-medium text-slate-800" /></p>
            <div className="h-72">
              <ResponsiveContainer>
                <BarChart data={analyticsRows}>
                  <CartesianGrid strokeDasharray="3 3" vertical={false} stroke="#e2e8f0" />
                  <XAxis dataKey="label" tickLine={false} axisLine={false} fontSize={12} />
                  <YAxis tickFormatter={fmt} tickLine={false} axisLine={false} fontSize={12} width={70} />
                  <Tooltip formatter={(v) => money(Number(v), currency)} />
                  <Legend iconType="circle" />
                  {analytics.data?.series.slice(0, 6).map((s, i) => (
                    <Bar key={s.id} dataKey={`cat_${s.id}`} name={s.name} stackId="a" fill={s.color ?? COLORS[i % COLORS.length]} />
                  ))}
                </BarChart>
              </ResponsiveContainer>
            </div>
          </div>
        )}
      </Card>

      <TransactionForm mode="standard" open={quickAdd} onClose={() => setQuickAdd(false)} />
    </>
  );
}
