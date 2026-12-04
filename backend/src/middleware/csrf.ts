import type { NextFunction, Request, Response } from "express";
import { AppError } from "../lib/errors.ts";

const SAFE = new Set(["GET", "HEAD", "OPTIONS"]);

/**
 * CSRF defence for cookie auth: every state-changing request must carry a custom
 * header. Browsers cannot attach custom headers cross-site without a CORS
 * preflight, which our CORS allow-list rejects. Combined with SameSite=Lax cookies.
 */
export function csrfGuard(req: Request, _res: Response, next: NextFunction) {
  if (SAFE.has(req.method)) return next();
  if (req.get("x-requested-with") !== "finlog") {
    return next(new AppError(403, "CSRF", "Missing X-Requested-With header"));
  }
  next();
}
