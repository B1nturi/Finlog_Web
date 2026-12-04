import { ipKeyGenerator, rateLimit, type Options } from "express-rate-limit";
import { RedisStore, type RedisReply } from "rate-limit-redis";
import { getRedis } from "../lib/redis.ts";

function store(prefix: string): Options["store"] | undefined {
  const redis = getRedis();
  if (!redis) return undefined; // in-memory fallback for local dev
  return new RedisStore({
    prefix: `rl:${prefix}:`,
    sendCommand: (command: string, ...args: string[]) => redis.call(command, ...args) as Promise<RedisReply>,
  });
}

const json = (message: string) => ({ error: { code: "RATE_LIMITED", message } });

export const apiLimiter = rateLimit({
  windowMs: 60_000,
  limit: 300,
  standardHeaders: "draft-8",
  legacyHeaders: false,
  store: store("api"),
  message: json("Too many requests, slow down"),
});

export const loginLimiter = rateLimit({
  windowMs: 15 * 60_000,
  limit: 10,
  standardHeaders: "draft-8",
  legacyHeaders: false,
  store: store("login"),
  keyGenerator: (req) => `${ipKeyGenerator(req.ip ?? "127.0.0.1")}:${String(req.body?.email ?? "").toLowerCase()}`,
  skipSuccessfulRequests: true,
  message: json("Too many login attempts. Try again in 15 minutes."),
});

export const registerLimiter = rateLimit({
  windowMs: 60 * 60_000,
  limit: 10,
  standardHeaders: "draft-8",
  legacyHeaders: false,
  store: store("register"),
  message: json("Too many sign-ups from this address. Try again later."),
});
