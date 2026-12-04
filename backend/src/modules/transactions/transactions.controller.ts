import type { Request, Response } from "express";
import { actorOf } from "../../lib/context.ts";
import { idParam } from "../../lib/zod.ts";
import { transactionsService } from "./transactions.service.ts";
import { createTxnSchema, txnInputSchema, txnListQuery } from "./transactions.schemas.ts";

export const transactionsController = {
  async list(req: Request, res: Response) {
    res.json(await transactionsService.list(req.user!.id, txnListQuery.parse(req.query)));
  },
  async get(req: Request, res: Response) {
    res.json(await transactionsService.get(req.user!.id, idParam.parse(req.params).id));
  },
  async create(req: Request, res: Response) {
    const { transactions } = createTxnSchema.parse(req.body);
    res.status(201).json({ items: await transactionsService.create(actorOf(req), transactions) });
  },
  async update(req: Request, res: Response) {
    res.json(await transactionsService.update(actorOf(req), idParam.parse(req.params).id, txnInputSchema.parse(req.body)));
  },
  async remove(req: Request, res: Response) {
    await transactionsService.remove(actorOf(req), idParam.parse(req.params).id);
    res.status(204).end();
  },
};
