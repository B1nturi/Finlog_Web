import { useEffect, useState } from "react";
import { Controller, useForm } from "react-hook-form";
import { useQuery, useQueryClient } from "@tanstack/react-query";
import { Pencil, PiggyBank, Plus, Target, Trash2, Trophy } from "lucide-react";
import { toast } from "sonner";
import { api, errorMessage } from "@/lib/api";
import { applyServerErrors, keys, useAccounts, useAction } from "@/lib/hooks";
import { dateOnly, prettyDate } from "@/lib/format";
import type { Goal } from "@/lib/types";
import { Badge, Button, Card, EmptyState, Loading, Money, PageHeader, ProgressBar } from "@/components/ui/ui";
import { ColorPicker, Field, Input, Select } from "@/components/ui/form";
import { Modal, confirm } from "@/components/ui/Modal";

interface Values {
  name: string;
  targetAmount: string;
  accountId: string;
  savedAmount: string;
  targetDate: string;
  color: string | null;
}

function GoalForm({ open, onClose, goal }: { open: boolean; onClose: () => void; goal: Goal | null }) {
  const qc = useQueryClient();
  const accounts = useAccounts();
  const form = useForm<Values>();
  useEffect(() => {
    if (open)
      form.reset({
        name: goal?.name ?? "",
        targetAmount: goal ? String(goal.targetAmount) : "",
        accountId: goal?.accountId ? String(goal.accountId) : "",
        savedAmount: goal ? String(goal.savedAmount) : "0",
        targetDate: dateOnly(goal?.targetDate),
        color: goal?.color ?? null,
      });
  }, [open, goal, form]);
  const linked = !!form.watch("accountId");
  const submit = form.handleSubmit(async (v) => {
    const body = { ...v, accountId: v.accountId ? Number(v.accountId) : null, targetDate: v.targetDate || null, savedAmount: v.accountId ? undefined : v.savedAmount || "0" };
    try {
      if (goal) await api.put(`/goals/${goal.id}`, body);
      else await api.post("/goals", body);
      qc.invalidateQueries({ queryKey: keys.goals });
      qc.invalidateQueries({ queryKey: keys.dashboard });
      toast.success("Goal saved");
      onClose();
    } catch (err) {
      if (!applyServerErrors(err, form.setError)) toast.error(errorMessage(err));
    }
  });
  const e = form.formState.errors;
  return (
    <Modal open={open} onClose={onClose} title={goal ? "Edit goal" : "New savings goal"} footer={<><Button variant="secondary" onClick={onClose}>Cancel</Button><Button onClick={submit} loading={form.formState.isSubmitting}>Save</Button></>}>
      <form onSubmit={submit} className="space-y-4">
        <Field label="Goal" error={e.name?.message}><Input autoFocus placeholder="Emergency fund, new laptop, Hajj…" {...form.register("name", { required: "Name the goal" })} invalid={!!e.name} /></Field>
        <div className="grid grid-cols-2 gap-4">
          <Field label="Target amount" error={e.targetAmount?.message}><Input inputMode="decimal" {...form.register("targetAmount", { required: "Enter a target" })} invalid={!!e.targetAmount} /></Field>
          <Field label="Target date (optional)" error={e.targetDate?.message}><Input type="date" {...form.register("targetDate")} /></Field>
        </div>
        <Field label="Track progress with" error={e.accountId?.message} hint={linked ? "Progress follows that account's balance automatically" : "You'll add contributions manually"}>
          <Select {...form.register("accountId")}>
            <option value="">Manual contributions</option>
            {accounts.data?.items.map((a) => <option key={a.id} value={a.id}>Balance of “{a.name}”</option>)}
          </Select>
        </Field>
        {!linked && !goal && <Field label="Already saved" error={e.savedAmount?.message}><Input inputMode="decimal" {...form.register("savedAmount")} /></Field>}
        <Field label="Colour"><Controller control={form.control} name="color" render={({ field }) => <ColorPicker value={field.value} onChange={field.onChange} />} /></Field>
      </form>
    </Modal>
  );
}

