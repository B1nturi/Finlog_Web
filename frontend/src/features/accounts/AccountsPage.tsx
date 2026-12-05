import { useEffect, useState } from "react";
import { useSearchParams } from "react-router";
import { useForm, Controller } from "react-hook-form";
import { ArchiveRestore, Pencil, Plus, Trash2, Wallet } from "lucide-react";
import { toast } from "sonner";
import { api, errorMessage } from "@/lib/api";
import { applyServerErrors, keys, LEDGER_KEYS, useAccounts, useAction } from "@/lib/hooks";
import { ACCOUNT_TYPE_LABEL } from "@/lib/format";
import type { Account, AccountType } from "@/lib/types";
import { useAuth } from "@/auth/AuthProvider";
import { Badge, Button, Card, ColorDot, EmptyState, Loading, Money, PageHeader } from "@/components/ui/ui";
import { Checkbox, ColorPicker, Field, Input, Select } from "@/components/ui/form";
import { Modal, confirm } from "@/components/ui/Modal";
import { useQueryClient } from "@tanstack/react-query";

interface Values {
  name: string;
  type: AccountType;
  currency: string;
  openingBalance: string;
  color: string | null;
  excludeFromTotal: boolean;
  sortOrder: number;
}

function AccountForm({ account, open, onClose }: { account: Account | null; open: boolean; onClose: () => void }) {
  const qc = useQueryClient();
  const { user } = useAuth();
  const form = useForm<Values>();
  useEffect(() => {
    if (open)
      form.reset({
        name: account?.name ?? "",
        type: account?.type ?? "BANK",
        currency: account?.currency ?? user?.baseCurrency ?? "BDT",
        openingBalance: account ? String(account.openingBalance ?? 0) : "0",
        color: account?.color ?? null,
        excludeFromTotal: account?.excludeFromTotal ?? false,
        sortOrder: account?.sortOrder ?? 0,
      });
  }, [open, account, form, user]);

  const submit = form.handleSubmit(async (v) => {
    try {
      if (account) await api.put(`/accounts/${account.id}`, v);
      else await api.post("/accounts", v);
      LEDGER_KEYS.forEach((k) => qc.invalidateQueries({ queryKey: k }));
      toast.success(account ? "Account updated" : "Account created");
      onClose();
    } catch (err) {
      if (!applyServerErrors(err, form.setError)) toast.error(errorMessage(err));
    }
  });
  const e = form.formState.errors;

  return (
    <Modal open={open} onClose={onClose} title={account ? "Edit account" : "New account"} footer={<><Button variant="secondary" onClick={onClose}>Cancel</Button><Button onClick={submit} loading={form.formState.isSubmitting}>Save</Button></>}>
      <form onSubmit={submit} className="space-y-4">
        <Field label="Name" error={e.name?.message}>
          <Input autoFocus placeholder="e.g. bKash, DBBL Savings, Wallet" {...form.register("name", { required: "Name is required" })} invalid={!!e.name} />
        </Field>
        <div className="grid grid-cols-2 gap-4">
          <Field label="Type">
            <Select {...form.register("type")}>
              {Object.entries(ACCOUNT_TYPE_LABEL).map(([v, l]) => <option key={v} value={v}>{l}</option>)}
            </Select>
          </Field>
          <Field label="Currency" error={e.currency?.message}>
            <Input maxLength={3} className="uppercase" {...form.register("currency")} />
          </Field>
        </div>
        <Field label="Opening balance" error={e.openingBalance?.message} hint="Starting cash/bank/bKash balance (does not count as income)">
          <Input inputMode="decimal" placeholder="0" {...form.register("openingBalance")} invalid={!!e.openingBalance} />
        </Field>
        <Field label="Colour">
          <Controller control={form.control} name="color" render={({ field }) => <ColorPicker value={field.value} onChange={field.onChange} />} />
        </Field>
        <Checkbox label="Exclude from total balance" description="Useful for loans, credit lines or accounts you only track" {...form.register("excludeFromTotal")} />
      </form>
    </Modal>
  );
}

