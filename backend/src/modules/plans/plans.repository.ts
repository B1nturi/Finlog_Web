import { prisma, type Tx } from "../../lib/prisma.ts";
import type { Prisma } from "../../generated/prisma/client.ts";
import { SubscriptionStatus } from "../../generated/prisma/enums.ts";

export const plansRepository = {
  listPublic: () => prisma.plan.findMany({ where: { isActive: true }, orderBy: { sortOrder: "asc" } }),

  /** Single grouped count instead of one count per plan. */
  async listAdmin() {
    const [plans, counts] = await Promise.all([
      prisma.plan.findMany({ orderBy: { sortOrder: "asc" } }),
      prisma.subscription.groupBy({
        by: ["planId"],
        where: { currentKey: 1, status: { in: [SubscriptionStatus.ACTIVE, SubscriptionStatus.CANCELED] } },
        _count: { _all: true },
      }),
    ]);
    const byPlan = new Map(counts.map((c) => [c.planId, c._count._all]));
    return plans.map((p) => ({ ...p, currentSubscribers: byPlan.get(p.id) ?? 0 }));
  },

  findById: (id: number) => prisma.plan.findUnique({ where: { id } }),
  slugTaken: (slug: string, exceptId?: number) =>
    prisma.plan.findFirst({ where: { slug, ...(exceptId ? { NOT: { id: exceptId } } : {}) }, select: { id: true } }),
  create: (db: Tx, data: Prisma.PlanCreateInput) => db.plan.create({ data }),
  update: (db: Tx, id: number, data: Prisma.PlanUpdateInput) => db.plan.update({ where: { id }, data }),
  clearDefault: (db: Tx, exceptId?: number) =>
    db.plan.updateMany({ where: { isDefault: true, ...(exceptId ? { NOT: { id: exceptId } } : {}) }, data: { isDefault: false } }),
  referenceCount: async (id: number) => {
    const [subs, reqs] = await Promise.all([
      prisma.subscription.count({ where: { planId: id } }),
      prisma.planChangeRequest.count({ where: { OR: [{ toPlanId: id }, { fromPlanId: id }] } }),
    ]);
    return subs + reqs;
  },
  delete: (id: number) => prisma.plan.delete({ where: { id } }),
};
