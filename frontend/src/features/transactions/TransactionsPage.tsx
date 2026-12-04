import { useState } from "react";
import { useSearchParams } from "react-router";
import { keepPreviousData, useQuery } from "@tanstack/react-query";
import { Download, Plus, Receipt, Search, X } from "lucide-react";
import { toast } from "sonner";
import { api, errorMessage } from "@/lib/api";
import { keys, LEDGER_KEYS, useAccounts, useAction, useCategories, useTags } from "@/lib/hooks";
import type { Paged, Transaction, TxnSummary } from "@/lib/types";
import { KIND_LABEL } from "@/lib/format";
import { Button, Card, EmptyState, Loading, Money, PageHeader } from "@/components/ui/ui";
import { Input, Select } from "@/components/ui/form";
import { Pagination } from "@/components/ui/Pagination";
import { confirm } from "@/components/ui/Modal";
import { STANDARD, TransactionForm } from "./TransactionForm";
import { TransactionTable } from "./TransactionTable";

const FILTER_KEYS = ["kind", "accountId", "categoryId", "tagId", "from", "to", "search", "sort"] as const;

export default function TransactionsPage() {
  const [params, setParams] = useSearchParams();
  const [editing, setEditing] = useState<Transaction | null>(null);
  const [creating, setCreating] = useState(params.get("new") === "1");
  const [searchDraft, setSearchDraft] = useState(params.get("search") ?? "");

  const filters = Object.fromEntries(FILTER_KEYS.map((k) => [k, params.get(k) ?? ""])) as Record<(typeof FILTER_KEYS)[number], string>;
  const page = Number(params.get("page") ?? 1);
  const perPage = Number(params.get("perPage") ?? 25);

  const set = (patch: Record<string, string | number | null>) => {
    const next = new URLSearchParams(params);
    for (const [k, v] of Object.entries(patch)) (v === null || v === "" ? next.delete(k) : next.set(k, String(v)));
    if (!("page" in patch)) next.delete("page");
    next.delete("new");
    setParams(next, { replace: true });
  };

  const query = { scope: "standard", ...filters, page, perPage };
  const list = useQuery({
    queryKey: [...keys.transactions, query],
    queryFn: () => api.get<Paged<Transaction> & { summary: TxnSummary }>("/transactions", query),
    placeholderData: keepPreviousData,
  });
  const accounts = useAccounts(true);
  const categories = useCategories(true);
  const tags = useTags();

  const remove = useAction((id: number) => api.del(`/transactions/${id}`), { invalidate: LEDGER_KEYS, success: "Transaction deleted" });
  const onDelete = async (t: Transaction) => {
    if (await confirm({ title: "Delete this transaction?", message: "This cannot be undone. Attachments are deleted too.", danger: true, confirmLabel: "Delete" })) remove.mutate(t.id);
  };

  const hasFilters = FILTER_KEYS.some((k) => k !== "sort" && filters[k]);
  const s = list.data?.summary;

  return (
    <>
      <PageHeader
        title="Transactions"
        subtitle="Income, expenses and transfers between your accounts"
        actions={
          <>
            <Button
              variant="secondary"
              icon={<Download className="size-4" />}
              onClick={() => api.download("/io/export", { scope: "standard", ...filters }, "transactions.xlsx").catch((err) => toast.error(errorMessage(err)))}
            >
              Export
            </Button>
            <Button icon={<Plus className="size-4" />} onClick={() => setCreating(true)}>New transaction</Button>
          </>
        }
      />

      <div className="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div className="card px-4 py-3"><p className="text-xs text-slate-500">Income</p><Money value={s?.income ?? 0} className="text-lg font-semibold text-emerald-600" /></div>
        <div className="card px-4 py-3"><p className="text-xs text-slate-500">Expenses</p><Money value={s?.expense ?? 0} className="text-lg font-semibold text-rose-600" /></div>
        <div className="card px-4 py-3"><p className="text-xs text-slate-500">Net</p><Money value={s?.net ?? 0} sign className={`text-lg font-semibold ${(s?.net ?? 0) >= 0 ? "text-emerald-600" : "text-rose-600"}`} /></div>
        <div className="card px-4 py-3"><p className="text-xs text-slate-500">Transfers</p><Money value={s?.transfer ?? 0} className="text-lg font-semibold text-sky-600" /></div>
      </div>

      <Card>
        <div className="grid gap-2 border-b border-slate-100 p-4 sm:grid-cols-2 lg:grid-cols-6">
          <form className="relative sm:col-span-2" onSubmit={(e) => { e.preventDefault(); set({ search: searchDraft }); }}>
            <Search className="pointer-events-none absolute top-2.5 left-3 size-4 text-slate-400" />
            <Input className="pl-9" placeholder="Search notes, category, account, #tag, amount" value={searchDraft} onChange={(e) => setSearchDraft(e.target.value)} onBlur={() => searchDraft !== filters.search && set({ search: searchDraft })} />
          </form>
          <Select value={filters.kind} onChange={(e) => set({ kind: e.target.value })}>
            <option value="">All types</option>
            {STANDARD.map((k) => <option key={k} value={k}>{KIND_LABEL[k]}</option>)}
          </Select>
          <Select value={filters.accountId} onChange={(e) => set({ accountId: e.target.value })}>
            <option value="">All accounts</option>
            {accounts.data?.items.map((a) => <option key={a.id} value={a.id}>{a.name}{a.archivedAt ? " (archived)" : ""}</option>)}
          </Select>
          <Select value={filters.categoryId} onChange={(e) => set({ categoryId: e.target.value })}>
            <option value="">All categories</option>
            {categories.data?.slice().sort((a, b) => a.path.localeCompare(b.path)).map((c) => <option key={c.id} value={c.id}>{c.path}</option>)}
          </Select>
          <Select value={filters.tagId} onChange={(e) => set({ tagId: e.target.value })}>
            <option value="">All tags</option>
            {tags.data?.map((t) => <option key={t.id} value={t.id}>#{t.name}</option>)}
          </Select>
          <Input type="date" value={filters.from} onChange={(e) => set({ from: e.target.value })} aria-label="From date" />
          <Input type="date" value={filters.to} onChange={(e) => set({ to: e.target.value })} aria-label="To date" />
          <Select value={filters.sort || "date_desc"} onChange={(e) => set({ sort: e.target.value })}>
            <option value="date_desc">Newest first</option>
            <option value="date_asc">Oldest first</option>
            <option value="amount_desc">Largest amount</option>
            <option value="amount_asc">Smallest amount</option>
          </Select>
          <Select value={perPage} onChange={(e) => set({ perPage: e.target.value })}>
            {[10, 25, 50, 100].map((n) => <option key={n} value={n}>{n} per page</option>)}
          </Select>
          {hasFilters && (
            <Button variant="ghost" icon={<X className="size-4" />} onClick={() => { setSearchDraft(""); setParams({}, { replace: true }); }}>
              Clear filters
            </Button>
          )}
        </div>

        {list.isPending ? (
          <Loading />
        ) : !list.data?.items.length ? (
          <EmptyState icon={<Receipt className="size-6" />} title={hasFilters ? "No matching transactions" : "No transactions yet"} action={!hasFilters && <Button onClick={() => setCreating(true)}>Record your first transaction</Button>}>
            {hasFilters ? "Try different filters." : "Track what comes in and what goes out."}
          </EmptyState>
        ) : (
          <>
            <TransactionTable items={list.data.items} onEdit={setEditing} onDelete={onDelete} />
            <Pagination meta={list.data.meta} onPage={(p) => set({ page: p })} />
          </>
        )}
      </Card>

      <TransactionForm mode="standard" open={creating || !!editing} transaction={editing} onClose={() => { setCreating(false); setEditing(null); }} />
    </>
  );
}
