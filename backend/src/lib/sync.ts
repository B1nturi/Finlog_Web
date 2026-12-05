import { z } from "zod";
import { prisma } from "./prisma.ts";

export type SyncEntity = "account" | "category" | "contact" | "tag" | "transaction" | "budget" | "goal" | "deposit";

export const zClientId = z.preprocess(
  (v) => (v === "" || v === null ? undefined : v),
  z.string().uuid("Invalid clientId UUID").optional(),
);

/**
 * Records a hard delete so offline mobile clients can prune the row on their next
 * incremental `/api/sync?since=...` pull.
 */
export async function recordTombstone(userId: number, entity: SyncEntity, entityId: number) {
  await prisma.syncTombstone.create({ data: { userId, entity, entityId } });
}

