import "dotenv/config";
import { defineConfig, env } from "prisma/config";

const isProd = process.env.NODE_ENV === "production";

/**
 * Prisma ORM v7 configuration.
 * The connection URL lives here (not in schema.prisma); the runtime client
 * connects through @prisma/adapter-mariadb (see src/lib/prisma.ts).
 */
export default defineConfig({
  schema: "prisma/schema.prisma",
  migrations: {
    path: "prisma/migrations",
    // Dev runs the TS source; the production image runs the compiled seed.
    seed: isProd ? "node dist/scripts/seed.js" : "tsx src/scripts/seed.ts",
  },
  datasource: {
    url: env("DATABASE_URL"),
  },
});