export default function GoalsPage() {
  const [form, setForm] = useState<{ open: boolean; goal: Goal | null }>({ open: false, goal: null });
  const [contrib, setContrib] = useState<{ goal: Goal; amount: string; withdraw: boolean } | null>(null);
  const goals = useQuery({ queryKey: keys.goals, queryFn: () => api.get<Goal[]>("/goals") });
  const remove = useAction((id: number) => api.del(`/goals/${id}`), { invalidate: [keys.goals, keys.dashboard], success: "Goal deleted" });
  const contribute = useAction(
    (c: { id: number; amount: string }) => api.post(`/goals/${c.id}/contribute`, { amount: c.amount }),
    { invalidate: [keys.goals, keys.dashboard, keys.notifications], success: "Saved!", onSuccess: () => setContrib(null) },
  );

  return (
    <>
      <PageHeader title="Savings goals" subtitle="Put a number and a date on what you're saving for" actions={<Button icon={<Plus className="size-4" />} onClick={() => setForm({ open: true, goal: null })}>New goal</Button>} />
      {goals.isPending ? (
        <Loading />
      ) : !goals.data?.length ? (
        <Card><EmptyState icon={<Target className="size-6" />} title="No goals yet" action={<Button onClick={() => setForm({ open: true, goal: null })}>Set your first goal</Button>} /></Card>
      ) : (
        <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
          {goals.data.map((g) => (
            <Card key={g.id}>
              <div className="p-5">
                <div className="mb-3 flex items-start justify-between gap-2">
                  <div className="flex items-center gap-3">
                    <span className="grid size-10 place-items-center rounded-full" style={{ backgroundColor: `${g.color ?? "#4f46e5"}1a`, color: g.color ?? "#4f46e5" }}>
                      {g.achievedAt ? <Trophy className="size-5" /> : <PiggyBank className="size-5" />}
                    </span>
                    <div>
                      <p className="font-semibold">{g.name}</p>
                      <p className="text-xs text-slate-500">{g.account ? `Tracks ${g.account.name}` : "Manual"}{g.targetDate && ` · by ${prettyDate(g.targetDate)}`}</p>
                    </div>
                  </div>
                  {g.achievedAt ? <Badge className="bg-emerald-50 text-emerald-700 ring-emerald-600/20">Reached</Badge> : g.isOverdue ? <Badge className="bg-rose-50 text-rose-700 ring-rose-600/20">Past date</Badge> : null}
                </div>
                <ProgressBar value={g.percentage} tone={g.achievedAt ? "ok" : "brand"} />
                <div className="mt-2 flex justify-between text-sm">
                  <span><Money value={g.current} className="font-semibold" /> <span className="text-slate-500">of <Money value={g.targetAmount} /></span></span>
                  <span className="text-slate-500">{g.percentage}%</span>
                </div>
                {g.monthlyNeeded != null && !g.achievedAt && <p className="mt-1 text-xs text-slate-500">Save <Money value={g.monthlyNeeded} className="font-medium text-slate-700" /> / month to make it</p>}
                <div className="mt-3 flex items-center justify-between border-t border-slate-100 pt-3">
                  {!g.accountId ? (
                    <div className="flex gap-2">
                      <Button size="sm" onClick={() => setContrib({ goal: g, amount: "", withdraw: false })}>Add money</Button>
                      <Button size="sm" variant="ghost" onClick={() => setContrib({ goal: g, amount: "", withdraw: true })}>Withdraw</Button>
                    </div>
                  ) : <span />}
                  <div className="flex gap-1">
                    <button className="rounded p-1.5 text-slate-500 hover:bg-slate-100" onClick={() => setForm({ open: true, goal: g })} aria-label="Edit"><Pencil className="size-4" /></button>
                    <button className="rounded p-1.5 text-slate-500 hover:bg-rose-50 hover:text-rose-600" aria-label="Delete" onClick={async () => { if (await confirm({ title: `Delete "${g.name}"?`, danger: true, confirmLabel: "Delete" })) remove.mutate(g.id); }}><Trash2 className="size-4" /></button>
                  </div>
                </div>
              </div>
            </Card>
          ))}
        </div>
      )}
      <GoalForm {...form} onClose={() => setForm({ open: false, goal: null })} />
      <Modal
        open={!!contrib}
        onClose={() => setContrib(null)}
        title={contrib?.withdraw ? `Withdraw from ${contrib.goal.name}` : `Add to ${contrib?.goal.name}`}
        size="sm"
        footer={
          <>
            <Button variant="secondary" onClick={() => setContrib(null)}>Cancel</Button>
            <Button
              loading={contribute.isPending}
              disabled={!contrib?.amount.trim()}
              onClick={() => {
                if (!contrib) return;
                const clean = contrib.amount.trim().replace(/^[+-]+/, "");
                contribute.mutate({ id: contrib.goal.id, amount: contrib.withdraw ? `-${clean}` : clean });
              }}
            >
              Save
            </Button>
          </>
        }
      >
        <Field label="Amount"><Input autoFocus inputMode="decimal" value={contrib?.amount ?? ""} onChange={(e) => contrib && setContrib({ ...contrib, amount: e.target.value })} /></Field>
      </Modal>
    </>
  );
}
