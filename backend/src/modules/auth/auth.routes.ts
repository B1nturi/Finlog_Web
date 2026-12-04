import { Router } from "express";
import { requireAuth } from "../../middleware/auth.ts";
import { loginLimiter, registerLimiter } from "../../middleware/rateLimit.ts";
import { authController } from "./auth.controller.ts";

export const authRoutes = Router();

authRoutes.post("/register", registerLimiter, authController.register);
authRoutes.post("/login", loginLimiter, authController.login);
authRoutes.post("/refresh", authController.refresh);
authRoutes.post("/logout", authController.logout);
authRoutes.get("/me", requireAuth, authController.me);
