import { prisma } from "../../lib/prisma.ts";
import { conflict, invalid, notFound } from "../../lib/errors.ts";
import { audit } from "../../lib/audit.ts";
import type { Actor } from "../../lib/context.ts";
import { AuditAction } from "../../generated/prisma/enums.ts";
import { plansRepository as repo } from "./plans.repository.ts";
import type { PlanInput } from "./plans.schemas.ts";

const slugify = (s: string) =>
  s
    .toLowerCase()
    .trim()
    .replace(/[^a-z0-9]+/g, "-")
    .replace(/^-+|-+$/g, "")
    .slice(0, 80);

export const plansService = {
  listPublic: () => repo.listPublic(),
  listAdmin: () => repo.listAdmin(),

  async create(actor: Actor, input: PlanInput) {
    const slug = input.slug || slugify(input.name);
    if (!slug) throw invalid("slug", "Enter a URL slug using lowercase letters, numbers and dashes");
    if (await repo.slugTaken(slug)) throw conflict(`Slug "${slug}" is already used`);
    const plan = await prisma.$transaction(async (tx) => {
      if (input.isDefault) await repo.clearDefault(tx);
      return repo.create(tx, { ...input, slug });
    });
    await audit(actor, AuditAction.CREATE, "Plan", plan.id, { after: plan });
    return plan;
  },

  async update(actor: Actor, id: number, input: PlanInput) {
    const before = await repo.findById(id);
    if (!before) throw notFound("Plan");
    const slug = input.slug || slugify(input.name);
    if (!slug) throw invalid("slug", "Enter a URL slug using lowercase letters, numbers and dashes");
    if (await repo.slugTaken(slug, id)) throw conflict(`Slug "${slug}" is already used`);
    const plan = await prisma.$transaction(async (tx) => {
      if (input.isDefault) await repo.clearDefault(tx, id);
      return repo.update(tx, id, { ...input, slug });
    });
    await audit(actor, AuditAction.UPDATE, "Plan", id, { before, after: plan });
    return plan;
  },

  /** Plans with any subscription/request history are deactivated, never deleted. */
  async remove(actor: Actor, id: number) {
    const plan = await repo.findById(id);
    if (!plan) throw notFound("Plan");
    if (plan.isDefault) throw conflict("The default plan cannot be removed. Mark another plan as default first.");
    if ((await repo.referenceCount(id)) > 0) {
      const updated = await prisma.$transaction((tx) => repo.update(tx, id, { isActive: false }));
      await audit(actor, AuditAction.ARCHIVE, "Plan", id, { before: plan, after: updated });
      return { deleted: false, deactivated: true };
    }
    await repo.delete(id);
    await audit(actor, AuditAction.DELETE, "Plan", id, { before: plan });
    return { deleted: true, deactivated: false };
  },
};
