import { prisma } from "../../lib/prisma.ts";
import { badRequest, notFound } from "../../lib/errors.ts";
import { audit } from "../../lib/audit.ts";
import type { Actor } from "../../lib/context.ts";
import { ZERO, toNum, type Money } from "../../lib/money.ts";
import { paged, skipTake } from "../../lib/pagination.ts";
import { removeFile } from "../../lib/storage.ts";
import { logger } from "../../lib/logger.ts";
import { AuditAction, TxnKind } from "../../generated/prisma/enums.ts";
import type { Prisma } from "../../generated/prisma/client.ts";
import { entitlements } from "../billing/entitlements.service.ts";
import { budgetsService } from "../budgets/budgets.service.ts";
import { subtreeIds } from "../categories/categories.service.ts";
import { buildWhere, present, transactionsRepository as repo } from "./transactions.repository.ts";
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

  /** Creates 1..50 transactions atomically. Plan quota is checked for the whole batch. */
  async create(actor: Actor, inputs: TxnInput[]) {
    await entitlements.assertCanCreate(actor.userId, "transactions", inputs.length);
    const refs = await loadRefs(actor.userId);
    const loanSettled = new Map<number, Money>();
    const normalized: NormalizedTxn[] = [];
    for (const [i, input] of inputs.entries()) {
      normalized.push(await normalizeTxn(input, refs, { prefix: inputs.length > 1 ? `transactions.${i}.` : "", loanSettled }));
    }
    const created = await prisma.$transaction(async (tx) => {
      const out = [];
      for (const n of normalized) out.push(await repo.create(tx, { ...n.data, userId: actor.userId }, n.tagIds));
      return out;
    });
    for (const t of created) await audit(actor, AuditAction.CREATE, "Transaction", t.id, { after: t });
    await budgetsService.checkAlerts(actor.userId, created).catch((err) => logger.warn({ err }, "budget alert check failed"));
    return created.map(present);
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
    await Promise.all(files.map((f) => removeFile(f.storageKey).catch(() => undefined)));
    await audit(actor, AuditAction.DELETE, "Transaction", id, { before });
  },
};
