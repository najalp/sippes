#!/usr/bin/env bash
# Pulihkan database SIPPSES dari file backup .sql atau .sql.gz.
# PERHATIAN: seluruh data saat ini akan ditimpa isi backup.
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT_DIR"
if [ -f .env ]; then
    set -a
    # shellcheck disable=SC1091
    . ./.env
    set +a
fi

if [ $# -lt 1 ]; then
    echo "Usage: $0 <file-backup.sql[.gz]> [--yes]" >&2
    exit 1
fi
SOURCE="$1"
if [ ! -f "$SOURCE" ]; then
    echo "ERROR: file tidak ditemukan: $SOURCE" >&2
    exit 1
fi

CLIENT="$(command -v mariadb || command -v mysql || true)"
if [ -z "$CLIENT" ]; then
    echo "ERROR: client mysql/mariadb tidak ditemukan." >&2
    exit 1
fi

if [ "${2:-}" != "--yes" ]; then
    echo "Data di database '${DB_NAME:-sippses}' akan DITIMPA dari: $SOURCE"
    read -r -p "Lanjutkan? [y/N] " answer
    case "$answer" in
        y|Y|yes|YES) ;;
        *) echo "Dibatalkan."; exit 0 ;;
    esac
fi

TMP="$(mktemp)"
trap 'rm -f "$TMP"' EXIT
case "$SOURCE" in
    *.gz) gzip -cd "$SOURCE" > "$TMP" ;;
    *) cp "$SOURCE" "$TMP" ;;
esac

export MYSQL_PWD="${DB_PASS:-sippses}"
"$CLIENT" \
    --host="${DB_HOST:-127.0.0.1}" \
    --port="${DB_PORT:-3306}" \
    --user="${DB_USER:-sippses}" \
    "${DB_NAME:-sippses}" < "$TMP"

echo "Restore selesai dari: $SOURCE"
