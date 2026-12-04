import cron from "node-cron";
import { logger } from "../lib/logger.ts";
import { recurringService } from "../modules/recurring/recurring.service.ts";
import { debtsService } from "../modules/debts/debts.service.ts";
import { billingService } from "../modules/billing/billing.service.ts";
import { notificationsService } from "../modules/notifications/notifications.service.ts";
import { authRepository } from "../modules/auth/auth.repository.ts";

/**
 * In-process scheduler. Every job is idempotent (unique constraints / dedupe
 * keys), so running it on more than one instance is safe — but set
 * SCHEDULER_ENABLED=false on extra replicas to avoid duplicate work.
 */
const running = new Set<string>();

async function run(name: string, job: () => Promise<unknown>) {
  if (running.has(name)) return; // don't overlap with a slow previous run
  running.add(name);
  const started = Date.now();
  try {
    const result = await job();
    logger.info({ job: name, result, ms: Date.now() - started }, "job finished");
  } catch (err) {
    logger.error({ err, job: name }, "job failed");
  } finally {
    running.delete(name);
  }
}

export const jobs = {
  recurring: () => run("recurring", () => recurringService.runDue()),
  daily: () =>
    run("daily", async () => ({
      expired: await billingService.expireLapsed(),
      expiring: await billingService.warnExpiring(),
      loanReminders: await debtsService.sendReminders(),
      tokensPurged: (await authRepository.deleteStale()).count,
      notificationsPurged: (await notificationsService.purgeOld()).count,
    })),
};

export function startScheduler() {
  const tasks = [
    cron.schedule("*/15 * * * *", jobs.recurring, { timezone: "UTC" }),
    cron.schedule("10 0 * * *", jobs.daily, { timezone: "UTC" }),
  ];
  // Catch up shortly after boot (e.g. after downtime).
  const boot = setTimeout(() => {
    void jobs.recurring();
    void jobs.daily();
  }, 10_000);
  logger.info("scheduler started");
  return () => {
    clearTimeout(boot);
    tasks.forEach((t) => t.stop());
  };
}
