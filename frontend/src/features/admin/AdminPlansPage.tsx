import { useEffect, useState } from "react";
import { useForm } from "react-hook-form";
import { useQuery, useQueryClient } from "@tanstack/react-query";
import { Pencil, Plus, Trash2 } from "lucide-react";
import { toast } from "sonner";
import { api, errorMessage } from "@/lib/api";
import { applyServerErrors, useAction } from "@/lib/hooks";
import { money } from "@/lib/format";
import type { Plan } from "@/lib/types";
import { Badge, Button, Card, Loading, PageHeader } from "@/components/ui/ui";
import { Checkbox, Field, Input, Select, Textarea } from "@/components/ui/form";
import { Modal, confirm } from "@/components/ui/Modal";

const LIMITS = [
  ["maxAccounts", "Accounts"], ["maxTransactionsPerMonth", "Transactions / month"], ["maxContacts", "Contacts"], ["maxCategories", "Categories"],
  ["maxBudgets", "Budgets"], ["maxGoals", "Goals"], ["maxRecurringRules", "Recurring rules"],
] as const;
type LimitKey = (typeof LIMITS)[number][0];
type Values = Omit<Plan, "id" | "features" | "currentSubscribers" | LimitKey | "price"> & { price: string; features: string } & Record<LimitKey, string>;

function PlanForm({ open, onClose, plan }: { open: boolean; onClose: () => void; plan: Plan | null }) {
  const qc = useQueryClient();
  const form = useForm<Values>();
  useEffect(() => {
    if (!open) return;
    form.reset({
      name: plan?.name ?? "", slug: plan?.slug ?? "", price: String(plan?.price ?? 0), currency: plan?.currency ?? "USD", interval: plan?.interval ?? "MONTH",
      description: plan?.description ?? "", hasExportImport: plan?.hasExportImport ?? true, hasAttachments: plan?.hasAttachments ?? false,
      hasAdvancedAnalytics: plan?.hasAdvancedAnalytics ?? false, badgeColor: plan?.badgeColor ?? "indigo", isActive: plan?.isActive ?? true,
      isPopular: plan?.isPopular ?? false, isDefault: plan?.isDefault ?? false, sortOrder: plan?.sortOrder ?? 0,
      features: (plan?.features ?? []).join("\n"),
      ...Object.fromEntries(LIMITS.map(([k]) => [k, plan?.[k] == null ? "" : String(plan[k])])),
    } as Values);
  }, [open, plan, form]);

  const submit = form.handleSubmit(async (v) => {
    const body = {
      ...v,
      slug: v.slug.trim() || undefined,
      sortOrder: Number(v.sortOrder),
      features: v.features.split("\n").map((s) => s.trim()).filter(Boolean),
      ...Object.fromEntries(LIMITS.map(([k]) => [k, v[k] === "" ? null : Number(v[k])])),
    };
    try {
      if (plan) await api.put(`/admin/plans/${plan.id}`, body);
      else await api.post("/admin/plans", body);
      qc.invalidateQueries({ queryKey: ["admin", "plans"] });
      toast.success("Plan saved");
      onClose();
    } catch (err) {
      if (!applyServerErrors(err, form.setError)) toast.error(errorMessage(err));
    }
  });
  const e = form.formState.errors;
  return (
    <Modal open={open} onClose={onClose} size="xl" title={plan ? `Edit ${plan.name}` : "New plan"} footer={<><Button variant="secondary" onClick={onClose}>Cancel</Button><Button onClick={submit} loading={form.formState.isSubmitting}>Save plan</Button></>}>
      <form onSubmit={submit} className="grid gap-4 sm:grid-cols-4">
        <Field label="Name" error={e.name?.message} className="sm:col-span-2"><Input {...form.register("name", { required: "Required" })} /></Field>
        <Field label="Slug" error={e.slug?.message} hint="Leave empty to generate"><Input {...form.register("slug")} /></Field>
        <Field label="Sort order"><Input type="number" {...form.register("sortOrder")} /></Field>
        <Field label="Price" error={e.price?.message}><Input inputMode="decimal" {...form.register("price")} /></Field>
        <Field label="Currency"><Input maxLength={3} {...form.register("currency")} /></Field>
        <Field label="Billing"><Select {...form.register("interval")}><option value="MONTH">Monthly</option><option value="YEAR">Yearly</option></Select></Field>
        <Field label="Badge colour"><Input {...form.register("badgeColor")} /></Field>
        <Field label="Description" className="sm:col-span-4"><Textarea rows={2} {...form.register("description")} /></Field>
        <p className="text-sm font-medium text-slate-700 sm:col-span-4">Limits <span className="font-normal text-slate-500">(empty = unlimited)</span></p>
        {LIMITS.map(([k, label]) => (
          <Field key={k} label={label} error={e[k]?.message}><Input type="number" min={0} placeholder="∞" {...form.register(k)} /></Field>
        ))}
        <div className="grid gap-3 sm:col-span-4 sm:grid-cols-3">
          <Checkbox label="Import & export" {...form.register("hasExportImport")} />
          <Checkbox label="Attachments" {...form.register("hasAttachments")} />
          <Checkbox label="Advanced analytics" {...form.register("hasAdvancedAnalytics")} />
          <Checkbox label="Active (visible)" {...form.register("isActive")} />
          <Checkbox label="Highlight as popular" {...form.register("isPopular")} />
          <Checkbox label="Default plan" description="New users & expired subscriptions land here" {...form.register("isDefault")} />
        </div>
        <Field label="Feature bullets (one per line)" className="sm:col-span-4"><Textarea rows={5} {...form.register("features")} /></Field>
      </form>
    </Modal>
  );
}

