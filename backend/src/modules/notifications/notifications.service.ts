import { prisma, type Tx } from "../../lib/prisma.ts";
import { PrismaClientKnownRequestError } from "../../generated/prisma/internal/prismaNamespace.ts";
import type { NotificationType } from "../../generated/prisma/enums.ts";
import type { Pagination } from "../../lib/pagination.ts";
import { paged, skipTake } from "../../lib/pagination.ts";
import { notFound } from "../../lib/errors.ts";

export interface NotifyInput {
  type: NotificationType;
  title: string;
  body?: string;
  link?: string;
  /** Same (user, dedupeKey) is only ever delivered once. */
  dedupeKey?: string;
}

export const notificationsService = {
  /** Create a notification; silently ignores duplicates by dedupeKey. Returns true if created. */
  async notify(userId: number, input: NotifyInput, db: Tx | typeof prisma = prisma): Promise<boolean> {
    try {
      await db.notification.create({ data: { userId, ...input } });
      return true;
    } catch (err) {
      if (err instanceof PrismaClientKnownRequestError && err.code === "P2002") return false;
      throw err;
    }
  },

  async list(userId: number, p: Pagination, unreadOnly: boolean) {
    const where = { userId, ...(unreadOnly ? { readAt: null } : {}) };
    const [items, total, unread] = await Promise.all([
      prisma.notification.findMany({ where, orderBy: { createdAt: "desc" }, ...skipTake(p) }),
      prisma.notification.count({ where }),
      prisma.notification.count({ where: { userId, readAt: null } }),
    ]);
    return { ...paged(items, total, p), unread };
  },

  unreadCount: (userId: number) => prisma.notification.count({ where: { userId, readAt: null } }),

  async markRead(userId: number, id: number) {
    const res = await prisma.notification.updateMany({ where: { id, userId, readAt: null }, data: { readAt: new Date() } });
    if (res.count === 0 && !(await prisma.notification.findFirst({ where: { id, userId } }))) throw notFound("Notification");
  },

  markAllRead: (userId: number) =>
    prisma.notification.updateMany({ where: { userId, readAt: null }, data: { readAt: new Date() } }),

  async remove(userId: number, id: number) {
    const res = await prisma.notification.deleteMany({ where: { id, userId } });
    if (res.count === 0) throw notFound("Notification");
  },

  /** Housekeeping: drop read notifications older than 90 days. */
  purgeOld: () =>
    prisma.notification.deleteMany({
      where: { readAt: { not: null }, createdAt: { lt: new Date(Date.now() - 90 * 86_400_000) } },
    }),
};
