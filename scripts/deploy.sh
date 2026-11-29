#!/usr/bin/env bash
# Sinkronisasi project ke /var/www/sippses dan konfigurasi Apache.
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
TARGET="/var/www/sippses"
if [ "$(id -u)" -eq 0 ]; then
    SUDO=""
else
    SUDO="${SUDO:-sudo}"
fi

echo "== Cek sintaks PHP =="
find "$ROOT_DIR/app" "$ROOT_DIR/public/api" "$ROOT_DIR/scripts" -name '*.php' -print0 \
    | xargs -0 -n1 php -l >/dev/null

echo "== Deploy SIPPSES ke ${TARGET} =="
$SUDO mkdir -p "$TARGET"
$SUDO rsync -a --delete \
    --exclude '.git' \
    --exclude '__pycache__' \
    --exclude 'legacy' \
    --exclude 'Proyek Bawaan' \
    --exclude 'docker' \
    --exclude 'deploy' \
    "$ROOT_DIR/" "$TARGET/"

$SUDO chown -R root:apache "$TARGET"
$SUDO find "$TARGET" -type d -exec chmod 755 {} +
$SUDO find "$TARGET" -type f -exec chmod 644 {} +
# Konfigurasi sensitif tidak boleh world-readable.
$SUDO chmod 640 "$TARGET/app/config/config.php"
if [ -f "$TARGET/.env" ]; then $SUDO chmod 640 "$TARGET/.env"; fi

if command -v chcon >/dev/null 2>&1; then
    $SUDO chcon -R -t httpd_sys_content_t "$TARGET" || true
fi

$SUDO cp "$ROOT_DIR/deploy/apache/sippses.conf" /etc/httpd/conf.d/sippses.conf
if [ -f /etc/httpd/conf.d/welcome.conf ]; then
    $SUDO mv /etc/httpd/conf.d/welcome.conf /etc/httpd/conf.d/welcome.conf.disabled
fi

if command -v setsebool >/dev/null 2>&1; then
    $SUDO setsebool -P httpd_can_network_connect_db 1 || true
fi

$SUDO systemctl restart php-fpm httpd
echo "OK  Apache/PHP-FPM direstart"
echo "URL: http://localhost/"
