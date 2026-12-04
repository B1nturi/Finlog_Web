# Finlog v2

Personal-finance SaaS, rebuilt from the Laravel app as a **React + Express + TypeScript + Prisma 7 + MySQL** monorepo with Docker deployment.

```
finlog/
├── backend/                 Express 5 + TypeScript + Prisma 7 (adapter-mariadb)
│   ├── prisma/schema.prisma     redesigned, normalized schema
│   ├── prisma/migrations/       initial migration (+ hand-written CHECK constraints)
│   ├── prisma.config.ts         Prisma 7 config (datasource URL, seed)
│   └── src/
│       ├── modules/<feature>/   routes → controller → service → repository (+ zod schemas)
│       ├── jobs/scheduler.ts    recurring posts, loan reminders, subscription expiry
│       └── scripts/seed.ts      plans + first admin
├── frontend/                React 19 + Vite + Tailwind v4 + TanStack Query
├── infra/infra-docker-compose.yml   shared MySQL 8 · Redis · Nginx Proxy Manager · phpMyAdmin
├── app-docker-compose.yml           Finlog (migrate → api, web) on shared_app_network
└── deploy/                          deploy.sh, backup.sh
```

## Run locally (Windows, XAMPP MySQL — no Docker)

Prerequisites: Node ≥ 20.19 (you have 22.15), XAMPP MySQL/MariaDB running on 3306.

```powershell
# 1. Start MySQL from the XAMPP Control Panel, then create an EMPTY database for v2
#    (your Laravel DB `finlog` stays untouched — it is the source for the later data migration)
D:\xampp\mysql\bin\mysql.exe -uroot -e "CREATE DATABASE finlog_v2 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# 2. Install (from d:\Likhon\finlog)
cd d:\Likhon\finlog
npm install

# 3. Configure the API — backend\.env already exists (copied from .env.example).
#    Check DATABASE_URL (default mysql://root:@127.0.0.1:3306/finlog_v2) and set a real JWT_ACCESS_SECRET:
node -e "console.log(require('crypto').randomBytes(48).toString('base64url'))"

# 4. Create the schema and seed plans + admin (SEED_ADMIN_* in backend\.env)
npm run db:deploy
npm run db:seed

# 5. Run API (:4000) + web (:5173) together
npm run dev
```

Open http://localhost:5173 and sign in with `SEED_ADMIN_EMAIL` / `SEED_ADMIN_PASSWORD`.
Vite proxies `/api` to the API, so cookies work without CORS.

Useful commands:

| Command | What it does |
|---|---|
| `npm run typecheck` | Type-check backend and frontend |
| `npm run build` | Production build of both |
| `npm run db:migrate -w backend` | `prisma migrate dev` — create a new migration after editing the schema |
| `npx prisma studio` (in `backend/`) | Browse the database |

## Deploy to a VPS with Docker

On the server (Ubuntu with Docker Engine + Compose plugin):

```bash
git clone <your-repo> /opt/finlog && cd /opt/finlog

# 1. Shared infrastructure (once per server — reused by future projects)
cp infra/.env.example infra/.env && nano infra/.env      # strong passwords: openssl rand -base64 32
chmod +x deploy/*.sh
./deploy/deploy.sh infra                                 # creates shared_app_network, starts MySQL/Redis/NPM/phpMyAdmin

# 2. Finlog
cp .env.production.example .env.production && nano .env.production   # same DB/Redis passwords as infra/.env
./deploy/deploy.sh app                                   # builds images, runs `prisma migrate deploy`, starts api + web
./deploy/deploy.sh seed                                  # plans + first admin (once)

# 3. TLS + domain: open the Nginx Proxy Manager UI through an SSH tunnel
#    ssh -L 8081:127.0.0.1:8081 you@server  →  http://localhost:8081  (admin@example.com / changeme)
#    Add Proxy Host: finlog.example.com → http://finlog-web:80, request a Let's Encrypt cert, enable Force SSL.

# 4. Backups (cron)
echo "15 2 * * * root /opt/finlog/deploy/backup.sh >> /var/log/finlog-backup.log 2>&1" | sudo tee /etc/cron.d/finlog-backup
```

Updating later: `./deploy/deploy.sh update` (git pull → rebuild → migrate → restart).

### Adding another project to the same server
Give it its own database/user in the shared MySQL (copy the block in `infra/mysql/init/01-app-databases.sh`, or run the SQL by hand through phpMyAdmin), attach its compose file to the external `shared_app_network`, and add a Proxy Host for it in Nginx Proxy Manager.

## Architecture notes

- **Auth:** 15-minute JWT access token plus a rotating opaque refresh token (SHA-256 stored), both in HttpOnly SameSite=Lax cookies. Reusing a rotated refresh token revokes the whole session family. Every mutating request must carry `X-Requested-With: finlog` (CSRF). Laravel `$2y$` bcrypt hashes are accepted and upgraded on login.
- **Plan limits** are enforced server-side for every write path: UI, bulk create, Excel import and recurring posts. Editing never consumes quota.
- **Balances** come from two grouped queries per request (no per-account N+1). The dashboard uses one range `GROUP BY` instead of per-month loops.
- **Archiving:** accounts, categories and contacts that are in use are archived, never deleted. A `live_key` column keeps names unique among live rows only.
- **Attachments** are stored in a private volume and only served through the authenticated `/api/attachments/:id`.
- **Scheduler** (in-process, idempotent via unique keys) runs every 15 min for recurring posts and daily for loan reminders, subscription expiry, and token/notification cleanup. Run it on one replica only (`SCHEDULER_ENABLED`).
