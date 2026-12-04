import { PrismaMariaDb } from "@prisma/adapter-mariadb";
import { PrismaClient } from "../generated/prisma/client.ts";
import { env } from "../config/env.ts";

/** Build mariadb pool config from a mysql:// URL (works for MySQL 8 and MariaDB). */
function poolConfigFromUrl(raw: string) {
  const url = new URL(raw);
  return {
    host: url.hostname,
    port: url.port ? Number(url.port) : 3306,
    user: decodeURIComponent(url.username),
    password: decodeURIComponent(url.password),
    database: url.pathname.replace(/^\//, ""),
    connectionLimit: env.DB_POOL_SIZE,
    // MySQL 8 default auth (caching_sha2_password) over non-TLS connections
    allowPublicKeyRetrieval: true,
    // Keep DATE / DATETIME values in UTC end-to-end
    timezone: "Z",
    connectTimeout: 5_000,
    acquireTimeout: 8_000,
  };
}

const globalForPrisma = globalThis as unknown as { prisma?: InstanceType<typeof PrismaClient> };

export const prisma =
  globalForPrisma.prisma ??
  new PrismaClient({
    adapter: new PrismaMariaDb(poolConfigFromUrl(env.DATABASE_URL)),
    log: env.isProd ? ["error"] : ["warn", "error"],
  });

if (!env.isProd) globalForPrisma.prisma = prisma;

export type Db = typeof prisma;
/** Interactive-transaction client type. */
export type Tx = Parameters<Parameters<typeof prisma.$transaction>[0]>[0];
