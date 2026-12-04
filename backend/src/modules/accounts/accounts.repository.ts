import { prisma } from "../../lib/prisma.ts";
import type { Prisma } from "../../generated/prisma/client.ts";

export const accountsRepository = {
  list: (userId: number, includeArchived: boolean) =>
    prisma.account.findMany({
      where: { userId, ...(includeArchived ? {} : { archivedAt: null }) },
      orderBy: [{ archivedAt: "asc" }, { sortOrder: "asc" }, { name: "asc" }],
    }),
  findOwned: (userId: number, id: number) => prisma.account.findFirst({ where: { id, userId } }),
  create: (data: Prisma.AccountUncheckedCreateInput) => prisma.account.create({ data }),
  update: (id: number, data: Prisma.AccountUncheckedUpdateInput) => prisma.account.update({ where: { id }, data }),
  delete: (id: number) => prisma.account.delete({ where: { id } }),
  usage: async (id: number) => {
    const [txns, rules, goals] = await Promise.all([
      prisma.transaction.count({ where: { OR: [{ accountId: id }, { toAccountId: id }] } }),
      prisma.recurringRule.count({ where: { OR: [{ accountId: id }, { toAccountId: id }] } }),
      prisma.savingsGoal.count({ where: { accountId: id } }),
    ]);
    return { txns, rules, goals };
  },
  deactivateRules: (id: number) =>
    prisma.recurringRule.updateMany({ where: { OR: [{ accountId: id }, { toAccountId: id }] }, data: { isActive: false } }),
};
