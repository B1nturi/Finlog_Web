import { Router } from "express";
import { plansController as c } from "./plans.controller.ts";

/** Public: GET /api/plans */
export const publicPlanRoutes = Router();
publicPlanRoutes.get("/", c.listPublic);

/** Admin: /api/admin/plans */
export const adminPlanRoutes = Router();
adminPlanRoutes.get("/", c.listAdmin);
adminPlanRoutes.post("/", c.create);
adminPlanRoutes.put("/:id", c.update);
adminPlanRoutes.delete("/:id", c.remove);
