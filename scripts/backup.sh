#!/usr/bin/env bash
# Backup database SIPPSES ke file .sql.gz di folder backups/.
# Kredensial dibaca dari .env (atau environment variable), bukan argumen command line.
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT_DIR"
if [ -f .env ]; then
    set -a
    # shellcheck disable=SC1091
    . ./.env
    set +a
fi

DUMP="$(command -v mariadb-dump || command -v mysqldump || true)"
if [ -z "$DUMP" ]; then
    echo "ERROR: mariadb-dump/mysqldump tidak ditemukan." >&2
    exit 1
fi

BACKUP_DIR="${BACKUP_DIR:-$ROOT_DIR/backups}"
mkdir -p "$BACKUP_DIR"
FILE="$BACKUP_DIR/sippses_$(date +%Y%m%d_%H%M%S).sql"

export MYSQL_PWD="${DB_PASS:-sippses}"
"$DUMP" \
    --host="${DB_HOST:-127.0.0.1}" \
    --port="${DB_PORT:-3306}" \
    --user="${DB_USER:-sippses}" \
    --single-transaction \
    --no-tablespaces \
    --routines \
    --triggers \
    "${DB_NAME:-sippses}" > "$FILE"
gzip -f "$FILE"

echo "Backup selesai: $FILE.gz"
echo "Simpan file ini di tempat lain (di luar server) agar aman."
