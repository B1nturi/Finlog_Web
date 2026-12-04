import { useEffect, useMemo, useState } from "react";
import { useForm } from "react-hook-form";
import { useQuery, useQueryClient } from "@tanstack/react-query";
import { CalendarClock, Pause, Pencil, Play, Plus, SkipForward, Trash2 } from "lucide-react";
import { toast } from "sonner";
import { api, errorMessage } from "@/lib/api";
import { applyServerErrors, keys, LEDGER_KEYS, useAccounts, useAction, useCategories } from "@/lib/hooks";
import { dateOnly, KIND_LABEL, KIND_STYLE, prettyDate, today } from "@/lib/format";
import type { Frequency, RecurringRule } from "@/lib/types";
import { Badge, Button, Card, EmptyState, Loading, Money, PageHeader } from "@/components/ui/ui";
import { Checkbox, Field, Input, Select, Textarea } from "@/components/ui/form";
import { Modal, confirm } from "@/components/ui/Modal";

const FREQ: Record<Frequency, [string, string]> = { DAILY: ["day", "days"], WEEKLY: ["week", "weeks"], MONTHLY: ["month", "months"], YEARLY: ["year", "years"] };
const every = (r: { frequency: Frequency; interval: number }) => (r.interval === 1 ? `Every ${FREQ[r.frequency][0]}` : `Every ${r.interval} ${FREQ[r.frequency][1]}`);

interface Values {
  name: string;
  kind: "INCOME" | "EXPENSE" | "TRANSFER";
  amount: string;
  accountId: string;
  toAccountId: string;
  categoryId: string;
  notes: string;
  frequency: Frequency;
  interval: number;
  startDate: string;
  endDate: string;
  isActive: boolean;
}

function RuleForm({ open, onClose, rule }: { open: boolean; onClose: () => void; rule: RecurringRule | null }) {
  const qc = useQueryClient();
  const accounts = useAccounts();
  const categories = useCategories();
  const form = useForm<Values>();
  useEffect(() => {
    if (open)
      form.reset({
        name: rule?.name ?? "",
        kind: rule?.kind ?? "EXPENSE",
        amount: rule ? String(rule.amount) : "",
        accountId: rule ? String(rule.accountId) : "",
        toAccountId: rule?.toAccountId ? String(rule.toAccountId) : "",
        categoryId: rule?.categoryId ? String(rule.categoryId) : "",
        notes: rule?.notes ?? "",
        frequency: rule?.frequency ?? "MONTHLY",
        interval: rule?.interval ?? 1,
        startDate: rule ? dateOnly(rule.startDate) : today(),
        endDate: dateOnly(rule?.endDate),
        isActive: rule?.isActive ?? true,
      });
  }, [open, rule, form]);
  const kind = form.watch("kind");
  const cats = useMemo(() => (categories.data ?? []).filter((c) => c.kind === kind && !c.isGroup).sort((a, b) => a.path.localeCompare(b.path)), [categories.data, kind]);

  const submit = form.handleSubmit(async (v) => {
    const body = {
      ...v,
      interval: Number(v.interval),
      accountId: Number(v.accountId) || undefined,
      toAccountId: v.kind === "TRANSFER" ? Number(v.toAccountId) || null : null,
      categoryId: v.kind !== "TRANSFER" ? Number(v.categoryId) || null : null,
      endDate: v.endDate || null,
    };
    try {
      if (rule) await api.put(`/recurring/${rule.id}`, body);
      else await api.post("/recurring", body);
      [...LEDGER_KEYS, keys.recurring].forEach((k) => qc.invalidateQueries({ queryKey: k }));
      toast.success(rule ? "Rule updated" : "Recurring transaction created");
      onClose();
    } catch (err) {
      if (!applyServerErrors(err, form.setError)) toast.error(errorMessage(err));
    }
  });
  const e = form.formState.errors;

  return (
    <Modal open={open} onClose={onClose} title={rule ? "Edit recurring transaction" : "New recurring transaction"} size="lg" footer={<><Button variant="secondary" onClick={onClose}>Cancel</Button><Button onClick={submit} loading={form.formState.isSubmitting}>Save</Button></>}>
      <form onSubmit={submit} className="grid gap-4 sm:grid-cols-2">
        <Field label="Name" error={e.name?.message} className="sm:col-span-2"><Input autoFocus placeholder="Rent, Salary, Netflix…" {...form.register("name", { required: "Name it" })} invalid={!!e.name} /></Field>
        <Field label="Type"><Select {...form.register("kind")}><option value="EXPENSE">Expense</option><option value="INCOME">Income</option><option value="TRANSFER">Transfer</option></Select></Field>
        <Field label="Amount" error={e.amount?.message}><Input inputMode="decimal" {...form.register("amount", { required: "Enter an amount" })} invalid={!!e.amount} /></Field>
        <Field label={kind === "TRANSFER" ? "From account" : "Account"} error={e.accountId?.message}>
          <Select {...form.register("accountId")} invalid={!!e.accountId}><option value="">Select…</option>{accounts.data?.items.map((a) => <option key={a.id} value={a.id}>{a.name}</option>)}</Select>
        </Field>
        {kind === "TRANSFER" ? (
          <Field label="To account" error={e.toAccountId?.message}><Select {...form.register("toAccountId")} invalid={!!e.toAccountId}><option value="">Select…</option>{accounts.data?.items.map((a) => <option key={a.id} value={a.id}>{a.name}</option>)}</Select></Field>
        ) : (
          <Field label="Category" error={e.categoryId?.message}><Select {...form.register("categoryId")}><option value="">Uncategorized</option>{cats.map((c) => <option key={c.id} value={c.id}>{c.path}</option>)}</Select></Field>
        )}
        <Field label="Repeats" error={e.frequency?.message}>
          <div className="flex gap-2">
            <Input type="number" min={1} max={365} className="w-20" {...form.register("interval")} aria-label="Interval" />
            <Select {...form.register("frequency")}><option value="DAILY">day(s)</option><option value="WEEKLY">week(s)</option><option value="MONTHLY">month(s)</option><option value="YEARLY">year(s)</option></Select>
          </div>
        </Field>
        <Field label="Starting" error={e.startDate?.message}><Input type="date" {...form.register("startDate", { required: true })} /></Field>
        <Field label="Ends (optional)" error={e.endDate?.message}><Input type="date" {...form.register("endDate")} /></Field>
        <Field label="Notes" className="sm:col-span-2"><Textarea {...form.register("notes")} /></Field>
        <Checkbox className="sm:col-span-2" label="Active" description="Transactions are posted automatically on each due date (also catches up after downtime)" {...form.register("isActive")} />
      </form>
    </Modal>
  );
}

