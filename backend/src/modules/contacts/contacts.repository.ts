import { prisma } from "../../lib/prisma.ts";
import type { Prisma } from "../../generated/prisma/client.ts";

export const contactsRepository = {
  list: (userId: number, includeArchived: boolean, search?: string) =>
    prisma.contact.findMany({
      where: {
        userId,
        ...(includeArchived ? {} : { archivedAt: null }),
        ...(search ? { OR: [{ name: { contains: search } }, { phone: { contains: search } }] } : {}),
      },
      orderBy: [{ archivedAt: "asc" }, { name: "asc" }],
    }),
  findOwned: (userId: number, id: number) => prisma.contact.findFirst({ where: { id, userId } }),
  create: (data: Prisma.ContactUncheckedCreateInput) => prisma.contact.create({ data }),
  update: (id: number, data: Prisma.ContactUncheckedUpdateInput) => prisma.contact.update({ where: { id }, data }),
  delete: (id: number) => prisma.contact.delete({ where: { id } }),
  txnCount: (id: number) => prisma.transaction.count({ where: { contactId: id } }),
};
