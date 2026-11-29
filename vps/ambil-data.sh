#!/usr/bin/env bash
# =============================================================================
#  Salin data dari hosting lama (Hostinger web hosting) ke VPS ini.
#
#    sudo bash /var/www/ptpwb/vps/ambil-data.sh           → uji coba (website lama tetap jalan)
#    sudo bash /var/www/ptpwb/vps/ambil-data.sh --final   → pemindahan akhir: website lama
#                                                           dimasukkan mode perawatan dulu
#
#  Yang disalin: database, .env (APP_KEY, email, dll.), foto bukti & APK (storage/app),
#  foto truk (public/images). Data di VPS DITIMPA dengan data dari hosting lama.
#  Butuh akses SSH hosting lama: hPanel → Lanjutan → Akses SSH (aktifkan).
# =============================================================================
set -euo pipefail
SKRIP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
# shellcheck source=lib.sh
source "$SKRIP_DIR/lib.sh"
harus_root

FINAL=0
[ "${1:-}" = "--final" ] && FINAL=1
[ -f "$INFO_FILE" ] || gagal "Jalankan pasang.sh dulu."
[ -d "$APP_DIR/.git" ] || gagal "Website belum terpasang di $APP_DIR. Jalankan pasang.sh dulu."
DB_NAME="$(get_env "$INFO_FILE" DB_NAME)"

hijau "Akses SSH hosting lama"
echo "Lihat di hPanel → Lanjutan → Akses SSH (contoh: IP 153.92.x.x, port 65002, user u123456789)."
read -r -p "IP / host SSH hosting lama : " H_HOST
read -r -p "Port SSH [65002]           : " H_PORT; H_PORT="${H_PORT:-65002}"
read -r -p "Username SSH               : " H_USER
[ -n "$H_HOST" ] && [ -n "$H_USER" ] || gagal "Host dan username wajib diisi."

SOCK="/tmp/pwb-ssh-$$"
SSH=(ssh -p "$H_PORT" -o ControlPath="$SOCK" -o StrictHostKeyChecking=accept-new -o ServerAliveInterval=30)
trap '"${SSH[@]}" -O exit "$H_USER@$H_HOST" >/dev/null 2>&1 || true' EXIT
echo "Masukkan password SSH hosting (sekali saja):"
ssh -p "$H_PORT" -o ControlMaster=yes -o ControlPath="$SOCK" -o ControlPersist=30m \
    -o StrictHostKeyChecking=accept-new -fN "$H_USER@$H_HOST" || gagal "Tidak bisa masuk SSH hosting lama."
jalan() { "${SSH[@]}" "$H_USER@$H_HOST" "$@"; }

hijau "Mencari folder website di hosting lama"
mapfile -t KANDIDAT < <(jalan 'find ~ -maxdepth 5 -name artisan -type f -not -path "*/vendor/*" 2>/dev/null | xargs -r -n1 dirname')
[ "${#KANDIDAT[@]}" -gt 0 ] || gagal "Folder Laravel (file artisan) tidak ditemukan di hosting lama."
if [ "${#KANDIDAT[@]}" -eq 1 ]; then
    H_DIR="${KANDIDAT[0]}"
else
    echo "Ditemukan beberapa folder:"
    for i in "${!KANDIDAT[@]}"; do echo "  $((i+1)). ${KANDIDAT[$i]}"; done
    read -r -p "Pilih nomor folder website: " N
    H_DIR="${KANDIDAT[$((N-1))]}"
fi
echo "Folder website lama: $H_DIR"

hijau "Mengambil .env lama"
jalan "cat '$H_DIR/.env'" > /root/env-lama || gagal "Tidak bisa membaca $H_DIR/.env"
chmod 600 /root/env-lama
O_DB="$(get_env /root/env-lama DB_DATABASE)"; O_USER="$(get_env /root/env-lama DB_USERNAME)"
O_PASS="$(get_env /root/env-lama DB_PASSWORD)"; O_HOST="$(get_env /root/env-lama DB_HOST)"; O_HOST="${O_HOST:-127.0.0.1}"
[ -n "$O_DB" ] || gagal "DB_DATABASE tidak ditemukan di .env lama."
echo "Database lama: $O_DB (user $O_USER @ $O_HOST)"

echo
if [ "$FINAL" -eq 1 ]; then
    kuning "PEMINDAHAN AKHIR: website lama akan masuk mode perawatan (aplikasi HP menyimpan lokasi di antrean),"
    kuning "lalu seluruh data di VPS DITIMPA dengan data terbaru dari hosting lama."
else
    kuning "UJI COBA: website lama tetap berjalan. Data di VPS DITIMPA dengan salinan saat ini."
fi
read -r -p "Ketik YA untuk lanjut: " OK
[ "$OK" = "YA" ] || gagal "Dibatalkan."

if [ "$FINAL" -eq 1 ]; then
    hijau "Website lama → mode perawatan"
    # HP supir menerima 503 → lokasi disimpan di antrean HP, dikirim lagi setelah pindah
    jalan "cd '$H_DIR' && php artisan down --retry=60" || kuning "Tidak bisa menjalankan artisan down (lanjut saja)."
fi

