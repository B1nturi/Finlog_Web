import { useState } from "react";
import { useQuery } from "@tanstack/react-query";
import clsx from "clsx";
import { Check, Clock } from "lucide-react";
import { api } from "@/lib/api";
import { keys, useAction } from "@/lib/hooks";
import { money, prettyDate } from "@/lib/format";
import type { BillingOverview, Plan } from "@/lib/types";
import { useAuth, ME_KEY } from "@/auth/AuthProvider";
import { Badge, Button, Card, Loading, PageHeader, ProgressBar } from "@/components/ui/ui";
import { Field, Textarea } from "@/components/ui/form";
import { Modal, confirm } from "@/components/ui/Modal";

const LIMIT_LABEL: Record<string, string> = {
  accounts: "Accounts", transactions: "Transactions this month", contacts: "Contacts", categories: "Categories",
  budgets: "Budgets", goals: "Active goals", recurringRules: "Recurring rules",
};

export default function SubscriptionPage() {
  const { refresh } = useAuth();
  const data = useQuery({ queryKey: keys.billing, queryFn: () => api.get<BillingOverview>("/billing") });
  const [requesting, setRequesting] = useState<Plan | null>(null);
  const [note, setNote] = useState("");
  const inv = [keys.billing, ME_KEY];

  const request = useAction((v: { planId: number; note?: string }) => api.post<{ switched: boolean }>("/billing/requests", v), {
    invalidate: inv,
    success: (r) => (r.switched ? "Plan switched" : "Request sent — an administrator will review it shortly"),
    onSuccess: () => { setRequesting(null); setNote(""); void refresh(); },
  });
  const withdraw = useAction(() => api.post("/billing/requests/withdraw"), { invalidate: inv, success: "Request withdrawn" });
  const cancel = useAction(() => api.post("/billing/cancel"), { invalidate: inv, success: "Subscription canceled — benefits continue until the period ends" });
  const resume = useAction(() => api.post("/billing/resume"), { invalidate: inv, success: "Subscription resumed" });

  if (data.isPending || !data.data) return <Loading />;
  const { plans, subscription, pendingRequest, usage, history } = data.data;
  const current = usage.plan;

  return (
    <>
      <PageHeader title="Subscription" subtitle={<>You're on the <strong>{current.name}</strong> plan{subscription?.periodEnd && <> · {subscription.status === "CANCELED" ? "ends" : "renews"} {prettyDate(subscription.periodEnd)}</>}</>} />

      {pendingRequest && (
        <div className="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
          <span className="flex items-center gap-2"><Clock className="size-4" /> Your request to switch to <strong>{pendingRequest.toPlan.name}</strong> is awaiting approval (sent {prettyDate(pendingRequest.createdAt)}).</span>
          <Button size="sm" variant="secondary" onClick={() => withdraw.mutate(undefined)} loading={withdraw.isPending}>Withdraw request</Button>
        </div>
      )}

      <div className="grid gap-6 lg:grid-cols-3">
        <Card title="Usage" className="lg:col-span-1">
          <ul className="space-y-4 p-5">
            {Object.entries(usage.limits).map(([k, l]) => (
              <li key={k}>
                <div className="mb-1 flex justify-between text-sm">
                  <span>{LIMIT_LABEL[k] ?? k}</span>
                  <span className="tabular text-slate-500">{l.used} / {l.unlimited ? "∞" : l.max}</span>
                </div>
                {!l.unlimited && <ProgressBar value={l.percentage} tone={l.percentage >= 100 ? "exceeded" : l.percentage >= 80 ? "warning" : "ok"} />}
              </li>
            ))}
          </ul>
          {subscription && current.price > 0 && (
            <div className="border-t border-slate-100 p-5">
              {subscription.status === "CANCELED" ? (
                <Button variant="secondary" className="w-full" onClick={() => resume.mutate(undefined)} loading={resume.isPending}>Resume subscription</Button>
              ) : (
                <Button variant="ghost" className="w-full text-rose-600" onClick={async () => { if (await confirm({ title: "Cancel your subscription?", message: "You keep your current plan until the end of the billing period, then move to Free.", danger: true, confirmLabel: "Cancel subscription" })) cancel.mutate(undefined); }}>
                  Cancel subscription
                </Button>
              )}
            </div>
          )}
        </Card>

        <div className="grid gap-4 sm:grid-cols-2 lg:col-span-2 xl:grid-cols-3">
          {plans.map((p) => {
            const isCurrent = p.id === current.id;
            return (
              <div key={p.id} className={clsx("card relative flex flex-col p-5", p.isPopular && "ring-2 ring-brand-500", isCurrent && "bg-brand-50/40")}>
                {p.isPopular && <span className="absolute -top-2.5 left-5 rounded-full bg-brand-600 px-2 py-0.5 text-[11px] font-semibold text-white">Most popular</span>}
                <p className="font-semibold">{p.name}</p>
                <p className="mt-2"><span className="text-3xl font-bold">{p.price > 0 ? money(p.price, p.currency) : "Free"}</span>{p.price > 0 && <span className="text-sm text-slate-500"> / {p.interval === "YEAR" ? "year" : "month"}</span>}</p>
                {p.description && <p className="mt-2 text-sm text-slate-500">{p.description}</p>}
                <ul className="mt-4 flex-1 space-y-2 text-sm">
                  {(p.features ?? []).map((f) => <li key={f} className="flex gap-2"><Check className="mt-0.5 size-4 shrink-0 text-emerald-500" />{f}</li>)}
                </ul>
                <div className="mt-5">
                  {isCurrent ? (
                    <Badge className="bg-brand-100 text-brand-700 ring-brand-600/20">Current plan</Badge>
                  ) : pendingRequest?.toPlan.id === p.id ? (
                    <Badge className="bg-amber-50 text-amber-700 ring-amber-600/20">Requested</Badge>
                  ) : (
                    <Button className="w-full" variant={p.isPopular ? "primary" : "secondary"} disabled={!!pendingRequest} onClick={() => (p.price > 0 ? setRequesting(p) : request.mutate({ planId: p.id }))}>
                      {p.price > Number(current.price) ? "Upgrade" : "Switch"} to {p.name}
                    </Button>
                  )}
                </div>
              </div>
            );
          })}
        </div>
      </div>

      {history.length > 1 && (
        <Card title="History" className="mt-6">
          <ul className="divide-y divide-slate-100 text-sm">
            {history.map((h) => (
              <li key={h.id} className="flex justify-between px-5 py-2.5">
                <span>{h.plan.name} <span className="text-xs text-slate-500">({h.status.toLowerCase()})</span></span>
                <span className="text-slate-500">{prettyDate(h.periodStart)} – {h.endedAt ? prettyDate(h.endedAt) : h.periodEnd ? prettyDate(h.periodEnd) : "now"}</span>
              </li>
            ))}
          </ul>
        </Card>
      )}

      <Modal open={!!requesting} onClose={() => setRequesting(null)} title={`Request the ${requesting?.name} plan`} footer={<><Button variant="secondary" onClick={() => setRequesting(null)}>Cancel</Button><Button loading={request.isPending} onClick={() => requesting && request.mutate({ planId: requesting.id, note: note || undefined })}>Send request</Button></>}>
        <p className="mb-4 text-sm text-slate-600">Paid plans are activated by an administrator after confirming payment. Add a payment reference or message if you like.</p>
        <Field label="Note (optional)"><Textarea value={note} onChange={(e) => setNote(e.target.value)} placeholder="e.g. Paid via bKash, TrxID 9A7B…" /></Field>
      </Modal>
    </>
  );
}
