import { Router, type Request, type Response } from "express";
import { z } from "zod";
import { actorOf } from "../../lib/context.ts";
import { zClientId } from "../../lib/sync.ts";
import { idParam, zDate, zMoneyNonNegative, zOptionalId } from "../../lib/zod.ts";
import { DepositSchemeType } from "../../generated/prisma/enums.ts";
import { depositsService } from "./deposits.service.ts";

const zOptionalMoney = z.preprocess(
  (v) => (v === "" || v === null || v === undefined ? null : v),
  zMoneyNonNegative.nullable(),
);

const zOptionalRate = z.preprocess(
  (v) => (v === "" || v === null || v === undefined ? null : String(v).trim()),
  z
    .string()
    .regex(/^\d{1,3}(\.\d{1,3})?$/, "Enter a valid rate (e.g. 9.5)")
    .refine((v) => Number(v) <= 100, "Rate cannot exceed 100%")
    .nullable(),
);

const depositInput = z.object({
  name: z.string().trim().min(1, "Name is required").max(120),
  type: z.enum(DepositSchemeType).default(DepositSchemeType.DPS),
  institution: z.string().trim().max(120).nullish(),
  principal: z.preprocess((v) => (v === "" || v === null || v === undefined ? "0" : v), zMoneyNonNegative),
  monthlyInstallment: zOptionalMoney,
  profitRate: zOptionalRate,
  startDate: zDate,
  maturityDate: z.preprocess((v) => (v === "" ? null : v), zDate.nullish()),
  maturityAmount: zOptionalMoney,
  accountId: zOptionalId.nullable(),
  autoDeduct: z.boolean().default(false),
  notes: z.string().trim().max(2000).nullish(),
  isActive: z.boolean().default(true),
  clientId: zClientId,
});

const contributeInput = z.object({
  amount: z
    .union([z.string(), z.number()])
    .transform((v) => String(v).trim())
    .refine((v) => /^-?\d{1,15}(\.\d{1,4})?$/.test(v) && Number(v) !== 0, "Enter a non-zero amount"),
  deductFromAccount: z.boolean().default(false),
  accountId: zOptionalId.nullable(),
});

const controller = {
  async list(req: Request, res: Response) {
    res.json(await depositsService.list(req.user!.id));
  },
  async create(req: Request, res: Response) {
    res.status(201).json(await depositsService.create(actorOf(req), depositInput.parse(req.body)));
  },
  async update(req: Request, res: Response) {
    res.json(await depositsService.update(actorOf(req), idParam.parse(req.params).id, depositInput.parse(req.body)));
  },
  async contribute(req: Request, res: Response) {
    res.json(await depositsService.contribute(actorOf(req), idParam.parse(req.params).id, contributeInput.parse(req.body)));
  },
  async remove(req: Request, res: Response) {
    await depositsService.remove(actorOf(req), idParam.parse(req.params).id);
    res.status(204).end();
  },
};

export const depositRoutes = Router();
depositRoutes.get("/", controller.list);
depositRoutes.post("/", controller.create);
depositRoutes.put("/:id", controller.update);
depositRoutes.post("/:id/contribute", controller.contribute);
depositRoutes.delete("/:id", controller.remove);

