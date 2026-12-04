import { prisma, type Tx } from "../../lib/prisma.ts";
import { PlanRequestStatus, SubscriptionStatus } from "../../generated/prisma/enums.ts";
import type { Prisma } from "../../generated/prisma/client.ts";

type Db = Tx | typeof prisma;

const requestInclude = {
  user: { select: { id: true, name: true, email: true } },
  fromPlan: { select: { id: true, name: true, slug: true } },
  toPlan: { select: { id: true, name: true, slug: true, price: true, currency: true, interval: true } },
  reviewedBy: { select: { id: true, name: true } },
} as const;

export const billingRepository = {
  currentSubscription: (userId: number, db: Db = prisma) =>
    db.subscription.findFirst({ where: { userId, currentKey: 1 }, include: { plan: true } }),

  /** Ends the user's current subscription (if any) so a new one can become current. */
  endCurrent: (userId: number, db: Db) =>
    db.subscription.updateMany({
      where: { userId, currentKey: 1 },
      data: { currentKey: null, status: SubscriptionStatus.EXPIRED, endedAt: new Date() },
    }),

  createSubscription: (db: Db, data: Prisma.SubscriptionUncheckedCreateInput) =>
    db.subscription.create({ data, include: { plan: true } }),

  updateSubscription: (db: Db, id: number, data: Prisma.SubscriptionUncheckedUpdateInput) =>
    db.subscription.update({ where: { id }, data, include: { plan: true } }),

  pendingRequest: (userId: number, db: Db = prisma) =>
    db.planChangeRequest.findFirst({ where: { userId, pendingKey: 1 }, include: requestInclude }),

  findRequest: (id: number, db: Db = prisma) =>
    db.planChangeRequest.findUnique({ where: { id }, include: requestInclude }),

  createRequest: (db: Db, data: Prisma.PlanChangeRequestUncheckedCreateInput) =>
    db.planChangeRequest.create({ data, include: requestInclude }),

  closeRequest: (db: Db, id: number, status: PlanRequestStatus, extra: Prisma.PlanChangeRequestUncheckedUpdateInput = {}) =>
    db.planChangeRequest.update({ where: { id }, data: { status, pendingKey: null, ...extra }, include: requestInclude }),

  listRequests: (where: Prisma.PlanChangeRequestWhereInput, skip: number, take: number) =>
    Promise.all([
      prisma.planChangeRequest.findMany({ where, include: requestInclude, orderBy: [{ status: "asc" }, { createdAt: "desc" }], skip, take }),
      prisma.planChangeRequest.count({ where }),
    ]),

  listSubscriptions: (where: Prisma.SubscriptionWhereInput, skip: number, take: number) =>
    Promise.all([
      prisma.subscription.findMany({
        where,
        include: { plan: { select: { id: true, name: true, slug: true, price: true } }, user: { select: { id: true, name: true, email: true } } },
        orderBy: { createdAt: "desc" },
        skip,
        take,
      }),
      prisma.subscription.count({ where }),
    ]),

  history: (userId: number) =>
    prisma.subscription.findMany({ where: { userId }, include: { plan: { select: { name: true, slug: true } } }, orderBy: { createdAt: "desc" }, take: 20 }),

  /** Current subscriptions whose paid period has run out. */
  lapsed: (now: Date) =>
    prisma.subscription.findMany({ where: { currentKey: 1, periodEnd: { lte: now } }, include: { plan: true }, take: 500 }),

  expiringBetween: (from: Date, to: Date) =>
    prisma.subscription.findMany({
      where: { currentKey: 1, status: SubscriptionStatus.ACTIVE, periodEnd: { gt: from, lte: to } },
      include: { plan: true },
      take: 500,
    }),
};
