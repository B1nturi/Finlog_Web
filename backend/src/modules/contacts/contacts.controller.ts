import type { Request, Response } from "express";
import { actorOf } from "../../lib/context.ts";
import { idParam } from "../../lib/zod.ts";
import { contactsService } from "./contacts.service.ts";
import { contactInputSchema, contactListQuery } from "./contacts.schemas.ts";

export const contactsController = {
  async list(req: Request, res: Response) {
    const q = contactListQuery.parse(req.query);
    res.json(await contactsService.list(req.user!.id, q.includeArchived ?? false, q.search));
  },
  async detail(req: Request, res: Response) {
    res.json(await contactsService.detail(req.user!.id, idParam.parse(req.params).id));
  },
  async create(req: Request, res: Response) {
    res.status(201).json(await contactsService.create(actorOf(req), contactInputSchema.parse(req.body)));
  },
  async update(req: Request, res: Response) {
    res.json(await contactsService.update(actorOf(req), idParam.parse(req.params).id, contactInputSchema.parse(req.body)));
  },
  async remove(req: Request, res: Response) {
    res.json(await contactsService.remove(actorOf(req), idParam.parse(req.params).id));
  },
  async restore(req: Request, res: Response) {
    res.json(await contactsService.restore(actorOf(req), idParam.parse(req.params).id));
  },
};