export default function AdminPlansPage() {
  const plans = useQuery({ queryKey: ["admin", "plans"], queryFn: () => api.get<Plan[]>("/admin/plans") });
  const [form, setForm] = useState<{ open: boolean; plan: Plan | null }>({ open: false, plan: null });
  const remove = useAction((id: number) => api.del<{ deleted: boolean }>(`/admin/plans/${id}`), {
    invalidate: [["admin", "plans"]],
    success: (r) => (r.deleted ? "Plan deleted" : "Plan has history, so it was deactivated instead"),
  });

  return (
    <>
      <PageHeader title="Plans" actions={<Button icon={<Plus className="size-4" />} onClick={() => setForm({ open: true, plan: null })}>New plan</Button>} />
      <Card>
        {plans.isPending ? <Loading /> : (
          <div className="overflow-x-auto">
            <table className="w-full text-sm">
              <thead><tr className="border-b border-slate-100 text-left text-xs text-slate-500 uppercase"><th className="px-4 py-3">Plan</th><th className="px-4 py-3">Price</th><th className="px-4 py-3">Limits</th><th className="px-4 py-3">Subscribers</th><th className="px-4 py-3" /></tr></thead>
              <tbody className="divide-y divide-slate-100">
                {plans.data?.map((p) => (
                  <tr key={p.id} className={p.isActive ? "" : "opacity-60"}>
                    <td className="px-4 py-3"><p className="font-medium">{p.name} {p.isDefault && <Badge>default</Badge>} {!p.isActive && <Badge>inactive</Badge>}</p><p className="text-xs text-slate-500">{p.slug}</p></td>
                    <td className="px-4 py-3">{p.price > 0 ? `${money(p.price, p.currency)}/${p.interval === "YEAR" ? "yr" : "mo"}` : "Free"}</td>
                    <td className="px-4 py-3 text-xs text-slate-600">{LIMITS.map(([k, l]) => `${l}: ${p[k] ?? "∞"}`).join(" · ")}</td>
                    <td className="tabular px-4 py-3">{p.currentSubscribers ?? 0}</td>
                    <td className="px-4 py-3">
                      <div className="flex justify-end gap-1">
                        <button className="rounded p-1.5 text-slate-500 hover:bg-slate-100" onClick={() => setForm({ open: true, plan: p })} aria-label="Edit"><Pencil className="size-4" /></button>
                        <button className="rounded p-1.5 text-slate-500 hover:bg-rose-50 hover:text-rose-600" aria-label="Delete" onClick={async () => { if (await confirm({ title: `Remove ${p.name}?`, message: "Plans with any subscription history are deactivated instead of deleted.", danger: true, confirmLabel: "Remove" })) remove.mutate(p.id); }}><Trash2 className="size-4" /></button>
                      </div>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </Card>
      <PlanForm {...form} onClose={() => setForm({ open: false, plan: null })} />
    </>
  );
}
