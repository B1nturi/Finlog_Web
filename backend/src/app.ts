import express, { Router } from "express";
import helmet from "helmet";
import cors from "cors";
import cookieParser from "cookie-parser";
import { pinoHttp } from "pino-http";
import { env } from "./config/env.ts";
import { logger } from "./lib/logger.ts";
import { prisma } from "./lib/prisma.ts";
import { Decimal } from "./lib/money.ts";
import { requireAdmin, requireAuth } from "./middleware/auth.ts";
import { csrfGuard } from "./middleware/csrf.ts";
import { apiLimiter } from "./middleware/rateLimit.ts";
import { errorHandler, notFoundHandler } from "./middleware/error.ts";
import { authRoutes } from "./modules/auth/auth.routes.ts";
import { profileRoutes } from "./modules/profile/profile.routes.ts";
import { publicPlanRoutes } from "./modules/plans/plans.routes.ts";
import { billingRoutes } from "./modules/billing/billing.routes.ts";
import { accountRoutes } from "./modules/accounts/accounts.routes.ts";
import { categoryRoutes } from "./modules/categories/categories.routes.ts";
import { contactRoutes } from "./modules/contacts/contacts.routes.ts";
import { tagRoutes } from "./modules/tags/tags.routes.ts";
import { transactionRoutes } from "./modules/transactions/transactions.routes.ts";
import { attachmentRoutes } from "./modules/attachments/attachments.routes.ts";
import { debtRoutes } from "./modules/debts/debts.routes.ts";
import { budgetRoutes } from "./modules/budgets/budgets.routes.ts";
import { goalRoutes } from "./modules/goals/goals.routes.ts";
import { depositRoutes } from "./modules/deposits/deposits.routes.ts";
import { recurringRoutes } from "./modules/recurring/recurring.routes.ts";
import { dashboardRoutes } from "./modules/dashboard/dashboard.routes.ts";
import { importExportRoutes } from "./modules/importExport/importExport.routes.ts";
import { notificationRoutes } from "./modules/notifications/notifications.routes.ts";
import { syncRoutes } from "./modules/sync/sync.routes.ts";
import { adminRoutes } from "./modules/admin/admin.routes.ts";

export function createApp() {
  const app = express();
  app.disable("x-powered-by");
  app.set("trust proxy", env.TRUST_PROXY); // behind Nginx Proxy Manager / Traefik

  // Money: serialize Prisma Decimals as JSON numbers (4dp max) instead of strings.
  app.set("json replacer", function (this: Record<string, unknown>, key: string, value: unknown) {
    const raw = this[key];
    return raw instanceof Decimal ? raw.toDecimalPlaces(4).toNumber() : value;
  });

  app.use(helmet({ crossOriginResourcePolicy: { policy: "same-site" } }));
  app.use(cors({ origin: env.corsOrigins, credentials: true }));
  app.use(express.json({ limit: "1mb" }));
  app.use(cookieParser());
  app.use(pinoHttp({ logger, autoLogging: { ignore: (req) => req.url === "/api/health" } }));

  app.get("/api/health", async (_req, res) => {
    try {
      await Promise.race([
        prisma.$queryRaw`SELECT 1`,
        new Promise((_, reject) => setTimeout(() => reject(new Error("db timeout")), 3_000)),
      ]);
      res.json({ status: "ok", db: "up", time: new Date().toISOString() });
    } catch {
      res.status(503).json({ status: "degraded", db: "down" });
    }
  });

  const api = Router();
  api.use(apiLimiter, csrfGuard);

  // Public
  api.use("/auth", authRoutes);
  api.use("/plans", publicPlanRoutes);

  // Authenticated
  api.use(requireAuth);
  api.use("/profile", profileRoutes);
  api.use("/billing", billingRoutes);
  api.use("/dashboard", dashboardRoutes);
  api.use("/accounts", accountRoutes);
  api.use("/categories", categoryRoutes);
  api.use("/contacts", contactRoutes);
  api.use("/tags", tagRoutes);
  api.use("/transactions", transactionRoutes);
  api.use("/attachments", attachmentRoutes);
  api.use("/debts", debtRoutes);
  api.use("/budgets", budgetRoutes);
  api.use("/goals", goalRoutes);
  api.use("/deposits", depositRoutes);
  api.use("/recurring", recurringRoutes);
  api.use("/io", importExportRoutes);
  api.use("/notifications", notificationRoutes);
  api.use("/sync", syncRoutes);
  api.use("/admin", requireAdmin, adminRoutes);

  app.use("/api", api);
  app.use(notFoundHandler);
  app.use(errorHandler);
  return app;
}
