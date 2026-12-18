import { prisma } from "../../lib/prisma.ts";
import { invalid } from "../../lib/errors.ts";
import { ZERO, dec, isDebtKind, type Money } from "../../lib/money.ts";
import { CategoryKind, TxnKind } from "../../generated/prisma/enums.ts";
import type { Account, Category, Contact, Prisma, Tag } from "../../generated/prisma/client.ts";
import { debtsService } from "../debts/debts.service.ts";
import type { TxnInput } from "./transactions.schemas.ts";

/** Everything needed to validate a batch of transactions — loaded once per request (no per-row queries). */
export interface Refs {
  accounts: Map<number, Account>;
  categories: Map<number, Category>;
  contacts: Map<number, Contact>;
  tags: Map<number, Tag>;
}

export async function loadRefs(userId: number): Promise<Refs> {
  const [accounts, categories, contacts, tags] = await Promise.all([
    prisma.account.findMany({ where: { userId } }),
    prisma.category.findMany({ where: { userId } }),
    prisma.contact.findMany({ where: { userId } }),
    prisma.tag.findMany({ where: { userId } }),
  ]);
  return {
    accounts: new Map(accounts.map((a) => [a.id, a])),
    categories: new Map(categories.map((c) => [c.id, c])),
    contacts: new Map(contacts.map((c) => [c.id, c])),
    tags: new Map(tags.map((t) => [t.id, t])),
  };
}

export interface NormalizedTxn {
  data: Omit<Prisma.TransactionUncheckedCreateInput, "userId">;
  tagIds: number[];
  loanAllocations: Array<{ loanId: number; amount: string }>;
}

interface Ctx {
  /** Prefix for field errors in bulk payloads, e.g. "transactions.2." */
  prefix?: string;
  /** When editing, the existing row (archived refs it already uses stay allowed). */
  existing?: {
    id: number;
    accountId: number;
    toAccountId: number | null;
    categoryId: number | null;
    contactId: number | null;
    kind: TxnKind;
    settlementAllocations?: Array<{ loanId: number; amount: Money }>;
  };
  /** Tracks settlements accumulated earlier in the same bulk request. */
  loanSettled?: Map<number, Money>;
}

const CATEGORY_FOR: Partial<Record<TxnKind, CategoryKind>> = {
  [TxnKind.INCOME]: CategoryKind.INCOME,
  [TxnKind.EXPENSE]: CategoryKind.EXPENSE,
};

/**
 * Single source of truth for transaction business rules (used by create, update,
 * import and recurring posting). Mirrors and extends the DB CHECK constraints.
 */
