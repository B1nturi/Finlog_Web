# syntax=docker/dockerfile:1.7
# ─────────────────────────────────────────────────────────────────────────────
# Finlog web — React SPA served by nginx, which also reverse-proxies /api to the
# API container so the browser sees a single origin (HttpOnly cookies, no CORS).
# Build context: the monorepo root.
#   docker build -f frontend/Dockerfile -t finlog-web .
# ─────────────────────────────────────────────────────────────────────────────
FROM node:22-bookworm-slim AS build
WORKDIR /app
COPY package.json package-lock.json ./
COPY frontend/package.json frontend/package.json
COPY backend/package.json backend/package.json
RUN --mount=type=cache,target=/root/.npm npm ci -w @finlog/frontend --include-workspace-root=false --ignore-scripts
COPY frontend frontend
ARG VITE_API_URL=""
ENV VITE_API_URL=${VITE_API_URL}
RUN npm run build -w @finlog/frontend

FROM nginx:1.27-alpine AS runtime
COPY frontend/nginx.conf /etc/nginx/templates/default.conf.template
COPY --from=build /app/frontend/dist /usr/share/nginx/html
# Upstream API host:port (service name on the docker network)
ENV API_UPSTREAM=finlog-api:4000
EXPOSE 80
HEALTHCHECK --interval=30s --timeout=3s CMD wget -qO- http://127.0.0.1/healthz || exit 1
