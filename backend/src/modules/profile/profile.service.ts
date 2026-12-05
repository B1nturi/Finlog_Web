import fs from "node:fs";
import path from "node:path";
import { prisma } from "../../lib/prisma.ts";
import { conflict, invalid, notFound } from "../../lib/errors.ts";
import { audit } from "../../lib/audit.ts";
import type { Actor } from "../../lib/context.ts";
import { STORAGE_ROOT } from "../../lib/storage.ts";
import { AuditAction } from "../../generated/prisma/enums.ts";
import { authRepository, publicUserSelect } from "../auth/auth.repository.ts";
import { hashPassword, verifyPassword } from "../auth/auth.service.ts";

export const profileService = {
  async update(actor: Actor, input: { name: string; email: string; baseCurrency: string; timezone?: string }) {
    const before = await prisma.user.findUnique({ where: { id: actor.userId }, select: publicUserSelect });
    if (!before) throw notFound("User");
    if (input.email !== before.email) {
      const taken = await prisma.user.findUnique({ where: { email: input.email }, select: { id: true } });
      if (taken) throw conflict("That email is already in use");
    }
    const user = await prisma.user.update({
      where: { id: actor.userId },
      data: { ...input, ...(input.email !== before.email ? { emailVerifiedAt: null } : {}) },
      select: publicUserSelect,
    });
    await audit(actor, AuditAction.UPDATE, "User", actor.userId, { before, after: user });
    return user;
  },

  /** Changing the password signs out every other session. */
  async changePassword(actor: Actor, currentPassword: string, newPassword: string, keepFamilyId?: string) {
    const user = await prisma.user.findUnique({ where: { id: actor.userId } });
    if (!user) throw notFound("User");
    if (!(await verifyPassword(currentPassword, user.passwordHash))) throw invalid("currentPassword", "Current password is incorrect");
    await prisma.user.update({ where: { id: user.id }, data: { passwordHash: await hashPassword(newPassword) } });
    await authRepository.revokeAllForUser(user.id, keepFamilyId);
    await audit(actor, AuditAction.UPDATE, "User", user.id, { after: { passwordChanged: true } });
  },

  /**
   * Permanently deletes the user and all their data. Transactions are removed
   * first because they RESTRICT-reference accounts and contacts.
   */
  async deleteAccount(actor: Actor, password: string) {
    const user = await prisma.user.findUnique({ where: { id: actor.userId } });
    if (!user) throw notFound("User");
    if (!(await verifyPassword(password, user.passwordHash))) throw invalid("password", "Password is incorrect");
    await prisma.$transaction(
      async (tx) => {
        await tx.transaction.updateMany({ where: { userId: user.id }, data: { loanId: null } });
        await tx.transaction.deleteMany({ where: { userId: user.id } });
        await tx.recurringRule.deleteMany({ where: { userId: user.id } });
        await tx.savingsGoal.deleteMany({ where: { userId: user.id } });
        await tx.user.delete({ where: { id: user.id } });
      },
      { timeout: 60_000 },
    );
    await fs.promises.rm(path.join(STORAGE_ROOT, "attachments", String(user.id)), { recursive: true, force: true });
    await audit(null, AuditAction.DELETE, "User", user.id, { before: { id: user.id, email: user.email } });
  },
};
