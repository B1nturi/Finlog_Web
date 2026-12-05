import { badRequest, notFound } from "../../lib/errors.ts";
import { audit } from "../../lib/audit.ts";
import type { Actor } from "../../lib/context.ts";
import { prisma } from "../../lib/prisma.ts";
import { recordTombstone } from "../../lib/sync.ts";
import { AuditAction } from "../../generated/prisma/enums.ts";
import { entitlements } from "../billing/entitlements.service.ts";
import { debtsService } from "../debts/debts.service.ts";
import { contactsRepository as repo } from "./contacts.repository.ts";
import type { ContactInput } from "./contacts.schemas.ts";

export const contactsService = {
  /** Contacts with their debt/loan balance — 2 queries total (no per-contact N+1). */
  async list(userId: number, includeArchived = false, search?: string) {
    const [contacts, summaries] = await Promise.all([
      repo.list(userId, includeArchived, search),
      debtsService.summariesByContact(userId),
    ]);
    return contacts.map((c) => ({ ...c, debt: summaries.get(c.id) ?? debtsService.emptySummary() }));
  },

  async get(userId: number, id: number) {
    const contact = await repo.findOwned(userId, id);
    if (!contact) throw notFound("Contact");
    return contact;
  },

  async detail(userId: number, id: number) {
    const contact = await contactsService.get(userId, id);
    const [summaries, loans] = await Promise.all([
      debtsService.summariesByContact(userId, id),
      debtsService.loans(userId, { contactId: id }),
    ]);
    return { ...contact, debt: summaries.get(id) ?? debtsService.emptySummary(), loans };
  },

  async create(actor: Actor, input: ContactInput) {
    if (input.clientId) {
      const existing = await prisma.contact.findUnique({
        where: { userId_clientId: { userId: actor.userId, clientId: input.clientId } },
      });
      if (existing) return existing;
    }
    await entitlements.assertCanCreate(actor.userId, "contacts");
    const contact = await repo.create({ ...input, userId: actor.userId });
    await audit(actor, AuditAction.CREATE, "Contact", contact.id, { after: contact });
    return contact;
  },

  async update(actor: Actor, id: number, input: ContactInput) {
    const before = await contactsService.get(actor.userId, id);
    const { clientId: _ignored, ...updateData } = input;
    const contact = await repo.update(id, updateData);
    await audit(actor, AuditAction.UPDATE, "Contact", id, { before, after: contact });
    return contact;
  },

  async remove(actor: Actor, id: number) {
    const before = await contactsService.get(actor.userId, id);
    if ((await repo.txnCount(id)) > 0) {
      if (before.archivedAt) throw badRequest("Contact is already archived");
      const archived = await repo.update(id, { archivedAt: new Date(), liveKey: null });
      await audit(actor, AuditAction.ARCHIVE, "Contact", id, { before, after: archived });
      return { archived: true, deleted: false };
    }
    await repo.delete(id);
    await recordTombstone(actor.userId, "contact", id);
    await audit(actor, AuditAction.DELETE, "Contact", id, { before });
    return { archived: false, deleted: true };
  },

  async restore(actor: Actor, id: number) {
    const before = await contactsService.get(actor.userId, id);
    if (!before.archivedAt) throw badRequest("Contact is not archived");
    await entitlements.assertCanCreate(actor.userId, "contacts");
    const contact = await repo.update(id, { archivedAt: null, liveKey: 1 });
    await audit(actor, AuditAction.UPDATE, "Contact", id, { before, after: contact });
    return contact;
  },
};
