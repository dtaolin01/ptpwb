#!/usr/bin/env bash
# =============================================================================
#  Pasang website PT Putra Wijaya Berjaya di VPS baru (Ubuntu 22.04/24.04, Debian 12)
#
#  Cara pakai (sebagai root, di Terminal VPS):
#     curl -fsSL https://raw.githubusercontent.com/dtaolin01/ptpwb/main/vps/pasang.sh -o pasang.sh
#     sudo bash pasang.sh
#
#  Aman dijalankan ulang: yang sudah terpasang dilewati / diperbarui.
#  Yang dipasang: Nginx, PHP 8.4-FPM, MariaDB, Composer, Certbot, UFW, Fail2ban,
#  jadwal otomatis Laravel, backup database harian, dan perintah "pwb-perbarui".
# =============================================================================
set -euo pipefail

SKRIP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
if [ -f "$SKRIP_DIR/lib.sh" ]; then
    # shellcheck source=lib.sh
    source "$SKRIP_DIR/lib.sh"
else
    # Dijalankan dari file tunggal hasil unduhan: ambil lib.sh dari GitHub
    source <(curl -fsSL https://raw.githubusercontent.com/dtaolin01/ptpwb/main/vps/lib.sh)
fi
harus_root
export DEBIAN_FRONTEND=noninteractive

# ---------------------------------------------------------------------------
hijau "Data awal"
. /etc/os-release
case "$ID" in
    ubuntu|debian) ;;
    *) gagal "Sistem operasi $PRETTY_NAME belum didukung (pakai Ubuntu 22.04/24.04 atau Debian 12)." ;;
esac
echo "Sistem operasi : $PRETTY_NAME"
if [ ! -f "$INFO_FILE" ] && { systemctl is-active --quiet lsws 2>/dev/null || systemctl is-active --quiet apache2 2>/dev/null || [ -d /home/clp ] || [ -d /usr/local/CyberCP ]; }; then
    kuning "Terdeteksi panel / web server lain (CloudPanel, CyberPanel, OpenLiteSpeed atau Apache)."
    kuning "Skrip ini memakai Nginx sendiri dan bisa bentrok dengan panel tersebut. JANGAN pasang ulang OS bila VPS berisi data lain — tanyakan dulu."
    read -r -p "Tetap lanjut? (ketik YA): " LANJUT; [ "$LANJUT" = "YA" ] || gagal "Dibatalkan."
fi

hijau "Memeriksa aplikasi lain yang sudah ada di VPS"
# Port TCP yang sedang menerima koneksi dari luar (bukan hanya 127.0.0.1) — dipertahankan di firewall
PORT_LAIN="$(ss -Hltn 2>/dev/null | awk '{print $4}' | grep -vE '^(127\.|\[::1\]|::1)' | sed -E 's/.*:([0-9]+)$/\1/' | sort -un | grep -vxE '22|80|443' | tr '\n' ' ' || true)"
if systemctl list-units --type=service --state=running 2>/dev/null | grep -q postgresql; then
    kuning "PostgreSQL sedang berjalan (mis. database POS). TIDAK akan diubah / di-restart oleh skrip ini."
fi
if [ -n "$PORT_LAIN" ]; then
    kuning "Port lain yang sedang dipakai dari luar: $PORT_LAIN → tetap dibuka di firewall."
