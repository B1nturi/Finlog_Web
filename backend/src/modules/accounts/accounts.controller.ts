import type { Request, Response } from "express";
import { actorOf } from "../../lib/context.ts";
import { idParam } from "../../lib/zod.ts";
import { accountsService } from "./accounts.service.ts";
import { accountInputSchema, accountListQuery } from "./accounts.schemas.ts";

export const accountsController = {
  async list(req: Request, res: Response) {
    const q = accountListQuery.parse(req.query);
    res.json(await accountsService.list(req.user!.id, q.includeArchived ?? false));
  },
  async create(req: Request, res: Response) {
    res.status(201).json(await accountsService.create(actorOf(req), accountInputSchema.parse(req.body)));
  },
  async update(req: Request, res: Response) {
    res.json(await accountsService.update(actorOf(req), idParam.parse(req.params).id, accountInputSchema.parse(req.body)));
  },
  async remove(req: Request, res: Response) {
    res.json(await accountsService.remove(actorOf(req), idParam.parse(req.params).id));
  },
  async restore(req: Request, res: Response) {
    res.json(await accountsService.restore(actorOf(req), idParam.parse(req.params).id));
  },
};
