import { Router, type Request, type Response } from "express";
import { z } from "zod";
import { zBoolQuery, zOptionalId } from "../../lib/zod.ts";
import { debtsService } from "./debts.service.ts";

const loansQuery = z.object({ contactId: zOptionalId, open: zBoolQuery });

const controller = {
  async totals(req: Request, res: Response) {
    res.json(await debtsService.totals(req.user!.id));
  },
  async loans(req: Request, res: Response) {
    const q = loansQuery.parse(req.query);
    res.json(await debtsService.loans(req.user!.id, { contactId: q.contactId, openOnly: q.open }));
  },
};

/** /api/debts — per-contact balances live on /api/contacts; ledger rows on /api/transactions?scope=debt */
export const debtRoutes = Router();
debtRoutes.get("/totals", controller.totals);
debtRoutes.get("/loans", controller.loans);
