import { Router, type Request, type Response } from "express";
import { z } from "zod";
import { actorOf } from "../../lib/context.ts";
import { idParam, zAmount, zDate, zOptionalId } from "../../lib/zod.ts";
import { RecurrenceFrequency, TxnKind } from "../../generated/prisma/enums.ts";
import { recurringService } from "./recurring.service.ts";

const ruleInput = z.object({
  name: z.string().trim().min(1, "Name is required").max(120),
  kind: z.enum([TxnKind.INCOME, TxnKind.EXPENSE, TxnKind.TRANSFER]),
  amount: zAmount,
  accountId: z.coerce.number().int().positive({ message: "Choose an account" }),
  toAccountId: zOptionalId.nullable(),
  categoryId: zOptionalId.nullable(),
  notes: z.string().trim().max(2000).nullish(),
  frequency: z.enum(RecurrenceFrequency),
  interval: z.coerce.number().int().min(1).max(365).default(1),
  startDate: zDate,
  endDate: z.preprocess((v) => (v === "" ? null : v), zDate.nullish()),
  isActive: z.boolean().default(true),
});
const forecastQuery = z.object({ days: z.coerce.number().int().min(1).max(366).default(30) });

const controller = {
  async list(req: Request, res: Response) {
    res.json(await recurringService.list(req.user!.id));
  },
  async forecast(req: Request, res: Response) {
    res.json(await recurringService.forecast(req.user!.id, forecastQuery.parse(req.query).days));
  },
  async create(req: Request, res: Response) {
    res.status(201).json(await recurringService.create(actorOf(req), ruleInput.parse(req.body)));
  },
  async update(req: Request, res: Response) {
    res.json(await recurringService.update(actorOf(req), idParam.parse(req.params).id, ruleInput.parse(req.body)));
  },
  async skip(req: Request, res: Response) {
    res.json(await recurringService.skipNext(actorOf(req), idParam.parse(req.params).id));
  },
  async remove(req: Request, res: Response) {
    await recurringService.remove(actorOf(req), idParam.parse(req.params).id);
    res.status(204).end();
  },
};

export const recurringRoutes = Router();
recurringRoutes.get("/", controller.list);
recurringRoutes.get("/forecast", controller.forecast);
recurringRoutes.post("/", controller.create);
recurringRoutes.put("/:id", controller.update);
recurringRoutes.post("/:id/skip", controller.skip);
recurringRoutes.delete("/:id", controller.remove);
