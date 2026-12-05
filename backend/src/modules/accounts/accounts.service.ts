import { badRequest, notFound } from "../../lib/errors.ts";
import { audit } from "../../lib/audit.ts";
import type { Actor } from "../../lib/context.ts";
import { ZERO, toNum } from "../../lib/money.ts";
import { prisma } from "../../lib/prisma.ts";
import { recordTombstone } from "../../lib/sync.ts";
import { AuditAction } from "../../generated/prisma/enums.ts";
import { entitlements } from "../billing/entitlements.service.ts";
import { accountsRepository as repo } from "./accounts.repository.ts";
import { accountBalances } from "./balance.service.ts";
import type { AccountInput } from "./accounts.schemas.ts";

export const accountsService = {
  async list(userId: number, includeArchived = false) {
    const [accounts, balances] = await Promise.all([repo.list(userId, includeArchived), accountBalances(userId)]);
    const items = accounts.map((a) => ({ ...a, balance: toNum(balances.get(a.id) ?? ZERO) }));
    const total = items
      .filter((a) => !a.archivedAt && !a.excludeFromTotal)
      .reduce((acc, a) => acc.add(balances.get(a.id) ?? ZERO), ZERO);
    return { items, totalBalance: toNum(total) };
  },

  async get(userId: number, id: number) {
    const account = await repo.findOwned(userId, id);
    if (!account) throw notFound("Account");
    return account;
  },

  async create(actor: Actor, input: AccountInput) {
    if (input.clientId) {
      const existing = await prisma.account.findUnique({
        where: { userId_clientId: { userId: actor.userId, clientId: input.clientId } },
      });
      if (existing) return existing;
    }
    await entitlements.assertCanCreate(actor.userId, "accounts");
    const account = await repo.create({ ...input, userId: actor.userId });
    await audit(actor, AuditAction.CREATE, "Account", account.id, { after: account });
    return account;
  },

  async update(actor: Actor, id: number, input: AccountInput) {
    const before = await accountsService.get(actor.userId, id);
    const { clientId: _ignored, ...updateData } = input;
    const account = await repo.update(id, updateData);
    await audit(actor, AuditAction.UPDATE, "Account", id, { before, after: account });
    return account;
  },

  /**
   * Accounts with history are archived (hidden from pickers, kept in reports);
   * unused accounts are deleted outright.
   */
  async remove(actor: Actor, id: number) {
    const before = await accountsService.get(actor.userId, id);
    const usage = await repo.usage(id);
    if (usage.txns > 0 || usage.rules > 0 || usage.goals > 0) {
      if (before.archivedAt) throw badRequest("Account is already archived");
      await repo.deactivateRules(id);
      const archived = await repo.update(id, { archivedAt: new Date(), liveKey: null });
      await audit(actor, AuditAction.ARCHIVE, "Account", id, { before, after: archived });
      return { archived: true, deleted: false };
    }
    await repo.delete(id);
    await recordTombstone(actor.userId, "account", id);
    await audit(actor, AuditAction.DELETE, "Account", id, { before });
    return { archived: false, deleted: true };
  },

  async restore(actor: Actor, id: number) {
    const before = await accountsService.get(actor.userId, id);
    if (!before.archivedAt) throw badRequest("Account is not archived");
    await entitlements.assertCanCreate(actor.userId, "accounts");
    // liveKey=1 re-enters the live-name unique index → 409 if the name is now taken.
    const account = await repo.update(id, { archivedAt: null, liveKey: 1 });
    await audit(actor, AuditAction.UPDATE, "Account", id, { before, after: account });
    return account;
  },
};
