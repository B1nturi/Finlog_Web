import { prisma } from "../../lib/prisma.ts";
import { INFLOW_KINDS, ZERO, type Money } from "../../lib/money.ts";
import { TxnKind } from "../../generated/prisma/enums.ts";

/**
 * Computes balances for all of a user's accounts with exactly two grouped
 * queries (replaces Laravel's 3-queries-per-account `balance` accessor).
 *
 *   balance = Σ inflows(account) − Σ outflows(account) + Σ transfers received
 */
export async function accountBalances(userId: number, opts: { asOf?: Date } = {}): Promise<Map<number, Money>> {
  const dateFilter = opts.asOf ? { txnDate: { lte: opts.asOf } } : {};
  const [byKind, received] = await Promise.all([
    prisma.transaction.groupBy({
      by: ["accountId", "kind"],
      where: { userId, ...dateFilter },
      _sum: { amount: true },
    }),
    prisma.transaction.groupBy({
      by: ["toAccountId"],
      where: { userId, kind: TxnKind.TRANSFER, toAccountId: { not: null }, ...dateFilter },
      _sum: { amount: true },
    }),
  ]);

  const balances = new Map<number, Money>();
  const add = (id: number, v: Money) => balances.set(id, (balances.get(id) ?? ZERO).add(v));

  for (const row of byKind) {
    const amt = row._sum.amount ?? ZERO;
    add(row.accountId, INFLOW_KINDS.includes(row.kind) ? amt : amt.neg());
  }
  for (const row of received) {
    if (row.toAccountId != null) add(row.toAccountId, row._sum.amount ?? ZERO);
  }
  return balances;
}
