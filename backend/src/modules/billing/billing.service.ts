import { prisma, type Tx } from "../../lib/prisma.ts";
import { badRequest, conflict, notFound } from "../../lib/errors.ts";
import { addDays, addMonths, addYears } from "../../lib/dates.ts";
import { audit } from "../../lib/audit.ts";
import type { Actor } from "../../lib/context.ts";
import { paged, skipTake, type Pagination } from "../../lib/pagination.ts";
import type { Plan, Prisma } from "../../generated/prisma/client.ts";
import {
  AuditAction,
  BillingInterval,
  NotificationType,
  PlanRequestStatus,
  SubscriptionStatus,
} from "../../generated/prisma/enums.ts";
import { billingRepository as repo } from "./billing.repository.ts";
import { defaultPlan, entitlements } from "./entitlements.service.ts";
import { notificationsService } from "../notifications/notifications.service.ts";

const isFree = (plan: Pick<Plan, "price">) => plan.price.lte(0);

/** Paid plans run for one billing interval; free plans are open-ended. */
export function periodEndFor(plan: Plan, start: Date): Date | null {
  if (isFree(plan)) return null;
  return plan.interval === BillingInterval.YEAR ? addYears(start, 1) : addMonths(start, 1);
}

/** Atomically replace the user's current subscription with a new one on `plan`. */
async function switchPlan(tx: Tx, userId: number, plan: Plan, requestId?: number) {
  await repo.endCurrent(userId, tx);
  const now = new Date();
  return repo.createSubscription(tx, {
    userId,
    planId: plan.id,
    status: SubscriptionStatus.ACTIVE,
    periodStart: now,
    periodEnd: periodEndFor(plan, now),
    requestId,
  });
}

async function activePlan(planId: number) {
  const plan = await prisma.plan.findUnique({ where: { id: planId } });
  if (!plan || !plan.isActive) throw notFound("Plan");
  return plan;
}

