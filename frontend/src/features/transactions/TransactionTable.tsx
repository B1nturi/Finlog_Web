import { ArrowRight, Pencil, Paperclip, Repeat, Trash2 } from "lucide-react";
import { KIND_LABEL, KIND_STYLE, prettyDate } from "@/lib/format";
import type { Transaction } from "@/lib/types";
import { Badge, ColorDot, Money } from "@/components/ui/ui";

export function TransactionTable({
  items,
  onEdit,
  onDelete,
  showContact,
}: {
  items: Transaction[];
  onEdit: (t: Transaction) => void;
  onDelete: (t: Transaction) => void;
  showContact?: boolean;
}) {
  return (
    <div className="overflow-x-auto">
      <table className="w-full text-sm">
        <thead>
          <tr className="border-b border-slate-100 text-left text-xs font-medium tracking-wide text-slate-500 uppercase">
            <th className="px-4 py-3">Date</th>
            <th className="px-4 py-3">Type</th>
            <th className="px-4 py-3">Details</th>
            <th className="px-4 py-3">Account</th>
            <th className="px-4 py-3 text-right">Amount</th>
            <th className="w-20 px-4 py-3" />
          </tr>
        </thead>
        <tbody className="divide-y divide-slate-100">
          {items.map((t) => {
            const style = KIND_STYLE[t.kind];
            return (
              <tr key={t.id} className="group hover:bg-slate-50/60">
                <td className="px-4 py-3 whitespace-nowrap text-slate-600">{prettyDate(t.txnDate)}</td>
                <td className="px-4 py-3">
                  <Badge className={style.badge}>{KIND_LABEL[t.kind]}</Badge>
                </td>
                <td className="max-w-xs px-4 py-3">
                  <div className="flex items-center gap-2">
                    {t.category && <ColorDot color={t.category.color} />}
                    <span className="truncate font-medium text-slate-800">
                      {showContact || !t.category ? (t.contact?.name ?? t.category?.name ?? (t.kind === "TRANSFER" ? "Transfer" : "Uncategorized")) : t.category.name}
                    </span>
                    {t.recurringRule && <Repeat className="size-3.5 shrink-0 text-slate-400" aria-label={`Recurring: ${t.recurringRule.name}`} />}
                    {t.attachmentCount > 0 && <Paperclip className="size-3.5 shrink-0 text-slate-400" aria-label="Has attachments" />}
                  </div>
                  {(t.notes || t.tags.length > 0 || t.dueDate || t.settlementAllocations.length > 0) && (
                    <div className="mt-0.5 flex flex-wrap items-center gap-x-2 text-xs text-slate-500">
                      {t.notes && <span className="truncate">{t.notes}</span>}
                      {t.tags.map((tag) => (
                        <span key={tag.id} className="text-brand-600">#{tag.name}</span>
                      ))}
                      {t.dueDate && <span className="text-amber-600">due {prettyDate(t.dueDate)}</span>}
                      {t.settlementAllocations.length > 0 && (
                        <span>
                          Allocated: {t.settlementAllocations.map((allocation, index) => (
                            <span key={allocation.loanId}>
                              {index > 0 && " + "}
                              <Money value={allocation.amount} /> to loan from {prettyDate(allocation.loan.txnDate)}
                            </span>
                          ))}
                        </span>
                      )}
                    </div>
                  )}
                </td>
                <td className="px-4 py-3 whitespace-nowrap text-slate-600">
                  <span className="inline-flex items-center gap-1">
                    {t.account.name}
                    {t.toAccount && (
                      <>
                        <ArrowRight className="size-3.5 text-slate-400" /> {t.toAccount.name}
                      </>
                    )}
                  </span>
                </td>
                <td className={`px-4 py-3 text-right font-semibold whitespace-nowrap ${style.text}`}>
                  <div>
                    {style.sign === -1 ? "−" : style.sign === 1 ? "+" : ""}
                    <Money value={t.amount} />
                  </div>
                  {t.feeAmount > 0 && (
                    <div className="text-[11px] font-normal text-slate-500">
                      + <Money value={t.feeAmount} /> fee
                    </div>
                  )}
                </td>
                <td className="px-4 py-3">
                  <div className="flex justify-end gap-1 opacity-60 group-hover:opacity-100">
                    <button onClick={() => onEdit(t)} className="rounded p-1.5 text-slate-500 hover:bg-slate-100 hover:text-slate-800" aria-label="Edit">
                      <Pencil className="size-4" />
                    </button>
                    <button onClick={() => onDelete(t)} className="rounded p-1.5 text-slate-500 hover:bg-rose-50 hover:text-rose-600" aria-label="Delete">
                      <Trash2 className="size-4" />
                    </button>
                  </div>
                </td>
              </tr>
            );
          })}
        </tbody>
      </table>
    </div>
  );
}
