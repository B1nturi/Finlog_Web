import { useEffect, useState } from "react";
import { Link, useSearchParams } from "react-router";
import { keepPreviousData, useQuery } from "@tanstack/react-query";
import clsx from "clsx";
import { AlertTriangle, Handshake, Plus, UserPlus } from "lucide-react";
import { api } from "@/lib/api";
import { keys, LEDGER_KEYS, useAction, useContacts } from "@/lib/hooks";
import { prettyDate } from "@/lib/format";
import type { Contact, Loan, Paged, Transaction, TxnKind } from "@/lib/types";
import { Badge, Button, Card, EmptyState, Loading, Money, PageHeader, ProgressBar, Stat } from "@/components/ui/ui";
import { Input } from "@/components/ui/form";
import { Pagination } from "@/components/ui/Pagination";
import { confirm } from "@/components/ui/Modal";
import { TransactionForm } from "../transactions/TransactionForm";
import { TransactionTable } from "../transactions/TransactionTable";

function StatusBadge({ c }: { c: Contact }) {
  if (c.debt.status === "they_owe") return <Badge className="bg-emerald-50 text-emerald-700 ring-emerald-600/20">Owes you</Badge>;
  if (c.debt.status === "you_owe") return <Badge className="bg-rose-50 text-rose-700 ring-rose-600/20">You owe</Badge>;
  return <Badge>Settled</Badge>;
}

