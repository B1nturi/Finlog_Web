import { useEffect, useMemo, useState } from "react";
import { useForm } from "react-hook-form";
import { useQuery } from "@tanstack/react-query";
import clsx from "clsx";
import { Paperclip, Trash2 } from "lucide-react";
import { toast } from "sonner";
import { api, errorMessage } from "@/lib/api";
import { applyServerErrors, keys, LEDGER_KEYS, useAccounts, useCategories, useContacts, useTags } from "@/lib/hooks";
import { bytes, dateOnly, KIND_HELP, KIND_LABEL, KIND_STYLE, money, today } from "@/lib/format";
import type { Loan, Transaction, TransactionDetail, TxnKind } from "@/lib/types";
import { useAuth } from "@/auth/AuthProvider";
import { Modal } from "@/components/ui/Modal";
import { Button } from "@/components/ui/ui";
import { Field, Input, Select, Textarea } from "@/components/ui/form";
import { useQueryClient } from "@tanstack/react-query";

export const STANDARD: TxnKind[] = ["EXPENSE", "INCOME", "TRANSFER"];
export const DEBT: TxnKind[] = ["BORROW", "LEND", "REPAY", "COLLECT"];

interface Values {
  kind: TxnKind;
  amount: string;
  feeAmount: string;
  txnDate: string;
  accountId: string;
  toAccountId: string;
  categoryId: string;
  contactId: string;
  notes: string;
  dueDate: string;
  loanId: string;
  settlementMode: "single" | "split";
  loanAllocations: Array<{ loanId: string; amount: string }>;
  tagIds: number[];
}

const toValues = (t?: Transaction | null, defaults?: Partial<Values>): Values => ({
  kind: t?.kind ?? defaults?.kind ?? "EXPENSE",
  amount: t ? String(t.amount) : "",
  feeAmount: t && t.feeAmount > 0 ? String(t.feeAmount) : "",
  txnDate: t ? dateOnly(t.txnDate) : today(),
  accountId: t ? String(t.accountId) : (defaults?.accountId ?? ""),
  toAccountId: t?.toAccountId ? String(t.toAccountId) : "",
  categoryId: t?.categoryId ? String(t.categoryId) : "",
  contactId: t?.contactId ? String(t.contactId) : (defaults?.contactId ?? ""),
  notes: t?.notes ?? "",
  dueDate: t?.dueDate ? dateOnly(t.dueDate) : "",
  loanId: t?.loanId ? String(t.loanId) : (defaults?.loanId ?? ""),
  settlementMode: t?.settlementAllocations.length ? "split" : "single",
  loanAllocations: t?.settlementAllocations.length
    ? t.settlementAllocations.map((allocation) => ({ loanId: String(allocation.loanId), amount: String(allocation.amount) }))
    : [{ loanId: "", amount: "" }, { loanId: "", amount: "" }],
  tagIds: t?.tags.map((x) => x.id) ?? [],
});

function amountUnits(value: string): bigint | null {
  const match = /^(\d{1,15})(?:\.(\d{1,4}))?$/.exec(value.trim());
  if (!match) return null;
  return BigInt(match[1]) * 10_000n + BigInt((match[2] ?? "").padEnd(4, "0"));
}

