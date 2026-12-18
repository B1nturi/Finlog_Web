import { z } from "zod";
import { TxnKind } from "../../generated/prisma/enums.ts";
import { paginationSchema } from "../../lib/pagination.ts";
import { zClientId } from "../../lib/sync.ts";
import { zAmount, zDate, zMoneyNonNegative, zOptionalId } from "../../lib/zod.ts";

export const txnInputSchema = z.object({
  kind: z.enum(TxnKind),
  amount: zAmount,
  feeAmount: z.preprocess((v) => (v === "" || v === null || v === undefined ? undefined : v), zMoneyNonNegative.optional()),
  txnDate: zDate,
  accountId: z.coerce.number().int().positive({ message: "Choose an account" }),
  toAccountId: zOptionalId.nullable(),
  categoryId: zOptionalId.nullable(),
  contactId: zOptionalId.nullable(),
  notes: z.string().trim().max(2000).nullish(),
  dueDate: z.preprocess((v) => (v === "" ? null : v), zDate.nullish()),
  loanId: zOptionalId.nullable(),
  loanAllocations: z.array(z.object({
    loanId: z.coerce.number().int().positive(),
    amount: zAmount,
  })).max(20).optional(),
  tagIds: z.array(z.coerce.number().int().positive()).max(20).default([]),
  clientId: zClientId,
});
export type TxnInput = z.infer<typeof txnInputSchema>;

/** Accepts a single transaction or a bulk `{ transactions: [...] }` payload. */
export const createTxnSchema = z.union([
  z.object({ transactions: z.array(txnInputSchema).min(1).max(50) }),
  txnInputSchema.transform((t) => ({ transactions: [t] })),
]);

export const TXN_SORTS = ["date_desc", "date_asc", "amount_desc", "amount_asc"] as const;

export const txnFilterSchema = z.object({
  scope: z.enum(["all", "standard", "debt"]).default("all"),
  kind: z.enum(TxnKind).optional(),
  accountId: zOptionalId,
  categoryId: zOptionalId,
  contactId: zOptionalId,
  tagId: zOptionalId,
  from: zDate.optional(),
  to: zDate.optional(),
  search: z.string().trim().max(100).optional(),
  minAmount: z.preprocess((v) => (v === "" || v === null ? undefined : v), z.coerce.number().nonnegative().optional()),
  maxAmount: z.preprocess((v) => (v === "" || v === null ? undefined : v), z.coerce.number().nonnegative().optional()),
});
export type TxnFilter = z.infer<typeof txnFilterSchema>;

export const txnListQuery = paginationSchema.merge(txnFilterSchema).extend({
  sort: z.enum(TXN_SORTS).default("date_desc"),
});
export type TxnListQuery = z.infer<typeof txnListQuery>;
