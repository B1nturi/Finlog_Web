import { z } from "zod";
import { ContactKind } from "../../generated/prisma/enums.ts";
import { zClientId } from "../../lib/sync.ts";
import { zBoolQuery } from "../../lib/zod.ts";

export const contactInputSchema = z.object({
  name: z.string().trim().min(1, "Name is required").max(120),
  kind: z.enum(ContactKind).default(ContactKind.PERSON),
  phone: z.string().trim().max(40).nullish(),
  email: z.preprocess((v) => (v === "" ? null : v), z.string().trim().email("Enter a valid email").max(191).nullish()),
  notes: z.string().trim().max(2000).nullish(),
  clientId: zClientId,
});
export type ContactInput = z.infer<typeof contactInputSchema>;

export const contactListQuery = z.object({
  includeArchived: zBoolQuery,
  search: z.string().trim().max(100).optional(),
});
