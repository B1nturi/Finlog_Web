import type { Request, Response } from "express";
import { actorOf } from "../../lib/context.ts";
import { idParam } from "../../lib/zod.ts";
import { categoriesService } from "./categories.service.ts";
import { categoryInputSchema, categoryListQuery } from "./categories.schemas.ts";

export const categoriesController = {
  async list(req: Request, res: Response) {
    const q = categoryListQuery.parse(req.query);
    res.json(await categoriesService.list(req.user!.id, { kind: q.kind, includeArchived: q.includeArchived, search: q.search }));
  },
  async create(req: Request, res: Response) {
    res.status(201).json(await categoriesService.create(actorOf(req), categoryInputSchema.parse(req.body)));
  },
  async update(req: Request, res: Response) {
    res.json(await categoriesService.update(actorOf(req), idParam.parse(req.params).id, categoryInputSchema.parse(req.body)));
  },
  async remove(req: Request, res: Response) {
    res.json(await categoriesService.remove(actorOf(req), idParam.parse(req.params).id));
  },
  async restore(req: Request, res: Response) {
    res.json(await categoriesService.restore(actorOf(req), idParam.parse(req.params).id));
  },
};
