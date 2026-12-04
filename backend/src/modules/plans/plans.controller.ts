import type { Request, Response } from "express";
import { actorOf } from "../../lib/context.ts";
import { idParam } from "../../lib/zod.ts";
import { plansService } from "./plans.service.ts";
import { planInputSchema } from "./plans.schemas.ts";

export const plansController = {
  async listPublic(_req: Request, res: Response) {
    res.json(await plansService.listPublic());
  },
  async listAdmin(_req: Request, res: Response) {
    res.json(await plansService.listAdmin());
  },
  async create(req: Request, res: Response) {
    res.status(201).json(await plansService.create(actorOf(req), planInputSchema.parse(req.body)));
  },
  async update(req: Request, res: Response) {
    res.json(await plansService.update(actorOf(req), idParam.parse(req.params).id, planInputSchema.parse(req.body)));
  },
  async remove(req: Request, res: Response) {
    res.json(await plansService.remove(actorOf(req), idParam.parse(req.params).id));
  },
};
