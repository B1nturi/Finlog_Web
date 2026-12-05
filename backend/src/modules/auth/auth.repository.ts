import { prisma, type Tx } from "../../lib/prisma.ts";

export const publicUserSelect = {
  id: true,
  name: true,
  email: true,
  role: true,
  baseCurrency: true,
  timezone: true,
  emailVerifiedAt: true,
  createdAt: true,
} as const;

export const authRepository = {
  findUserByEmail: (email: string) => prisma.user.findUnique({ where: { email } }),
  findUserById: (id: number) => prisma.user.findUnique({ where: { id }, select: publicUserSelect }),
  createUser: (db: Tx, data: { name: string; email: string; passwordHash: string }) =>
    db.user.create({ data, select: publicUserSelect }),
  touchLogin: (id: number, passwordHash?: string) =>
    prisma.user.update({ where: { id }, data: { lastLoginAt: new Date(), ...(passwordHash ? { passwordHash } : {}) } }),

  createRefreshToken: (data: {
    userId: number;
    tokenHash: string;
    familyId: string;
    expiresAt: Date;
    userAgent?: string;
    ip?: string;
  }) => prisma.refreshToken.create({ data }),
  findRefreshToken: (tokenHash: string) =>
    prisma.refreshToken.findUnique({ where: { tokenHash }, include: { user: { select: { id: true, role: true } } } }),
  markReplaced: (id: number) => prisma.refreshToken.update({ where: { id }, data: { replacedAt: new Date() } }),
  revokeFamily: (familyId: string) =>
    prisma.refreshToken.updateMany({ where: { familyId, revokedAt: null }, data: { revokedAt: new Date() } }),
  revokeAllForUser: (userId: number, exceptFamilyId?: string) =>
    prisma.refreshToken.updateMany({
      where: { userId, revokedAt: null, ...(exceptFamilyId ? { NOT: { familyId: exceptFamilyId } } : {}) },
      data: { revokedAt: new Date() },
    }),
  deleteStale: () =>
    prisma.refreshToken.deleteMany({ where: { expiresAt: { lt: new Date(Date.now() - 7 * 86_400_000) } } }),
};