export default function AccountsPage() {
  const [params] = useSearchParams();
  const [showArchived, setShowArchived] = useState(false);
  const [editing, setEditing] = useState<Account | null>(null);
  const [open, setOpen] = useState(false);
  const accounts = useAccounts(showArchived);

  const remove = useAction((id: number) => api.del<{ archived: boolean }>(`/accounts/${id}`), {
    invalidate: [keys.accounts, keys.dashboard],
    success: (r) => (r.archived ? "Account archived — its history is kept" : "Account deleted"),
  });
  const restore = useAction((id: number) => api.post(`/accounts/${id}/restore`), { invalidate: [keys.accounts, keys.dashboard], success: "Account restored" });

  return (
    <>
      <PageHeader
        title="Accounts"
        subtitle={<>Total balance <Money value={accounts.data?.totalBalance ?? 0} className="font-semibold text-slate-800" /></>}
        actions={
          <>
            <Checkbox label="Show archived" checked={showArchived} onChange={(e) => setShowArchived(e.target.checked)} />
            <Button icon={<Plus className="size-4" />} onClick={() => { setEditing(null); setOpen(true); }}>New account</Button>
          </>
        }
      />
      {params.get("welcome") && (
        <div className="mb-4 rounded-xl border border-brand-100 bg-brand-50 px-4 py-3 text-sm text-brand-700">
          Welcome to Finlog! Start by adding the accounts you keep money in — cash, bank, mobile wallets.
        </div>
      )}
      <Card>
        {accounts.isPending ? (
          <Loading />
        ) : !accounts.data?.items.length ? (
          <EmptyState icon={<Wallet className="size-6" />} title="No accounts yet" action={<Button onClick={() => setOpen(true)}>Add an account</Button>}>
            Accounts hold your money: cash, bank accounts, cards, bKash/Nagad and so on.
          </EmptyState>
        ) : (
          <ul className="divide-y divide-slate-100">
            {accounts.data.items.map((a) => (
              <li key={a.id} className="flex items-center gap-4 px-5 py-3">
                <ColorDot color={a.color} className="size-3" />
                <div className="min-w-0 flex-1">
                  <p className="flex items-center gap-2 font-medium">
                    {a.name}
                    {a.archivedAt && <Badge>Archived</Badge>}
                    {a.excludeFromTotal && <Badge className="bg-amber-50 text-amber-700 ring-amber-600/20">Not in total</Badge>}
                  </p>
                  <p className="text-xs text-slate-500">{ACCOUNT_TYPE_LABEL[a.type]} · {a.currency}</p>
                </div>
                <Money value={a.balance} currency={a.currency} className={`font-semibold ${a.balance < 0 ? "text-rose-600" : ""}`} />
                <div className="flex gap-1">
                  {a.archivedAt ? (
                    <button className="rounded p-1.5 text-slate-500 hover:bg-slate-100" onClick={() => restore.mutate(a.id)} aria-label="Restore"><ArchiveRestore className="size-4" /></button>
                  ) : (
                    <>
                      <button className="rounded p-1.5 text-slate-500 hover:bg-slate-100" onClick={() => { setEditing(a); setOpen(true); }} aria-label="Edit"><Pencil className="size-4" /></button>
                      <button
                        className="rounded p-1.5 text-slate-500 hover:bg-rose-50 hover:text-rose-600"
                        aria-label="Delete or archive"
                        onClick={async () => {
                          if (await confirm({ title: `Remove "${a.name}"?`, message: "Accounts with transactions are archived (history is kept); unused accounts are deleted. Recurring rules using it are paused.", danger: true, confirmLabel: "Remove" })) remove.mutate(a.id);
                        }}
                      >
                        <Trash2 className="size-4" />
                      </button>
                    </>
                  )}
                </div>
              </li>
            ))}
          </ul>
        )}
      </Card>
      <AccountForm open={open} account={editing} onClose={() => setOpen(false)} />
    </>
  );
}
