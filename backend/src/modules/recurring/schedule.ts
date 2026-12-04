import { RecurrenceFrequency } from "../../generated/prisma/enums.ts";
import { addDays, addMonths } from "../../lib/dates.ts";

/**
 * The n-th occurrence (n ≥ 0) of a schedule anchored at `start`. Months are
 * always computed from the anchor, so "31st monthly" yields Jan 31, Feb 28/29,
 * Mar 31 … rather than drifting to the 28th.
 */
export function occurrence(start: Date, freq: RecurrenceFrequency, interval: number, n: number): Date {
  switch (freq) {
    case RecurrenceFrequency.DAILY:
      return addDays(start, n * interval);
    case RecurrenceFrequency.WEEKLY:
      return addDays(start, n * interval * 7);
    case RecurrenceFrequency.MONTHLY:
      return addMonths(start, n * interval);
    case RecurrenceFrequency.YEARLY:
      return addMonths(start, n * interval * 12);
  }
}

/** First occurrence strictly after `after` (or ≥ `start` when `after` is before it). */
export function nextOccurrenceAfter(start: Date, freq: RecurrenceFrequency, interval: number, after: Date): Date {
  if (after < start) return start;
  const days = (after.getTime() - start.getTime()) / 86_400_000;
  const approxUnit =
    freq === RecurrenceFrequency.DAILY ? 1 : freq === RecurrenceFrequency.WEEKLY ? 7 : freq === RecurrenceFrequency.MONTHLY ? 30.44 : 365.25;
  let n = Math.max(0, Math.floor(days / (approxUnit * interval)) - 1);
  let d = occurrence(start, freq, interval, n);
  while (d <= after) d = occurrence(start, freq, interval, ++n);
  return d;
}

/** First occurrence on or after `onOrAfter`. */
export function firstOccurrenceFrom(start: Date, freq: RecurrenceFrequency, interval: number, onOrAfter: Date): Date {
  return nextOccurrenceAfter(start, freq, interval, addDays(onOrAfter, -1));
}

export function upcoming(
  rule: { startDate: Date; frequency: RecurrenceFrequency; interval: number; nextRunDate: Date | null; endDate: Date | null },
  until: Date,
  max = 12,
): Date[] {
  const out: Date[] = [];
  let d = rule.nextRunDate;
  while (d && d <= until && (!rule.endDate || d <= rule.endDate) && out.length < max) {
    out.push(d);
    d = nextOccurrenceAfter(rule.startDate, rule.frequency, rule.interval, d);
  }
  return out;
}
