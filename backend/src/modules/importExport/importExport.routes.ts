import { Router, type Request, type Response } from "express";
import { actorOf } from "../../lib/context.ts";
import { badRequest } from "../../lib/errors.ts";
import { spreadsheetUpload } from "../../lib/storage.ts";
import { txnFilterSchema } from "../transactions/transactions.schemas.ts";
import { importExportService } from "./importExport.service.ts";

const XLSX = "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet";

function sendXlsx(res: Response, filename: string, buffer: Buffer) {
  res.setHeader("Content-Type", XLSX);
  res.setHeader("Content-Disposition", `attachment; filename="${filename}"`);
  res.send(buffer);
}

const fileOf = (req: Request) => {
  if (!req.file) throw badRequest("Upload an .xlsx file (field name: file)");
  return req.file.buffer;
};

const controller = {
  async export(req: Request, res: Response) {
    const filter = txnFilterSchema.parse(req.query);
    const buffer = await importExportService.exportWorkbook(req.user!.id, filter);
    sendXlsx(res, `finlog-${filter.scope}-${new Date().toISOString().slice(0, 10)}.xlsx`, buffer);
  },
  async template(req: Request, res: Response) {
    sendXlsx(res, "finlog-import-template.xlsx", await importExportService.template(req.user!.id));
  },
  async preview(req: Request, res: Response) {
    res.json(await importExportService.preview(req.user!.id, fileOf(req)));
  },
  async commit(req: Request, res: Response) {
    res.status(201).json(await importExportService.commit(actorOf(req), fileOf(req)));
  },
};

export const importExportRoutes = Router();
importExportRoutes.get("/export", controller.export);
importExportRoutes.get("/template", controller.template);
importExportRoutes.post("/import/preview", spreadsheetUpload.single("file"), controller.preview);
importExportRoutes.post("/import", spreadsheetUpload.single("file"), controller.commit);
