import { prisma, type Tx } from "./prisma.ts";
import { logger } from "./logger.ts";
import type { Actor } from "./context.ts";
import type { AuditAction } from "../generated/prisma/enums.ts";

/** JSON-safe snapshot (Decimal → string, Date → ISO). */
const snapshot = (v: unknown) => (v == null ? undefined : JSON.parse(JSON.stringify(v)));

export async function audit(
  actor: Actor | null,
  action: AuditAction,
  entity: string,
  entityId: number | null,
  changes: { before?: unknown; after?: unknown } = {},
  db: Tx | typeof prisma = prisma,
) {
  try {
    await db.auditLog.create({
      data: {
        userId: actor?.userId ?? null,
        action,
        entity,
        entityId,
        before: snapshot(changes.before),
        after: snapshot(changes.after),
        ip: actor?.ip,
        userAgent: actor?.userAgent,
      },
    });
  } catch (err) {
    // Auditing must never break the business operation.
    logger.error({ err, entity, entityId }, "audit log write failed");
  }
}
