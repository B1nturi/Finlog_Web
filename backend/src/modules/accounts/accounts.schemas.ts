import { z } from "zod";
import { AccountType } from "../../generated/prisma/enums.ts";
import { zClientId } from "../../lib/sync.ts";
import { zBoolQuery, zColor, zIcon, zMoneySigned } from "../../lib/zod.ts";

export const accountInputSchema = z.object({
  name: z.string().trim().min(1, "Name is required").max(120),
  type: z.enum(AccountType).default(AccountType.BANK),
  currency: z.string().trim().length(3).toUpperCase().default("BDT"),
  openingBalance: z.preprocess((v) => (v === "" || v === null || v === undefined ? "0" : v), zMoneySigned),
  color: zColor,
  icon: zIcon,
  excludeFromTotal: z.boolean().default(false),
  sortOrder: z.coerce.number().int().default(0),
  clientId: zClientId,
});
export type AccountInput = z.infer<typeof accountInputSchema>;

export const accountListQuery = z.object({ includeArchived: zBoolQuery });
