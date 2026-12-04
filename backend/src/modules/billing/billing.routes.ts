import { Router } from "express";
import { billingController as c } from "./billing.controller.ts";

/** /api/billing — the signed-in user's subscription. */
export const billingRoutes = Router();
billingRoutes.get("/", c.overview);
billingRoutes.post("/requests", c.requestChange);
billingRoutes.post("/requests/withdraw", c.withdraw);
billingRoutes.post("/cancel", c.cancel);
billingRoutes.post("/resume", c.resume);

/** Mounted under /api/admin. */
export const adminBillingRoutes = Router();
adminBillingRoutes.get("/plan-requests", c.listRequests);
adminBillingRoutes.post("/plan-requests/:id/approve", c.approve);
adminBillingRoutes.post("/plan-requests/:id/reject", c.reject);
adminBillingRoutes.get("/subscriptions", c.listSubscriptions);
adminBillingRoutes.post("/users/:id/assign-plan", c.assignPlan);
