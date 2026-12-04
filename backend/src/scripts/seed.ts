/**
 * Idempotent seed: SaaS plans + an initial admin account.
 * Run with: npm run db:seed  (dev: tsx src/scripts/seed.ts · prod: node dist/scripts/seed.js)
 */
import "dotenv/config";
import bcrypt from "bcryptjs";
import { prisma } from "../lib/prisma.ts";
import { BillingInterval, Role, SubscriptionStatus } from "../generated/prisma/enums.ts";

const plans = [
  {
    slug: "free",
    name: "Free",
    price: "0",
    interval: BillingInterval.MONTH,
    description: "Essential personal budgeting and finance tracking for individuals getting started.",
    maxAccounts: 3, maxTransactionsPerMonth: 50, maxContacts: 10, maxCategories: 15,
    maxBudgets: 3, maxGoals: 1, maxRecurringRules: 2,
    hasExportImport: true, hasAttachments: false, hasAdvancedAnalytics: false,
    badgeColor: "gray", isPopular: false, isDefault: true, sortOrder: 1,
    features: [
      "Up to 3 accounts", "50 transactions per month", "Up to 10 debt/loan contacts",
      "3 budgets & 1 savings goal", "2 recurring transactions", "Excel import & export",
    ],
  },
  {
    slug: "pro",
    name: "Pro",
    price: "9.99",
    interval: BillingInterval.MONTH,
    description: "Supercharge your personal and freelance finances with high limits and receipt attachments.",
    maxAccounts: 15, maxTransactionsPerMonth: 1000, maxContacts: 100, maxCategories: 60,
    maxBudgets: 30, maxGoals: 10, maxRecurringRules: 25,
    hasExportImport: true, hasAttachments: true, hasAdvancedAnalytics: true,
    badgeColor: "indigo", isPopular: true, isDefault: false, sortOrder: 2,
    features: [
      "Up to 15 accounts", "1,000 transactions per month", "Up to 100 contacts", "30 budgets & 10 goals",
      "25 recurring transactions", "Receipt & invoice attachments", "Advanced analytics", "Priority email support",
    ],
  },
  {
    slug: "enterprise",
    name: "Enterprise",
    price: "29.99",
    interval: BillingInterval.MONTH,
    description: "Unlimited power for high-volume bookkeeping and wealth tracking.",
    maxAccounts: null, maxTransactionsPerMonth: null, maxContacts: null, maxCategories: null,
    maxBudgets: null, maxGoals: null, maxRecurringRules: null,
    hasExportImport: true, hasAttachments: true, hasAdvancedAnalytics: true,
    badgeColor: "amber", isPopular: false, isDefault: false, sortOrder: 3,
    features: [
      "Unlimited accounts & transactions", "Unlimited contacts & categories", "Unlimited budgets, goals & recurring",
      "Unlimited attachment storage", "Full financial analytics", "24/7 priority support",
    ],
  },
];

async function main() {
  for (const p of plans) {
    await prisma.plan.upsert({ where: { slug: p.slug }, create: p, update: p });
  }
  console.log(`✔ ${plans.length} plans upserted`);

  const email = (process.env.SEED_ADMIN_EMAIL ?? "").trim().toLowerCase();
  const password = process.env.SEED_ADMIN_PASSWORD ?? "";
  if (!email || !password) {
    console.log("ℹ SEED_ADMIN_EMAIL / SEED_ADMIN_PASSWORD not set — skipping admin user");
    return;
  }
  const existing = await prisma.user.findUnique({ where: { email } });
  if (existing) {
    if (existing.role !== Role.ADMIN) await prisma.user.update({ where: { id: existing.id }, data: { role: Role.ADMIN } });
    console.log(`✔ admin ${email} already exists (role ensured)`);
    return;
  }
  const free = await prisma.plan.findUniqueOrThrow({ where: { slug: "free" } });
  await prisma.$transaction(async (tx) => {
    const user = await tx.user.create({
      data: {
        email,
        name: process.env.SEED_ADMIN_NAME ?? "Administrator",
        passwordHash: await bcrypt.hash(password, 12),
        role: Role.ADMIN,
        emailVerifiedAt: new Date(),
      },
    });
    await tx.subscription.create({
      data: { userId: user.id, planId: free.id, status: SubscriptionStatus.ACTIVE, periodStart: new Date() },
    });
  });
  console.log(`✔ admin ${email} created — change the password after first login`);
}

main()
  .catch((err) => {
    console.error(err);
    process.exit(1);
  })
  .finally(() => prisma.$disconnect());
