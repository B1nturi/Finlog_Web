import { z } from "zod";

export const paginationSchema = z.object({
  page: z.coerce.number().int().min(1).default(1),
  perPage: z.coerce.number().int().min(1).max(100).default(25),
});
export type Pagination = z.infer<typeof paginationSchema>;

export const skipTake = (p: Pagination) => ({ skip: (p.page - 1) * p.perPage, take: p.perPage });

export const paged = <T>(items: T[], total: number, p: Pagination) => ({
  items,
  meta: { page: p.page, perPage: p.perPage, total, totalPages: Math.max(1, Math.ceil(total / p.perPage)) },
});
