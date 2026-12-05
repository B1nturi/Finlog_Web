import { Router, type Request, type Response } from "express";
import { z } from "zod";
import { syncService } from "./sync.service.ts";

const syncQuerySchema = z.object({
  since: z.preprocess(
    (v) => (v === "" || v === null ? undefined : v),
    z.string().datetime({ offset: true }).transform((v) => new Date(v)).optional(),
  ),
});

export const syncRoutes = Router();

syncRoutes.get("/", async (req: Request, res: Response) => {
  const { since } = syncQuerySchema.parse(req.query);
  res.json(await syncService.pull(req.user!.id, since));
});

