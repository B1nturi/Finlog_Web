import { prisma } from "../../lib/prisma.ts";
import { toNum } from "../../lib/money.ts";
import { authService } from "../auth/auth.service.ts";
import { entitlements } from "../billing/entitlements.service.ts";

export const syncService = {
  /**
   * Returns either a full initial snapshot (when `since` is omitted) or an incremental
   * delta of rows modified since `since` plus `sync_tombstones` for hard-deleted rows.
   */
  async pull(userId: number, since?: Date) {
    // Capture cursor BEFORE querying so concurrent writes are never skipped.
    const serverTime = new Date();
    const updatedFilter = since ? { updatedAt: { gte: since } } : {};

    const [user, plan, accounts, categories, contacts, tags, transactions, budgets, goals, deposits, deleted] = await Promise.all([
      authService.me(userId),
      entitlements.planFor(userId),
      prisma.account.findMany({ where: { userId, ...updatedFilter }, orderBy: [{ sortOrder: "asc" }, { id: "asc" }] }),
      prisma.category.findMany({ where: { userId, ...updatedFilter }, orderBy: { id: "asc" } }),
      prisma.contact.findMany({ where: { userId, ...updatedFilter }, orderBy: { id: "asc" } }),
      prisma.tag.findMany({ where: { userId, ...updatedFilter }, orderBy: { id: "asc" } }),
      prisma.transaction.findMany({
        where: { userId, ...updatedFilter },
        include: {
          tags: { select: { tag: { select: { id: true, name: true, color: true } } } },
          settlementAllocations: { select: { loanId: true, amount: true } },
        },
        orderBy: [{ txnDate: "desc" }, { id: "desc" }],
      }),
      prisma.budget.findMany({ where: { userId, ...updatedFilter }, orderBy: { id: "asc" } }),
      prisma.savingsGoal.findMany({ where: { userId, ...updatedFilter }, orderBy: { id: "asc" } }),
      prisma.depositScheme.findMany({ where: { userId, ...updatedFilter }, orderBy: { id: "asc" } }),
      since
        ? prisma.syncTombstone.findMany({
            where: { userId, deletedAt: { gte: since } },
            select: { entity: true, entityId: true, deletedAt: true },
            orderBy: { deletedAt: "asc" },
          })
        : Promise.resolve([]),
    ]);

    return {
      serverTime: serverTime.toISOString(),
      full: !since,
      user,
      plan,
      changes: {
        accounts,
        categories,
        contacts,
        tags,
        transactions: transactions.map(({ tags: txTags, settlementAllocations, ...t }) => ({
          ...t,
          tags: txTags.map((x) => x.tag),
          settlementAllocations: settlementAllocations.map((allocation) => ({
            ...allocation,
            amount: toNum(allocation.amount),
          })),
        })),
        budgets,
        goals,
        deposits,
      },
      deleted,
    };
  },
};

