import { useEffect, useState } from "react";
import { useForm } from "react-hook-form";
import { useQuery, useQueryClient } from "@tanstack/react-query";
import { ChartPie, Pencil, Plus, Trash2 } from "lucide-react";
import { toast } from "sonner";
import { api, errorMessage } from "@/lib/api";
import { applyServerErrors, keys, useAction, useCategories } from "@/lib/hooks";
import { currentMonth } from "@/lib/format";
import type { Budget } from "@/lib/types";
import { Badge, Button, Card, EmptyState, Loading, Money, PageHeader, ProgressBar } from "@/components/ui/ui";
import { Checkbox, Field, Input, Select } from "@/components/ui/form";
import { Modal, confirm } from "@/components/ui/Modal";

interface Values {
  categoryId: string;
  amount: string;
  alertThreshold: number;
  rollover: boolean;
  isActive: boolean;
}

function BudgetForm({ open, onClose, budget }: { open: boolean; onClose: () => void; budget: Budget | null }) {
  const qc = useQueryClient();
  const categories = useCategories();
  const form = useForm<Values>();
  useEffect(() => {
    if (open)
      form.reset({
        categoryId: budget ? String(budget.categoryId) : "",
        amount: budget ? String(budget.amount) : "",
        alertThreshold: budget?.alertThreshold ?? 80,
        rollover: budget?.rollover ?? false,
        isActive: budget?.isActive ?? true,
      });
  }, [open, budget, form]);
  const submit = form.handleSubmit(async (v) => {
    const body = { ...v, categoryId: Number(v.categoryId), alertThreshold: Number(v.alertThreshold) };
    try {
      if (budget) await api.put(`/budgets/${budget.id}`, body);
      else await api.post("/budgets", body);
      qc.invalidateQueries({ queryKey: keys.budgets });
      qc.invalidateQueries({ queryKey: keys.dashboard });
      toast.success("Budget saved");
      onClose();
    } catch (err) {
      if (!applyServerErrors(err, form.setError)) toast.error(errorMessage(err));
    }
  });
  const e = form.formState.errors;
  const options = (categories.data ?? []).filter((c) => c.kind === "EXPENSE").sort((a, b) => a.path.localeCompare(b.path));
  return (
    <Modal open={open} onClose={onClose} title={budget ? "Edit budget" : "New monthly budget"} footer={<><Button variant="secondary" onClick={onClose}>Cancel</Button><Button onClick={submit} loading={form.formState.isSubmitting}>Save</Button></>}>
      <form onSubmit={submit} className="space-y-4">
        <Field label="Expense category" error={e.categoryId?.message} hint="A group's budget includes all its subcategories">
          <Select {...form.register("categoryId", { required: "Choose a category" })} invalid={!!e.categoryId}>
            <option value="">Select…</option>
            {options.map((c) => <option key={c.id} value={c.id}>{c.path}{c.isGroup ? " (group)" : ""}</option>)}
          </Select>
        </Field>
        <div className="grid grid-cols-2 gap-4">
          <Field label="Monthly limit" error={e.amount?.message}><Input inputMode="decimal" {...form.register("amount", { required: "Enter a limit" })} invalid={!!e.amount} /></Field>
          <Field label="Warn me at (%)" error={e.alertThreshold?.message}><Input type="number" min={1} max={100} {...form.register("alertThreshold")} /></Field>
        </div>
        <Checkbox label="Roll over unspent money" description="Last month's leftover is added to this month's limit" {...form.register("rollover")} />
        <Checkbox label="Active" {...form.register("isActive")} />
      </form>
    </Modal>
  );
}

export default function BudgetsPage() {
  const [month, setMonth] = useState(currentMonth());
  const [form, setForm] = useState<{ open: boolean; budget: Budget | null }>({ open: false, budget: null });
  const budgets = useQuery({
    queryKey: [...keys.budgets, month],
    queryFn: () => api.get<{ month: string; items: Budget[]; totals: { limit: number; spent: number } }>("/budgets", { month }),
  });
  const remove = useAction((id: number) => api.del(`/budgets/${id}`), { invalidate: [keys.budgets, keys.dashboard], success: "Budget deleted" });
  const t = budgets.data?.totals;

  return (
    <>
      <PageHeader
        title="Budgets"
        subtitle={t && t.limit > 0 ? <>Spent <Money value={t.spent} className="font-semibold text-slate-800" /> of <Money value={t.limit} /> this month</> : "Set monthly spending limits per category"}
        actions={
          <>
            <Input type="month" value={month} onChange={(e) => setMonth(e.target.value || currentMonth())} className="w-40" aria-label="Month" />
            <Button icon={<Plus className="size-4" />} onClick={() => setForm({ open: true, budget: null })}>New budget</Button>
          </>
        }
      />
      {budgets.isPending ? (
        <Loading />
      ) : !budgets.data?.items.length ? (
        <Card><EmptyState icon={<ChartPie className="size-6" />} title="No budgets yet" action={<Button onClick={() => setForm({ open: true, budget: null })}>Create a budget</Button>}>You'll get a notification when you approach or exceed a limit.</EmptyState></Card>
      ) : (
        <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
          {budgets.data.items.map((b) => (
            <Card key={b.id} className={b.isActive ? "" : "opacity-60"}>
              <div className="p-5">
                <div className="mb-3 flex items-start justify-between gap-2">
                  <div>
                    <p className="font-semibold">{b.categoryPath}</p>
                    <p className="text-xs text-slate-500">
                      Limit <Money value={b.limit} />{b.carryOver > 0 && <> (incl. <Money value={b.carryOver} /> rolled over)</>}
                    </p>
                  </div>
                  {b.status === "exceeded" ? <Badge className="bg-rose-50 text-rose-700 ring-rose-600/20">Over</Badge> : b.status === "warning" ? <Badge className="bg-amber-50 text-amber-700 ring-amber-600/20">{b.percentage}%</Badge> : !b.isActive ? <Badge>Paused</Badge> : null}
                </div>
                <ProgressBar value={b.percentage} tone={b.status} />
                <div className="mt-2 flex justify-between text-sm">
                  <span>Spent <Money value={b.spent} className="font-medium" /></span>
                  <span className={b.remaining < 0 ? "font-medium text-rose-600" : "text-slate-600"}>{b.remaining < 0 ? "Over by " : "Left "}<Money value={Math.abs(b.remaining)} /></span>
                </div>
                <div className="mt-3 flex justify-end gap-1 border-t border-slate-100 pt-3">
                  <button className="rounded p-1.5 text-slate-500 hover:bg-slate-100" onClick={() => setForm({ open: true, budget: b })} aria-label="Edit"><Pencil className="size-4" /></button>
                  <button className="rounded p-1.5 text-slate-500 hover:bg-rose-50 hover:text-rose-600" aria-label="Delete" onClick={async () => { if (await confirm({ title: "Delete this budget?", danger: true, confirmLabel: "Delete" })) remove.mutate(b.id); }}><Trash2 className="size-4" /></button>
                </div>
              </div>
            </Card>
          ))}
        </div>
      )}
      <BudgetForm {...form} onClose={() => setForm({ open: false, budget: null })} />
    </>
  );
}
