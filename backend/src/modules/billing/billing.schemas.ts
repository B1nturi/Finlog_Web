import { z } from "zod";
import { PlanRequestStatus, SubscriptionStatus } from "../../generated/prisma/enums.ts";
import { paginationSchema } from "../../lib/pagination.ts";
import { zBoolQuery, zId } from "../../lib/zod.ts";

export const requestChangeSchema = z.object({
  planId: zId,
  note: z.string().trim().max(1000).optional(),
});

export const adminNoteSchema = z.object({ adminNote: z.string().trim().max(1000).optional() });

export const assignPlanSchema = z.object({
  planId: zId,
  adminNote: z.string().trim().max(1000).optional(),
});

export const requestListQuery = paginationSchema.extend({
  status: z.enum(PlanRequestStatus).optional(),
  search: z.string().trim().max(100).optional(),
});

export const subscriptionListQuery = paginationSchema.extend({
  status: z.enum(SubscriptionStatus).optional(),
  current: zBoolQuery,
  search: z.string().trim().max(100).optional(),
});
