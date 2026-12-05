import { useMutation, useQuery, useQueryClient, type QueryKey } from "@tanstack/react-query";
import type { FieldValues, Path, Resolver, UseFormSetError } from "react-hook-form";
import type { z } from "zod";
import { toast } from "sonner";
import { api, ApiError, errorMessage } from "./api";
import type { Account, Category, Contact, Tag } from "./types";

/** Lightweight Zod v4 resolver for react-hook-form. */
export function zodResolver<T extends FieldValues>(schema: z.ZodType<T>): Resolver<T> {
  return async (values) => {
    const parsed = schema.safeParse(values);
    if (parsed.success) return { values: parsed.data, errors: {} };
    const errors: Record<string, { type: string; message: string }> = {};
    for (const issue of parsed.error.issues) {
      const key = issue.path.join(".");
      if (key && !errors[key]) errors[key] = { type: issue.code, message: issue.message };
    }
    return { values: {} as Record<string, never>, errors: errors as never };
  };
}

/** Shared reference data used by many forms — cached and invalidated centrally. */
export const keys = {
  accounts: ["accounts"] as const,
  categories: ["categories"] as const,
  contacts: ["contacts"] as const,
  tags: ["tags"] as const,
  transactions: ["transactions"] as const,
  dashboard: ["dashboard"] as const,
  budgets: ["budgets"] as const,
  goals: ["goals"] as const,
  deposits: ["deposits"] as const,
  recurring: ["recurring"] as const,
  notifications: ["notifications"] as const,
  billing: ["billing"] as const,
  loans: ["loans"] as const,
};

export const useAccounts = (includeArchived = false) =>
  useQuery({
    queryKey: [...keys.accounts, { includeArchived }],
    queryFn: () => api.get<{ items: Account[]; totalBalance: number }>("/accounts", { includeArchived }),
  });
export const useCategories = (includeArchived = false) =>
  useQuery({ queryKey: [...keys.categories, { includeArchived }], queryFn: () => api.get<Category[]>("/categories", { includeArchived }) });
export const useContacts = (includeArchived = false) =>
  useQuery({ queryKey: [...keys.contacts, { includeArchived }], queryFn: () => api.get<Contact[]>("/contacts", { includeArchived }) });
export const useTags = () => useQuery({ queryKey: keys.tags, queryFn: () => api.get<Tag[]>("/tags") });

/** Anything that changes money invalidates the money views. */
export const LEDGER_KEYS: QueryKey[] = [keys.transactions, keys.accounts, keys.dashboard, keys.budgets, keys.goals, keys.contacts, keys.loans, keys.notifications, keys.billing];

export function useAction<TVars, TResult = unknown>(
  fn: (vars: TVars) => Promise<TResult>,
  opts: { invalidate?: QueryKey[]; success?: string | ((r: TResult) => string); onSuccess?: (r: TResult) => void; silentError?: boolean } = {},
) {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: fn,
    onSuccess: (r) => {
      opts.invalidate?.forEach((k) => qc.invalidateQueries({ queryKey: k }));
      if (opts.success) toast.success(typeof opts.success === "function" ? opts.success(r) : opts.success);
      opts.onSuccess?.(r);
    },
    onError: (err) => {
      if (!opts.silentError) toast.error(errorMessage(err));
    },
  });
}

/** Push server-side field errors (422) into react-hook-form. Returns true if any were applied. */
export function applyServerErrors<T extends FieldValues>(err: unknown, setError: UseFormSetError<T>): boolean {
  if (!(err instanceof ApiError)) return false;
  const fields = Object.entries(err.fieldErrors);
  for (const [name, messages] of fields) {
    if (messages?.length) setError(name as Path<T>, { type: "server", message: messages[0] });
  }
  return fields.length > 0;
}
