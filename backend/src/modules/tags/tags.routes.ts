import { Router, type Request, type Response } from "express";
import { z } from "zod";
import { actorOf } from "../../lib/context.ts";
import { idParam, zColor } from "../../lib/zod.ts";
import { zClientId } from "../../lib/sync.ts";
import { tagsService } from "./tags.service.ts";

const tagInput = z.object({
  name: z
    .string()
    .transform((s) => s.trim().replace(/^#+/, "").trim())
    .pipe(z.string().min(1, "Name is required").max(60)),
  color: zColor,
  clientId: zClientId,
});

const controller = {
  async list(req: Request, res: Response) {
    res.json(await tagsService.list(req.user!.id));
  },
  async create(req: Request, res: Response) {
    res.status(201).json(await tagsService.create(actorOf(req), tagInput.parse(req.body)));
  },
  async update(req: Request, res: Response) {
    res.json(await tagsService.update(actorOf(req), idParam.parse(req.params).id, tagInput.parse(req.body)));
  },
  async remove(req: Request, res: Response) {
    await tagsService.remove(actorOf(req), idParam.parse(req.params).id);
    res.status(204).end();
  },
};

export const tagRoutes = Router();
tagRoutes.get("/", controller.list);
tagRoutes.post("/", controller.create);
tagRoutes.put("/:id", controller.update);
tagRoutes.delete("/:id", controller.remove);
