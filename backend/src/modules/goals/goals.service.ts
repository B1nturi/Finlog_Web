import { prisma } from "../../lib/prisma.ts";
import { badRequest, invalid, notFound } from "../../lib/errors.ts";
import { audit } from "../../lib/audit.ts";
import type { Actor } from "../../lib/context.ts";
import { ZERO, dec, toNum } from "../../lib/money.ts";
import { todayUtc } from "../../lib/dates.ts";
import { AuditAction, NotificationType } from "../../generated/prisma/enums.ts";
import { recordTombstone } from "../../lib/sync.ts";
import { entitlements } from "../billing/entitlements.service.ts";
import { notificationsService } from "../notifications/notifications.service.ts";
import { accountBalances } from "../accounts/balance.service.ts";

export interface GoalInput {
  name: string;
  targetAmount: string;
  accountId?: number | null;
  savedAmount?: string;
  targetDate?: Date | null;
  color?: string | null;
  icon?: string | null;
  clientId?: string;
}

async function validateAccount(userId: number, accountId?: number | null) {
  if (!accountId) return;
  const a = await prisma.account.findFirst({ where: { id: accountId, userId, archivedAt: null } });
  if (!a) throw invalid("accountId", "Account not found");
}

export const goalsService = {
  /** Goals with live progress. Linked goals track their account's balance. */
  async list(userId: number) {
    const [goals, balances] = await Promise.all([
      prisma.savingsGoal.findMany({
        where: { userId },
        include: { account: { select: { id: true, name: true, color: true } } },
        orderBy: [{ achievedAt: "asc" }, { targetDate: "asc" }, { createdAt: "asc" }],
      }),
      accountBalances(userId),
    ]);
    const today = todayUtc();
    const items = [];
    for (const g of goals) {
      const current = g.accountId ? (balances.get(g.accountId) ?? ZERO) : g.savedAmount;
      const pct = g.targetAmount.gt(0) ? current.div(g.targetAmount).mul(100).toNumber() : 0;
      let achievedAt = g.achievedAt;
      if (!achievedAt && current.gte(g.targetAmount)) {
        achievedAt = new Date();
        await prisma.savingsGoal.update({ where: { id: g.id }, data: { achievedAt } });
        await notificationsService.notify(userId, {
          type: NotificationType.GOAL_REACHED,
          title: `Goal reached: ${g.name} 🎉`,
          link: "/goals",
          dedupeKey: `goal:${g.id}:reached`,
        });
      }
      const monthsLeft = g.targetDate
        ? Math.max(0, (g.targetDate.getUTCFullYear() - today.getUTCFullYear()) * 12 + g.targetDate.getUTCMonth() - today.getUTCMonth())
        : null;
      const remaining = g.targetAmount.sub(current);
      items.push({
        ...g,
        achievedAt,
        current: toNum(current),
        remaining: toNum(remaining.gt(0) ? remaining : ZERO),
        percentage: Math.min(100, Math.max(0, Math.round(pct))),
        monthlyNeeded: monthsLeft && remaining.gt(0) ? toNum(remaining.div(monthsLeft)) : null,
        isOverdue: !!g.targetDate && g.targetDate < today && !achievedAt,
      });
    }
    return items;
  },

  async create(actor: Actor, input: GoalInput) {
    if (input.clientId) {
      const existing = await prisma.savingsGoal.findUnique({
        where: { userId_clientId: { userId: actor.userId, clientId: input.clientId } },
      });
      if (existing) return existing;
    }
    await entitlements.assertCanCreate(actor.userId, "goals");
    await validateAccount(actor.userId, input.accountId);
    const goal = await prisma.savingsGoal.create({
      data: { ...input, accountId: input.accountId ?? null, savedAmount: input.accountId ? "0" : (input.savedAmount ?? "0"), userId: actor.userId },
    });
    await audit(actor, AuditAction.CREATE, "SavingsGoal", goal.id, { after: goal });
    return goal;
  },

  async update(actor: Actor, id: number, input: GoalInput) {
    const before = await prisma.savingsGoal.findFirst({ where: { id, userId: actor.userId } });
    if (!before) throw notFound("Goal");
    await validateAccount(actor.userId, input.accountId);
    const { clientId: _ignored, ...updateData } = input;
    const goal = await prisma.savingsGoal.update({
      where: { id },
      data: {
        ...updateData,
        accountId: input.accountId ?? null,
        // Re-evaluate achievement if the target moved.
        achievedAt: dec(input.targetAmount).eq(before.targetAmount) ? before.achievedAt : null,
      },
    });
    await audit(actor, AuditAction.UPDATE, "SavingsGoal", id, { before, after: goal });
    return goal;
  },

  /** Add (or withdraw, if negative) money on a manually tracked goal. */
  async contribute(actor: Actor, id: number, amount: string) {
    const before = await prisma.savingsGoal.findFirst({ where: { id, userId: actor.userId } });
    if (!before) throw notFound("Goal");
    if (before.accountId) throw badRequest("This goal tracks an account balance — record a transfer into that account instead");
    const next = before.savedAmount.add(amount);
    if (next.lt(0)) throw invalid("amount", "You cannot withdraw more than has been saved");
    const goal = await prisma.savingsGoal.update({ where: { id }, data: { savedAmount: next } });
    await audit(actor, AuditAction.UPDATE, "SavingsGoal", id, { before, after: goal });
    return goal;
  },

  async remove(actor: Actor, id: number) {
    const before = await prisma.savingsGoal.findFirst({ where: { id, userId: actor.userId } });
    if (!before) throw notFound("Goal");
    await prisma.savingsGoal.delete({ where: { id } });
    await recordTombstone(actor.userId, "goal", id);
    await audit(actor, AuditAction.DELETE, "SavingsGoal", id, { before });
  },
};
