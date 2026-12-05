import { useEffect, useState } from "react";
import { useForm } from "react-hook-form";
import { useQuery, useQueryClient } from "@tanstack/react-query";
import { Landmark, Pencil, Plus, Trash2 } from "lucide-react";
import { toast } from "sonner";
import { api, errorMessage } from "@/lib/api";
import { applyServerErrors, keys, LEDGER_KEYS, useAccounts, useAction } from "@/lib/hooks";
import { dateOnly, prettyDate, today } from "@/lib/format";
import type { DepositScheme, DepositSchemeType } from "@/lib/types";
import { Badge, Button, Card, EmptyState, Loading, Money, PageHeader, Stat } from "@/components/ui/ui";
import { Checkbox, Field, Input, Select, Textarea } from "@/components/ui/form";
import { Modal, confirm } from "@/components/ui/Modal";

const TYPE_LABEL: Record<DepositSchemeType, string> = {
  DPS: "DPS",
  FDR: "FDR",
  SANCHAYPATRA: "Sanchaypatra",
  SOMITI: "Somiti",
  OTHER: "Other",
};

interface FormValues {
  name: string;
  type: DepositSchemeType;
  institution: string;
  principal: string;
  monthlyInstallment: string;
  profitRate: string;
  startDate: string;
  maturityDate: string;
  maturityAmount: string;
  accountId: string;
  autoDeduct: boolean;
  notes: string;
  isActive: boolean;
}

