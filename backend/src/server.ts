import fs from "node:fs";
import { env } from "./config/env.ts";
import { logger } from "./lib/logger.ts";
import { prisma } from "./lib/prisma.ts";
import { STORAGE_ROOT } from "./lib/storage.ts";
import { createApp } from "./app.ts";
import { startScheduler } from "./jobs/scheduler.ts";

fs.mkdirSync(STORAGE_ROOT, { recursive: true });

const app = createApp();
const server = app.listen(env.PORT, "0.0.0.0", () => {
  logger.info(`Finlog API listening on http://0.0.0.0:${env.PORT} (${env.NODE_ENV})`);
});

const stopScheduler = env.SCHEDULER_ENABLED ? startScheduler() : () => undefined;

async function shutdown(signal: string) {
  logger.info({ signal }, "shutting down");
  stopScheduler();
  server.close(async () => {
    await prisma.$disconnect();
    process.exit(0);
  });
  setTimeout(() => process.exit(1), 10_000).unref();
}
process.on("SIGTERM", () => void shutdown("SIGTERM"));
process.on("SIGINT", () => void shutdown("SIGINT"));
process.on("unhandledRejection", (err) => logger.error({ err }, "unhandled rejection"));