export const billingService = {
  /** Called at registration. */
  async startDefaultSubscription(tx: Tx, userId: number) {
    const plan = await defaultPlan(tx);
    if (plan.id === 0) return null; // plans not seeded yet
    return switchPlan(tx, userId, plan);
  },

  async overview(userId: number) {
    const [plans, subscription, pendingRequest, usage, history] = await Promise.all([
      prisma.plan.findMany({ where: { isActive: true }, orderBy: { sortOrder: "asc" } }),
      repo.currentSubscription(userId),
      repo.pendingRequest(userId),
      entitlements.usage(userId),
      repo.history(userId),
    ]);
    return { plans, subscription, pendingRequest, usage, history };
  },

  /** Free plans switch instantly; paid plans create a request for admin approval. */
  async requestChange(actor: Actor, planId: number, userNote?: string) {
    const plan = await activePlan(planId);
    const current = await entitlements.planFor(actor.userId);
    if (current.id === plan.id) throw badRequest(`You are already on the ${plan.name} plan`);
    if (await repo.pendingRequest(actor.userId)) {
      throw conflict("You already have a pending plan request. Withdraw it first to request a different plan.");
    }

    if (isFree(plan)) {
      const sub = await prisma.$transaction((tx) => switchPlan(tx, actor.userId, plan));
      await audit(actor, AuditAction.UPDATE, "Subscription", sub.id, { after: { planId: plan.id } });
      return { switched: true as const, subscription: sub };
    }

    const request = await prisma.$transaction((tx) =>
      repo.createRequest(tx, { userId: actor.userId, fromPlanId: current.id || null, toPlanId: plan.id, userNote }),
    );
    await audit(actor, AuditAction.CREATE, "PlanChangeRequest", request.id, { after: request });
    return { switched: false as const, request };
  },

  async withdrawRequest(actor: Actor) {
    const pending = await repo.pendingRequest(actor.userId);
    if (!pending) throw notFound("Pending request");
    const closed = await repo.closeRequest(prisma, pending.id, PlanRequestStatus.WITHDRAWN);
    await audit(actor, AuditAction.UPDATE, "PlanChangeRequest", pending.id, { before: pending, after: closed });
    return closed;
  },

  /** Cancel at period end — benefits continue until `periodEnd`. */
  async cancel(actor: Actor) {
    const sub = await repo.currentSubscription(actor.userId);
    if (!sub || isFree(sub.plan)) throw badRequest("You have no paid subscription to cancel");
    if (sub.status === SubscriptionStatus.CANCELED) throw badRequest("Subscription is already canceled");
    const updated = await repo.updateSubscription(prisma, sub.id, { status: SubscriptionStatus.CANCELED, canceledAt: new Date() });
    await audit(actor, AuditAction.UPDATE, "Subscription", sub.id, { before: sub, after: updated });
    return updated;
  },

  async resume(actor: Actor) {
    const sub = await repo.currentSubscription(actor.userId);
    if (!sub || sub.status !== SubscriptionStatus.CANCELED) throw badRequest("There is no canceled subscription to resume");
    if (sub.periodEnd && sub.periodEnd <= new Date()) throw badRequest("This subscription has already ended");
    const updated = await repo.updateSubscription(prisma, sub.id, { status: SubscriptionStatus.ACTIVE, canceledAt: null });
    await audit(actor, AuditAction.UPDATE, "Subscription", sub.id, { before: sub, after: updated });
    return updated;
  },

  // ── Admin ────────────────────────────────────────────────────────────────

  async listRequests(p: Pagination, status?: PlanRequestStatus, search?: string) {
    const where: Prisma.PlanChangeRequestWhereInput = {
      ...(status ? { status } : {}),
      ...(search ? { user: { OR: [{ name: { contains: search } }, { email: { contains: search } }] } } : {}),
    };
    const { skip, take } = skipTake(p);
    const [items, total] = await repo.listRequests(where, skip, take);
    return paged(items, total, p);
  },

  async listSubscriptions(p: Pagination, filters: { status?: SubscriptionStatus; currentOnly?: boolean; search?: string }) {
    const where: Prisma.SubscriptionWhereInput = {
      ...(filters.status ? { status: filters.status } : {}),
      ...(filters.currentOnly ? { currentKey: 1 } : {}),
      ...(filters.search ? { user: { OR: [{ name: { contains: filters.search } }, { email: { contains: filters.search } }] } } : {}),
    };
    const { skip, take } = skipTake(p);
    const [items, total] = await repo.listSubscriptions(where, skip, take);
    return paged(items, total, p);
  },

  async approve(admin: Actor, requestId: number, adminNote?: string) {
    const request = await repo.findRequest(requestId);
    if (!request) throw notFound("Request");
    if (request.status !== PlanRequestStatus.PENDING) throw badRequest("Only pending requests can be approved");
    const plan = await prisma.plan.findUniqueOrThrow({ where: { id: request.toPlanId } });

    const result = await prisma.$transaction(async (tx) => {
      const closed = await repo.closeRequest(tx, request.id, PlanRequestStatus.APPROVED, {
        reviewedById: admin.userId,
        reviewedAt: new Date(),
        adminNote,
      });
      const subscription = await switchPlan(tx, request.userId, plan, request.id);
      await notificationsService.notify(
        request.userId,
        {
          type: NotificationType.PLAN_REQUEST_APPROVED,
          title: `Your ${plan.name} plan is now active`,
          body: adminNote ?? undefined,
          link: "/subscription",
        },
        tx,
      );
      return { request: closed, subscription };
    });
    await audit(admin, AuditAction.ADMIN_ACTION, "PlanChangeRequest", request.id, { before: request, after: result.request });
    return result;
  },

  async reject(admin: Actor, requestId: number, adminNote?: string) {
    const request = await repo.findRequest(requestId);
    if (!request) throw notFound("Request");
    if (request.status !== PlanRequestStatus.PENDING) throw badRequest("Only pending requests can be rejected");
    const closed = await prisma.$transaction(async (tx) => {
      const c = await repo.closeRequest(tx, request.id, PlanRequestStatus.REJECTED, {
        reviewedById: admin.userId,
        reviewedAt: new Date(),
        adminNote,
      });
      await notificationsService.notify(
        request.userId,
        {
          type: NotificationType.PLAN_REQUEST_REJECTED,
          title: `Your request for the ${request.toPlan.name} plan was declined`,
          body: adminNote ?? undefined,
          link: "/subscription",
        },
        tx,
      );
      return c;
    });
    await audit(admin, AuditAction.ADMIN_ACTION, "PlanChangeRequest", request.id, { before: request, after: closed });
    return closed;
  },

  /** Admin override: put a user on any plan immediately (closes any pending request). */
  async assignPlan(admin: Actor, userId: number, planId: number, adminNote?: string) {
    const user = await prisma.user.findUnique({ where: { id: userId }, select: { id: true } });
    if (!user) throw notFound("User");
    const plan = await prisma.plan.findUnique({ where: { id: planId } });
    if (!plan) throw notFound("Plan");
    const sub = await prisma.$transaction(async (tx) => {
      const pending = await repo.pendingRequest(userId, tx);
      if (pending) {
        await repo.closeRequest(tx, pending.id, PlanRequestStatus.REJECTED, {
          reviewedById: admin.userId,
          reviewedAt: new Date(),
          adminNote: "Superseded by a manual plan assignment",
        });
      }
      const s = await switchPlan(tx, userId, plan);
      await notificationsService.notify(
        userId,
        { type: NotificationType.SYSTEM, title: `You have been moved to the ${plan.name} plan`, body: adminNote, link: "/subscription" },
        tx,
      );
      return s;
    });
    await audit(admin, AuditAction.ADMIN_ACTION, "Subscription", sub.id, { after: { userId, planId, adminNote } });
    return sub;
  },

  // ── Scheduler ────────────────────────────────────────────────────────────

  /** Move lapsed paid subscriptions back to the default plan. */
  async expireLapsed() {
    const now = new Date();
    const lapsed = await repo.lapsed(now);
    const fallback = await defaultPlan();
    let expired = 0;
    for (const sub of lapsed) {
      await prisma.$transaction(async (tx) => {
        await repo.updateSubscription(tx, sub.id, { status: SubscriptionStatus.EXPIRED, currentKey: null, endedAt: now });
        if (fallback.id !== 0) {
          await repo.createSubscription(tx, {
            userId: sub.userId,
            planId: fallback.id,
            status: SubscriptionStatus.ACTIVE,
            periodStart: now,
            periodEnd: periodEndFor(fallback, now),
          });
        }
        await notificationsService.notify(
          sub.userId,
          {
            type: NotificationType.SUBSCRIPTION_EXPIRED,
            title: `Your ${sub.plan.name} subscription has ended`,
            body: `You are now on the ${fallback.name} plan.`,
            link: "/subscription",
            dedupeKey: `sub:${sub.id}:expired`,
          },
          tx,
        );
      });
      expired++;
    }
    return expired;
  },

  async warnExpiring() {
    const now = new Date();
    const subs = await repo.expiringBetween(now, addDays(now, 3));
    for (const sub of subs) {
      await notificationsService.notify(sub.userId, {
        type: NotificationType.SUBSCRIPTION_EXPIRING,
        title: `Your ${sub.plan.name} plan renews or ends on ${sub.periodEnd!.toISOString().slice(0, 10)}`,
        link: "/subscription",
        dedupeKey: `sub:${sub.id}:expiring`,
      });
    }
    return subs.length;
  },
};
