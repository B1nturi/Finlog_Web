#!/bin/bash
# Runs once, on MySQL's first start (empty data volume).
# Creates each app's database and a least-privilege user. For a new project,
# copy this block with its own variables — or run the SQL by hand (see README).
set -euo pipefail

: "${FINLOG_DB_NAME:=finlog}"
: "${FINLOG_DB_USER:=finlog}"

mysql -uroot -p"${MYSQL_ROOT_PASSWORD}" <<SQL
CREATE DATABASE IF NOT EXISTS \`${FINLOG_DB_NAME}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- Shadow DB lets 'prisma migrate dev' run against this server when needed.
CREATE DATABASE IF NOT EXISTS \`${FINLOG_DB_NAME}_shadow\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '${FINLOG_DB_USER}'@'%' IDENTIFIED BY '${FINLOG_DB_PASSWORD}';
GRANT ALL PRIVILEGES ON \`${FINLOG_DB_NAME}\`.* TO '${FINLOG_DB_USER}'@'%';
GRANT ALL PRIVILEGES ON \`${FINLOG_DB_NAME}_shadow\`.* TO '${FINLOG_DB_USER}'@'%';
FLUSH PRIVILEGES;
SQL

echo "✔ created database ${FINLOG_DB_NAME} and user ${FINLOG_DB_USER}"
