import { Fragment, useState } from "react";
import { keepPreviousData, useQuery } from "@tanstack/react-query";
import { ChevronDown, ChevronRight } from "lucide-react";
import { api } from "@/lib/api";
import { prettyDateTime } from "@/lib/format";
import type { AuditLog, Paged } from "@/lib/types";
import { Badge, Card, EmptyState, Loading, PageHeader } from "@/components/ui/ui";
import { Input, Select } from "@/components/ui/form";
import { Pagination } from "@/components/ui/Pagination";

const ACTIONS = ["CREATE", "UPDATE", "DELETE", "ARCHIVE", "LOGIN", "ADMIN_ACTION"];

/** Shows only the keys that changed between before/after. */
function Diff({ before, after }: { before: unknown; after: unknown }) {
  const b = (before ?? {}) as Record<string, unknown>;
  const a = (after ?? {}) as Record<string, unknown>;
  const keys = [...new Set([...Object.keys(b), ...Object.keys(a)])].filter((k) => JSON.stringify(b[k]) !== JSON.stringify(a[k]) && !["updatedAt"].includes(k));
  if (!keys.length) return <p className="text-xs text-slate-500">No field changes recorded.</p>;
  return (
    <table className="w-full text-xs">
      <tbody>
        {keys.map((k) => (
          <tr key={k} className="align-top">
            <td className="py-0.5 pr-3 font-medium text-slate-600">{k}</td>
            <td className="py-0.5 pr-3 break-all text-rose-700 line-through decoration-rose-300">{before !== undefined && b[k] !== undefined ? JSON.stringify(b[k]) : ""}</td>
            <td className="py-0.5 break-all text-emerald-700">{a[k] !== undefined ? JSON.stringify(a[k]) : ""}</td>
          </tr>
        ))}
      </tbody>
    </table>
  );
}

export default function AdminAuditPage() {
  const [f, setF] = useState({ entity: "", action: "", from: "", to: "", page: 1 });
  const [open, setOpen] = useState<number | null>(null);
  const entities = useQuery({ queryKey: ["admin", "audit-entities"], queryFn: () => api.get<string[]>("/admin/audit-logs/entities") });
  const logs = useQuery({ queryKey: ["admin", "audit", f], queryFn: () => api.get<Paged<AuditLog>>("/admin/audit-logs", { ...f, perPage: 50 }), placeholderData: keepPreviousData });
  const set = (patch: Partial<typeof f>) => setF((x) => ({ ...x, ...patch, page: patch.page ?? 1 }));

  return (
    <>
      <PageHeader title="Audit log" subtitle="Who changed what, and when" />
      <Card>
        <div className="grid gap-2 border-b border-slate-100 p-4 sm:grid-cols-4">
          <Select value={f.entity} onChange={(e) => set({ entity: e.target.value })}><option value="">All entities</option>{entities.data?.map((e) => <option key={e}>{e}</option>)}</Select>
          <Select value={f.action} onChange={(e) => set({ action: e.target.value })}><option value="">All actions</option>{ACTIONS.map((a) => <option key={a}>{a}</option>)}</Select>
          <Input type="date" value={f.from} onChange={(e) => set({ from: e.target.value })} aria-label="From" />
          <Input type="date" value={f.to} onChange={(e) => set({ to: e.target.value })} aria-label="To" />
        </div>
        {logs.isPending ? <Loading /> : !logs.data?.items.length ? <EmptyState title="No entries" /> : (
          <>
            <table className="w-full text-sm">
              <tbody className="divide-y divide-slate-100">
                {logs.data.items.map((l) => (
                  <Fragment key={l.id}>
                    <tr className="cursor-pointer hover:bg-slate-50" onClick={() => setOpen(open === l.id ? null : l.id)}>
                      <td className="w-8 pl-4">{open === l.id ? <ChevronDown className="size-4 text-slate-400" /> : <ChevronRight className="size-4 text-slate-400" />}</td>
                      <td className="px-2 py-2.5 whitespace-nowrap text-slate-500">{prettyDateTime(l.createdAt)}</td>
                      <td className="px-2 py-2.5"><Badge>{l.action}</Badge></td>
                      <td className="px-2 py-2.5 font-medium">{l.entity}{l.entityId ? ` #${l.entityId}` : ""}</td>
                      <td className="px-2 py-2.5 text-slate-600">{l.user ? `${l.user.name} (${l.user.email})` : "system"}</td>
                      <td className="px-4 py-2.5 text-right text-xs text-slate-400">{l.ip}</td>
                    </tr>
                    {open === l.id && (
                      <tr><td /><td colSpan={5} className="bg-slate-50 px-2 py-3"><Diff before={l.before} after={l.after} /></td></tr>
                    )}
                  </Fragment>
                ))}
              </tbody>
            </table>
            <Pagination meta={logs.data.meta} onPage={(p) => set({ page: p })} />
          </>
        )}
      </Card>
    </>
  );
}
