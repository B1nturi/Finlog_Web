import { z } from "zod";
import { BillingInterval } from "../../generated/prisma/enums.ts";
import { zMoneyNonNegative } from "../../lib/zod.ts";

const limit = z.preprocess((v) => (v === "" || v === undefined ? null : v), z.coerce.number().int().min(0).nullable());

export const planInputSchema = z.object({
  name: z.string().trim().min(1).max(80),
  slug: z.preprocess(
    (v) => (typeof v === "string" && v.trim() === "" ? undefined : v),
    z
      .string()
      .trim()
      .toLowerCase()
      .regex(/^[a-z0-9-]+$/, "Slug may only contain lowercase letters, numbers and dashes")
      .max(80)
      .optional(),
  ),
  price: zMoneyNonNegative,
  currency: z.string().trim().length(3).toUpperCase().default("USD"),
  interval: z.enum(BillingInterval).default(BillingInterval.MONTH),
  description: z.string().trim().max(1000).nullish(),
  maxAccounts: limit,
  maxTransactionsPerMonth: limit,
  maxContacts: limit,
  maxCategories: limit,
  maxBudgets: limit,
  maxGoals: limit,
  maxRecurringRules: limit,
  hasExportImport: z.boolean().default(true),
  hasAttachments: z.boolean().default(false),
  hasAdvancedAnalytics: z.boolean().default(false),
  badgeColor: z.string().trim().max(20).default("indigo"),
  isActive: z.boolean().default(true),
  isPopular: z.boolean().default(false),
  isDefault: z.boolean().default(false),
  sortOrder: z.coerce.number().int().default(0),
  features: z.array(z.string().trim().min(1).max(200)).max(30).default([]),
});
export type PlanInput = z.infer<typeof planInputSchema>;