fi
if ls /etc/nginx/sites-enabled/* >/dev/null 2>&1 && ls /etc/nginx/sites-enabled/ | grep -vqxE 'default|ptpwb'; then
    kuning "Nginx sudah melayani situs lain: $(ls /etc/nginx/sites-enabled | grep -vxE 'default|ptpwb' | tr '\n' ' ') → tidak diubah."
fi

DOMAIN_LAMA="$(get_env "$INFO_FILE" DOMAIN || true)"
read -r -p "Nama domain website [${DOMAIN_LAMA:-putrawijayaberjaya.com}]: " DOMAIN
DOMAIN="${DOMAIN:-${DOMAIN_LAMA:-putrawijayaberjaya.com}}"
DOMAIN="${DOMAIN#http://}"; DOMAIN="${DOMAIN#https://}"; DOMAIN="${DOMAIN#www.}"; DOMAIN="${DOMAIN%%/*}"
EMAIL_LAMA="$(get_env "$INFO_FILE" EMAIL || true)"
read -r -p "Email untuk sertifikat SSL [${EMAIL_LAMA:-putrawijaya.berjaya@gmail.com}]: " EMAIL
EMAIL="${EMAIL:-${EMAIL_LAMA:-putrawijaya.berjaya@gmail.com}}"
IP_VPS="$(curl -fsS4 --max-time 10 https://api.ipify.org || hostname -I | awk '{print $1}')"
echo "Domain : $DOMAIN   |   IP VPS : $IP_VPS"

# ---------------------------------------------------------------------------
hijau "Memasang paket dasar"
# Sengaja TANPA "apt upgrade": layanan lain di VPS ini (mis. PostgreSQL POS) tidak ikut diperbarui / di-restart.
apt-get update -y
apt-get install -y --no-upgrade ca-certificates curl gnupg lsb-release software-properties-common apt-transport-https \
    unzip zip git rsync cron ufw fail2ban dnsutils acl

hijau "Memilih versi PHP"
# Website butuh PHP 8.4 ke atas. Pakai PHP bawaan OS bila sudah cukup baru (mis. Ubuntu 26.04 = PHP 8.5),
# kalau belum (Ubuntu 22.04/24.04, Debian 12) tambahkan sumber PHP 8.4.
versi_bawaan() {
    apt-cache depends php-fpm 2>/dev/null | grep -oE 'php[0-9]+\.[0-9]+-fpm' | head -n1 | grep -oE '[0-9]+\.[0-9]+' || true
}
# Ubuntu baru (26.04 dst.): sumber ondrej/php sudah dibekukan & tidak punya paket → hapus bila sempat ditambahkan
if [ "$ID" = "ubuntu" ] && ! printf '%s\n' jammy noble | grep -qx "$VERSION_CODENAME"; then
    if ls /etc/apt/sources.list.d/ 2>/dev/null | grep -qi ondrej; then
        add-apt-repository -y --remove ppa:ondrej/php >/dev/null 2>&1 || rm -f /etc/apt/sources.list.d/*ondrej*
        apt-get update -y
    fi
fi
BAWAAN="$(versi_bawaan)"
if [ -n "$BAWAAN" ] && printf '%s\n8.4\n' "$BAWAAN" | sort -V | head -n1 | grep -qx 8.4; then
    PHP_VER="$BAWAAN"
    echo "Memakai PHP $PHP_VER bawaan $PRETTY_NAME"
else
    PHP_VER=8.4
    echo "PHP bawaan (${BAWAAN:-tidak ada}) terlalu lama -> menambahkan sumber PHP 8.4"
    if [ "$ID" = "ubuntu" ]; then
        add-apt-repository -y ppa:ondrej/php
    else
        curl -fsSL https://packages.sury.org/php/apt.gpg -o /usr/share/keyrings/sury-php.gpg
        echo "deb [signed-by=/usr/share/keyrings/sury-php.gpg] https://packages.sury.org/php/ $VERSION_CODENAME main" > /etc/apt/sources.list.d/sury-php.list
    fi
    apt-get update -y
fi
apt-cache show "php${PHP_VER}-fpm" >/dev/null 2>&1 || gagal "Paket php${PHP_VER}-fpm tidak tersedia di $PRETTY_NAME."

hijau "Memasang Nginx, PHP $PHP_VER, MariaDB, Certbot"
apt-get install -y --no-upgrade nginx mariadb-server certbot python3-certbot-nginx \
    "php${PHP_VER}-fpm" "php${PHP_VER}-cli" "php${PHP_VER}-mysql" "php${PHP_VER}-mbstring" "php${PHP_VER}-xml" \
    "php${PHP_VER}-curl" "php${PHP_VER}-zip" "php${PHP_VER}-gd" "php${PHP_VER}-intl" "php${PHP_VER}-bcmath" \
    "php${PHP_VER}-readline" "php${PHP_VER}-sqlite3"
# opcache & exif: di sebagian versi sudah bawaan php-common (bukan paket terpisah)
for ext in opcache exif; do
    if apt-cache show "php${PHP_VER}-$ext" >/dev/null 2>&1; then apt-get install -y --no-upgrade "php${PHP_VER}-$ext" || true; fi
done
php -m | grep -qi '^gd$' || gagal "Ekstensi PHP gd tidak terpasang."
update-alternatives --set php "/usr/bin/php${PHP_VER}" 2>/dev/null || true

hijau "Memasang Composer"
if ! command -v composer >/dev/null; then
    EXPECTED="$(curl -fsSL https://composer.github.io/installer.sig)"
    curl -fsSL https://getcomposer.org/installer -o /tmp/composer-setup.php
    ACTUAL="$(php -r "echo hash_file('sha384', '/tmp/composer-setup.php');")"
    [ "$EXPECTED" = "$ACTUAL" ] || gagal "Installer Composer tidak valid."
    php /tmp/composer-setup.php --quiet --install-dir=/usr/local/bin --filename=composer
    rm -f /tmp/composer-setup.php
fi
mkdir -p /var/www/.composer /var/www/.cache && chown -R www-data:www-data /var/www/.composer /var/www/.cache

# ---------------------------------------------------------------------------
hijau "Pengaturan PHP (upload APK & foto, memori, opcache)"
for SAPI in fpm cli; do
    cat > "/etc/php/${PHP_VER}/${SAPI}/conf.d/99-pwb.ini" <<EOF
upload_max_filesize = 120M
post_max_size = 128M
memory_limit = 512M
max_execution_time = 120
max_input_time = 120
expose_php = Off
date.timezone = Asia/Makassar
opcache.enable = 1
opcache.memory_consumption = 192
opcache.interned_strings_buffer = 16
opcache.max_accelerated_files = 20000
opcache.validate_timestamps = 1
opcache.revalidate_freq = 2
EOF
done
# Kolam PHP-FPM untuk VPS 2 core / 8 GB: banyak HP supir mengirim lokasi bersamaan
POOL="/etc/php/${PHP_VER}/fpm/pool.d/www.conf"
sed -i -E 's/^;?pm = .*/pm = dynamic/; s/^;?pm.max_children = .*/pm.max_children = 30/; s/^;?pm.start_servers = .*/pm.start_servers = 8/; s/^;?pm.min_spare_servers = .*/pm.min_spare_servers = 4/; s/^;?pm.max_spare_servers = .*/pm.max_spare_servers = 12/; s/^;?pm.max_requests = .*/pm.max_requests = 1000/' "$POOL"
systemctl enable --now "php${PHP_VER}-fpm"
systemctl restart "php${PHP_VER}-fpm"

