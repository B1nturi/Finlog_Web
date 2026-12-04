import fs from "node:fs";
import path from "node:path";
import crypto from "node:crypto";
import multer from "multer";
import { env } from "../config/env.ts";
import { badRequest } from "./errors.ts";

export const STORAGE_ROOT = path.resolve(env.STORAGE_DIR);

const ALLOWED_MIME = new Set([
  "image/jpeg", "image/png", "image/webp", "image/gif", "application/pdf",
  "application/msword", "application/vnd.openxmlformats-officedocument.wordprocessingml.document",
  "application/vnd.ms-excel", "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet",
  "text/csv", "text/plain",
]);

/** Private attachment uploads: <STORAGE_DIR>/attachments/<userId>/<random>.<ext> */
export const attachmentUpload = multer({
  storage: multer.diskStorage({
    destination: (req, _file, cb) => {
      const dir = path.join(STORAGE_ROOT, "attachments", String(req.user?.id ?? "anon"));
      fs.mkdirSync(dir, { recursive: true });
      cb(null, dir);
    },
    filename: (_req, file, cb) => {
      const ext = path.extname(file.originalname).toLowerCase().replace(/[^.a-z0-9]/g, "").slice(0, 10);
      cb(null, `${crypto.randomUUID()}${ext}`);
    },
  }),
  limits: { fileSize: env.MAX_UPLOAD_MB * 1024 * 1024, files: 5 },
  fileFilter: (_req, file, cb) => {
    if (ALLOWED_MIME.has(file.mimetype)) cb(null, true);
    else cb(badRequest(`File type ${file.mimetype} is not allowed`));
  },
});

/** In-memory upload for spreadsheet imports. */
export const spreadsheetUpload = multer({
  storage: multer.memoryStorage(),
  limits: { fileSize: 5 * 1024 * 1024, files: 1 },
  fileFilter: (_req, file, cb) => {
    if (file.originalname.toLowerCase().endsWith(".xlsx")) cb(null, true);
    else cb(badRequest("Upload an .xlsx file"));
  },
});

export const storageKeyFor = (absPath: string) => path.relative(STORAGE_ROOT, absPath).split(path.sep).join("/");
export const absolutePathFor = (storageKey: string) => {
  const abs = path.resolve(STORAGE_ROOT, storageKey);
  if (!abs.startsWith(STORAGE_ROOT + path.sep)) throw badRequest("Invalid storage key");
  return abs;
};
export const removeFile = async (storageKey: string) => {
  await fs.promises.rm(absolutePathFor(storageKey), { force: true });
};
