import { z } from "zod";
import { parseDate, parseMonth } from "./dates.ts";

/** "YYYY-MM-DD" → Date (UTC midnight). */
export const zDate = z
  .string()
  .trim()
  .regex(/^\d{4}-\d{2}-\d{2}$/, "Use the format YYYY-MM-DD")
  .transform((v, ctx) => {
    try {
      return parseDate(v);
    } catch {
      ctx.addIssue({ code: "custom", message: "Invalid calendar date" });
      return z.NEVER;
    }
  });

export const zMonth = z
  .string()
  .trim()
  .regex(/^\d{4}-\d{2}$/, "Use the format YYYY-MM")
  .refine((v) => {
    try {
      parseMonth(v);
      return true;
    } catch {
      return false;
    }
  }, "Invalid calendar month");

/** Positive money amount with at most 4 decimals, kept as a string for Decimal. */
export const zAmount = z
  .union([z.string(), z.number()])
  .transform((v) => String(v).trim())
  .refine((v) => /^\d{1,15}(\.\d{1,4})?$/.test(v), "Enter a valid amount (max 4 decimals)")
  .refine((v) => Number(v) > 0, "Amount must be greater than 0");

export const zMoneyNonNegative = z
  .union([z.string(), z.number()])
  .transform((v) => String(v).trim())
  .refine((v) => /^\d{1,15}(\.\d{1,4})?$/.test(v), "Enter a valid amount (max 4 decimals)");

export const zMoneySigned = z
  .union([z.string(), z.number()])
  .transform((v) => String(v).trim())
  .refine((v) => /^-?\d{1,15}(\.\d{1,4})?$/.test(v), "Enter a valid amount (max 4 decimals)");

export const zId = z.coerce.number().int().positive();
export const zOptionalId = z.preprocess((v) => (v === "" || v === null ? undefined : v), z.coerce.number().int().positive().optional());
export const zColor = z.string().regex(/^#[0-9a-fA-F]{6}$/, "Use a hex colour like #4f46e5").nullish();
export const zIcon = z.string().trim().max(40).nullish();
export const zBoolQuery = z.preprocess((v) => (v === "true" || v === "1" ? true : v === "false" || v === "0" ? false : v), z.boolean().optional());
export const idParam = z.object({ id: zId });
