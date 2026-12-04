import { useState } from "react";
import { useNavigate } from "react-router";
import { keepPreviousData, useQuery } from "@tanstack/react-query";
import clsx from "clsx";
import { AlertTriangle, Bell, CheckCheck, CircleDollarSign, PartyPopper, Repeat, Trash2 } from "lucide-react";
import { api } from "@/lib/api";
import { keys, useAction } from "@/lib/hooks";
import { timeAgo } from "@/lib/format";
import type { Notification, Paged } from "@/lib/types";
import { Button, Card, EmptyState, Loading, PageHeader, Tabs } from "@/components/ui/ui";
import { Pagination } from "@/components/ui/Pagination";

const ICON: Record<string, typeof Bell> = {
  BUDGET_EXCEEDED: AlertTriangle, BUDGET_THRESHOLD: AlertTriangle, LOAN_OVERDUE: AlertTriangle, LOAN_DUE_SOON: CircleDollarSign,
  RECURRING_POSTED: Repeat, GOAL_REACHED: PartyPopper,
};

export default function NotificationsPage() {
  const navigate = useNavigate();
  const [tab, setTab] = useState<"all" | "unread">("all");
  const [page, setPage] = useState(1);
  const list = useQuery({
    queryKey: [...keys.notifications, tab, page],
    queryFn: () => api.get<Paged<Notification> & { unread: number }>("/notifications", { unread: tab === "unread", page, perPage: 20 }),
    placeholderData: keepPreviousData,
  });
  const markRead = useAction((id: number) => api.post(`/notifications/${id}/read`), { invalidate: [keys.notifications], silentError: true });
  const markAll = useAction(() => api.post("/notifications/read-all"), { invalidate: [keys.notifications], success: "All caught up" });
  const remove = useAction((id: number) => api.del(`/notifications/${id}`), { invalidate: [keys.notifications] });

  const open = (n: Notification) => {
    if (!n.readAt) markRead.mutate(n.id);
    if (n.link) navigate(n.link);
  };

  return (
    <>
      <PageHeader
        title="Notifications"
        actions={
          <>
            <Tabs value={tab} onChange={(v) => { setTab(v); setPage(1); }} items={[{ value: "all", label: "All" }, { value: "unread", label: `Unread${list.data?.unread ? ` (${list.data.unread})` : ""}` }]} />
            <Button variant="secondary" icon={<CheckCheck className="size-4" />} onClick={() => markAll.mutate(undefined)} disabled={!list.data?.unread}>Mark all read</Button>
          </>
        }
      />
      <Card>
        {list.isPending ? (
          <Loading />
        ) : !list.data?.items.length ? (
          <EmptyState icon={<Bell className="size-6" />} title="Nothing here">Budget alerts, loan reminders and plan updates show up here.</EmptyState>
        ) : (
          <>
            <ul className="divide-y divide-slate-100">
              {list.data.items.map((n) => {
                const Icon = ICON[n.type] ?? Bell;
                return (
                  <li key={n.id} className={clsx("group flex items-start gap-3 px-5 py-3", !n.readAt && "bg-brand-50/40")}>
                    <Icon className={clsx("mt-0.5 size-5 shrink-0", n.type.includes("EXCEEDED") || n.type.includes("OVERDUE") ? "text-rose-500" : "text-slate-400")} />
                    <button className="min-w-0 flex-1 text-left" onClick={() => open(n)}>
                      <p className={clsx("text-sm", !n.readAt && "font-semibold")}>{n.title}</p>
                      {n.body && <p className="text-sm text-slate-500">{n.body}</p>}
                      <p className="mt-0.5 text-xs text-slate-400">{timeAgo(n.createdAt)}</p>
                    </button>
                    <button className="rounded p-1.5 text-slate-400 opacity-0 group-hover:opacity-100 hover:bg-slate-100 hover:text-rose-600" onClick={() => remove.mutate(n.id)} aria-label="Delete">
                      <Trash2 className="size-4" />
                    </button>
                  </li>
                );
              })}
            </ul>
            <Pagination meta={list.data.meta} onPage={setPage} />
          </>
        )}
      </Card>
    </>
  );
}
