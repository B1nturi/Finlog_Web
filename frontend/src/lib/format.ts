import type { AccountType, TxnKind } from "./types";

const SYMBOLS: Record<string, string> = { BDT: "৳", USD: "$", EUR: "€", GBP: "£", INR: "₹" };

export function money(value: number | null | undefined, currency = "BDT", opts: { sign?: boolean; compact?: boolean } = {}) {
  const v = Number(value ?? 0);
  const symbol = SYMBOLS[currency] ?? `${currency} `;
  const abs = Math.abs(v).toLocaleString("en-US", {
    minimumFractionDigits: opts.compact ? 0 : 2,
    maximumFractionDigits: opts.compact ? 1 : 2,
    notation: opts.compact && Math.abs(v) >= 100_000 ? "compact" : "standard",
  });
  const sign = v < 0 ? "−" : opts.sign && v > 0 ? "+" : "";
  return `${sign}${symbol}${abs}`;
}

/** "2026-11-29T00:00:00.000Z" → "2026-11-29" */
export const dateOnly = (iso: string | null | undefined) => (iso ? iso.slice(0, 10) : "");

const DATE_FMT = new Intl.DateTimeFormat("en-GB", { day: "2-digit", month: "short", year: "numeric", timeZone: "UTC" });
export const prettyDate = (iso: string | null | undefined) => (iso ? DATE_FMT.format(new Date(iso)) : "—");

const DATETIME_FMT = new Intl.DateTimeFormat("en-GB", { dateStyle: "medium", timeStyle: "short" });
export const prettyDateTime = (iso: string | null | undefined) => (iso ? DATETIME_FMT.format(new Date(iso)) : "—");

export function today() {
  const d = new Date();
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, "0")}-${String(d.getDate()).padStart(2, "0")}`;
}
export const currentMonth = () => today().slice(0, 7);

export function timeAgo(iso: string) {
  const s = Math.round((Date.now() - new Date(iso).getTime()) / 1000);
  if (s < 60) return "just now";
  const m = Math.round(s / 60);
  if (m < 60) return `${m}m ago`;
  const h = Math.round(m / 60);
  if (h < 24) return `${h}h ago`;
  const d = Math.round(h / 24);
  return d < 30 ? `${d}d ago` : prettyDate(iso);
}

export const bytes = (n: number) => (n < 1024 ? `${n} B` : n < 1024 ** 2 ? `${(n / 1024).toFixed(0)} KB` : `${(n / 1024 ** 2).toFixed(1)} MB`);

export const KIND_LABEL: Record<TxnKind, string> = {
  INCOME: "Income",
  EXPENSE: "Expense",
  TRANSFER: "Transfer",
  BORROW: "Borrow",
  LEND: "Lend",
  REPAY: "Repay",
  COLLECT: "Collect",
};

/** Colour classes per kind (text / badge). */
export const KIND_STYLE: Record<TxnKind, { text: string; badge: string; sign: 1 | -1 | 0 }> = {
  INCOME: { text: "text-emerald-600", badge: "bg-emerald-50 text-emerald-700 ring-emerald-600/20", sign: 1 },
  EXPENSE: { text: "text-rose-600", badge: "bg-rose-50 text-rose-700 ring-rose-600/20", sign: -1 },
  TRANSFER: { text: "text-sky-600", badge: "bg-sky-50 text-sky-700 ring-sky-600/20", sign: 0 },
  BORROW: { text: "text-amber-600", badge: "bg-amber-50 text-amber-700 ring-amber-600/20", sign: 1 },
  LEND: { text: "text-violet-600", badge: "bg-violet-50 text-violet-700 ring-violet-600/20", sign: -1 },
  REPAY: { text: "text-orange-600", badge: "bg-orange-50 text-orange-700 ring-orange-600/20", sign: -1 },
  COLLECT: { text: "text-teal-600", badge: "bg-teal-50 text-teal-700 ring-teal-600/20", sign: 1 },
};

export const KIND_HELP: Record<TxnKind, string> = {
  INCOME: "Money you earned",
  EXPENSE: "Money you spent",
  TRANSFER: "Move money between your accounts",
  BORROW: "You took a loan from someone",
  LEND: "You lent money to someone",
  REPAY: "You paid back money you borrowed",
  COLLECT: "Someone paid back money you lent",
};

export const ACCOUNT_TYPE_LABEL: Record<AccountType, string> = {
  CASH: "Cash",
  BANK: "Bank",
  CARD: "Card",
  MOBILE_WALLET: "Mobile wallet",
  SAVINGS: "Savings",
  INVESTMENT: "Investment",
  OTHER: "Other",
};

export const COLORS = ["#4f46e5", "#0ea5e9", "#10b981", "#f59e0b", "#ef4444", "#ec4899", "#8b5cf6", "#14b8a6", "#64748b", "#84cc16"];
