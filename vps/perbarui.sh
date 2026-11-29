#!/usr/bin/env bash
# Perbarui website dari GitHub (pengganti "git pull + migrate + optimize:clear").
#    sudo pwb-perbarui
set -euo pipefail
APP_DIR="${APP_DIR:-/var/www/ptpwb}"
PHP_VER="${PHP_VER:-$(grep -E '^PHP_VER=' /root/pwb-info.txt 2>/dev/null | cut -d= -f2)}"
PHP_VER="${PHP_VER:-8.4}"
[ "$(id -u)" -eq 0 ] || { echo "Jalankan: sudo pwb-perbarui" >&2; exit 1; }

cd "$APP_DIR"
git config --global --add safe.directory "$APP_DIR"
echo "==> Mengambil kode terbaru"
sudo -u www-data git pull --ff-only
echo "==> Pustaka PHP"
sudo -u www-data COMPOSER_HOME=/var/www/.composer composer install --no-dev --optimize-autoloader --no-interaction --no-progress
echo "==> Database"
sudo -u www-data php artisan migrate --force
echo "==> Cache"
sudo -u www-data php artisan optimize:clear
sudo -u www-data php artisan optimize
systemctl reload "php${PHP_VER}-fpm"
install -m 755 "$APP_DIR/vps/perbarui.sh" /usr/local/bin/pwb-perbarui
echo "==> Selesai: $(git log -1 --format='%h %s')"
