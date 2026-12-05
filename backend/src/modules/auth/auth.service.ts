import crypto from "node:crypto";
import bcrypt from "bcryptjs";
import jwt from "jsonwebtoken";
import { env } from "../../config/env.ts";
import { prisma } from "../../lib/prisma.ts";
import { conflict, unauthorized } from "../../lib/errors.ts";
import { audit } from "../../lib/audit.ts";
import { AuditAction, type Role } from "../../generated/prisma/enums.ts";
import { authRepository } from "./auth.repository.ts";
import { billingService } from "../billing/billing.service.ts";
import { seedStarterCategories } from "../categories/starterCategories.ts";

const BCRYPT_ROUNDS = 12;
// Keeps login timing constant when the email does not exist.
const DUMMY_HASH = bcrypt.hashSync("not-a-real-password", 10);

export const sha256 = (v: string) => crypto.createHash("sha256").update(v).digest("hex");

/** Laravel stores bcrypt as $2y$ — the same algorithm as $2b$. */
export const normalizeBcrypt = (hash: string) => (hash.startsWith("$2y$") ? `$2b$${hash.slice(4)}` : hash);
export const hashPassword = (plain: string) => bcrypt.hash(plain, BCRYPT_ROUNDS);
export const verifyPassword = (plain: string, hash: string) => bcrypt.compare(plain, normalizeBcrypt(hash));

export interface ClientInfo {
  ip?: string;
  userAgent?: string;
}
export interface IssuedTokens {
  accessToken: string;
  refreshToken: string;
  refreshExpiresAt: Date;
  familyId: string;
}

function signAccess(userId: number, role: Role, familyId: string) {
  return jwt.sign({ role, fid: familyId }, env.JWT_ACCESS_SECRET, {
    algorithm: "HS256",
    subject: String(userId),
    expiresIn: env.ACCESS_TOKEN_TTL_MIN * 60,
  });
}

async function issueTokens(
  userId: number,
  role: Role,
  client: ClientInfo,
  familyId: string = crypto.randomUUID(),
): Promise<IssuedTokens> {
  const refreshToken = crypto.randomBytes(48).toString("base64url");
  const refreshExpiresAt = new Date(Date.now() + env.REFRESH_TOKEN_TTL_DAYS * 86_400_000);
  await authRepository.createRefreshToken({
    userId,
    tokenHash: sha256(refreshToken),
    familyId,
    expiresAt: refreshExpiresAt,
    userAgent: client.userAgent,
    ip: client.ip,
  });
  return { accessToken: signAccess(userId, role, familyId), refreshToken, refreshExpiresAt, familyId };
}

export const authService = {
  async register(input: { name: string; email: string; password: string }, client: ClientInfo) {
    if (await authRepository.findUserByEmail(input.email)) throw conflict("An account with this email already exists");
    const passwordHash = await hashPassword(input.password);
    const user = await prisma.$transaction(async (tx) => {
      const created = await authRepository.createUser(tx, { name: input.name, email: input.email, passwordHash });
      await billingService.startDefaultSubscription(tx, created.id);
      await seedStarterCategories(tx, created.id);
      return created;
    });
    await audit({ userId: user.id, role: user.role, ...client }, AuditAction.CREATE, "User", user.id, { after: user });
    return { user, tokens: await issueTokens(user.id, user.role, client) };
  },

  async login(input: { email: string; password: string }, client: ClientInfo) {
    const user = await authRepository.findUserByEmail(input.email);
    const ok = await bcrypt.compare(input.password, user ? normalizeBcrypt(user.passwordHash) : DUMMY_HASH);
    if (!user || !ok) throw unauthorized("Invalid email or password", "INVALID_CREDENTIALS");

    // Transparently upgrade legacy Laravel $2y$ hashes on first login.
    const upgraded = user.passwordHash.startsWith("$2y$") ? normalizeBcrypt(user.passwordHash) : undefined;
    await authRepository.touchLogin(user.id, upgraded);
    await audit({ userId: user.id, role: user.role, ...client }, AuditAction.LOGIN, "User", user.id);
    const publicUser = await authRepository.findUserById(user.id);
    return { user: publicUser!, tokens: await issueTokens(user.id, user.role, client) };
  },

  /** Rotating refresh tokens with reuse (theft) detection. */
  async refresh(rawToken: string | undefined, client: ClientInfo) {
    if (!rawToken) throw unauthorized("No refresh token", "NO_REFRESH");
    const record = await authRepository.findRefreshToken(sha256(rawToken));
    if (!record) throw unauthorized("Invalid session", "INVALID_REFRESH");
    if (record.revokedAt || record.replacedAt) {
      await authRepository.revokeFamily(record.familyId);
      throw unauthorized("Session revoked", "REFRESH_REUSED");
    }
    if (record.expiresAt < new Date()) throw unauthorized("Session expired", "REFRESH_EXPIRED");
    await authRepository.markReplaced(record.id);
    return issueTokens(record.user.id, record.user.role, client, record.familyId);
  },

  async logout(rawToken: string | undefined) {
    if (!rawToken) return;
    const record = await authRepository.findRefreshToken(sha256(rawToken));
    if (record) await authRepository.revokeFamily(record.familyId);
  },

  /** Family id of the caller's current session (used to keep it alive on password change). */
  async currentFamily(rawToken: string | undefined) {
    if (!rawToken) return undefined;
    return (await authRepository.findRefreshToken(sha256(rawToken)))?.familyId;
  },

  me: (userId: number) => authRepository.findUserById(userId),
};
