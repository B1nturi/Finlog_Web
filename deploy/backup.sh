#!/usr/bin/env bash
# Nightly backup of the Finlog database + private attachment volume.
# Cron (as root):  15 2 * * *  /opt/finlog/deploy/backup.sh >> /var/log/finlog-backup.log 2>&1
set -euo pipefail
cd "$(dirname "$0")/.."
set -a; source infra/.env; set +a

DEST=${BACKUP_DIR:-/var/backups/finlog}
KEEP_DAYS=${KEEP_DAYS:-14}
STAMP=$(date +%Y%m%d-%H%M%S)
mkdir -p "$DEST"

# Consistent InnoDB dump without locking tables
docker exec mysql sh -c "exec mysqldump -uroot -p\"\$MYSQL_ROOT_PASSWORD\" --single-transaction --routines --triggers --set-gtid-purged=OFF ${FINLOG_DB_NAME:-finlog}" \
  | gzip > "$DEST/db-$STAMP.sql.gz"

# Attachments volume
docker run --rm -v finlog_finlog_storage:/data:ro -v "$DEST":/backup alpine \
  tar czf "/backup/storage-$STAMP.tar.gz" -C /data .

find "$DEST" -type f -mtime +"$KEEP_DAYS" -delete
echo "✔ backup $STAMP written to $DEST"