hijau "Menyalin database (bisa beberapa menit)"
DUMP="/root/pwb-dump-$(date +%F-%H%M).sql.gz"
jalan "MYSQL_PWD='${O_PASS//\'/\'\\\'\'}' mysqldump -h '$O_HOST' -u '$O_USER' --single-transaction --quick --no-tablespaces --skip-lock-tables --default-character-set=utf8mb4 '$O_DB' | gzip" > "$DUMP"
[ "$(gzip -dc "$DUMP" | head -c 200 | wc -c)" -gt 0 ] || gagal "Dump database kosong. Periksa user/password database lama."
echo "Dump: $DUMP ($(du -h "$DUMP" | cut -f1))"

artisan down --retry=30 >/dev/null 2>&1 || true
trap '"${SSH[@]}" -O exit "$H_USER@$H_HOST" >/dev/null 2>&1 || true; [ -n "${SELESAI:-}" ] || merah "Terhenti. VPS masih mode perawatan: perbaiki lalu jalankan ulang skrip ini (atau: cd $APP_DIR && sudo -u www-data php artisan up)."' EXIT
mysql -e "DROP DATABASE IF EXISTS \`$DB_NAME\`; CREATE DATABASE \`$DB_NAME\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
gzip -dc "$DUMP" | mysql "$DB_NAME"

hijau "Menyalin foto bukti, APK & foto truk"
siapkan_folder_storage
if ! jalan "cd '$H_DIR' && tar czf - --ignore-failed-read \$(ls -d storage/app public/images 2>/dev/null)" | tar xzf - -C "$APP_DIR"; then
    kuning "Sebagian file mungkin tidak tersalin (lanjut). Periksa folder storage/app nanti."
fi

hijau "Menyatukan .env (APP_KEY & pengaturan lama, database baru)"
ENV="$APP_DIR/.env"
cp "$ENV" "/root/env-vps-sebelumnya-$(date +%F-%H%M)"
cp /root/env-lama "$ENV"
set_env "$ENV" APP_ENV production
set_env "$ENV" APP_DEBUG false
set_env "$ENV" APP_URL "https://$(get_env "$INFO_FILE" DOMAIN)"
set_env "$ENV" LOG_LEVEL warning
set_env "$ENV" LOG_STACK daily
set_env "$ENV" DB_CONNECTION mysql
set_env "$ENV" DB_HOST 127.0.0.1
set_env "$ENV" DB_PORT 3306
set_env "$ENV" DB_DATABASE "$DB_NAME"
set_env "$ENV" DB_USERNAME "$(get_env "$INFO_FILE" DB_USER)"
set_env "$ENV" DB_PASSWORD "$(get_env "$INFO_FILE" DB_PASS)"
set_env "$ENV" SESSION_DRIVER database
set_env "$ENV" CACHE_STORE file
set_env "$ENV" QUEUE_CONNECTION sync
[ -n "$(get_env "$ENV" APP_KEY)" ] || gagal "APP_KEY lama kosong — periksa /root/env-lama."

hijau "Memperbarui kode & struktur database"
sudo -u www-data git -C "$APP_DIR" pull --ff-only || true
(cd "$APP_DIR" && sudo -u www-data COMPOSER_HOME=/var/www/.composer composer install --no-dev --optimize-autoloader --no-interaction --no-progress)
artisan migrate --force
rapikan_izin
artisan optimize:clear
artisan optimize
artisan up
SELESAI=1
systemctl reload "php${PHP_VER}-fpm"

hijau "Pemeriksaan jumlah data"
mysql -N "$DB_NAME" -e "
SELECT 'Pengiriman', COUNT(*) FROM pengiriman UNION ALL
SELECT 'Truk', COUNT(*) FROM trucks UNION ALL
SELECT 'Pelanggan', COUNT(*) FROM pelanggan UNION ALL
SELECT 'Titik lokasi', COUNT(*) FROM lokasi_truk UNION ALL
SELECT 'Akun admin', COUNT(*) FROM users;" 2>/dev/null | awk -F'\t' '{printf "  %-14s %s\n", $1, $2}' || true
echo "Foto & file: $(find "$APP_DIR/storage/app" -type f | wc -l) file ($(du -sh "$APP_DIR/storage/app" | cut -f1))"

IP_VPS="$(get_env "$INFO_FILE" IP_VPS)"
if [ "$FINAL" -eq 1 ]; then
    cat <<EOF

  Data akhir sudah pindah. Website LAMA sekarang dalam mode perawatan.

  SEKARANG: di hPanel → Domain → DNS, ubah record A untuk "@" dan "www" ke  $IP_VPS
  Setelah DNS mengarah ke VPS:   sudo bash $APP_DIR/vps/ssl.sh

  (Kalau perlu membatalkan: di hosting lama jalankan  php artisan up  di folder $H_DIR)
EOF
else
    cat <<EOF

  Uji coba selesai. Buka http://$IP_VPS lalu login seperti biasa dan cek datanya.
  (Login lewat IP memakai http, jadi browser mungkin memberi peringatan "tidak aman" — normal.)
  Website lama tetap berjalan. Untuk pemindahan akhir:  sudo bash $APP_DIR/vps/ambil-data.sh --final
EOF
fi