function DepositModal({ deposit, open, onClose }: { deposit: DepositScheme | null; open: boolean; onClose: () => void }) {
  const qc = useQueryClient();
  const accounts = useAccounts();
  const form = useForm<FormValues>();

  useEffect(() => {
    if (open) {
      form.reset({
        name: deposit?.name ?? "",
        type: deposit?.type ?? "DPS",
        institution: deposit?.institution ?? "",
        principal: deposit ? String(deposit.principal) : "0",
        monthlyInstallment: deposit?.monthlyInstallment != null ? String(deposit.monthlyInstallment) : "",
        profitRate: deposit?.profitRate != null ? String(deposit.profitRate) : "",
        startDate: deposit ? dateOnly(deposit.startDate) : today(),
        maturityDate: deposit?.maturityDate ? dateOnly(deposit.maturityDate) : "",
        maturityAmount: deposit?.maturityAmount != null ? String(deposit.maturityAmount) : "",
        accountId: deposit?.accountId ? String(deposit.accountId) : "",
        autoDeduct: deposit?.autoDeduct ?? false,
        notes: deposit?.notes ?? "",
        isActive: deposit?.isActive ?? true,
      });
    }
  }, [open, deposit, form]);

  const submit = form.handleSubmit(async (v) => {
    const payload = {
      name: v.name,
      type: v.type,
      institution: v.institution || null,
      principal: v.principal || "0",
      monthlyInstallment: v.monthlyInstallment || null,
      profitRate: v.profitRate || null,
      startDate: v.startDate,
      maturityDate: v.maturityDate || null,
      maturityAmount: v.maturityAmount || null,
      accountId: v.accountId ? Number(v.accountId) : null,
      autoDeduct: v.autoDeduct,
      notes: v.notes || null,
      isActive: v.isActive,
    };
    try {
      if (deposit) await api.put(`/deposits/${deposit.id}`, payload);
      else await api.post("/deposits", payload);
      qc.invalidateQueries({ queryKey: keys.deposits });
      qc.invalidateQueries({ queryKey: keys.recurring });
      toast.success(deposit ? "Deposit updated" : "Deposit added");
      onClose();
    } catch (err) {
      if (!applyServerErrors(err, form.setError)) toast.error(errorMessage(err));
    }
  });

  const e = form.formState.errors;
  return (
    <Modal
      open={open}
      onClose={onClose}
      size="lg"
      title={deposit ? "Edit deposit scheme" : "New DPS / FDR / Sanchaypatra"}
      footer={
        <>
          <Button variant="secondary" onClick={onClose}>Cancel</Button>
          <Button onClick={submit} loading={form.formState.isSubmitting}>Save</Button>
        </>
      }
    >
      <form onSubmit={submit} className="grid gap-4 sm:grid-cols-2">
        <Field label="Name" error={e.name?.message}>
          <Input autoFocus placeholder="e.g. DBBL 5-Year DPS, Family Sanchaypatra" {...form.register("name", { required: "Required" })} />
        </Field>
        <Field label="Scheme type">
          <Select {...form.register("type")}>
            {Object.entries(TYPE_LABEL).map(([k, l]) => <option key={k} value={k}>{l}</option>)}
          </Select>
        </Field>
        <Field label="Bank / Institution" error={e.institution?.message}>
          <Input placeholder="e.g. DBBL, City Bank, Post Office" {...form.register("institution")} />
        </Field>
        <Field label="Linked account (optional)">
          <Select {...form.register("accountId")}>
            <option value="">None</option>
            {(accounts.data?.items ?? []).map((a) => <option key={a.id} value={a.id}>{a.name}</option>)}
          </Select>
        </Field>
        <Field label="Deposited / Principal" error={e.principal?.message}>
          <Input inputMode="decimal" placeholder="0" {...form.register("principal")} />
        </Field>
        <Field label="Monthly installment (DPS / Somiti)" error={e.monthlyInstallment?.message}>
          <Input inputMode="decimal" placeholder="Optional" {...form.register("monthlyInstallment")} />
        </Field>
        <Field label="Profit rate (% per year)" error={e.profitRate?.message}>
          <Input inputMode="decimal" placeholder="e.g. 9.5" {...form.register("profitRate")} />
        </Field>
        <Field label="Expected maturity value" error={e.maturityAmount?.message}>
          <Input inputMode="decimal" placeholder="Optional" {...form.register("maturityAmount")} />
        </Field>
        <Field label="Start date" error={e.startDate?.message}>
          <Input type="date" {...form.register("startDate", { required: "Required" })} />
        </Field>
        <Field label="Maturity date (optional)" error={e.maturityDate?.message}>
          <Input type="date" {...form.register("maturityDate")} />
        </Field>
        <Field label="Notes (optional)" className="sm:col-span-2">
          <Textarea rows={2} placeholder="Account / certificate number, nominee, renewal note…" {...form.register("notes")} />
        </Field>
        <div className="space-y-2 sm:col-span-2">
          <Checkbox
            label="Auto-deduct monthly from linked account"
            description="Creates a monthly recurring rule that deducts the installment from your linked account and updates principal automatically"
            {...form.register("autoDeduct")}
          />
          <Checkbox label="Active scheme" {...form.register("isActive")} />
        </div>
      </form>
    </Modal>
  );
}

