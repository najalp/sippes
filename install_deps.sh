#!/usr/bin/env bash
# Pasang dependensi sistem SIPPSES: Apache, PHP-FPM, MariaDB/MySQL, Python 3.
set -euo pipefail

echo "== SIPPSES dependency installer (Fedora/RHEL) =="

need=()
for cmd in httpd php mariadb python3 rsync; do
    command -v "$cmd" >/dev/null 2>&1 || need+=("$cmd")
done

if [ "${#need[@]}" -gt 0 ]; then
    echo "..  menginstal paket sistem (perlu sudo): ${need[*]}"
    sudo dnf install -y \
        httpd mariadb-server mariadb \
        php php-cli php-fpm php-mysqlnd php-pdo php-mbstring \
        python3 rsync policycoreutils-python-utils
else
    echo "OK  paket sistem sudah terpasang"
fi

echo "..  mengaktifkan service"
sudo systemctl enable --now mariadb php-fpm httpd

echo "..  memverifikasi versi & ekstensi"
php -r 'exit(PHP_VERSION_ID >= 80000 ? 0 : 1);' || {
    echo "ERROR: butuh PHP >= 8.0" >&2; exit 1;
}
python3 -c 'import sys; sys.exit(0 if sys.version_info >= (3, 8) else 1)' || {
    echo "ERROR: butuh Python >= 3.8" >&2; exit 1;
}
missing=()
php -m | grep -qi '^pdo_mysql$' || missing+=('pdo_mysql')
php -m | grep -qi '^mbstring$' || missing+=('mbstring')
if [ "${#missing[@]}" -gt 0 ]; then
    echo "ERROR: ekstensi PHP kurang: ${missing[*]}" >&2
    exit 1
fi
echo "OK  PHP $(php -r 'echo PHP_VERSION;') / $(python3 --version)"

echo
echo "Selanjutnya jalankan:"
echo "  ./scripts/setup_db.sh --demo   # buat DB + seed (opsional --demo)"
echo "  ./scripts/deploy.sh            # deploy ke Apache"