export async function normalizeTxn(input: TxnInput, refs: Refs, ctx: Ctx = {}): Promise<NormalizedTxn> {
  const p = ctx.prefix ?? "";
  const ex = ctx.existing;
  const kind = input.kind;

  const usable = <T extends { archivedAt: Date | null }>(map: Map<number, T>, id: number, currentId?: number | null) => {
    const row = map.get(id);
    return row && (!row.archivedAt || id === currentId) ? row : undefined;
  };

  // Account
  if (!usable(refs.accounts, input.accountId, ex?.accountId)) throw invalid(`${p}accountId`, "Choose one of your active accounts");

  // Transfer target
  let toAccountId: number | null = null;
  if (kind === TxnKind.TRANSFER) {
    if (!input.toAccountId) throw invalid(`${p}toAccountId`, "Choose the destination account");
    if (input.toAccountId === input.accountId) throw invalid(`${p}toAccountId`, "Destination must differ from the source account");
    if (!usable(refs.accounts, input.toAccountId, ex?.toAccountId)) throw invalid(`${p}toAccountId`, "Choose one of your active accounts");
    toAccountId = input.toAccountId;
  }

  // Category: only income/expense, matching kind, leaf (non-group) categories
  let categoryId: number | null = null;
  const expected = CATEGORY_FOR[kind];
  if (input.categoryId && expected) {
    const cat = usable(refs.categories, input.categoryId, ex?.categoryId);
    if (!cat) throw invalid(`${p}categoryId`, "Category not found");
    if (cat.kind !== expected) throw invalid(`${p}categoryId`, `"${cat.name}" is an ${cat.kind.toLowerCase()} category`);
    if (cat.isGroup) throw invalid(`${p}categoryId`, `"${cat.name}" is a group — choose one of its subcategories`);
    categoryId = cat.id;
  }

  // Contact: required for debts/loans, forbidden otherwise
  let contactId: number | null = null;
  if (isDebtKind(kind)) {
    if (!input.contactId) throw invalid(`${p}contactId`, "Choose who this debt/loan is with");
    if (!usable(refs.contacts, input.contactId, ex?.contactId)) throw invalid(`${p}contactId`, "Contact not found");
    contactId = input.contactId;
  }

  // Due date: only on the original BORROW / LEND
  const dueDate = kind === TxnKind.BORROW || kind === TxnKind.LEND ? (input.dueDate ?? null) : null;
  if (dueDate && dueDate < input.txnDate) throw invalid(`${p}dueDate`, "Due date cannot be before the transaction date");

  // Loan link: REPAY settles a BORROW, COLLECT settles a LEND, same contact, not over-paid
  let loanId: number | null = null;
  const inputAllocations = input.loanAllocations ?? ex?.settlementAllocations?.map((allocation) => ({
    loanId: allocation.loanId,
    amount: String(allocation.amount),
  })) ?? [];
  const isSettlement = kind === TxnKind.REPAY || kind === TxnKind.COLLECT;
  const loanAllocations: Array<{ loanId: number; amount: string }> = [];
  if (inputAllocations.length > 0) {
    if (!isSettlement) throw invalid(`${p}loanAllocations`, "Only repayments and collections can be allocated to loans");
    if (inputAllocations.length < 2) throw invalid(`${p}loanAllocations`, "Choose at least two loans to split a settlement");
    if (input.loanId) throw invalid(`${p}loanAllocations`, "Choose either one loan or split this settlement across loans");
    if (new Set(inputAllocations.map((a) => a.loanId)).size !== inputAllocations.length) {
      throw invalid(`${p}loanAllocations`, "Choose each loan only once");
    }

    const total = inputAllocations.reduce((acc, a) => acc.add(dec(a.amount)), ZERO);
    if (!total.eq(dec(input.amount))) throw invalid(`${p}loanAllocations`, "Loan allocations must add up to the repayment or collection amount");

    const userId = refs.accounts.get(input.accountId)!.userId;
    const needed = kind === TxnKind.REPAY ? TxnKind.BORROW : TxnKind.LEND;
    const loans = await prisma.transaction.findMany({
      where: { id: { in: inputAllocations.map((a) => a.loanId) }, userId },
      select: { id: true, kind: true, contactId: true },
    });
    const loanMap = new Map(loans.map((loan) => [loan.id, loan]));

    for (const [index, allocation] of inputAllocations.entries()) {
      const loan = loanMap.get(allocation.loanId);
      if (!loan) throw invalid(`${p}loanAllocations`, `Loan ${index + 1} was not found`);
      if (loan.kind !== needed) {
        throw invalid(`${p}loanAllocations`, `A ${kind.toLowerCase()} must settle a ${needed.toLowerCase()} record`);
      }
      if (loan.contactId !== contactId) {
        throw invalid(`${p}loanAllocations`, "All selected loans must belong to this contact");
      }
      const batchSettled = ctx.loanSettled?.get(loan.id) ?? ZERO;
      const rawOutstanding = (await debtsService.outstandingOf(loan.id, ex?.id)).sub(batchSettled);
      const outstanding: Money = rawOutstanding.gt(ZERO) ? rawOutstanding : ZERO;
      if (dec(allocation.amount).gt(outstanding)) {
        throw invalid(`${p}loanAllocations`, `Only ${outstanding.toFixed(2)} is outstanding on loan ${index + 1}`);
      }
      ctx.loanSettled?.set(loan.id, batchSettled.add(dec(allocation.amount)));
      loanAllocations.push({ loanId: loan.id, amount: allocation.amount });
    }
  } else if (isSettlement && input.loanId) {
    const loan = await prisma.transaction.findUnique({
      where: { id: input.loanId },
      select: { id: true, userId: true, kind: true, contactId: true },
    });
    const needed = kind === TxnKind.REPAY ? TxnKind.BORROW : TxnKind.LEND;
    if (!loan || loan.userId !== refs.accounts.get(input.accountId)!.userId) throw invalid(`${p}loanId`, "Loan not found");
    if (loan.kind !== needed) throw invalid(`${p}loanId`, `A ${kind.toLowerCase()} must settle a ${needed.toLowerCase()} record`);
    if (loan.contactId !== contactId) throw invalid(`${p}loanId`, "The loan belongs to a different contact");
    const batchSettled = ctx.loanSettled?.get(loan.id) ?? ZERO;
    const rawOutstanding = (await debtsService.outstandingOf(loan.id, ex?.id)).sub(batchSettled);
    const outstanding: Money = rawOutstanding.gt(ZERO) ? rawOutstanding : ZERO;
    if (dec(input.amount).gt(outstanding)) {
      throw invalid(`${p}amount`, `Only ${outstanding.toFixed(2)} is outstanding on that loan`);
    }
    ctx.loanSettled?.set(loan.id, batchSettled.add(dec(input.amount)));
    loanId = loan.id;
  }

  // Tags
  const tagIds = [...new Set(input.tagIds)];
  for (const id of tagIds) if (!refs.tags.has(id)) throw invalid(`${p}tagIds`, "Unknown tag");

  return {
    data: {
      kind,
      amount: input.amount,
      feeAmount: input.feeAmount ?? "0",
      txnDate: input.txnDate,
      accountId: input.accountId,
      toAccountId,
      categoryId,
      contactId,
      notes: input.notes ?? null,
      dueDate,
      loanId,
      ...(ex ? {} : { clientId: input.clientId ?? null }),
    },
    tagIds,
    loanAllocations,
  };
}
