#!/bin/bash
set -euo pipefail

DB_HOST="${DB_HOST:-localhost}"
DB_NAME="${DB_NAME:-estudio_tatuajes}"
DB_USER="${DB_USER:-root}"
DB_PASS="${DB_PASS:-}"

TIMESTAMP=$(date +%Y%m%d_%H%M%S)
BACKUP_DIR="$(dirname "$0")"
BACKUP_FILE="${BACKUP_DIR}/backup_${TIMESTAMP}.sql"

if [ -n "$DB_PASS" ]; then
    MYSQLPWD="$DB_PASS"
    export MYSQLPWD
    mysqldump -h "$DB_HOST" -u "$DB_USER" "$DB_NAME" > "$BACKUP_FILE"
else
    mysqldump -h "$DB_HOST" -u "$DB_USER" "$DB_NAME" > "$BACKUP_FILE"
fi

echo "Backup creado: $BACKUP_FILE"

# Keep only last 7 backups
cd "$BACKUP_DIR"
ls -t backup_*.sql 2>/dev/null | tail -n +8 | xargs -r rm
