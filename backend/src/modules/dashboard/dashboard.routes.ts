import { Router, type Request, type Response } from "express";
import { z } from "zod";
import { parseMonth } from "../../lib/dates.ts";
import { zMonth } from "../../lib/zod.ts";
import { dashboardService } from "./dashboard.service.ts";

const overviewQuery = z.object({
  period: z.enum(["6m", "1y", "5y", "custom"]).default("6m"),
  from: zMonth.optional(),
  to: zMonth.optional(),
});

const controller = {
  async overview(req: Request, res: Response) {
    const q = overviewQuery.parse(req.query);
    res.json(
      await dashboardService.overview(req.user!.id, q.period, q.from ? parseMonth(q.from) : undefined, q.to ? parseMonth(q.to) : undefined),
    );
  },
  async analytics(req: Request, res: Response) {
    res.json(await dashboardService.analytics(req.user!.id));
  },
};

export const dashboardRoutes = Router();
dashboardRoutes.get("/", controller.overview);
dashboardRoutes.get("/analytics", controller.analytics);
