import { Link } from "react-router";
import { useQuery } from "@tanstack/react-query";
import { api } from "@/lib/api";
import { Card, Loading, PageHeader, Stat } from "@/components/ui/ui";

interface Stats {
  users: number;
  newUsers30d: number;
  pendingRequests: number;
  transactions30d: number;
  paidSubscribers: number;
  subscribersByPlan: Array<{ plan: string; count: number }>;
}

export default function AdminOverviewPage() {
  const stats = useQuery({ queryKey: ["admin", "stats"], queryFn: () => api.get<Stats>("/admin/stats") });
  if (stats.isPending || !stats.data) return <Loading />;
  const s = stats.data;
  return (
    <>
      <PageHeader title="Admin" subtitle="Platform overview" />
      <div className="grid grid-cols-2 gap-3 lg:grid-cols-4">
        <Stat label="Users" value={s.users} hint={`+${s.newUsers30d} in 30 days`} />
        <Stat label="Paid subscribers" value={s.paidSubscribers} />
        <Stat label="Pending requests" value={<Link to="/admin/requests" className="hover:text-brand-600">{s.pendingRequests}</Link>} tone={s.pendingRequests ? "neg" : undefined} />
        <Stat label="Transactions (30d)" value={s.transactions30d.toLocaleString()} />
      </div>
      <Card title="Subscribers by plan" className="mt-6 max-w-lg">
        <ul className="divide-y divide-slate-100 text-sm">
          {s.subscribersByPlan.map((p) => (
            <li key={p.plan} className="flex justify-between px-5 py-2.5"><span>{p.plan}</span><span className="tabular font-medium">{p.count}</span></li>
          ))}
        </ul>
      </Card>
    </>
  );
}
