/** All calendar dates are handled as UTC midnight to match MySQL DATE columns. */
const ISO_DATE = /^\d{4}-\d{2}-\d{2}$/;

export function parseDate(value: string): Date {
  if (!ISO_DATE.test(value)) throw new Error(`Invalid date: ${value}`);
  const [y, m, d] = value.split("-").map(Number);
  const date = new Date(Date.UTC(y, m - 1, d));
  if (date.getUTCFullYear() !== y || date.getUTCMonth() !== m - 1 || date.getUTCDate() !== d) {
    throw new Error(`Invalid date: ${value}`);
  }
  return date;
}

export const formatDate = (d: Date) => d.toISOString().slice(0, 10);
export const formatMonth = (d: Date) => d.toISOString().slice(0, 7);

export const DEFAULT_TIMEZONE = "Asia/Dhaka";

export function isValidTimeZone(tz: string): boolean {
  try {
    Intl.DateTimeFormat(undefined, { timeZone: tz });
    return true;
  } catch {
    return false;
  }
}

export function todayInZone(timeZone: string = DEFAULT_TIMEZONE): Date {
  const tz = isValidTimeZone(timeZone) ? timeZone : DEFAULT_TIMEZONE;
  const parts = new Intl.DateTimeFormat("en-CA", {
    timeZone: tz,
    year: "numeric",
    month: "2-digit",
    day: "2-digit",
  }).formatToParts(new Date());
  const y = Number(parts.find((p) => p.type === "year")?.value);
  const m = Number(parts.find((p) => p.type === "month")?.value);
  const d = Number(parts.find((p) => p.type === "day")?.value);
  return new Date(Date.UTC(y, m - 1, d));
}

export function todayUtc(): Date {
  return todayInZone(DEFAULT_TIMEZONE);
}

export const startOfMonth = (d: Date) => new Date(Date.UTC(d.getUTCFullYear(), d.getUTCMonth(), 1));
export const addMonths = (d: Date, n: number) => {
  const day = d.getUTCDate();
  const target = new Date(Date.UTC(d.getUTCFullYear(), d.getUTCMonth() + n, 1));
  const lastDay = new Date(Date.UTC(target.getUTCFullYear(), target.getUTCMonth() + 1, 0)).getUTCDate();
  target.setUTCDate(Math.min(day, lastDay));
  return target;
};
export const addDays = (d: Date, n: number) => new Date(d.getTime() + n * 86_400_000);
export const addYears = (d: Date, n: number) => addMonths(d, n * 12);

/** [start, endExclusive) of the month containing `d`. */
export function monthRange(d: Date): [Date, Date] {
  const s = startOfMonth(d);
  return [s, addMonths(s, 1)];
}

/** Parse "YYYY-MM" → first day of that month (UTC). */
export function parseMonth(value: string): Date {
  return parseDate(`${value}-01`);
}
