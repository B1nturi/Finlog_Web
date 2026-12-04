import { prisma } from "../../lib/prisma.ts";
import { badRequest, notFound } from "../../lib/errors.ts";
import { audit } from "../../lib/audit.ts";
import type { Actor } from "../../lib/context.ts";
import { paged, skipTake, type Pagination } from "../../lib/pagination.ts";
import { addDays } from "../../lib/dates.ts";
import type { Prisma } from "../../generated/prisma/client.ts";
import { AuditAction, PlanRequestStatus, Role, SubscriptionStatus, type AuditAction as AuditActionT } from "../../generated/prisma/enums.ts";

export const adminService = {
  async stats() {
    const since = addDays(new Date(), -30);
    const [users, newUsers, pending, txns30d, byPlan, plans] = await Promise.all([
      prisma.user.count(),
      prisma.user.count({ where: { createdAt: { gte: since } } }),
      prisma.planChangeRequest.count({ where: { status: PlanRequestStatus.PENDING } }),
      prisma.transaction.count({ where: { createdAt: { gte: since } } }),
      prisma.subscription.groupBy({
        by: ["planId"],
        where: { currentKey: 1, status: { in: [SubscriptionStatus.ACTIVE, SubscriptionStatus.CANCELED] } },
        _count: { _all: true },
      }),
      prisma.plan.findMany({ select: { id: true, name: true, price: true } }),
    ]);
    const planMap = new Map(plans.map((p) => [p.id, p]));
    const subscribersByPlan = byPlan.map((r) => ({ plan: planMap.get(r.planId)?.name ?? `#${r.planId}`, count: r._count._all }));
    const paid = byPlan.filter((r) => planMap.get(r.planId)?.price.gt(0)).reduce((a, r) => a + r._count._all, 0);
    return { users, newUsers30d: newUsers, pendingRequests: pending, transactions30d: txns30d, paidSubscribers: paid, subscribersByPlan };
  },

  async listUsers(p: Pagination, search?: string, role?: Role) {
    const where: Prisma.UserWhereInput = {
      ...(role ? { role } : {}),
      ...(search ? { OR: [{ name: { contains: search } }, { email: { contains: search } }] } : {}),
    };
    const [users, total] = await Promise.all([
      prisma.user.findMany({
        where,
        select: {
          id: true, name: true, email: true, role: true, createdAt: true, lastLoginAt: true,
          subscriptions: { where: { currentKey: 1 }, select: { status: true, periodEnd: true, plan: { select: { id: true, name: true } } } },
          _count: { select: { transactions: true, accounts: true } },
        },
        orderBy: { createdAt: "desc" },
        ...skipTake(p),
      }),
      prisma.user.count({ where }),
    ]);
    const items = users.map(({ subscriptions, _count, ...u }) => ({
      ...u,
      subscription: subscriptions[0] ?? null,
      transactionCount: _count.transactions,
      accountCount: _count.accounts,
    }));
    return paged(items, total, p);
  },

  async setRole(admin: Actor, userId: number, role: Role) {
    if (userId === admin.userId && role !== Role.ADMIN) throw badRequest("You cannot remove your own admin role");
    const before = await prisma.user.findUnique({ where: { id: userId }, select: { id: true, role: true } });
    if (!before) throw notFound("User");
    const user = await prisma.user.update({ where: { id: userId }, data: { role }, select: { id: true, role: true } });
    // Force re-login so the new role is reflected in tokens.
    await prisma.refreshToken.updateMany({ where: { userId, revokedAt: null }, data: { revokedAt: new Date() } });
    await audit(admin, AuditAction.ADMIN_ACTION, "User", userId, { before, after: user });
    return user;
  },

  async auditLogs(
    p: Pagination,
    f: { userId?: number; entity?: string; entityId?: number; action?: AuditActionT; from?: Date; to?: Date },
  ) {
    const where: Prisma.AuditLogWhereInput = {
      ...(f.userId ? { userId: f.userId } : {}),
      ...(f.entity ? { entity: f.entity } : {}),
      ...(f.entityId ? { entityId: f.entityId } : {}),
      ...(f.action ? { action: f.action } : {}),
      ...(f.from || f.to ? { createdAt: { ...(f.from ? { gte: f.from } : {}), ...(f.to ? { lt: addDays(f.to, 1) } : {}) } } : {}),
    };
    const [items, total] = await Promise.all([
      prisma.auditLog.findMany({
        where,
        include: { user: { select: { id: true, name: true, email: true } } },
        orderBy: { id: "desc" },
        ...skipTake(p),
      }),
      prisma.auditLog.count({ where }),
    ]);
    return paged(items, total, p);
  },

  /** Distinct entity names for the audit-log filter dropdown. */
  async auditEntities() {
    const rows = await prisma.auditLog.groupBy({ by: ["entity"], _count: { _all: true }, orderBy: { entity: "asc" } });
    return rows.map((r) => r.entity);
  },
};
