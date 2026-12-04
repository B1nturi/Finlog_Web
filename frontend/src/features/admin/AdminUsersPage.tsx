import { useState } from "react";
import { keepPreviousData, useQuery } from "@tanstack/react-query";
import { Search } from "lucide-react";
import { api } from "@/lib/api";
import { useAction } from "@/lib/hooks";
import { prettyDate, timeAgo } from "@/lib/format";
import type { Paged, Plan, Role } from "@/lib/types";
import { useAuth } from "@/auth/AuthProvider";
import { Badge, Button, Card, Loading, PageHeader } from "@/components/ui/ui";
import { Field, Input, Select, Textarea } from "@/components/ui/form";
import { Modal } from "@/components/ui/Modal";
import { Pagination } from "@/components/ui/Pagination";

interface AdminUser {
  id: number;
  name: string;
  email: string;
  role: Role;
  createdAt: string;
  lastLoginAt: string | null;
  subscription: { status: string; periodEnd: string | null; plan: { id: number; name: string } } | null;
  transactionCount: number;
  accountCount: number;
}

export default function AdminUsersPage() {
  const { user: me } = useAuth();
  const [search, setSearch] = useState("");
  const [draft, setDraft] = useState("");
  const [page, setPage] = useState(1);
  const [assign, setAssign] = useState<{ user: AdminUser; planId: string; note: string } | null>(null);
  const q = { search, page };
  const users = useQuery({ queryKey: ["admin", "users", q], queryFn: () => api.get<Paged<AdminUser>>("/admin/users", q), placeholderData: keepPreviousData });
  const plans = useQuery({ queryKey: ["admin", "plans"], queryFn: () => api.get<Plan[]>("/admin/plans") });
  const setRole = useAction((v: { id: number; role: Role }) => api.put(`/admin/users/${v.id}/role`, { role: v.role }), { invalidate: [["admin", "users"]], success: "Role updated" });
  const assignPlan = useAction(
    (v: { id: number; planId: number; adminNote?: string }) => api.post(`/admin/users/${v.id}/assign-plan`, v),
    { invalidate: [["admin"]], success: "Plan assigned", onSuccess: () => setAssign(null) },
  );

  return (
    <>
      <PageHeader
        title="Users"
        actions={
          <form className="relative" onSubmit={(e) => { e.preventDefault(); setSearch(draft); setPage(1); }}>
            <Search className="pointer-events-none absolute top-2.5 left-3 size-4 text-slate-400" />
            <Input className="w-64 pl-9" placeholder="Search name or email" value={draft} onChange={(e) => setDraft(e.target.value)} />
          </form>
        }
      />
      <Card>
        {users.isPending ? <Loading /> : (
          <>
            <div className="overflow-x-auto">
              <table className="w-full text-sm">
                <thead><tr className="border-b border-slate-100 text-left text-xs text-slate-500 uppercase"><th className="px-4 py-3">User</th><th className="px-4 py-3">Plan</th><th className="px-4 py-3">Activity</th><th className="px-4 py-3">Role</th><th className="px-4 py-3" /></tr></thead>
                <tbody className="divide-y divide-slate-100">
                  {users.data?.items.map((u) => (
                    <tr key={u.id}>
                      <td className="px-4 py-3"><p className="font-medium">{u.name}</p><p className="text-xs text-slate-500">{u.email} · joined {prettyDate(u.createdAt)}</p></td>
                      <td className="px-4 py-3">{u.subscription ? <>{u.subscription.plan.name} {u.subscription.status !== "ACTIVE" && <Badge>{u.subscription.status.toLowerCase()}</Badge>}</> : <span className="text-slate-400">—</span>}</td>
                      <td className="px-4 py-3 text-xs text-slate-600">{u.transactionCount} txns · {u.accountCount} accounts<br />{u.lastLoginAt ? `seen ${timeAgo(u.lastLoginAt)}` : "never signed in"}</td>
                      <td className="px-4 py-3">
                        <Select className="w-28 py-1" value={u.role} disabled={u.id === me?.id} onChange={(e) => setRole.mutate({ id: u.id, role: e.target.value as Role })}>
                          <option value="USER">User</option>
                          <option value="ADMIN">Admin</option>
                        </Select>
                      </td>
                      <td className="px-4 py-3 text-right"><Button size="sm" variant="secondary" onClick={() => setAssign({ user: u, planId: String(u.subscription?.plan.id ?? ""), note: "" })}>Assign plan</Button></td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
            {users.data && <Pagination meta={users.data.meta} onPage={setPage} />}
          </>
        )}
      </Card>
      <Modal open={!!assign} onClose={() => setAssign(null)} title={`Assign a plan to ${assign?.user.name}`} footer={<><Button variant="secondary" onClick={() => setAssign(null)}>Cancel</Button><Button loading={assignPlan.isPending} disabled={!assign?.planId} onClick={() => assign && assignPlan.mutate({ id: assign.user.id, planId: Number(assign.planId), adminNote: assign.note || undefined })}>Assign</Button></>}>
        <div className="space-y-4">
          <Field label="Plan"><Select value={assign?.planId ?? ""} onChange={(e) => assign && setAssign({ ...assign, planId: e.target.value })}><option value="">Select…</option>{plans.data?.map((p) => <option key={p.id} value={p.id}>{p.name}</option>)}</Select></Field>
          <Field label="Note (shown to the user)"><Textarea value={assign?.note ?? ""} onChange={(e) => assign && setAssign({ ...assign, note: e.target.value })} /></Field>
        </div>
      </Modal>
    </>
  );
}