export function TransactionForm({
  open,
  onClose,
  mode,
  transaction,
  defaults,
}: {
  open: boolean;
  onClose: () => void;
  mode: "standard" | "debt";
  transaction?: Transaction | null;
  defaults?: Partial<Values>;
}) {
  const qc = useQueryClient();
  const { plan } = useAuth();
  const kinds = mode === "debt" ? DEBT : STANDARD;
  const accounts = useAccounts();
  const categories = useCategories();
  const contacts = useContacts();
  const tags = useTags();
  const [files, setFiles] = useState<File[]>([]);

  const form = useForm<Values>({ defaultValues: toValues(transaction, { kind: kinds[0], ...defaults }) });
  const { register, watch, setValue, handleSubmit, formState, reset, setError } = form;
  const kind = watch("kind");
  const contactId = watch("contactId");
  const settlementMode = watch("settlementMode");
  const loanAllocations = watch("loanAllocations");
  const tagIds = watch("tagIds");

  useEffect(() => {
    if (open) {
      reset(toValues(transaction, { kind: kinds[0], ...defaults }));
      setFiles([]);
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [open, transaction?.id]);

  const detail = useQuery({
    queryKey: [...keys.transactions, "detail", transaction?.id],
    queryFn: () => api.get<TransactionDetail>(`/transactions/${transaction!.id}`),
    enabled: open && !!transaction,
  });

  const loanKind = kind === "REPAY" ? "BORROW" : kind === "COLLECT" ? "LEND" : null;
  const loans = useQuery({
    queryKey: [...keys.loans, { contactId }],
    queryFn: () => api.get<Loan[]>("/debts/loans", { contactId }),
    enabled: open && !!loanKind && !!contactId,
  });
  const currentLoanIds = new Set([
    Number(watch("loanId")) || 0,
    ...(transaction?.settlementAllocations.map((allocation) => allocation.loanId) ?? []),
  ]);
  const loanOptions = (loans.data ?? []).filter(
    (l) => l.kind === loanKind && (!l.isSettled || currentLoanIds.has(l.id)),
  );

  const categoryOptions = useMemo(() => {
    const want = kind === "INCOME" ? "INCOME" : kind === "EXPENSE" ? "EXPENSE" : null;
    return (categories.data ?? []).filter((c) => c.kind === want && !c.isGroup).sort((a, b) => a.path.localeCompare(b.path));
  }, [categories.data, kind]);
  const liveAccounts = (accounts.data?.items ?? []).filter((a) => !a.archivedAt || String(a.id) === watch("accountId") || String(a.id) === watch("toAccountId"));
  const liveContacts = (contacts.data ?? []).filter((c) => !c.archivedAt || String(c.id) === contactId);

  const onSubmit = handleSubmit(async (v) => {
    const allocations = v.settlementMode === "split" ? v.loanAllocations : [];
    if (v.settlementMode === "split") {
      const total = amountUnits(v.amount);
      const allocated = allocations.map((allocation) => amountUnits(allocation.amount));
      if (
        allocations.length < 2 ||
        allocations.some((allocation) => !allocation.loanId) ||
        allocated.some((amount) => amount === null) ||
        total === null ||
        allocated.reduce<bigint>((sum, amount) => sum + (amount ?? 0n), 0n) !== total
      ) {
        setError("loanAllocations", { type: "validate", message: "Choose at least two loans and allocate amounts that add up to the payment total" });
        return;
      }
    }

    const payload = {
      kind: v.kind,
      amount: v.amount,
      feeAmount: v.feeAmount || "0",
      txnDate: v.txnDate,
      accountId: Number(v.accountId) || undefined,
      toAccountId: v.kind === "TRANSFER" ? Number(v.toAccountId) || null : null,
      categoryId: v.kind === "INCOME" || v.kind === "EXPENSE" ? Number(v.categoryId) || null : null,
      contactId: DEBT.includes(v.kind) ? Number(v.contactId) || null : null,
      notes: v.notes || null,
      dueDate: v.kind === "BORROW" || v.kind === "LEND" ? v.dueDate || null : null,
      loanId: v.kind === "REPAY" || v.kind === "COLLECT" ? (v.settlementMode === "single" ? Number(v.loanId) || null : null) : null,
      loanAllocations: allocations.map((allocation) => ({ loanId: Number(allocation.loanId), amount: allocation.amount })),
      tagIds: v.tagIds,
    };
    try {
      const saved = transaction
        ? await api.put<Transaction>(`/transactions/${transaction.id}`, payload)
        : (await api.post<{ items: Transaction[] }>("/transactions", payload)).items[0];
      if (files.length) {
        const fd = new FormData();
        files.forEach((f) => fd.append("files", f));
        try {
          await api.upload(`/transactions/${saved.id}/attachments`, fd);
        } catch (err) {
          toast.error(`Saved, but the attachment failed: ${errorMessage(err)}`);
        }
      }
      LEDGER_KEYS.forEach((k) => qc.invalidateQueries({ queryKey: k }));
      toast.success(transaction ? "Transaction updated" : "Transaction recorded");
      onClose();
    } catch (err) {
      if (!applyServerErrors(err, setError)) toast.error(errorMessage(err));
    }
  });

  const removeAttachment = async (id: number) => {
    try {
      await api.del(`/attachments/${id}`);
      detail.refetch();
      qc.invalidateQueries({ queryKey: keys.transactions });
    } catch (err) {
      toast.error(errorMessage(err));
    }
  };

  const err = formState.errors;
  const needsCategory = kind === "INCOME" || kind === "EXPENSE";

  return (
    <Modal
      open={open}
      onClose={onClose}
      title={transaction ? "Edit transaction" : mode === "debt" ? "New debt / loan record" : "New transaction"}
      size="lg"
      footer={
        <>
          <Button variant="secondary" onClick={onClose}>Cancel</Button>
          <Button onClick={onSubmit} loading={formState.isSubmitting}>{transaction ? "Save changes" : "Save"}</Button>
        </>
      }
    >
      <form onSubmit={onSubmit} className="space-y-4" noValidate>
        <div className={clsx("grid gap-2", kinds.length === 4 ? "grid-cols-2 sm:grid-cols-4" : "grid-cols-3")}>
          {kinds.map((k) => (
            <button
              key={k}
              type="button"
              disabled={!!transaction && (transaction.settlementCount > 0)}
              onClick={() => {
                if (kind === k) return;
                setValue("kind", k);
                setValue("loanId", "");
                setValue("settlementMode", "single");
                setValue("loanAllocations", [{ loanId: "", amount: "" }, { loanId: "", amount: "" }]);
              }}
              className={clsx(
                "rounded-lg border px-3 py-2 text-left transition",
                kind === k ? `border-transparent ring-2 ring-brand-500 ${KIND_STYLE[k].badge}` : "border-slate-200 hover:bg-slate-50",
              )}
            >
              <span className="block text-sm font-semibold">{KIND_LABEL[k]}</span>
              <span className="block text-[11px] text-slate-500">{KIND_HELP[k]}</span>
            </button>
          ))}
        </div>

        <div className="grid gap-4 sm:grid-cols-2">
          <Field label="Amount" error={err.amount?.message}>
            <Input inputMode="decimal" placeholder="0.00" autoFocus {...register("amount", { required: "Enter an amount" })} invalid={!!err.amount} />
          </Field>
          <Field label="Fee / Charge (optional)" error={err.feeAmount?.message} hint="e.g. bKash/Nagad cash-out or bank transfer fee">
            <Input inputMode="decimal" placeholder="0" {...register("feeAmount")} invalid={!!err.feeAmount} />
          </Field>
          <Field label="Date" error={err.txnDate?.message}>
            <Input type="date" {...register("txnDate", { required: "Pick a date" })} invalid={!!err.txnDate} />
          </Field>

          {DEBT.includes(kind) && (
            <Field label="Contact" error={err.contactId?.message} className="sm:col-span-2">
              <Select
                {...register("contactId", {
                  onChange: () => {
                    setValue("loanId", "");
                    setValue("loanAllocations", [{ loanId: "", amount: "" }, { loanId: "", amount: "" }]);
                  },
                })}
                invalid={!!err.contactId}
              >
                <option value="">Select who this is with…</option>
                {liveContacts.map((c) => (
                  <option key={c.id} value={c.id}>{c.name}</option>
                ))}
              </Select>
            </Field>
          )}

          <Field label={kind === "TRANSFER" ? "From account" : kind === "BORROW" || kind === "COLLECT" ? "Into account" : kind === "INCOME" ? "Account" : "Paid from"} error={err.accountId?.message}>
            <Select {...register("accountId")} invalid={!!err.accountId}>
              <option value="">Select account…</option>
              {liveAccounts.map((a) => (
                <option key={a.id} value={a.id}>{a.name} ({money(a.balance, a.currency)})</option>
              ))}
            </Select>
          </Field>

          {kind === "TRANSFER" && (
            <Field label="To account" error={err.toAccountId?.message}>
              <Select {...register("toAccountId")} invalid={!!err.toAccountId}>
                <option value="">Select account…</option>
                {liveAccounts.filter((a) => String(a.id) !== watch("accountId")).map((a) => (
                  <option key={a.id} value={a.id}>{a.name}</option>
                ))}
              </Select>
            </Field>
          )}

          {needsCategory && (
            <Field label="Category" error={err.categoryId?.message}>
              <Select {...register("categoryId")} invalid={!!err.categoryId}>
                <option value="">Uncategorized</option>
                {categoryOptions.map((c) => (
                  <option key={c.id} value={c.id}>{c.path}</option>
                ))}
              </Select>
            </Field>
          )}

          {(kind === "BORROW" || kind === "LEND") && (
            <Field label="Due date (optional)" error={err.dueDate?.message} hint="You'll be reminded before it's due">
              <Input type="date" {...register("dueDate")} invalid={!!err.dueDate} />
            </Field>
          )}

          {loanKind && (
            <div className="space-y-3 sm:col-span-2">
              <div className="flex flex-wrap items-center justify-between gap-2">
                <p className="text-sm font-medium text-slate-700">Link this payment to loan(s)</p>
                <div className="flex gap-2">
                  {(["single", "split"] as const).map((mode) => (
                    <button
                      key={mode}
                      type="button"
                      onClick={() => {
                        setValue("settlementMode", mode);
                        setValue("loanId", "");
                        if (mode === "split" && loanAllocations.length < 2) {
                          setValue("loanAllocations", [{ loanId: "", amount: "" }, { loanId: "", amount: "" }]);
                        }
                      }}
                      className={clsx(
                        "rounded-md border px-3 py-1.5 text-xs font-medium",
                        settlementMode === mode ? "border-brand-600 bg-brand-50 text-brand-700" : "border-slate-200 text-slate-600 hover:bg-slate-50",
                      )}
                    >
                      {mode === "single" ? "One loan" : "Split across loans"}
                    </button>
                  ))}
                </div>
              </div>

              {settlementMode === "single" ? (
                <Field label={`Settles which ${loanKind === "BORROW" ? "loan you took" : "loan you gave"}? (optional)`} error={err.loanId?.message}>
                  <Select {...register("loanId")} invalid={!!err.loanId} disabled={!contactId}>
                    <option value="">{contactId ? "Not linked to a specific loan" : "Choose a contact first"}</option>
                    {loanOptions.filter((l) => l.kind === loanKind).map((l) => (
                      <option key={l.id} value={l.id}>
                        {dateOnly(l.txnDate)} · {money(l.amount)} · {money(l.outstanding)} left{l.dueDate ? ` · due ${dateOnly(l.dueDate)}` : ""}
                      </option>
                    ))}
                  </Select>
                </Field>
              ) : (
                <div className="space-y-3">
                  <p className="text-xs text-slate-500">Enter how much of this payment settles each loan. The allocations must add up to the payment amount.</p>
                  {loanAllocations.map((allocation, index) => {
                    const selectedId = Number(allocation.loanId) || 0;
                    return (
                      <div key={index} className="grid gap-3 sm:grid-cols-[1fr_180px_auto]">
                        <Field label={`Loan ${index + 1}`}>
                          <Select
                            {...register(`loanAllocations.${index}.loanId`)}
                            disabled={!contactId}
                          >
                            <option value="">{contactId ? "Choose an open loan…" : "Choose a contact first"}</option>
                            {loanOptions
                              .filter((loan) => loan.kind === loanKind && (
                                loan.id === selectedId || !loanAllocations.some((other, otherIndex) => otherIndex !== index && Number(other.loanId) === loan.id)
                              ))
                              .map((l) => (
                                <option key={l.id} value={l.id}>
                                  {dateOnly(l.txnDate)} · {money(l.amount)} · {money(l.outstanding)} left{l.dueDate ? ` · due ${dateOnly(l.dueDate)}` : ""}
                                </option>
                              ))}
                          </Select>
                        </Field>
                        <Field label="Allocated amount">
                          <Input
                            inputMode="decimal"
                            placeholder="0.00"
                            {...register(`loanAllocations.${index}.amount`)}
                          />
                        </Field>
                        {loanAllocations.length > 2 && (
                          <Button
                            type="button"
                            variant="secondary"
                            className="self-end"
                            onClick={() => setValue("loanAllocations", loanAllocations.filter((_, row) => row !== index), { shouldDirty: true })}
                          >
                            Remove
                          </Button>
                        )}
                      </div>
                    );
                  })}
                  <Button
                    type="button"
                    variant="secondary"
                    disabled={loanAllocations.length >= 20}
                    onClick={() => setValue("loanAllocations", [...loanAllocations, { loanId: "", amount: "" }], { shouldDirty: true })}
                  >
                    Add another loan
                  </Button>
                  {err.loanAllocations?.message && <p className="text-xs text-rose-600">{err.loanAllocations.message}</p>}
                </div>
              )}
            </div>
          )}
        </div>

        <Field label="Notes" error={err.notes?.message}>
          <Textarea {...register("notes")} placeholder="What was this for?" />
        </Field>

        {(tags.data?.length ?? 0) > 0 && (
          <Field label="Tags">
            <div className="flex flex-wrap gap-2">
              {tags.data!.map((t) => {
                const on = tagIds.includes(t.id);
                return (
                  <button
                    key={t.id}
                    type="button"
                    onClick={() => setValue("tagIds", on ? tagIds.filter((x) => x !== t.id) : [...tagIds, t.id])}
                    className={clsx("rounded-full px-3 py-1 text-xs font-medium ring-1 transition", on ? "bg-brand-600 text-white ring-brand-600" : "bg-white text-slate-600 ring-slate-300 hover:bg-slate-50")}
                  >
                    #{t.name}
                  </button>
                );
              })}
            </div>
          </Field>
        )}

        <Field label="Attachments" hint={plan?.hasAttachments ? "Receipts, invoices — images, PDF, Office files up to 10 MB" : undefined}>
          {plan?.hasAttachments ? (
            <div className="space-y-2">
              {detail.data?.attachments.map((a) => (
                <div key={a.id} className="flex items-center justify-between rounded-lg border border-slate-200 px-3 py-2 text-sm">
                  <button
                    type="button"
                    className="truncate text-brand-600 hover:underline"
                    onClick={() => api.download(`/attachments/${a.id}`, undefined, a.originalName).catch((err) => toast.error(errorMessage(err)))}
                  >
                    <Paperclip className="mr-1 inline size-3.5" /> {a.originalName}
                  </button>
                  <span className="flex items-center gap-2 text-xs text-slate-500">
                    {bytes(a.sizeBytes)}
                    <button type="button" onClick={() => removeAttachment(a.id)} className="text-slate-400 hover:text-rose-600" aria-label="Remove attachment">
                      <Trash2 className="size-4" />
                    </button>
                  </span>
                </div>
              ))}
              <input
                type="file"
                multiple
                accept="image/*,application/pdf,.doc,.docx,.xls,.xlsx,.csv,.txt"
                onChange={(e) => setFiles(Array.from(e.target.files ?? []).slice(0, 5))}
                className="block w-full text-sm text-slate-600 file:mr-3 file:rounded-md file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-sm file:font-medium hover:file:bg-slate-200"
              />
            </div>
          ) : (
            <p className="text-xs text-slate-500">Receipt attachments are available on Pro and Enterprise plans.</p>
          )}
        </Field>
      </form>
    </Modal>
  );
}
