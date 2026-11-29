#!/usr/bin/env bash
# Inisialisasi database MySQL/MariaDB untuk SIPPSES.
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
if [ "$(id -u)" -eq 0 ]; then
    SUDO=""
else
    SUDO="${SUDO:-sudo}"
fi

MYSQL_CLIENT="$(command -v mariadb || command -v mysql)"

echo "== Membuat database & user MySQL =="
$SUDO "$MYSQL_CLIENT" <<'SQL'
CREATE DATABASE IF NOT EXISTS sippses CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS 'sippses'@'localhost' IDENTIFIED BY 'sippses';
CREATE USER IF NOT EXISTS 'sippses'@'127.0.0.1' IDENTIFIED BY 'sippses';
GRANT ALL PRIVILEGES ON sippses.* TO 'sippses'@'localhost';
GRANT ALL PRIVILEGES ON sippses.* TO 'sippses'@'127.0.0.1';
FLUSH PRIVILEGES;
SQL

echo "== Memuat skema =="
$SUDO "$MYSQL_CLIENT" < "$ROOT_DIR/database/init.sql"

echo "== Menjalankan migrasi =="
for migration in "$ROOT_DIR"/database/migrations/*.sql; do
    [ -e "$migration" ] || continue
    echo "..  $(basename "$migration")"
    $SUDO "$MYSQL_CLIENT" sippses < "$migration"
done

if command -v setsebool >/dev/null 2>&1; then
    $SUDO setsebool -P httpd_can_network_connect_db 1 || true
fi

echo "== Seed data awal =="
DB_HOST=127.0.0.1 DB_NAME=sippses DB_USER=sippses DB_PASS=sippses \
    php "$ROOT_DIR/scripts/seed.php" ${1:-}

echo "OK  Database siap."
