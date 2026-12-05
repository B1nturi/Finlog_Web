import { useState } from "react";
import { Link, NavLink, Outlet, useNavigate } from "react-router";
import { useQuery } from "@tanstack/react-query";
import clsx from "clsx";
import {
  ArrowLeftRight, Bell, CalendarClock, ChartPie, CreditCard, FileSpreadsheet, FolderTree, Gauge, Handshake,
  Landmark, LogOut, Menu, PiggyBank, ScrollText, Settings, Shield, Tags, Target, Users, Wallet, X, Package, BadgeCheck,
} from "lucide-react";
import { useAuth } from "@/auth/AuthProvider";
import { api } from "@/lib/api";
import { keys } from "@/lib/hooks";

type Item = { to: string; label: string; icon: typeof Gauge; end?: boolean };
const NAV: Array<{ heading?: string; items: Item[] }> = [
  { items: [{ to: "/", label: "Dashboard", icon: Gauge, end: true }] },
  {
    heading: "Money",
    items: [
      { to: "/transactions", label: "Transactions", icon: ArrowLeftRight },
      { to: "/debts", label: "Debts & Loans", icon: Handshake },
      { to: "/recurring", label: "Recurring", icon: CalendarClock },
    ],
  },
  {
    heading: "Planning",
    items: [
      { to: "/budgets", label: "Budgets", icon: ChartPie },
      { to: "/goals", label: "Savings goals", icon: Target },
      { to: "/deposits", label: "DPS & FDR", icon: Landmark },
    ],
  },
  {
    heading: "Setup",
    items: [
      { to: "/accounts", label: "Accounts", icon: Wallet },
      { to: "/categories", label: "Categories", icon: FolderTree },
      { to: "/contacts", label: "Contacts", icon: Users },
      { to: "/tags", label: "Tags", icon: Tags },
      { to: "/import-export", label: "Import / Export", icon: FileSpreadsheet },
      { to: "/subscription", label: "Subscription", icon: CreditCard },
    ],
  },
];
const ADMIN_NAV: Item[] = [
  { to: "/admin", label: "Overview", icon: Shield, end: true },
  { to: "/admin/requests", label: "Plan requests", icon: BadgeCheck },
  { to: "/admin/plans", label: "Plans", icon: Package },
  { to: "/admin/users", label: "Users", icon: Users },
  { to: "/admin/audit", label: "Audit log", icon: ScrollText },
];

function NavGroup({ heading, items, onNavigate }: { heading?: string; items: Item[]; onNavigate: () => void }) {
  return (
    <div className="mb-4">
      {heading && <p className="mb-1 px-3 text-[11px] font-semibold tracking-wider text-slate-400 uppercase">{heading}</p>}
      {items.map(({ to, label, icon: Icon, end }) => (
        <NavLink
          key={to}
          to={to}
          end={end}
          onClick={onNavigate}
          className={({ isActive }) =>
            clsx(
              "flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition",
              isActive ? "bg-brand-50 text-brand-700" : "text-slate-600 hover:bg-slate-100 hover:text-slate-900",
            )
          }
        >
          <Icon className="size-4.5 shrink-0" />
          {label}
        </NavLink>
      ))}
    </div>
  );
}

export function AppLayout() {
  const { user, plan, isAdmin, logout } = useAuth();
  const [open, setOpen] = useState(false);
  const navigate = useNavigate();
  const unread = useQuery({
    queryKey: [...keys.notifications, "unread"],
    queryFn: () => api.get<{ unread: number }>("/notifications/unread-count"),
    refetchInterval: 60_000,
  });

  const sidebar = (
    <nav className="flex h-full flex-col">
      <Link to="/" className="mb-6 flex items-center gap-2 px-3" onClick={() => setOpen(false)}>
        <span className="grid size-8 place-items-center rounded-lg bg-brand-600 text-white">
          <PiggyBank className="size-5" />
        </span>
        <span className="text-lg font-semibold tracking-tight">Finlog</span>
      </Link>
      <div className="flex-1 overflow-y-auto">
        {NAV.map((g, i) => (
          <NavGroup key={i} {...g} onNavigate={() => setOpen(false)} />
        ))}
        {isAdmin && <NavGroup heading="Admin" items={ADMIN_NAV} onNavigate={() => setOpen(false)} />}
      </div>
      <div className="mt-4 border-t border-slate-200 pt-4">
        <Link to="/profile" onClick={() => setOpen(false)} className="flex items-center gap-3 rounded-lg px-3 py-2 hover:bg-slate-100">
          <span className="grid size-8 place-items-center rounded-full bg-slate-200 text-sm font-semibold text-slate-700">
            {user?.name.slice(0, 1).toUpperCase()}
          </span>
          <span className="min-w-0 flex-1">
            <span className="block truncate text-sm font-medium">{user?.name}</span>
            <span className="block truncate text-xs text-slate-500">{plan?.name ?? "Free"} plan</span>
          </span>
          <Settings className="size-4 text-slate-400" />
        </Link>
        <button
          onClick={async () => {
            await logout();
            navigate("/login");
          }}
          className="mt-1 flex w-full items-center gap-3 rounded-lg px-3 py-2 text-sm text-slate-600 hover:bg-slate-100"
        >
          <LogOut className="size-4" /> Sign out
        </button>
      </div>
    </nav>
  );

  return (
    <div className="min-h-screen lg:pl-64">
      <aside className="fixed inset-y-0 left-0 hidden w-64 border-r border-slate-200 bg-white p-4 lg:block">{sidebar}</aside>
      {open && (
        <div className="fixed inset-0 z-40 lg:hidden">
          <div className="absolute inset-0 bg-slate-900/40" onClick={() => setOpen(false)} />
          <aside className="absolute inset-y-0 left-0 w-72 bg-white p-4 shadow-xl">
            <button className="absolute top-4 right-4 p-1 text-slate-500" onClick={() => setOpen(false)} aria-label="Close menu">
              <X className="size-5" />
            </button>
            {sidebar}
          </aside>
        </div>
      )}
      <header className="sticky top-0 z-30 flex h-14 items-center justify-between border-b border-slate-200 bg-white/90 px-4 backdrop-blur lg:justify-end lg:px-8">
        <button className="p-1 text-slate-600 lg:hidden" onClick={() => setOpen(true)} aria-label="Open menu">
          <Menu className="size-6" />
        </button>
        <Link to="/notifications" className="relative rounded-full p-2 text-slate-500 hover:bg-slate-100" aria-label="Notifications">
          <Bell className="size-5" />
          {!!unread.data?.unread && (
            <span className="absolute top-1 right-1 grid min-w-4 place-items-center rounded-full bg-rose-500 px-1 text-[10px] font-semibold text-white">
              {unread.data.unread > 9 ? "9+" : unread.data.unread}
            </span>
          )}
        </Link>
      </header>
      <main className="mx-auto max-w-7xl px-4 py-6 lg:px-8 lg:py-8">
        <Outlet />
      </main>
    </div>
  );
}
