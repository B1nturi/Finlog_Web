import { Router, type Request, type Response } from "express";
import { z } from "zod";
import { actorOf } from "../../lib/context.ts";
import { DEFAULT_TIMEZONE, isValidTimeZone } from "../../lib/dates.ts";
import { REFRESH_COOKIE } from "../../middleware/auth.ts";
import { passwordSchema } from "../auth/auth.schemas.ts";
import { authService } from "../auth/auth.service.ts";
import { clearAuthCookies } from "../auth/auth.controller.ts";
import { profileService } from "./profile.service.ts";

const profileInput = z.object({
  name: z.string().trim().min(1).max(120),
  email: z.string().trim().toLowerCase().email().max(191),
  baseCurrency: z.string().trim().length(3).toUpperCase().default("BDT"),
  timezone: z.string().trim().min(1).max(64).refine(isValidTimeZone, "Invalid timezone").default(DEFAULT_TIMEZONE),
});
const passwordInput = z
  .object({ currentPassword: z.string().min(1), newPassword: passwordSchema, confirmPassword: z.string() })
  .refine((v) => v.newPassword === v.confirmPassword, { path: ["confirmPassword"], message: "Passwords do not match" });
const deleteInput = z.object({ password: z.string().min(1, "Enter your password to confirm") });

const controller = {
  async update(req: Request, res: Response) {
    res.json(await profileService.update(actorOf(req), profileInput.parse(req.body)));
  },
  async changePassword(req: Request, res: Response) {
    const { currentPassword, newPassword } = passwordInput.parse(req.body);
    const family = req.user?.familyId ?? (await authService.currentFamily(req.cookies?.[REFRESH_COOKIE]));
    await profileService.changePassword(actorOf(req), currentPassword, newPassword, family);
    res.status(204).end();
  },
  async remove(req: Request, res: Response) {
    await profileService.deleteAccount(actorOf(req), deleteInput.parse(req.body).password);
    clearAuthCookies(res);
    res.status(204).end();
  },
};

export const profileRoutes = Router();
profileRoutes.put("/", controller.update);
profileRoutes.put("/password", controller.changePassword);
profileRoutes.delete("/", controller.remove);
