import type { Request, Response } from "express";
import { actorOf } from "../../lib/context.ts";
import { idParam } from "../../lib/zod.ts";
import { billingService } from "./billing.service.ts";
import { adminNoteSchema, assignPlanSchema, requestChangeSchema, requestListQuery, subscriptionListQuery } from "./billing.schemas.ts";

export const billingController = {
  async overview(req: Request, res: Response) {
    res.json(await billingService.overview(req.user!.id));
  },
  async requestChange(req: Request, res: Response) {
    const { planId, note } = requestChangeSchema.parse(req.body);
    res.status(201).json(await billingService.requestChange(actorOf(req), planId, note));
  },
  async withdraw(req: Request, res: Response) {
    res.json(await billingService.withdrawRequest(actorOf(req)));
  },
  async cancel(req: Request, res: Response) {
    res.json(await billingService.cancel(actorOf(req)));
  },
  async resume(req: Request, res: Response) {
    res.json(await billingService.resume(actorOf(req)));
  },

  // admin
  async listRequests(req: Request, res: Response) {
    const q = requestListQuery.parse(req.query);
    res.json(await billingService.listRequests(q, q.status, q.search));
  },
  async listSubscriptions(req: Request, res: Response) {
    const q = subscriptionListQuery.parse(req.query);
    res.json(await billingService.listSubscriptions(q, { status: q.status, currentOnly: q.current, search: q.search }));
  },
  async approve(req: Request, res: Response) {
    const { adminNote } = adminNoteSchema.parse(req.body ?? {});
    res.json(await billingService.approve(actorOf(req), idParam.parse(req.params).id, adminNote));
  },
  async reject(req: Request, res: Response) {
    const { adminNote } = adminNoteSchema.parse(req.body ?? {});
    res.json(await billingService.reject(actorOf(req), idParam.parse(req.params).id, adminNote));
  },
  async assignPlan(req: Request, res: Response) {
    const { planId, adminNote } = assignPlanSchema.parse(req.body);
    res.json(await billingService.assignPlan(actorOf(req), idParam.parse(req.params).id, planId, adminNote));
  },
};