export default function DebtsPage() {
  const [params, setParams] = useSearchParams();
  const contactId = Number(params.get("contact")) || null;
  const loanId = Number(params.get("loan")) || null;
  const page = Number(params.get("page") ?? 1);
  const [filter, setFilter] = useState("");
  const [form, setForm] = useState<{ open: boolean; txn?: Transaction | null; defaults?: { kind?: TxnKind; contactId?: string; loanId?: string } }>({ open: false });

  const contacts = useContacts();
  const totals = useQuery({ queryKey: [...keys.loans, "totals"], queryFn: () => api.get<{ receivable: number; payable: number; net: number }>("/debts/totals") });
  const allLoans = useQuery({
    queryKey: [...keys.loans, "all"],
    queryFn: () => api.get<Loan[]>("/debts/loans"),
    enabled: !!loanId && !contactId,
  });
  useEffect(() => {
    if (!loanId || contactId || !allLoans.data) return;
    const match = allLoans.data.find((l) => l.id === loanId);
    if (match?.contactId) setParams({ contact: String(match.contactId), loan: String(loanId) }, { replace: true });
  }, [loanId, contactId, allLoans.data, setParams]);
  const loans = useQuery({
    queryKey: [...keys.loans, { contactId }],
    queryFn: () => api.get<Loan[]>("/debts/loans", { contactId }),
    enabled: !!contactId,
  });
  const ledgerQuery = { scope: "debt", contactId, page, perPage: 15 };
  const ledger = useQuery({
    queryKey: [...keys.transactions, ledgerQuery],
    queryFn: () => api.get<Paged<Transaction>>("/transactions", ledgerQuery),
    enabled: !!contactId,
    placeholderData: keepPreviousData,
  });

  const remove = useAction((id: number) => api.del(`/transactions/${id}`), { invalidate: LEDGER_KEYS, success: "Record deleted" });
  const selected = contacts.data?.find((c) => c.id === contactId) ?? null;
  const visible = (contacts.data ?? []).filter((c) => c.name.toLowerCase().includes(filter.toLowerCase()));
  const select = (id: number) => setParams({ contact: String(id) }, { replace: true });

  return (
    <>
      <PageHeader
        title="Debts & Loans"
        subtitle="Money you've lent and borrowed, per person"
        actions={<Button icon={<Plus className="size-4" />} onClick={() => setForm({ open: true, defaults: { contactId: contactId ? String(contactId) : "" } })}>New record</Button>}
      />

      <div className="mb-6 grid gap-3 sm:grid-cols-3">
        <Stat label="Owed to you" value={<Money value={totals.data?.receivable ?? 0} />} tone="pos" />
        <Stat label="You owe" value={<Money value={totals.data?.payable ?? 0} />} tone="neg" />
        <Stat label="Net position" value={<Money value={totals.data?.net ?? 0} sign />} tone={(totals.data?.net ?? 0) >= 0 ? "pos" : "neg"} />
      </div>

      <div className="grid gap-6 lg:grid-cols-[320px_1fr]">
        <Card title="People" action={<Link to="/contacts" className="text-xs font-medium text-brand-600"><UserPlus className="mr-1 inline size-3.5" />Manage</Link>}>
          <div className="p-3">
            <Input placeholder="Filter…" value={filter} onChange={(e) => setFilter(e.target.value)} />
          </div>
          {contacts.isPending ? (
            <Loading />
          ) : visible.length === 0 ? (
            <EmptyState title="No contacts" action={<Link to="/contacts" className="text-sm font-medium text-brand-600">Add a contact</Link>}>Add the people you lend to or borrow from.</EmptyState>
          ) : (
            <ul className="max-h-[60vh] divide-y divide-slate-100 overflow-y-auto">
              {visible.map((c) => (
                <li key={c.id}>
                  <button onClick={() => select(c.id)} className={clsx("flex w-full items-center justify-between gap-2 px-4 py-3 text-left hover:bg-slate-50", c.id === contactId && "bg-brand-50")}>
                    <span className="min-w-0">
                      <span className="block truncate text-sm font-medium">{c.name}</span>
                      <span className="text-xs text-slate-500">{c.debt.transactionCount} records</span>
                    </span>
                    <span className="text-right">
                      <Money value={Math.abs(c.debt.net)} className={clsx("block text-sm font-semibold", c.debt.net > 0 ? "text-emerald-600" : c.debt.net < 0 ? "text-rose-600" : "text-slate-400")} />
                      <StatusBadge c={c} />
                    </span>
                  </button>
                </li>
              ))}
            </ul>
          )}
        </Card>

        {!selected ? (
          <Card>
            <EmptyState icon={<Handshake className="size-6" />} title="Choose a person">Select someone on the left to see their loans and history.</EmptyState>
          </Card>
        ) : (
          <div className="space-y-6">
            <Card
              title={selected.name}
              action={
                <div className="flex gap-2">
                  <Button size="sm" variant="secondary" onClick={() => setForm({ open: true, defaults: { kind: "LEND", contactId: String(selected.id) } })}>Lend</Button>
                  <Button size="sm" variant="secondary" onClick={() => setForm({ open: true, defaults: { kind: "BORROW", contactId: String(selected.id) } })}>Borrow</Button>
                </div>
              }
            >
              <dl className="grid grid-cols-2 gap-4 p-5 sm:grid-cols-4">
                <div><dt className="text-xs text-slate-500">Lent</dt><dd><Money value={selected.debt.totalLent} className="font-semibold" /></dd></div>
                <div><dt className="text-xs text-slate-500">Collected</dt><dd><Money value={selected.debt.totalCollected} className="font-semibold" /></dd></div>
                <div><dt className="text-xs text-slate-500">Borrowed</dt><dd><Money value={selected.debt.totalBorrowed} className="font-semibold" /></dd></div>
                <div><dt className="text-xs text-slate-500">Repaid</dt><dd><Money value={selected.debt.totalRepaid} className="font-semibold" /></dd></div>
              </dl>
            </Card>

            <Card title="Loans">
              {loans.isPending ? (
                <Loading />
              ) : !loans.data?.length ? (
                <p className="px-5 py-6 text-sm text-slate-500">No individual loans recorded.</p>
              ) : (
                <ul className="divide-y divide-slate-100">
                  {loans.data.map((l) => {
                    const pct = l.amount > 0 ? (l.settled / l.amount) * 100 : 0;
                    const settleKind: TxnKind = l.kind === "LEND" ? "COLLECT" : "REPAY";
                    return (
                      <li key={l.id} className={clsx("flex flex-wrap items-center gap-4 px-5 py-3", l.id === loanId && "bg-brand-50/50")}>
                        <div className="min-w-40 flex-1">
                          <p className="text-sm font-medium">
                            {l.kind === "LEND" ? "You lent" : "You borrowed"} <Money value={l.amount} /> · {prettyDate(l.txnDate)}
                          </p>
                          <p className="flex items-center gap-1 text-xs text-slate-500">
                            {l.isSettled ? "Fully settled" : <>Outstanding <Money value={l.outstanding} className="font-medium text-slate-700" /></>}
                            {l.dueDate && !l.isSettled && (
                              <span className={clsx("ml-2", l.isOverdue ? "font-medium text-rose-600" : "text-amber-600")}>
                                {l.isOverdue && <AlertTriangle className="mr-0.5 inline size-3" />}due {prettyDate(l.dueDate)}
                              </span>
                            )}
                          </p>
                        </div>
                        <div className="w-32"><ProgressBar value={pct} tone={l.isSettled ? "ok" : "brand"} /></div>
                        {!l.isSettled && (
                          <Button size="sm" onClick={() => setForm({ open: true, defaults: { kind: settleKind, contactId: String(selected.id), loanId: String(l.id) } })}>
                            {settleKind === "COLLECT" ? "Record collection" : "Record repayment"}
                          </Button>
                        )}
                      </li>
                    );
                  })}
                </ul>
              )}
            </Card>

            <Card title="History">
              {ledger.isPending ? (
                <Loading />
              ) : !ledger.data?.items.length ? (
                <p className="px-5 py-6 text-sm text-slate-500">No records yet.</p>
              ) : (
                <>
                  <TransactionTable
                    items={ledger.data.items}
                    showContact
                    onEdit={(t) => setForm({ open: true, txn: t })}
                    onDelete={async (t) => {
                      if (await confirm({ title: "Delete this record?", danger: true, confirmLabel: "Delete" })) remove.mutate(t.id);
                    }}
                  />
                  <Pagination meta={ledger.data.meta} onPage={(p) => setParams({ contact: String(contactId), page: String(p) }, { replace: true })} />
                </>
              )}
            </Card>
          </div>
        )}
      </div>

      <TransactionForm mode="debt" open={form.open} transaction={form.txn} defaults={form.defaults} onClose={() => setForm({ open: false })} />
    </>
  );
}
