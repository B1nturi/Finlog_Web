import { useState } from "react";
import { keepPreviousData, useQuery } from "@tanstack/react-query";
import { BadgeCheck } from "lucide-react";
import { api } from "@/lib/api";
import { useAction } from "@/lib/hooks";
import { money, prettyDateTime } from "@/lib/format";
import type { Paged, PlanRequest, PlanRequestStatus } from "@/lib/types";
import { Badge, Button, Card, EmptyState, Loading, PageHeader, Tabs } from "@/components/ui/ui";
import { Field, Textarea } from "@/components/ui/form";
import { Modal } from "@/components/ui/Modal";
import { Pagination } from "@/components/ui/Pagination";

const STATUS_STYLE: Record<PlanRequestStatus, string> = {
  PENDING: "bg-amber-50 text-amber-700 ring-amber-600/20",
  APPROVED: "bg-emerald-50 text-emerald-700 ring-emerald-600/20",
  REJECTED: "bg-rose-50 text-rose-700 ring-rose-600/20",
  WITHDRAWN: "bg-slate-50 text-slate-600 ring-slate-500/20",
};

export default function AdminRequestsPage() {
  const [status, setStatus] = useState<PlanRequestStatus | "ALL">("PENDING");
  const [page, setPage] = useState(1);
  const [review, setReview] = useState<{ req: PlanRequest; action: "approve" | "reject"; note: string } | null>(null);
  const q = { status: status === "ALL" ? undefined : status, page };
  const list = useQuery({ queryKey: ["admin", "requests", q], queryFn: () => api.get<Paged<PlanRequest>>("/admin/plan-requests", q), placeholderData: keepPreviousData });
  const act = useAction(
    (r: { id: number; action: "approve" | "reject"; note: string }) => api.post(`/admin/plan-requests/${r.id}/${r.action}`, { adminNote: r.note || undefined }),
    { invalidate: [["admin"]], success: (_r) => "Done", onSuccess: () => setReview(null) },
  );

  return (
    <>
      <PageHeader title="Plan requests" subtitle="Approve upgrades once payment is confirmed" actions={<Tabs value={status} onChange={(v) => { setStatus(v); setPage(1); }} items={[{ value: "PENDING", label: "Pending" }, { value: "APPROVED", label: "Approved" }, { value: "REJECTED", label: "Rejected" }, { value: "ALL", label: "All" }]} />} />
      <Card>
        {list.isPending ? (
          <Loading />
        ) : !list.data?.items.length ? (
          <EmptyState icon={<BadgeCheck className="size-6" />} title="No requests" />
        ) : (
          <>
            <ul className="divide-y divide-slate-100">
              {list.data.items.map((r) => (
                <li key={r.id} className="flex flex-wrap items-center gap-4 px-5 py-3">
                  <div className="min-w-56 flex-1">
                    <p className="font-medium">{r.user.name} <span className="text-sm font-normal text-slate-500">{r.user.email}</span></p>
                    <p className="text-sm text-slate-600">
                      {r.fromPlan?.name ?? "—"} → <strong>{r.toPlan.name}</strong> ({money(r.toPlan.price, r.toPlan.currency)}/{r.toPlan.interval === "YEAR" ? "yr" : "mo"}) · {prettyDateTime(r.createdAt)}
                    </p>
                    {r.userNote && <p className="mt-1 rounded bg-slate-50 px-2 py-1 text-xs text-slate-600">“{r.userNote}”</p>}
                    {r.adminNote && <p className="mt-1 text-xs text-slate-500">Admin: {r.adminNote}{r.reviewedBy && ` — ${r.reviewedBy.name}`}</p>}
                  </div>
                  <Badge className={STATUS_STYLE[r.status]}>{r.status.toLowerCase()}</Badge>
                  {r.status === "PENDING" && (
                    <div className="flex gap-2">
                      <Button size="sm" variant="secondary" onClick={() => setReview({ req: r, action: "reject", note: "" })}>Reject</Button>
                      <Button size="sm" onClick={() => setReview({ req: r, action: "approve", note: "" })}>Approve</Button>
                    </div>
                  )}
                </li>
              ))}
            </ul>
            <Pagination meta={list.data.meta} onPage={setPage} />
          </>
        )}
      </Card>
      <Modal
        open={!!review}
        onClose={() => setReview(null)}
        title={review?.action === "approve" ? `Approve ${review.req.toPlan.name} for ${review.req.user.name}?` : `Reject request from ${review?.req.user.name}?`}
        footer={<><Button variant="secondary" onClick={() => setReview(null)}>Cancel</Button><Button variant={review?.action === "reject" ? "danger" : "primary"} loading={act.isPending} onClick={() => review && act.mutate({ id: review.req.id, action: review.action, note: review.note })}>{review?.action === "approve" ? "Approve & activate" : "Reject"}</Button></>}
      >
        {review?.action === "approve" && <p className="mb-3 text-sm text-slate-600">The plan starts now and runs for one billing {review.req.toPlan.interval === "YEAR" ? "year" : "month"}.</p>}
        <Field label="Note to the user (optional)"><Textarea value={review?.note ?? ""} onChange={(e) => review && setReview({ ...review, note: e.target.value })} /></Field>
      </Modal>
    </>
  );
}
