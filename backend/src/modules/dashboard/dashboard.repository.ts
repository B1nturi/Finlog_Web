import { prisma } from "../../lib/prisma.ts";
import { sql } from "../../generated/prisma/internal/prismaNamespace.ts";
import type { Money } from "../../lib/money.ts";

export interface BucketRow {
  bucket: string;
  kind: "INCOME" | "EXPENSE";
  total: Money | string | number;
}

export const dashboardRepository = {
  /**
   * Income/expense per month (or year) in ONE sargable range query, replacing
   * Laravel's per-month whereMonth()/whereYear() loops (up to ~156 queries).
   */
  trend: (userId: number, from: Date, toExclusive: Date, granularity: "month" | "year") => {
    const fmt = granularity === "month" ? "%Y-%m" : "%Y";
    return prisma.$queryRaw<BucketRow[]>(sql`
      SELECT bucket, kind, SUM(total) AS total
      FROM (
        SELECT DATE_FORMAT(txn_date, ${fmt}) AS bucket, kind, SUM(amount) AS total
        FROM transactions
        WHERE user_id = ${userId}
          AND kind IN ('INCOME', 'EXPENSE')
          AND txn_date >= ${from} AND txn_date < ${toExclusive}
        GROUP BY bucket, kind
        UNION ALL
        SELECT DATE_FORMAT(txn_date, ${fmt}) AS bucket, 'EXPENSE' AS kind, SUM(fee_amount) AS total
        FROM transactions
        WHERE user_id = ${userId}
          AND fee_amount > 0
          AND txn_date >= ${from} AND txn_date < ${toExclusive}
        GROUP BY bucket
      ) AS combined
      GROUP BY bucket, kind
      ORDER BY bucket
    `);
  },

  /** Expense per (month, category) for analytics. */
  expenseByMonthCategory: (userId: number, from: Date, toExclusive: Date) =>
    prisma.$queryRaw<Array<{ bucket: string; categoryId: number | null; total: Money | string | number }>>(sql`
      SELECT DATE_FORMAT(txn_date, '%Y-%m') AS bucket, category_id AS categoryId, SUM(amount) AS total
      FROM transactions
      WHERE user_id = ${userId} AND kind = 'EXPENSE' AND txn_date >= ${from} AND txn_date < ${toExclusive}
      GROUP BY bucket, category_id
    `),

  sumsByKind: (userId: number, from?: Date, toExclusive?: Date) =>
    prisma.transaction.groupBy({
      by: ["kind"],
      where: { userId, ...(from && toExclusive ? { txnDate: { gte: from, lt: toExclusive } } : {}) },
      _sum: { amount: true, feeAmount: true },
    }),

  expenseByCategory: (userId: number, from: Date, toExclusive: Date) =>
    prisma.transaction.groupBy({
      by: ["categoryId"],
      where: { userId, kind: "EXPENSE", txnDate: { gte: from, lt: toExclusive } },
      _sum: { amount: true },
    }),

  recent: (userId: number, take = 6) =>
    prisma.transaction.findMany({
      where: { userId },
      include: {
        account: { select: { id: true, name: true, color: true } },
        toAccount: { select: { id: true, name: true } },
        category: { select: { id: true, name: true, icon: true, color: true } },
        contact: { select: { id: true, name: true } },
      },
      orderBy: [{ txnDate: "desc" }, { id: "desc" }],
      take,
    }),
};
