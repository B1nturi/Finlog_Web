import type { Request } from "express";
import type { Role } from "../generated/prisma/enums.ts";
import { unauthorized } from "./errors.ts";

/** Who is acting + request metadata, passed from controllers into services. */
export interface Actor {
  userId: number;
  role: Role;
  ip?: string;
  userAgent?: string;
}

export function actorOf(req: Request): Actor {
  if (!req.user) throw unauthorized();
  return {
    userId: req.user.id,
    role: req.user.role,
    ip: req.ip,
    userAgent: req.get("user-agent")?.slice(0, 255),
  };
}
