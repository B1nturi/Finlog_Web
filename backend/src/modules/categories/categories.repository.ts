import { prisma } from "../../lib/prisma.ts";
import type { Prisma } from "../../generated/prisma/client.ts";

export const categoriesRepository = {
  listAll: (userId: number, includeArchived = false) =>
    prisma.category.findMany({
      where: { userId, ...(includeArchived ? {} : { archivedAt: null }) },
      orderBy: [{ kind: "asc" }, { name: "asc" }],
    }),
  findOwned: (userId: number, id: number) => prisma.category.findFirst({ where: { id, userId } }),
  create: (data: Prisma.CategoryUncheckedCreateInput) => prisma.category.create({ data }),
  update: (id: number, data: Prisma.CategoryUncheckedUpdateInput) => prisma.category.update({ where: { id }, data }),
  delete: (id: number) => prisma.category.delete({ where: { id } }),
  txnCount: (id: number) => prisma.transaction.count({ where: { categoryId: id } }),
  countLiveChildren:(id: number) => prisma.category.count({ where: { parentId: id, archivedAt: null } }),
  reparentChildren: (id: number, newParentId: number | null) =>
    prisma.category.updateMany({ where: { parentId: id }, data: { parentId: newParentId } }),
  usage: async (id: number) => {
    const [txns, budgets, rules] = await Promise.all([
      prisma.transaction.count({ where: { categoryId: id } }),
      prisma.budget.count({ where: { categoryId: id } }),
      prisma.recurringRule.count({ where: { categoryId: id } }),
    ]);
    return txns + budgets + rules;
  },
  /** Transaction counts per category in one query (for the list page). */
  txnCounts: (userId: number) =>
    prisma.transaction.groupBy({ by: ["categoryId"], where: { userId, categoryId: { not: null } }, _count: { _all: true } }),
};