# ---------------------------------------------------------------------------
hijau "Database MariaDB"
cat > /etc/mysql/mariadb.conf.d/99-pwb.cnf <<'EOF'
[mysqld]
character-set-server = utf8mb4
collation-server = utf8mb4_unicode_ci
innodb_buffer_pool_size = 512M
max_connections = 200
bind-address = 127.0.0.1
EOF
systemctl enable --now mariadb
systemctl restart mariadb

DB_NAME="$(get_env "$INFO_FILE" DB_NAME || true)"; DB_NAME="${DB_NAME:-ptpwb}"
DB_USER="$(get_env "$INFO_FILE" DB_USER || true)"; DB_USER="${DB_USER:-ptpwb}"
DB_PASS="$(get_env "$INFO_FILE" DB_PASS || true)"
[ -n "$DB_PASS" ] || DB_PASS="$(openssl rand -base64 24 | tr -dc 'A-Za-z0-9' | head -c 28)"
mysql <<SQL
CREATE DATABASE IF NOT EXISTS \`${DB_NAME}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '${DB_USER}'@'localhost' IDENTIFIED BY '${DB_PASS}';
ALTER USER '${DB_USER}'@'localhost' IDENTIFIED BY '${DB_PASS}';
GRANT ALL PRIVILEGES ON \`${DB_NAME}\`.* TO '${DB_USER}'@'localhost';
FLUSH PRIVILEGES;
SQL

cat > "$INFO_FILE" <<EOF
DOMAIN=$DOMAIN
EMAIL=$EMAIL
IP_VPS=$IP_VPS
DB_NAME=$DB_NAME
DB_USER=$DB_USER
DB_PASS=$DB_PASS
PHP_VER=$PHP_VER
EOF
chmod 600 "$INFO_FILE"

# ---------------------------------------------------------------------------
hijau "Mengambil kode website dari GitHub"
if [ -d "$APP_DIR/.git" ]; then
    git config --global --add safe.directory "$APP_DIR"
    sudo -u www-data git -C "$APP_DIR" pull --ff-only || git -C "$APP_DIR" pull --ff-only
else
    mkdir -p "$(dirname "$APP_DIR")"
    git clone "$REPO_URL" "$APP_DIR"
fi
git config --global --add safe.directory "$APP_DIR"
siapkan_folder_storage
chown -R www-data:www-data "$APP_DIR"

hijau "File pengaturan .env"
ENV="$APP_DIR/.env"
if [ ! -f "$ENV" ]; then
    if [ -f /root/env-lama ]; then
        cp /root/env-lama "$ENV"       # .env dari hosting lama (diambil oleh ambil-data.sh)
    else
        cp "$APP_DIR/.env.example" "$ENV"
    fi
fi
set_env "$ENV" APP_ENV production
set_env "$ENV" APP_DEBUG false
set_env "$ENV" APP_URL "https://$DOMAIN"
set_env "$ENV" LOG_LEVEL warning
set_env "$ENV" LOG_STACK daily
set_env "$ENV" DB_CONNECTION mysql
set_env "$ENV" DB_HOST 127.0.0.1
set_env "$ENV" DB_PORT 3306
set_env "$ENV" DB_DATABASE "$DB_NAME"
set_env "$ENV" DB_USERNAME "$DB_USER"
set_env "$ENV" DB_PASSWORD "$DB_PASS"
set_env "$ENV" SESSION_DRIVER database
set_env "$ENV" CACHE_STORE file
set_env "$ENV" QUEUE_CONNECTION sync
chown www-data:www-data "$ENV"

hijau "Memasang pustaka PHP (composer install)"
(cd "$APP_DIR" && sudo -u www-data COMPOSER_HOME=/var/www/.composer composer install --no-dev --optimize-autoloader --no-interaction --no-progress)

if [ -z "$(get_env "$ENV" APP_KEY)" ]; then
    kuning "APP_KEY belum ada → dibuat baru. (ambil-data.sh nanti memakai APP_KEY dari hosting lama.)"
    artisan key:generate --force
fi
artisan migrate --force
artisan storage:link 2>/dev/null || true
rapikan_izin
artisan optimize:clear
artisan optimize

# ---------------------------------------------------------------------------
hijau "Nginx"
SOCK="/run/php/php${PHP_VER}-fpm.sock"
# Jadi situs bawaan (bisa dibuka lewat IP) hanya kalau belum ada situs lain di Nginx
if ls /etc/nginx/sites-enabled/ 2>/dev/null | grep -vqxE 'default|ptpwb'; then
    DEFAULT_SERVER=""; NAMA_IP=" $IP_VPS"
else
    DEFAULT_SERVER=" default_server"; NAMA_IP=" _"
    rm -f /etc/nginx/sites-enabled/default
fi
cat > /etc/nginx/sites-available/ptpwb <<EOF
# Website PT Putra Wijaya Berjaya (Laravel)
server {
    listen 80$DEFAULT_SERVER;
    listen [::]:80$DEFAULT_SERVER;
    server_name $DOMAIN www.$DOMAIN$NAMA_IP;
    root $APP_DIR/public;
    index index.php;
    charset utf-8;

    client_max_body_size 128M;          # upload APK & foto bukti
    client_body_timeout 120s;

    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;

    gzip on;
    gzip_types text/plain text/css application/json application/javascript text/xml application/xml image/svg+xml;
    gzip_min_length 1024;

    location / {
        try_files \$uri \$uri/ /index.php?\$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    location ~* \.(?:css|js|jpg|jpeg|png|gif|webp|svg|ico|woff2?|ttf)\$ {
        try_files \$uri /index.php?\$query_string;
        expires 7d;
        access_log off;
    }

    location ~ \.php\$ {
        fastcgi_pass unix:$SOCK;
        fastcgi_param SCRIPT_FILENAME \$realpath_root\$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
        fastcgi_read_timeout 120s;
        fastcgi_buffers 16 16k;
        fastcgi_buffer_size 32k;
    }

    location ~ /\.(?!well-known).* { deny all; }
}
EOF
ln -sf /etc/nginx/sites-available/ptpwb /etc/nginx/sites-enabled/ptpwb
nginx -t
systemctl enable --now nginx
systemctl reload nginx

# ---------------------------------------------------------------------------
hijau "Jadwal otomatis, backup harian, perintah pwb-perbarui"
cat > /etc/cron.d/ptpwb <<EOF
# Jadwal Laravel (hapus foto lama, dll.)
* * * * * www-data cd $APP_DIR && php artisan schedule:run >> /dev/null 2>&1
# Backup database tiap jam 02.15, disimpan 14 hari di /var/backups/ptpwb
15 2 * * * root /usr/local/bin/pwb-backup >> /var/log/pwb-backup.log 2>&1
EOF
chmod 644 /etc/cron.d/ptpwb

cat > /usr/local/bin/pwb-backup <<EOF
#!/usr/bin/env bash
set -euo pipefail
mkdir -p /var/backups/ptpwb
mysqldump --single-transaction --quick --routines "$DB_NAME" | gzip > /var/backups/ptpwb/db-\$(date +%F).sql.gz
find /var/backups/ptpwb -name 'db-*.sql.gz' -mtime +14 -delete
EOF
chmod 750 /usr/local/bin/pwb-backup

install -m 755 "$APP_DIR/vps/perbarui.sh" /usr/local/bin/pwb-perbarui

hijau "Firewall & perlindungan SSH"
ufw allow OpenSSH >/dev/null
ufw allow 'Nginx Full' >/dev/null
if ufw status | grep -q "Status: active"; then
    echo "Firewall sudah aktif: aturan lama dipertahankan, hanya web (80/443) yang ditambahkan."
else
    # Firewall belum aktif → port yang sedang dipakai aplikasi lain dibuka dulu supaya tidak terputus
    for p in $PORT_LAIN; do
        ufw allow "$p/tcp" >/dev/null
        echo "  port $p/tcp dibuka (dipakai aplikasi lain, mis. PostgreSQL POS)"
    done
    ufw --force enable >/dev/null
fi
ufw status | sed 's/^/  /'
systemctl enable --now fail2ban >/dev/null 2>&1 || true

# ---------------------------------------------------------------------------
bash "$APP_DIR/vps/realtime.sh" || kuning "Server realtime gagal dipasang — website tetap jalan. Ulangi nanti: sudo bash $APP_DIR/vps/realtime.sh"

# ---------------------------------------------------------------------------
hijau "SELESAI"
cat <<EOF

  Website terpasang di VPS.
  Coba buka:  http://$IP_VPS   (data masih kosong sampai ambil-data.sh dijalankan)

  Info database tersimpan di $INFO_FILE (hanya bisa dibaca root).

  Langkah berikutnya (lihat vps/PANDUAN-PINDAH-VPS.md):
    1. Uji salin data dari hosting lama :  sudo bash $APP_DIR/vps/ambil-data.sh
    2. Pemindahan akhir                 :  sudo bash $APP_DIR/vps/ambil-data.sh --final
    3. Arahkan DNS domain ke IP          :  $IP_VPS
    4. Pasang SSL                        :  sudo bash $APP_DIR/vps/ssl.sh
    Update website berikutnya           :  sudo pwb-perbarui

EOF
