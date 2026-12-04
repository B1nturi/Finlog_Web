import type { NextFunction, Request, Response } from "express";
import jwt from "jsonwebtoken";
import { env } from "../config/env.ts";
import { forbidden, unauthorized } from "../lib/errors.ts";
import { prisma } from "../lib/prisma.ts";
import { Role } from "../generated/prisma/enums.ts";

export const ACCESS_COOKIE = "fl_at";
export const REFRESH_COOKIE = "fl_rt";

interface AccessPayload {
  sub: string;
  role: Role;
  fid?: string;
}

export function extractBearer(req: Request): string | undefined {
  const header = req.get("authorization");
  if (!header) return undefined;
  return header.toLowerCase().startsWith("bearer ") ? header.slice(7).trim() || undefined : undefined;
}

export function requireAuth(req: Request, _res: Response, next: NextFunction) {
  const token = extractBearer(req) ?? req.cookies?.[ACCESS_COOKIE];
  if (!token) return next(unauthorized());
  try {
    const payload = jwt.verify(token, env.JWT_ACCESS_SECRET, { algorithms: ["HS256"] }) as unknown as AccessPayload;
    req.user = { id: Number(payload.sub), role: payload.role, familyId: payload.fid };
    next();
  } catch (err) {
    next(err instanceof jwt.TokenExpiredError ? unauthorized("Session expired", "TOKEN_EXPIRED") : unauthorized());
  }
}

/** Re-checks the role in the DB so a demoted admin loses access immediately. */
export async function requireAdmin(req: Request, _res: Response, next: NextFunction) {
  if (!req.user) return next(unauthorized());
  const user = await prisma.user.findUnique({ where: { id: req.user.id }, select: { role: true } });
  if (user?.role !== Role.ADMIN) return next(forbidden("Administrator access required"));
  next();
}