export default function DepositsPage() {
  const [editing, setEditing] = useState<DepositScheme | null>(null);
  const [open, setOpen] = useState(false);

  const deposits = useQuery({
    queryKey: keys.deposits,
    queryFn: () =>
      api.get<{
        items: DepositScheme[];
        totals: { principal: number; monthlyInstallment: number; maturityAmount: number };
      }>("/deposits"),
  });

  const contribute = useAction(
    ({ id, amount, deductFromAccount }: { id: number; amount: number; deductFromAccount: boolean }) =>
      api.post(`/deposits/${id}/contribute`, { amount, deductFromAccount }),
    { invalidate: [keys.deposits, ...LEDGER_KEYS], success: "Installment recorded" },
  );
  const remove = useAction((id: number) => api.del(`/deposits/${id}`), {
    invalidate: [keys.deposits],
    success: "Deposit scheme deleted",
  });

  return (
    <>
      <PageHeader
        title="DPS, FDR & Sanchaypatra"
        subtitle="Track fixed deposits, monthly DPS installments, Sanchaypatra, and Somiti"
        actions={
          <Button icon={<Plus className="size-4" />} onClick={() => { setEditing(null); setOpen(true); }}>
            New scheme
          </Button>
        }
      />

      {deposits.data && (
        <div className="mb-6 grid gap-4 sm:grid-cols-3">
          <Stat label="Total deposited" value={<Money value={deposits.data.totals.principal} />} />
          <Stat label="Monthly installments" value={<Money value={deposits.data.totals.monthlyInstallment} />} />
          <Stat label="Expected maturity value" value={<Money value={deposits.data.totals.maturityAmount} />} tone="pos" />
        </div>
      )}

      <Card>
        {deposits.isPending ? (
          <Loading />
        ) : !deposits.data?.items.length ? (
          <EmptyState
            icon={<Landmark className="size-6" />}
            title="No deposit schemes yet"
            action={<Button onClick={() => setOpen(true)}>Add DPS / FDR</Button>}
          >
            Keep track of your bank DPS, FDR, Sanchaypatra, or Somiti maturity dates and total deposited principal.
          </EmptyState>
        ) : (
          <ul className="divide-y divide-slate-100">
            {deposits.data.items.map((d) => (
              <li key={d.id} className="flex flex-wrap items-center gap-4 px-5 py-4">
                <div className="min-w-0 flex-1">
                  <div className="flex flex-wrap items-center gap-2">
                    <span className="font-semibold text-slate-900">{d.name}</span>
                    <Badge className="bg-indigo-50 text-indigo-700 ring-indigo-600/20">{TYPE_LABEL[d.type]}</Badge>
                    {d.autoDeduct && <Badge className="bg-sky-50 text-sky-700 ring-sky-600/20">Auto-recurring</Badge>}
                    {d.profitRate != null && <Badge>{d.profitRate}% p.a.</Badge>}
                    {d.isMatured && <Badge className="bg-emerald-50 text-emerald-700 ring-emerald-600/20">Matured</Badge>}
                    {!d.isActive && <Badge>Closed</Badge>}
                  </div>
                  <p className="mt-1 text-xs text-slate-500">
                    {[
                      d.institution,
                      d.monthlyInstallment ? `${d.monthlyInstallment.toLocaleString()}/mo` : null,
                      d.nextAutoDeductDate ? `Next auto-deduct ${prettyDate(d.nextAutoDeductDate)}` : null,
                      `Started ${prettyDate(d.startDate)}`,
                      d.maturityDate ? `Matures ${prettyDate(d.maturityDate)}` : null,
                    ]
                      .filter(Boolean)
                      .join(" · ")}
                  </p>
                </div>
                <div className="text-right">
                  <div className="font-semibold text-slate-900"><Money value={d.principal} /></div>
                  {d.maturityAmount != null && (
                    <div className="text-xs text-emerald-600">→ <Money value={d.maturityAmount} /></div>
                  )}
                </div>
                <div className="flex items-center gap-1">
                  {d.isActive && d.monthlyInstallment != null && d.monthlyInstallment > 0 && (
                    <Button
                      size="sm"
                      variant="secondary"
                      onClick={() =>
                        contribute.mutate({
                          id: d.id,
                          amount: d.monthlyInstallment!,
                          deductFromAccount: !!d.accountId,
                        })
                      }
                      loading={contribute.isPending}
                    >
                      {d.accountId ? "+ Pay & Deduct" : "+ Installment"}
                    </Button>
                  )}
                  <button
                    className="rounded p-1.5 text-slate-500 hover:bg-slate-100"
                    onClick={() => { setEditing(d); setOpen(true); }}
                    aria-label="Edit"
                  >
                    <Pencil className="size-4" />
                  </button>
                  <button
                    className="rounded p-1.5 text-slate-500 hover:bg-rose-50 hover:text-rose-600"
                    aria-label="Delete"
                    onClick={async () => {
                      if (await confirm({ title: `Delete "${d.name}"?`, message: "This removes the deposit scheme record.", danger: true, confirmLabel: "Delete" })) {
                        remove.mutate(d.id);
                      }
                    }}
                  >
                    <Trash2 className="size-4" />
                  </button>
                </div>
              </li>
            ))}
          </ul>
        )}
      </Card>

      <DepositModal open={open} deposit={editing} onClose={() => setOpen(false)} />
    </>
  );
}