export default function RecurringPage() {
  const [form, setForm] = useState<{ open: boolean; rule: RecurringRule | null }>({ open: false, rule: null });
  const rules = useQuery({ queryKey: keys.recurring, queryFn: () => api.get<RecurringRule[]>("/recurring") });
  const inv = [keys.recurring, keys.dashboard];
  const skip = useAction((id: number) => api.post(`/recurring/${id}/skip`), { invalidate: inv, success: "Next occurrence skipped" });
  const remove = useAction((id: number) => api.del(`/recurring/${id}`), { invalidate: inv, success: "Rule deleted — posted transactions are kept" });
  const toggle = useAction(
    (r: RecurringRule) =>
      api.put(`/recurring/${r.id}`, {
        name: r.name, kind: r.kind, amount: r.amount, accountId: r.accountId, toAccountId: r.toAccountId, categoryId: r.categoryId, notes: r.notes,
        frequency: r.frequency, interval: r.interval, startDate: dateOnly(r.startDate), endDate: dateOnly(r.endDate) || null, isActive: !r.isActive,
      }),
    { invalidate: [...LEDGER_KEYS, keys.recurring] },
  );

  return (
    <>
      <PageHeader title="Recurring" subtitle="Salary, rent, subscriptions — posted automatically" actions={<Button icon={<Plus className="size-4" />} onClick={() => setForm({ open: true, rule: null })}>New rule</Button>} />
      <Card>
        {rules.isPending ? (
          <Loading />
        ) : !rules.data?.length ? (
          <EmptyState icon={<CalendarClock className="size-6" />} title="No recurring transactions" action={<Button onClick={() => setForm({ open: true, rule: null })}>Create one</Button>} />
        ) : (
          <ul className="divide-y divide-slate-100">
            {rules.data.map((r) => (
              <li key={r.id} className={`flex flex-wrap items-center gap-4 px-5 py-3 ${r.isActive ? "" : "opacity-60"}`}>
                <div className="min-w-48 flex-1">
                  <p className="flex items-center gap-2 font-medium">
                    {r.name}
                    <Badge className={KIND_STYLE[r.kind].badge}>{KIND_LABEL[r.kind]}</Badge>
                    {!r.isActive && <Badge>Paused</Badge>}
                  </p>
                  <p className="text-xs text-slate-500">
                    {every(r)} · {r.account.name}{r.toAccount ? ` → ${r.toAccount.name}` : ""}{r.category ? ` · ${r.category.name}` : ""}
                    {r.endDate && ` · until ${prettyDate(r.endDate)}`}
                  </p>
                </div>
                <div className="text-right text-sm">
                  <Money value={r.amount} className={`font-semibold ${KIND_STYLE[r.kind].text}`} />
                  <p className="text-xs text-slate-500">{r.nextRunDate && r.isActive ? `Next ${prettyDate(r.nextRunDate)}` : "No upcoming"}</p>
                </div>
                <div className="flex gap-1">
                  <button className="rounded p-1.5 text-slate-500 hover:bg-slate-100" onClick={() => toggle.mutate(r)} aria-label={r.isActive ? "Pause" : "Resume"}>{r.isActive ? <Pause className="size-4" /> : <Play className="size-4" />}</button>
                  {r.isActive && r.nextRunDate && <button className="rounded p-1.5 text-slate-500 hover:bg-slate-100" onClick={() => skip.mutate(r.id)} aria-label="Skip next"><SkipForward className="size-4" /></button>}
                  <button className="rounded p-1.5 text-slate-500 hover:bg-slate-100" onClick={() => setForm({ open: true, rule: r })} aria-label="Edit"><Pencil className="size-4" /></button>
                  <button className="rounded p-1.5 text-slate-500 hover:bg-rose-50 hover:text-rose-600" aria-label="Delete" onClick={async () => { if (await confirm({ title: `Delete "${r.name}"?`, message: "Already-posted transactions are kept.", danger: true, confirmLabel: "Delete" })) remove.mutate(r.id); }}><Trash2 className="size-4" /></button>
                </div>
              </li>
            ))}
          </ul>
        )}
      </Card>
      <RuleForm {...form} onClose={() => setForm({ open: false, rule: null })} />
    </>
  );
}
