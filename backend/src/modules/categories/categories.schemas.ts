import { z } from "zod";
import { CategoryKind } from "../../generated/prisma/enums.ts";
import { zClientId } from "../../lib/sync.ts";
import { zBoolQuery, zColor, zIcon, zOptionalId } from "../../lib/zod.ts";

export const categoryInputSchema = z.object({
  name: z.string().trim().min(1, "Name is required").max(120),
  kind: z.enum(CategoryKind),
  isGroup: z.boolean().default(false),
  parentId: zOptionalId.nullable(),
  icon: zIcon,
  color: zColor,
  clientId: zClientId,
});
export type CategoryInput = z.infer<typeof categoryInputSchema>;

export const categoryListQuery = z.object({
  kind: z.enum(CategoryKind).optional(),
  includeArchived: zBoolQuery,
  search: z.string().trim().max(100).optional(),
});
