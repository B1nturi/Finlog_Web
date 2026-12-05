import { badRequest, invalid, notFound } from "../../lib/errors.ts";
import { audit } from "../../lib/audit.ts";
import type { Actor } from "../../lib/context.ts";
import { prisma } from "../../lib/prisma.ts";
import { recordTombstone } from "../../lib/sync.ts";
import { AuditAction, type CategoryKind } from "../../generated/prisma/enums.ts";
import type { Category } from "../../generated/prisma/client.ts";
import { entitlements } from "../billing/entitlements.service.ts";
import { categoriesRepository as repo } from "./categories.repository.ts";
import type { CategoryInput } from "./categories.schemas.ts";

const MAX_DEPTH = 3;

type Node = Pick<Category, "id" | "parentId">;

/** All ids in the subtree rooted at `rootId` (inclusive) — computed in memory, no recursive queries. */
export function subtreeIds(categories: Node[], rootId: number): number[] {
  const children = new Map<number, number[]>();
  for (const c of categories) {
    if (c.parentId != null) children.set(c.parentId, [...(children.get(c.parentId) ?? []), c.id]);
  }
  const out: number[] = [];
  const stack = [rootId];
  while (stack.length) {
    const id = stack.pop()!;
    out.push(id);
    stack.push(...(children.get(id) ?? []));
  }
  return out;
}

function depthOf(categories: Node[], id: number | null): number {
  const byId = new Map(categories.map((c) => [c.id, c]));
  let depth = 0;
  let cur = id;
  while (cur != null && depth <= MAX_DEPTH + 1) {
    depth++;
    cur = byId.get(cur)?.parentId ?? null;
  }
  return depth;
}

/** "Parent › Child" display path for every category. */
export function categoryPaths(categories: Array<Pick<Category, "id" | "parentId" | "name">>): Map<number, string> {
  const byId = new Map(categories.map((c) => [c.id, c]));
  const paths = new Map<number, string>();
  for (const c of categories) {
    const parts: string[] = [];
    let cur: typeof c | undefined = c;
    let guard = 0;
    while (cur && guard++ < 10) {
      parts.unshift(cur.name);
      cur = cur.parentId != null ? byId.get(cur.parentId) : undefined;
    }
    paths.set(c.id, parts.join(" › "));
  }
  return paths;
}

async function validateParent(userId: number, input: CategoryInput, all: Category[], selfId?: number) {
  if (input.parentId == null) return;
  const parent = all.find((c) => c.id === input.parentId);
  if (!parent || parent.userId !== userId || parent.archivedAt) throw invalid("parentId", "Parent category not found");
  if (!parent.isGroup) throw invalid("parentId", "The parent must be a group category");
  if (parent.kind !== input.kind) throw invalid("parentId", "The parent must have the same type (income/expense)");
  if (selfId != null && subtreeIds(all, selfId).includes(parent.id)) {
    throw invalid("parentId", "A category cannot be moved under itself or its own subcategory");
  }
  const subtreeHeight = selfId != null ? Math.max(...subtreeIds(all, selfId).map((id) => depthOf(all, id) - depthOf(all, selfId) + 1)) : 1;
  if (depthOf(all, parent.id) + subtreeHeight > MAX_DEPTH) {
    throw invalid("parentId", `Categories can be nested at most ${MAX_DEPTH} levels deep`);
  }
}

export const categoriesService = {
  /** Flat list + tree, with transaction counts — 2 queries total. */
  async list(userId: number, opts: { kind?: CategoryKind; includeArchived?: boolean; search?: string }) {
    const [all, counts] = await Promise.all([repo.listAll(userId, opts.includeArchived), repo.txnCounts(userId)]);
    const countMap = new Map(counts.map((c) => [c.categoryId!, c._count._all]));
    const paths = categoryPaths(all);
    let items = all.map((c) => ({ ...c, path: paths.get(c.id)!, transactionCount: countMap.get(c.id) ?? 0 }));
    if (opts.kind) items = items.filter((c) => c.kind === opts.kind);
    if (opts.search) {
      const s = opts.search.toLowerCase();
      items = items.filter((c) => c.path.toLowerCase().includes(s));
    }
    return items;
  },

  async get(userId: number, id: number) {
    const c = await repo.findOwned(userId, id);
    if (!c) throw notFound("Category");
    return c;
  },

  async create(actor: Actor, input: CategoryInput) {
    if (input.clientId) {
      const existing = await prisma.category.findUnique({
        where: { userId_clientId: { userId: actor.userId, clientId: input.clientId } },
      });
      if (existing) return existing;
    }
    await entitlements.assertCanCreate(actor.userId, "categories");
    const all = await repo.listAll(actor.userId, true);
    await validateParent(actor.userId, input, all);
    const category = await repo.create({ ...input, parentId: input.parentId ?? null, userId: actor.userId });
    await audit(actor, AuditAction.CREATE, "Category", category.id, { after: category });
    return category;
  },

  async update(actor: Actor, id: number, input: CategoryInput) {
    const before = await categoriesService.get(actor.userId, id);
    const all = await repo.listAll(actor.userId, true);
    const liveChildren = all.filter((c) => c.parentId === id && !c.archivedAt);
    if (liveChildren.length > 0) {
      if (!input.isGroup) throw invalid("isGroup", "A category with subcategories must stay a group");
      if (input.kind !== before.kind) throw invalid("kind", "Move or remove the subcategories before changing the type");
    }
    // Group categories can't hold transactions directly.
    if (input.isGroup && !before.isGroup && (await repo.txnCount(id)) > 0) {
      throw invalid("isGroup", "This category already has transactions, so it cannot become a group");
    }
    await validateParent(actor.userId, input, all, id);
    const { clientId: _ignored, ...updateData } = input;
    const category = await repo.update(id, { ...updateData, parentId: input.parentId ?? null });
    await audit(actor, AuditAction.UPDATE, "Category", id, { before, after: category });
    return category;
  },

  /** Children move up to this category's parent; used categories are archived. */
  async remove(actor: Actor, id: number) {
    const before = await categoriesService.get(actor.userId, id);
    if (before.archivedAt) throw badRequest("Category is already archived");
    await repo.reparentChildren(id, before.parentId);
    if ((await repo.usage(id)) > 0) {
      const archived = await repo.update(id, { archivedAt: new Date(), liveKey: null });
      await audit(actor, AuditAction.ARCHIVE, "Category", id, { before, after: archived });
      return { archived: true, deleted: false };
    }
    await repo.delete(id);
    await recordTombstone(actor.userId, "category", id);
    await audit(actor, AuditAction.DELETE, "Category", id, { before });
    return { archived: false, deleted: true };
  },

  async restore(actor: Actor, id: number) {
    const before = await categoriesService.get(actor.userId, id);
    if (!before.archivedAt) throw badRequest("Category is not archived");
    await entitlements.assertCanCreate(actor.userId, "categories");
    const category = await repo.update(id, { archivedAt: null, liveKey: 1 });
    await audit(actor, AuditAction.UPDATE, "Category", id, { before, after: category });
    return category;
  },
};
