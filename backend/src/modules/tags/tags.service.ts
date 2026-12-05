import { prisma } from "../../lib/prisma.ts";
import { notFound } from "../../lib/errors.ts";
import { audit } from "../../lib/audit.ts";
import type { Actor } from "../../lib/context.ts";
import { AuditAction } from "../../generated/prisma/enums.ts";
import { recordTombstone } from "../../lib/sync.ts";

export interface TagInput {
  name: string;
  color?: string | null;
  clientId?: string;
}

export const tagsRepository = {
  list: (userId: number) =>
    prisma.tag.findMany({
      where: { userId },
      orderBy: { name: "asc" },
      include: { _count: { select: { transactions: true } } },
    }),
  findOwned: (userId: number, id: number) => prisma.tag.findFirst({ where: { id, userId } }),
  create: (userId: number, data: TagInput) => prisma.tag.create({ data: { ...data, userId } }),
  update: (id: number, data: TagInput) => prisma.tag.update({ where: { id }, data }),
  delete: (id: number) => prisma.tag.delete({ where: { id } }),
};

export const tagsService = {
  async list(userId: number) {
    const tags = await tagsRepository.list(userId);
    return tags.map(({ _count, ...t }) => ({ ...t, transactionCount: _count.transactions }));
  },
  async create(actor: Actor, input: TagInput) {
    if (input.clientId) {
      const existing = await prisma.tag.findUnique({
        where: { userId_clientId: { userId: actor.userId, clientId: input.clientId } },
      });
      if (existing) return existing;
    }
    const tag = await tagsRepository.create(actor.userId, input);
    await audit(actor, AuditAction.CREATE, "Tag", tag.id, { after: tag });
    return tag;
  },
  async update(actor: Actor, id: number, input: TagInput) {
    const before = await tagsRepository.findOwned(actor.userId, id);
    if (!before) throw notFound("Tag");
    const { clientId: _ignored, ...updateData } = input;
    const tag = await tagsRepository.update(id, updateData);
    await audit(actor, AuditAction.UPDATE, "Tag", id, { before, after: tag });
    return tag;
  },
  /** Removing a tag only unlinks it from transactions (join rows cascade). */
  async remove(actor: Actor, id: number) {
    const before = await tagsRepository.findOwned(actor.userId, id);
    if (!before) throw notFound("Tag");
    await tagsRepository.delete(id);
    await recordTombstone(actor.userId, "tag", id);
    await audit(actor, AuditAction.DELETE, "Tag", id, { before });
  },
};
