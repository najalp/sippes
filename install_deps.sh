#!/usr/bin/env bash
# Pasang dependensi sistem SIPPSES: Apache, PHP-FPM, MariaDB/MySQL, Python 3.
set -euo pipefail

echo "== SIPPSES dependency installer (Fedora/RHEL) =="

need=()
for cmd in httpd php mariadb python3; do
    command -v "$cmd" >/dev/null 2>&1 || need+=("$cmd")
done

if [ "${#need[@]}" -gt 0 ]; then
    echo "..  menginstal paket sistem (perlu sudo)"
    sudo dnf install -y \
        httpd mariadb-server mariadb \
        php php-cli php-fpm php-mysqlnd php-pdo php-mbstring \
        python3 rsync policycoreutils-python-utils
else
    echo "OK  paket sistem sudah terpasang"
fi

echo "..  mengaktifkan service"
sudo systemctl enable --now mariadb php-fpm httpd

echo "..  cek ekstensi PHP"
php -m | grep -q pdo_mysql && echo "OK  pdo_mysql"
php -m | grep -q mbstring && echo "OK  mbstring"
python3 --version

echo
echo "Selanjutnya jalankan:"
echo "  ./scripts/setup_db.sh --demo   # buat DB + seed (opsional --demo)"
echo "  ./scripts/deploy.sh            # deploy ke Apache"
