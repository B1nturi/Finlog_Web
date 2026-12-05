import type { ComponentType } from "react";
import { createBrowserRouter, Link, Outlet } from "react-router";
import { RequireAdmin, RequireAuth } from "@/auth/AuthProvider";
import { AppLayout } from "@/components/layout/AppLayout";
import { EmptyState } from "@/components/ui/ui";

/** Route-level code splitting: each page is its own chunk. */
const page = (loader: () => Promise<{ default: ComponentType }>) => async () => ({ Component: (await loader()).default });

function NotFound() {
  return (
    <EmptyState title="Page not found" action={<Link className="text-sm font-medium text-brand-600" to="/">Go to dashboard</Link>}>
      The page you are looking for doesn't exist.
    </EmptyState>
  );
}

export const router = createBrowserRouter([
  { path: "/login", lazy: page(() => import("@/features/auth/LoginPage"))},
  { path: "/register", lazy: page(() => import("@/features/auth/RegisterPage")) },
  {
    element: (
      <RequireAuth>
        <AppLayout />
      </RequireAuth>
    ),
    children: [
      { index: true, lazy: page(() => import("@/features/dashboard/DashboardPage")) },
      { path: "transactions", lazy: page(() => import("@/features/transactions/TransactionsPage")) },
      { path: "debts", lazy: page(() => import("@/features/debts/DebtsPage")) },
      { path: "recurring", lazy: page(() => import("@/features/recurring/RecurringPage")) },
      { path: "budgets", lazy: page(() => import("@/features/budgets/BudgetsPage")) },
      { path: "goals", lazy: page(() => import("@/features/goals/GoalsPage")) },
      { path: "deposits", lazy: page(() => import("@/features/deposits/DepositsPage")) },
      { path: "accounts", lazy: page(() => import("@/features/accounts/AccountsPage")) },
      { path: "categories", lazy: page(() => import("@/features/categories/CategoriesPage")) },
      { path: "contacts", lazy: page(() => import("@/features/contacts/ContactsPage")) },
      { path: "tags", lazy: page(() => import("@/features/tags/TagsPage")) },
      { path: "import-export", lazy: page(() => import("@/features/importExport/ImportExportPage")) },
      { path: "subscription", lazy: page(() => import("@/features/subscription/SubscriptionPage")) },
      { path: "notifications", lazy: page(() => import("@/features/notifications/NotificationsPage")) },
      { path: "profile", lazy: page(() => import("@/features/profile/ProfilePage")) },
      {
        path: "admin",
        element: <RequireAdmin><AdminOutlet /></RequireAdmin>,
        children: [
          { index: true, lazy: page(() => import("@/features/admin/AdminOverviewPage")) },
          { path: "requests", lazy: page(() => import("@/features/admin/AdminRequestsPage")) },
          { path: "plans", lazy: page(() => import("@/features/admin/AdminPlansPage")) },
          { path: "users", lazy: page(() => import("@/features/admin/AdminUsersPage")) },
          { path: "audit", lazy: page(() => import("@/features/admin/AdminAuditPage")) },
        ],
      },
      { path: "*", Component: NotFound },
    ],
  },
]);

function AdminOutlet() {
  return <Outlet />;
}

