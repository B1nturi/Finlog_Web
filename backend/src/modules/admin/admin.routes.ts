import { Router, type Request, type Response } from "express";
import { z } from "zod";
import { actorOf } from "../../lib/context.ts";
import { paginationSchema } from "../../lib/pagination.ts";
import { idParam, zDate, zOptionalId } from "../../lib/zod.ts";
import { AuditAction, Role } from "../../generated/prisma/enums.ts";
import { adminService } from "./admin.service.ts";
import { adminBillingRoutes } from "../billing/billing.routes.ts";
import { adminPlanRoutes } from "../plans/plans.routes.ts";

const usersQuery = paginationSchema.extend({ search: z.string().trim().max(100).optional(), role: z.enum(Role).optional() });
const roleInput = z.object({ role: z.enum(Role) });
const auditQuery = paginationSchema.extend({
  userId: zOptionalId,
  entity: z.string().trim().max(60).optional(),
  entityId: zOptionalId,
  action: z.enum(AuditAction).optional(),
  from: zDate.optional(),
  to: zDate.optional(),
});

const controller = {
  async stats(_req: Request, res: Response) {
    res.json(await adminService.stats());
  },
  async users(req: Request, res: Response) {
    const q = usersQuery.parse(req.query);
    res.json(await adminService.listUsers(q, q.search, q.role));
  },
  async setRole(req: Request, res: Response) {
    res.json(await adminService.setRole(actorOf(req), idParam.parse(req.params).id, roleInput.parse(req.body).role));
  },
  async audit(req: Request, res: Response) {
    const q = auditQuery.parse(req.query);
    res.json(await adminService.auditLogs(q, q));
  },
  async auditEntities(_req: Request, res: Response) {
    res.json(await adminService.auditEntities());
  },
};

/** /api/admin — requireAuth + requireAdmin are applied where this is mounted. */
export const adminRoutes = Router();
adminRoutes.get("/stats", controller.stats);
adminRoutes.get("/users", controller.users);
adminRoutes.put("/users/:id/role", controller.setRole);
adminRoutes.get("/audit-logs", controller.audit);
adminRoutes.get("/audit-logs/entities", controller.auditEntities);
adminRoutes.use("/plans", adminPlanRoutes);
adminRoutes.use(adminBillingRoutes);
