import { Redis } from "ioredis";
import { env } from "../config/env.ts";
import { logger } from "./logger.ts";

let client: Redis | null | undefined;

/** Optional shared Redis (rate-limit store). Returns null when REDIS_URL is unset. */
export function getRedis(): Redis | null {
  if (client !== undefined) return client;
  if (!env.REDIS_URL) return (client = null);
  client = new Redis(env.REDIS_URL, { maxRetriesPerRequest: 2, enableOfflineQueue: false, lazyConnect: false });
  client.on("error", (err) => logger.warn({ err: err.message }, "redis error"));
  return client;
}
