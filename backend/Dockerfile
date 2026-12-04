# syntax=docker/dockerfile:1.7
# ─────────────────────────────────────────────────────────────────────────────
# Finlog API — Express + Prisma 7. Build context: the monorepo root.
#   docker build -f backend/Dockerfile -t finlog-api .
# ─────────────────────────────────────────────────────────────────────────────
ARG NODE_VERSION=22-bookworm-slim

FROM node:${NODE_VERSION} AS base
RUN apt-get -o Acquire::Check-Valid-Until=false -o Acquire::Check-Date=false update \
    && apt-get install -y --no-install-recommends openssl ca-certificates tini \
    && rm -rf /var/lib/apt/lists/*
WORKDIR /app
# Prisma 7 loads prisma.config.ts even for `generate`, which requires DATABASE_URL.
# This placeholder is only used at build time — the real URL comes from the runtime env.
ENV DATABASE_URL="mysql://build:build@localhost:3306/build"

# ── deps: full install (incl. dev) for building ──────────────────────────────
FROM base AS deps
COPY package.json package-lock.json ./
COPY backend/package.json backend/package.json
COPY frontend/package.json frontend/package.json
COPY backend/prisma backend/prisma
COPY backend/prisma.config.ts backend/prisma.config.ts
RUN --mount=type=cache,target=/root/.npm npm ci -w @finlog/backend --include-workspace-root=false

# ── build: generate client + compile TS ──────────────────────────────────────
FROM deps AS build
COPY backend backend
RUN npm run prisma:generate -w @finlog/backend && npm run build -w @finlog/backend

# ── prod-deps: runtime dependencies only (prisma CLI stays for migrate deploy) ─
FROM base AS prod-deps
COPY package.json package-lock.json ./
COPY backend/package.json backend/package.json
COPY frontend/package.json frontend/package.json
COPY backend/prisma backend/prisma
COPY backend/prisma.config.ts backend/prisma.config.ts
RUN --mount=type=cache,target=/root/.npm npm ci -w @finlog/backend --include-workspace-root=false --omit=dev \
    && mkdir -p backend/node_modules

# ── runtime ──────────────────────────────────────────────────────────────────
FROM base AS runtime
ENV NODE_ENV=production PORT=4000 STORAGE_DIR=/data/storage
COPY --from=prod-deps --chown=node:node /app/node_modules /app/node_modules
COPY --from=prod-deps --chown=node:node /app/package.json /app/package.json
WORKDIR /app/backend
COPY --chown=node:node backend/package.json ./
COPY --chown=node:node backend/prisma ./prisma
COPY --chown=node:node backend/prisma.config.ts ./
COPY --from=build --chown=node:node /app/backend/dist ./dist
# Workspace-local deps (if npm placed any under backend/node_modules)
COPY --from=prod-deps --chown=node:node /app/backend/node_modules ./node_modules/
RUN mkdir -p /data/storage && chown -R node:node /data
USER node
EXPOSE 4000
VOLUME ["/data/storage"]
HEALTHCHECK --interval=30s --timeout=5s --start-period=20s --retries=3 \
  CMD node -e "fetch('http://127.0.0.1:'+(process.env.PORT||4000)+'/api/health').then(r=>process.exit(r.ok?0:1)).catch(()=>process.exit(1))"
ENTRYPOINT ["/usr/bin/tini", "--"]
CMD ["node", "dist/server.js"]
