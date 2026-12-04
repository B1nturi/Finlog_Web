import { prisma, type Tx } from "../../lib/prisma.ts";
import { planLimit } from "../../lib/errors.ts";
import { monthRange, todayUtc } from "../../lib/dates.ts";
import type { Plan } from "../../generated/prisma/client.ts";
import { Decimal } from "../../lib/money.ts";
import { BillingInterval } from "../../generated/prisma/enums.ts";

type Db = Tx | typeof prisma;

export type LimitedResource = "accounts" | "contacts" | "categories" | "budgets" | "goals" | "recurringRules" | "transactions";
export type Feature = "attachments" | "exportImport" | "advancedAnalytics";

const LIMIT_FIELD: Record<LimitedResource, keyof Plan> = {
  accounts: "maxAccounts",
  contacts: "maxContacts",
  categories: "maxCategories",
  budgets: "maxBudgets",
  goals: "maxGoals",
  recurringRules: "maxRecurringRules",
  transactions: "maxTransactionsPerMonth",
};
const FEATURE_FIELD: Record<Feature, keyof Plan> = {
  attachments: "hasAttachments",
  exportImport: "hasExportImport",
  advancedAnalytics: "hasAdvancedAnalytics",
};
const LABEL: Record<LimitedResource, string> = {
  accounts: "accounts",
  contacts: "contacts",
  categories: "categories",
  budgets: "budgets",
  goals: "savings goals",
  recurringRules: "recurring rules",
  transactions: "transactions this month",
};
const FEATURE_LABEL: Record<Feature, string> = {
  attachments: "Receipt attachments",
  exportImport: "Import & export",
  advancedAnalytics: "Advanced analytics",
};

/** Used only if the plans table is empty (e.g. before seeding). */
const FALLBACK_PLAN: Plan = {
  id: 0, name: "Free", slug: "free", price: new Decimal(0), currency: "USD", interval: BillingInterval.MONTH,
  description: null, maxAccounts: 3, maxTransactionsPerMonth: 50, maxContacts: 10, maxCategories: 15,
  maxBudgets: 3, maxGoals: 1, maxRecurringRules: 0, hasExportImport: true, hasAttachments: false,
  hasAdvancedAnalytics: false, badgeColor: "gray", isActive: true, isPopular: false, isDefault: true,
  sortOrder: 0, features: [], createdAt: new Date(0), updatedAt: new Date(0),
};

export async function defaultPlan(db: Db = prisma): Promise<Plan> {
  return (
    (await db.plan.findFirst({ where: { isDefault: true, isActive: true } })) ??
    (await db.plan.findFirst({ where: { slug: "free" } })) ??
    (await db.plan.findFirst({ where: { price: 0 }, orderBy: { sortOrder: "asc" } })) ??
    FALLBACK_PLAN
  );
}

async function count(userId: number, resource: LimitedResource, db: Db): Promise<number> {
  switch (resource) {
    case "accounts":
      return db.account.count({ where: { userId, archivedAt: null } });
    case "contacts":
      return db.contact.count({ where: { userId, archivedAt: null } });
    case "categories":
      return db.category.count({ where: { userId, archivedAt: null } });
    case "budgets":
      return db.budget.count({ where: { userId } });
    case "goals":
      return db.savingsGoal.count({ where: { userId, achievedAt: null } });
    case "recurringRules":
      return db.recurringRule.count({ where: { userId, isActive: true } });
    case "transactions": {
      const [from, to] = monthRange(todayUtc());
      return db.transaction.count({ where: { userId, createdAt: { gte: from, lt: to } } });
    }
  }
}

export const entitlements = {
  /** Effective plan: the current, non-lapsed subscription's plan, else the default plan. */
  async planFor(userId: number, db: Db = prisma): Promise<Plan> {
    const sub = await db.subscription.findFirst({
      where: { userId, currentKey: 1, OR: [{ periodEnd: null }, { periodEnd: { gt: new Date() } }] },
      include: { plan: true },
    });
    return sub?.plan ?? defaultPlan(db);
  },

  async assertCanCreate(userId: number, resource: LimitedResource, n = 1, db: Db = prisma, plan?: Plan) {
    const p = plan ?? (await entitlements.planFor(userId, db));
    const max = p[LIMIT_FIELD[resource]] as number | null;
    if (max == null) return;
    const used = await count(userId, resource, db);
    if (used + n > max) {
      throw planLimit(
        `Your ${p.name} plan allows ${max} ${LABEL[resource]} (you have ${used}). Upgrade your plan to add more.`,
        resource,
      );
    }
  },

  async assertFeature(userId: number, feature: Feature, db: Db = prisma) {
    const p = await entitlements.planFor(userId, db);
    if (!p[FEATURE_FIELD[feature]]) {
      throw planLimit(`${FEATURE_LABEL[feature]} is not included in the ${p.name} plan.`, feature);
    }
  },

  async usage(userId: number) {
    const plan = await entitlements.planFor(userId);
    const resources = Object.keys(LIMIT_FIELD) as LimitedResource[];
    const counts = await Promise.all(resources.map((r) => count(userId, r, prisma)));
    const limits = Object.fromEntries(
      resources.map((r, i) => {
        const max = plan[LIMIT_FIELD[r]] as number | null;
        const used = counts[i];
        return [r, { used, max, unlimited: max == null, percentage: max ? Math.min(100, Math.round((used / max) * 100)) : 0, canCreate: max == null || used < max }];
      }),
    );
    return {
      plan,
      limits,
      features: {
        attachments: plan.hasAttachments,
        exportImport: plan.hasExportImport,
        advancedAnalytics: plan.hasAdvancedAnalytics,
      },
    };
  },
};
