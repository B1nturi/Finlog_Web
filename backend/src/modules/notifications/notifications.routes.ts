import { Router, type Request, type Response } from "express";
import { paginationSchema } from "../../lib/pagination.ts";
import { idParam, zBoolQuery } from "../../lib/zod.ts";
import { notificationsService } from "./notifications.service.ts";

const listQuery = paginationSchema.extend({ unread: zBoolQuery });

const controller = {
  async list(req: Request, res: Response) {
    const q = listQuery.parse(req.query);
    res.json(await notificationsService.list(req.user!.id, q, q.unread ?? false));
  },
  async unreadCount(req: Request, res: Response) {
    res.json({ unread: await notificationsService.unreadCount(req.user!.id) });
  },
  async markRead(req: Request, res: Response) {
    await notificationsService.markRead(req.user!.id, idParam.parse(req.params).id);
    res.status(204).end();
  },
  async markAllRead(req: Request, res: Response) {
    const { count } = await notificationsService.markAllRead(req.user!.id);
    res.json({ updated: count });
  },
  async remove(req: Request, res: Response) {
    await notificationsService.remove(req.user!.id, idParam.parse(req.params).id);
    res.status(204).end();
  },
};

export const notificationRoutes = Router();
notificationRoutes.get("/", controller.list);
notificationRoutes.get("/unread-count", controller.unreadCount);
notificationRoutes.post("/read-all", controller.markAllRead);
notificationRoutes.post("/:id/read", controller.markRead);
notificationRoutes.delete("/:id", controller.remove);
