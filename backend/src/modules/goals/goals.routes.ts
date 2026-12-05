import { Router, type Request, type Response } from "express";
import { z } from "zod";
import { actorOf } from "../../lib/context.ts";
import { idParam, zAmount, zColor, zDate, zIcon, zMoneyNonNegative, zOptionalId } from "../../lib/zod.ts";
import { zClientId } from "../../lib/sync.ts";
import { goalsService } from "./goals.service.ts";

const goalInput = z.object({
  name: z.string().trim().min(1, "Name is required").max(120),
  targetAmount: zAmount,
  accountId: zOptionalId.nullable(),
  savedAmount: zMoneyNonNegative.optional(),
  targetDate: z.preprocess((v) => (v === "" ? null : v), zDate.nullish()),
  color: zColor,
  icon: zIcon,
  clientId: zClientId,
});
const contributeInput = z.object({
  amount: z
    .union([z.string(), z.number()])
    .transform((v) => String(v).trim())
    .refine((v) => /^-?\d{1,15}(\.\d{1,4})?$/.test(v) && Number(v) !== 0, "Enter a non-zero amount"),
});

const controller = {
  async list(req: Request, res: Response) {
    res.json(await goalsService.list(req.user!.id));
  },
  async create(req: Request, res: Response) {
    res.status(201).json(await goalsService.create(actorOf(req), goalInput.parse(req.body)));
  },
  async update(req: Request, res: Response) {
    res.json(await goalsService.update(actorOf(req), idParam.parse(req.params).id, goalInput.parse(req.body)));
  },
  async contribute(req: Request, res: Response) {
    const { amount } = contributeInput.parse(req.body);
    res.json(await goalsService.contribute(actorOf(req), idParam.parse(req.params).id, amount));
  },
  async remove(req: Request, res: Response) {
    await goalsService.remove(actorOf(req), idParam.parse(req.params).id);
    res.status(204).end();
  },
};

export const goalRoutes = Router();
goalRoutes.get("/", controller.list);
goalRoutes.post("/", controller.create);
goalRoutes.put("/:id", controller.update);
goalRoutes.post("/:id/contribute", controller.contribute);
goalRoutes.delete("/:id", controller.remove);
