import type { ReactNode } from "react";
import { PiggyBank } from "lucide-react";

export function AuthShell({ title, subtitle, children, footer }: { title: string; subtitle: string; children: ReactNode; footer: ReactNode }) {
  return (
    <div className="flex min-h-screen">
      <div className="hidden flex-1 flex-col justify-between bg-gradient-to-br from-brand-700 via-brand-600 to-indigo-500 p-12 text-white lg:flex">
        <div className="flex items-center gap-2 text-xl font-semibold">
          <PiggyBank className="size-7" /> Finlog
        </div>
        <div>
          <p className="text-3xl leading-snug font-semibold">Know where every taka goes.</p>
          <p className="mt-3 max-w-md text-brand-100">
            Accounts, budgets, savings goals, debts and recurring bills — all in one place.
          </p>
        </div>
        <p className="text-sm text-brand-100">© {new Date().getFullYear()} Finlog</p>
      </div>
      <div className="flex flex-1 items-center justify-center p-6">
        <div className="w-full max-w-sm">
          <div className="mb-8 flex items-center gap-2 text-xl font-semibold lg:hidden">
            <PiggyBank className="size-7 text-brand-600" /> Finlog
          </div>
          <h1 className="text-2xl font-semibold tracking-tight">{title}</h1>
          <p className="mt-1 mb-6 text-sm text-slate-500">{subtitle}</p>
          {children}
          <p className="mt-6 text-center text-sm text-slate-500">{footer}</p>
        </div>
      </div>
    </div>
  );
}
