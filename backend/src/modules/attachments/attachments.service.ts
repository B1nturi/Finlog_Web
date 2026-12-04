import fs from "node:fs";
import { prisma } from "../../lib/prisma.ts";
import { badRequest, notFound } from "../../lib/errors.ts";
import { audit } from "../../lib/audit.ts";
import type { Actor } from "../../lib/context.ts";
import { absolutePathFor, removeFile, storageKeyFor } from "../../lib/storage.ts";
import { AuditAction } from "../../generated/prisma/enums.ts";

const MAX_PER_TRANSACTION = 10;

export const attachmentsService = {
  async assertTransactionOwned(userId: number, transactionId: number) {
    const t = await prisma.transaction.findFirst({ where: { id: transactionId, userId }, select: { id: true } });
    if (!t) throw notFound("Transaction");
  },

  async add(actor: Actor, transactionId: number, files: Express.Multer.File[]) {
    try {
      await attachmentsService.assertTransactionOwned(actor.userId, transactionId);
      const existing = await prisma.attachment.count({ where: { transactionId } });
      if (existing + files.length > MAX_PER_TRANSACTION) {
        throw badRequest(`A transaction can have at most ${MAX_PER_TRANSACTION} attachments`);
      }
      const created = await prisma.$transaction(
        files.map((f) =>
          prisma.attachment.create({
            data: {
              userId: actor.userId,
              transactionId,
              storageKey: storageKeyFor(f.path),
              originalName: f.originalname.slice(0, 255),
              mimeType: f.mimetype,
              sizeBytes: f.size,
            },
            select: { id: true, originalName: true, mimeType: true, sizeBytes: true, createdAt: true },
          }),
        ),
      );
      await audit(actor, AuditAction.CREATE, "Attachment", transactionId, { after: created });
      return created;
    } catch (err) {
      // Don't leave orphaned files behind if anything failed.
      await Promise.all(files.map((f) => fs.promises.rm(f.path, { force: true })));
      throw err;
    }
  },

  async open(userId: number, id: number) {
    const a = await prisma.attachment.findFirst({ where: { id, userId } });
    if (!a) throw notFound("Attachment");
    const abs = absolutePathFor(a.storageKey);
    if (!fs.existsSync(abs)) throw notFound("File");
    return { ...a, absolutePath: abs };
  },

  async remove(actor: Actor, id: number) {
    const a = await prisma.attachment.findFirst({ where: { id, userId: actor.userId } });
    if (!a) throw notFound("Attachment");
    await prisma.attachment.delete({ where: { id } });
    await removeFile(a.storageKey).catch(() => undefined);
    await audit(actor, AuditAction.DELETE, "Attachment", id, { before: a });
  },
};
