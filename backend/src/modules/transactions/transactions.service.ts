import { prisma } from "../../lib/prisma.ts";
import { badRequest, notFound } from "../../lib/errors.ts";
import { audit } from "../../lib/audit.ts";
import type { Actor } from "../../lib/context.ts";
import { ZERO, toNum, type Money } from "../../lib/money.ts";
import { paged, skipTake } from "../../lib/pagination.ts";
import { removeFile } from "../../lib/storage.ts";
import { logger } from "../../lib/logger.ts";
import { recordTombstone } from "../../lib/sync.ts";
import { AuditAction, TxnKind } from "../../generated/prisma/enums.ts";
import type { Prisma } from "../../generated/prisma/client.ts";
import { entitlements } from "../billing/entitlements.service.ts";
import { budgetsService } from "../budgets/budgets.service.ts";
import { subtreeIds } from "../categories/categories.service.ts";
import { buildWhere, present, transactionsRepository as repo, txnInclude, type TxnWithRelations } from "./transactions.repository.ts";
import { loadRefs, normalizeTxn, type NormalizedTxn } from "./transactions.rules.ts";
import type { TxnFilter, TxnInput, TxnListQuery } from "./transactions.schemas.ts";

const ORDER: Record<TxnListQuery["sort"], Prisma.TransactionOrderByWithRelationInput[]> = {
  date_desc: [{ txnDate: "desc" }, { id: "desc" }],
  date_asc: [{ txnDate: "asc" }, { id: "asc" }],
  amount_desc: [{ amount: "desc" }, { txnDate: "desc" }],
  amount_asc: [{ amount: "asc" }, { txnDate: "desc" }],
};

/** Category filter includes all subcategories (Laravel's export forgot this). */
async function resolveWhere(userId: number, f: TxnFilter) {
  let categoryIds: number[] | undefined;
  if (f.categoryId) {
    const cats = await prisma.category.findMany({ where: { userId }, select: { id: true, parentId: true } });
    categoryIds = cats.some((c) => c.id === f.categoryId) ? subtreeIds(cats, f.categoryId) : [-1];
  }
  return buildWhere(userId, f, categoryIds);
}

function summarize(rows: Array<{ kind: TxnKind; _sum: { amount: Money | null }; _count: { _all: number } }>) {
  const s = Object.fromEntries(Object.values(TxnKind).map((k) => [k, ZERO])) as Record<TxnKind, Money>;
  let count = 0;
  for (const r of rows) {
    s[r.kind] = r._sum.amount ?? ZERO;
    count += r._count._all;
  }
  return {
    income: toNum(s.INCOME),
    expense: toNum(s.EXPENSE),
    net: toNum(s.INCOME.sub(s.EXPENSE)),
    transfer: toNum(s.TRANSFER),
    borrowed: toNum(s.BORROW),
    lent: toNum(s.LEND),
    repaid: toNum(s.REPAY),
    collected: toNum(s.COLLECT),
    count,
  };
}

