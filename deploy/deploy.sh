#!/usr/bin/env bash
# ─────────────────────────────────────────────────────────────────────────────
# Finlog VPS deployment helper. Run from the repository root on the server.
#
#   ./deploy/deploy.sh infra     # first time: network + shared MySQL/Redis/proxy
#   ./deploy/deploy.sh app       # build & (re)deploy Finlog (runs migrations first)
#   ./deploy/deploy.sh seed      # one-time: plans + admin user
#   ./deploy/deploy.sh update    # git pull + app
#   ./deploy/deploy.sh logs      # follow API logs
#   ./deploy/deploy.sh status
# ─────────────────────────────────────────────────────────────────────────────
set -euo pipefail
cd "$(dirname "$0")/.."

NETWORK=shared_app_network
INFRA="docker compose -f infra/infra-docker-compose.yml --env-file infra/.env"
APP="docker compose -f app-docker-compose.yml --env-file .env.production"

need() { [[ -f "$1" ]] || { echo "✖ Missing $1 — copy it from $1.example (or ${1%.*}.example) and fill it in."; exit 1; }; }

ensure_network() {
  docker network inspect "$NETWORK" >/dev/null 2>&1 || { docker network create "$NETWORK" >/dev/null && echo "✔ created network $NETWORK"; }
}

case "${1:-}" in
  infra)
    need infra/.env
    chmod +x infra/mysql/init/*.sh
    ensure_network
    $INFRA up -d
    echo "⏳ waiting for MySQL to become healthy…"
    until [[ "$(docker inspect -f '{{.State.Health.Status}}' mysql 2>/dev/null)" == "healthy" ]]; do sleep 3; done
    echo "✔ infra is up. Nginx Proxy Manager admin: ssh -L 8081:127.0.0.1:8081 <server> → http://localhost:8081"
    ;;
  app)
    need .env.production
    ensure_network
    $APP build --pull
    $APP up -d --remove-orphans
    $APP ps
    echo "✔ Finlog deployed. Point a Proxy Host at http://finlog-web:80"
    ;;
  seed)
    need .env.production
    set -a; source .env.production; set +a
    $APP run --rm \
      -e SEED_ADMIN_EMAIL="$SEED_ADMIN_EMAIL" -e SEED_ADMIN_PASSWORD="$SEED_ADMIN_PASSWORD" -e SEED_ADMIN_NAME="${SEED_ADMIN_NAME:-Administrator}" \
      api node dist/scripts/seed.js
    ;;
  update)
    git pull --ff-only
    "$0" app
    docker image prune -f >/dev/null
    ;;
  logs)   $APP logs -f --tail=200 api ;;
  status) $INFRA ps; $APP ps ;;
  *)
    sed -n '3,12p' "$0"; exit 1 ;;
esac
