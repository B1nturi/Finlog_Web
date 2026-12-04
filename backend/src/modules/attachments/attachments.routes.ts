import { Router, type NextFunction, type Request, type Response } from "express";
import { actorOf } from "../../lib/context.ts";
import { badRequest } from "../../lib/errors.ts";
import { idParam } from "../../lib/zod.ts";
import { attachmentUpload } from "../../lib/storage.ts";
import { entitlements } from "../billing/entitlements.service.ts";
import { attachmentsService } from "./attachments.service.ts";

/** Plan + ownership are checked BEFORE multer writes anything to disk. */
async function preUpload(req: Request, _res: Response, next: NextFunction) {
  await entitlements.assertFeature(req.user!.id, "attachments");
  await attachmentsService.assertTransactionOwned(req.user!.id, idParam.parse(req.params).id);
  next();
}

const controller = {
  async upload(req: Request, res: Response) {
    const files = (req.files as Express.Multer.File[] | undefined) ?? [];
    if (files.length === 0) throw badRequest("Attach at least one file (field name: files)");
    res.status(201).json(await attachmentsService.add(actorOf(req), idParam.parse(req.params).id, files));
  },
  async download(req: Request, res: Response) {
    const a = await attachmentsService.open(req.user!.id, idParam.parse(req.params).id);
    const inline = req.query.inline === "1" && (a.mimeType.startsWith("image/") || a.mimeType === "application/pdf");
    res.setHeader("Content-Type", a.mimeType);
    res.setHeader("X-Content-Type-Options", "nosniff");
    res.setHeader("Cache-Control", "private, max-age=300");
    res.setHeader(
      "Content-Disposition",
      `${inline ? "inline" : "attachment"}; filename*=UTF-8''${encodeURIComponent(a.originalName)}`,
    );
    res.sendFile(a.absolutePath);
  },
  async remove(req: Request, res: Response) {
    await attachmentsService.remove(actorOf(req), idParam.parse(req.params).id);
    res.status(204).end();
  },
};

/** Mounted at /api/transactions/:id/attachments */
export const transactionAttachmentRoutes = Router({ mergeParams: true });
transactionAttachmentRoutes.post("/", preUpload, attachmentUpload.array("files", 5), controller.upload);

/** Mounted at /api/attachments */
export const attachmentRoutes = Router();
attachmentRoutes.get("/:id", controller.download);
attachmentRoutes.delete("/:id", controller.remove);