export const transactionsService = {
  async list(userId: number, q: TxnListQuery) {
    const where = await resolveWhere(userId, q);
    const { skip, take } = skipTake(q);
    const [items, total, sums] = await Promise.all([
      repo.list(where, ORDER[q.sort], skip, take),
      repo.count(where),
      repo.sumsByKind(where),
    ]);
    return { ...paged(items.map(present), total, q), summary: summarize(sums) };
  },

  /** Unpaginated, for export (capped). */
  async listAll(userId: number, f: TxnFilter, cap = 50_000) {
    const where = await resolveWhere(userId, f);
    return repo.list(where, ORDER.date_desc, 0, cap);
  },

  async get(userId: number, id: number) {
    const t = await repo.detail(userId, id);
    if (!t) throw notFound("Transaction");
    const { tags, _count, ...rest } = t;
    return { ...rest, tags: tags.map((x) => x.tag), attachmentCount: _count.attachments, settlementCount: _count.settlements };
  },

  /** Creates 1..50 transactions atomically. Idempotent on `clientId` for offline retries. */
  async create(actor: Actor, inputs: TxnInput[]) {
    const clientIds = inputs.map((i) => i.clientId).filter((v): v is string => !!v);
    const existingByClient = new Map<string, TxnWithRelations>();
    if (clientIds.length > 0) {
      const found = await prisma.transaction.findMany({
        where: { userId: actor.userId, clientId: { in: clientIds } },
        include: txnInclude,
      });
      for (const row of found) {
        if (row.clientId) existingByClient.set(row.clientId, row);
      }
    }

    const toCreate: Array<{ index: number; input: TxnInput }> = [];
    for (const [i, input] of inputs.entries()) {
      if (input.clientId && existingByClient.has(input.clientId)) continue;
      toCreate.push({ index: i, input });
    }

    const createdByIndex = new Map<number, TxnWithRelations>();
    if (toCreate.length > 0) {
      await entitlements.assertCanCreate(actor.userId, "transactions", toCreate.length);
      const refs = await loadRefs(actor.userId);
      const loanSettled = new Map<number, Money>();
      const normalized: Array<{ index: number; n: NormalizedTxn }> = [];
      for (const { index, input } of toCreate) {
        normalized.push({
          index,
          n: await normalizeTxn(input, refs, { prefix: inputs.length > 1 ? `transactions.${index}.` : "", loanSettled }),
        });
      }
      const created = await prisma.$transaction(async (tx) => {
        const out: Array<{ index: number; row: TxnWithRelations }> = [];
        for (const { index, n } of normalized) {
          out.push({ index, row: await repo.create(tx, { ...n.data, userId: actor.userId }, n.tagIds) });
        }
        return out;
      });
      for (const { index, row } of created) {
        createdByIndex.set(index, row);
        await audit(actor, AuditAction.CREATE, "Transaction", row.id, { after: row });
      }
      await budgetsService
        .checkAlerts(actor.userId, created.map((c) => c.row))
        .catch((err) => logger.warn({ err }, "budget alert check failed"));
    }

    const ordered: TxnWithRelations[] = [];
    for (const [i, input] of inputs.entries()) {
      const row = (input.clientId ? existingByClient.get(input.clientId) : undefined) ?? createdByIndex.get(i);
      if (row) ordered.push(row);
    }
    return ordered.map(present);
  },

  /** Editing never consumes plan quota (Laravel blocked edits at the monthly limit). */
  async update(actor: Actor, id: number, input: TxnInput) {
    const before = await repo.findOwned(actor.userId, id);
    if (!before) throw notFound("Transaction");
    if (before._count.settlements > 0 && input.kind !== before.kind) {
      throw badRequest("This loan has repayments linked to it, so its type cannot be changed");
    }
    if (before._count.settlements > 0 && input.contactId !== before.contactId) {
      throw badRequest("This loan has repayments linked to it, so its contact cannot be changed");
    }
    const refs = await loadRefs(actor.userId);
    const n = await normalizeTxn(input, refs, { existing: before });
    if (before._count.settlements > 0) {
      const settled = await prisma.transaction.aggregate({ where: { loanId: id }, _sum: { amount: true } });
      if ((settled._sum.amount ?? ZERO).gt(n.data.amount as string)) {
        throw badRequest(`Amount cannot be less than the ${toNum(settled._sum.amount).toFixed(2)} already settled`);
      }
    }
    const updated = await prisma.$transaction((tx) => repo.update(tx, id, n.data, n.tagIds));
    await audit(actor, AuditAction.UPDATE, "Transaction", id, { before, after: updated });
    await budgetsService.checkAlerts(actor.userId, [updated]).catch((err) => logger.warn({ err }, "budget alert check failed"));
    return present(updated);
  },

  async remove(actor: Actor, id: number) {
    const before = await repo.findOwned(actor.userId, id);
    if (!before) throw notFound("Transaction");
    const files = await repo.attachmentKeys(id);
    // Linked repayments keep existing (loan_id → NULL via FK) and still count toward the contact balance.
    await prisma.$transaction((tx) => repo.delete(tx, id));
    await recordTombstone(actor.userId, "transaction", id);
    await Promise.all(files.map((f) => removeFile(f.storageKey).catch(() => undefined)));
    await audit(actor, AuditAction.DELETE, "Transaction", id, { before });
  },
};
