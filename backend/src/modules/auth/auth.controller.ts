import type { CookieOptions, Request, Response } from "express";
import { env } from "../../config/env.ts";
import { ACCESS_COOKIE, REFRESH_COOKIE } from "../../middleware/auth.ts";
import { notFound } from "../../lib/errors.ts";
import { authService, type ClientInfo, type IssuedTokens } from "./auth.service.ts";
import { loginSchema, registerSchema } from "./auth.schemas.ts";
import { entitlements } from "../billing/entitlements.service.ts";

const base: CookieOptions = { httpOnly: true, secure: env.COOKIE_SECURE, sameSite: "lax", domain: env.COOKIE_DOMAIN };
const REFRESH_PATH = "/api/auth";

export function setAuthCookies(res: Response, t: IssuedTokens) {
  res.cookie(ACCESS_COOKIE, t.accessToken, { ...base, path: "/", maxAge: env.ACCESS_TOKEN_TTL_MIN * 60_000 });
  res.cookie(REFRESH_COOKIE, t.refreshToken, { ...base, path: REFRESH_PATH, expires: t.refreshExpiresAt });
}
export function clearAuthCookies(res: Response) {
  res.clearCookie(ACCESS_COOKIE, { ...base, path: "/" });
  res.clearCookie(REFRESH_COOKIE, { ...base, path: REFRESH_PATH });
}
export const clientInfo = (req: Request): ClientInfo => ({ ip: req.ip, userAgent: req.get("user-agent")?.slice(0, 255) });

const isMobileClient = (req: Request) => req.get("x-client-platform")?.toLowerCase() === "mobile";
const mobileTokenFields = (req: Request, t: IssuedTokens) =>
  isMobileClient(req)
    ? { accessToken: t.accessToken, refreshToken: t.refreshToken, refreshExpiresAt: t.refreshExpiresAt.toISOString() }
    : {};
const readRefreshToken = (req: Request): string | undefined => {
  const bodyToken = typeof req.body?.refreshToken === "string" ? req.body.refreshToken.trim() : undefined;
  return bodyToken || req.cookies?.[REFRESH_COOKIE];
};

export const authController = {
  async register(req: Request, res: Response) {
    const { user, tokens } = await authService.register(registerSchema.parse(req.body), clientInfo(req));
    setAuthCookies(res, tokens);
    res.status(201).json({ user, ...mobileTokenFields(req, tokens) });
  },

  async login(req: Request, res: Response) {
    const { user, tokens } = await authService.login(loginSchema.parse(req.body), clientInfo(req));
    setAuthCookies(res, tokens);
    res.json({ user, ...mobileTokenFields(req, tokens) });
  },

  async refresh(req: Request, res: Response) {
    try {
      const tokens = await authService.refresh(readRefreshToken(req), clientInfo(req));
      setAuthCookies(res, tokens);
      res.json({ ok: true, ...mobileTokenFields(req, tokens) });
    } catch (err) {
      clearAuthCookies(res);
      throw err;
    }
  },

  async logout(req: Request, res: Response) {
    await authService.logout(readRefreshToken(req));
    clearAuthCookies(res);
    res.status(204).end();
  },

  /** Current user + effective plan (used by the SPA to boot). */
  async me(req: Request, res: Response) {
    const user = await authService.me(req.user!.id);
    if (!user) throw notFound("User");
    const plan = await entitlements.planFor(user.id);
    res.json({ user, plan });
  },
};
