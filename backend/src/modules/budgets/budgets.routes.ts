import { Router, type Request, type Response } from "express";
import { z } from "zod";
import { actorOf } from "../../lib/context.ts";
import { parseMonth } from "../../lib/dates.ts";
import { idParam, zAmount, zId, zMonth } from "../../lib/zod.ts";
import { zClientId } from "../../lib/sync.ts";
import { budgetsService } from "./budgets.service.ts";

const budgetInput = z.object({
  categoryId: zId,
  amount: zAmount,
  alertThreshold: z.coerce.number().int().min(1).max(100).default(80),
  rollover: z.boolean().default(false),
  isActive: z.boolean().default(true),
  clientId: zClientId,
});
const listQuery = z.object({ month: zMonth.optional() });

const controller = {
  async list(req: Request, res: Response) {
    const { month } = listQuery.parse(req.query);
    res.json(await budgetsService.list(req.user!.id, month ? parseMonth(month) : undefined));
  },
  async create(req: Request, res: Response) {
    res.status(201).json(await budgetsService.create(actorOf(req), budgetInput.parse(req.body)));
  },
  async update(req: Request, res: Response) {
    res.json(await budgetsService.update(actorOf(req), idParam.parse(req.params).id, budgetInput.parse(req.body)));
  },
  async remove(req: Request, res: Response) {
    await budgetsService.remove(actorOf(req), idParam.parse(req.params).id);
    res.status(204).end();
  },
};

export const budgetRoutes = Router();
budgetRoutes.get("/", controller.list);
budgetRoutes.post("/", controller.create);
budgetRoutes.put("/:id", controller.update);
budgetRoutes.delete("/:id", controller.remove);
