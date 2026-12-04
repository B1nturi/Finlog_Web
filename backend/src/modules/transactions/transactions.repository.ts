import { prisma, type Tx } from "../../lib/prisma.ts";
import type { Prisma } from "../../generated/prisma/client.ts";
import { DEBT_KINDS, STANDARD_KINDS } from "../../lib/money.ts";
import type { TxnFilter } from "./transactions.schemas.ts";

type Db = Tx | typeof prisma;

export const txnInclude = {
  account: { select: { id: true, name: true, type: true, color: true, icon: true } },
  toAccount: { select: { id: true, name: true, type: true, color: true, icon: true } },
  category: { select: { id: true, name: true, icon: true, color: true, parentId: true, kind: true } },
  contact: { select: { id: true, name: true, kind: true } },
  loan: { select: { id: true, kind: true, amount: true, txnDate: true, dueDate: true } },
  tags: { select: { tag: { select: { id: true, name: true, color: true } } } },
  recurringRule: { select: { id: true, name: true } },
  _count: { select: { attachments: true, settlements: true } },
} satisfies Prisma.TransactionInclude;

export type TxnWithRelations = Prisma.TransactionGetPayload<{ include: typeof txnInclude }>;

/** Flatten the tag join rows for API consumers. */
export const present = ({ tags, _count, ...t }: TxnWithRelations) => ({
  ...t,
  tags: tags.map((x) => x.tag),
  attachmentCount: _count.attachments,
  settlementCount: _count.settlements,
});

/** Builds the WHERE clause shared by list, summary and export. */
export function buildWhere(userId: number, f: TxnFilter, categoryIds?: number[]): Prisma.TransactionWhereInput {
  const and: Prisma.TransactionWhereInput[] = [{ userId }];
  if (f.kind) and.push({ kind: f.kind });
  else if (f.scope === "standard") and.push({ kind: { in: [...STANDARD_KINDS] } });
  else if (f.scope === "debt") and.push({ kind: { in: [...DEBT_KINDS] } });
  if (f.accountId) and.push({ OR: [{ accountId: f.accountId }, { toAccountId: f.accountId }] });
  if (categoryIds) and.push({ categoryId: { in: categoryIds } });
  if (f.contactId) and.push({ contactId: f.contactId });
  if (f.tagId) and.push({ tags: { some: { tagId: f.tagId } } });
  if (f.from) and.push({ txnDate: { gte: f.from } });
  if (f.to) and.push({ txnDate: { lte: f.to } });
  if (f.minAmount != null) and.push({ amount: { gte: f.minAmount } });
  if (f.maxAmount != null) and.push({ amount: { lte: f.maxAmount } });
  if (f.search) {
    const s = f.search;
    const or: Prisma.TransactionWhereInput[] = [
      { notes: { contains: s } },
      { account: { name: { contains: s } } },
      { toAccount: { name: { contains: s } } },
      { category: { name: { contains: s } } },
      { contact: { name: { contains: s } } },
      { tags: { some: { tag: { name: { contains: s.replace(/^#/, "") } } } } },
    ];
    if (/^\d+(\.\d+)?$/.test(s)) or.push({ amount: { equals: s } });
    and.push({ OR: or });
  }
  return { AND: and };
}

export const transactionsRepository = {
  list: (where: Prisma.TransactionWhereInput, orderBy: Prisma.TransactionOrderByWithRelationInput[], skip: number, take: number) =>
    prisma.transaction.findMany({ where, include: txnInclude, orderBy, skip, take }),
  count: (where: Prisma.TransactionWhereInput) => prisma.transaction.count({ where }),
  sumsByKind: (where: Prisma.TransactionWhereInput) =>
    prisma.transaction.groupBy({ by: ["kind"], where, _sum: { amount: true }, _count: { _all: true } }),
  findOwned: (userId: number, id: number, db: Db = prisma) =>
    db.transaction.findFirst({ where: { id, userId }, include: txnInclude }),
  detail: (userId: number, id: number) =>
    prisma.transaction.findFirst({
      where: { id, userId },
      include: {
        ...txnInclude,
        attachments: { select: { id: true, originalName: true, mimeType: true, sizeBytes: true, createdAt: true } },
        settlements: { select: { id: true, kind: true, amount: true, txnDate: true, notes: true }, orderBy: { txnDate: "asc" } },
      },
    }),
  create: (db: Db, data: Prisma.TransactionUncheckedCreateInput, tagIds: number[]) =>
    db.transaction.create({
      data: { ...data, tags: tagIds.length ? { create: tagIds.map((tagId) => ({ tagId })) } : undefined },
      include: txnInclude,
    }),
  update: (db: Db, id: number, data: Prisma.TransactionUncheckedUpdateInput, tagIds: number[]) =>
    db.transaction.update({
      where: { id },
      data: { ...data, tags: { deleteMany: {}, create: tagIds.map((tagId) => ({ tagId })) } },
      include: txnInclude,
    }),
  delete: (db: Db, id: number) => db.transaction.delete({ where: { id } }),
  attachmentKeys: (id: number) =>
    prisma.attachment.findMany({ where: { transactionId: id }, select: { storageKey: true } }),
};
