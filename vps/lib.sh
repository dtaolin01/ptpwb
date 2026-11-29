#!/usr/bin/env bash
# Fungsi bersama untuk skrip VPS PT Putra Wijaya Berjaya.

APP_DIR="${APP_DIR:-/var/www/ptpwb}"
REPO_URL="${REPO_URL:-https://github.com/dtaolin01/ptpwb.git}"
INFO_FILE="/root/pwb-info.txt"
# Versi PHP yang dipilih pasang.sh (8.4 / 8.5 ...) tersimpan di INFO_FILE
if [ -z "${PHP_VER:-}" ] && [ -f "$INFO_FILE" ]; then
    PHP_VER="$(grep -E '^PHP_VER=' "$INFO_FILE" | cut -d= -f2)"
fi
PHP_VER="${PHP_VER:-8.4}"

hijau() { printf '\n\033[1;32m==> %s\033[0m\n' "$*"; }
kuning() { printf '\033[1;33m%s\033[0m\n' "$*"; }
merah() { printf '\033[1;31m%s\033[0m\n' "$*" >&2; }
gagal() { merah "GAGAL: $*"; exit 1; }

harus_root() {
    [ "$(id -u)" -eq 0 ] || gagal "Jalankan sebagai root, contoh: sudo bash $0"
}

# Ubah / tambah satu baris KUNCI=nilai di file .env
set_env() {
    local file="$1" kunci="$2" nilai="$3"
    # Nilai yang mengandung spasi atau karakter khusus diberi tanda kutip
    if [[ "$nilai" =~ [[:space:]\#\$\"\'] ]]; then
        nilai="\"${nilai//\"/\\\"}\""
    fi
    if grep -qE "^#?\s*${kunci}=" "$file"; then
        # pakai awk supaya karakter khusus di nilai tidak merusak sed
        awk -v k="$kunci" -v v="$nilai" 'BEGIN{d=0} $0 ~ "^#?[[:space:]]*"k"=" && !d {print k"="v; d=1; next} {print}' "$file" > "$file.tmp" \
            && cat "$file.tmp" > "$file" && rm -f "$file.tmp"
    else
        printf '%s=%s\n' "$kunci" "$nilai" >> "$file"
    fi
}

# Ambil nilai KUNCI dari file .env (tanpa tanda kutip)
get_env() {
    local file="$1" kunci="$2"
    { grep -E "^${kunci}=" "$file" 2>/dev/null || true; } | tail -n1 | cut -d= -f2- | sed -E 's/^"(.*)"$/\1/; s/^'"'"'(.*)'"'"'$/\1/'
    return 0
}

# Jalankan perintah artisan sebagai www-data
artisan() {
    (cd "$APP_DIR" && sudo -u www-data php artisan "$@")
}

rapikan_izin() {
    chown -R www-data:www-data "$APP_DIR"
    find "$APP_DIR/storage" "$APP_DIR/bootstrap/cache" -type d -exec chmod 775 {} \;
    find "$APP_DIR/storage" "$APP_DIR/bootstrap/cache" -type f -exec chmod 664 {} \;
    chmod 640 "$APP_DIR/.env" 2>/dev/null || true
}

siapkan_folder_storage() {
    mkdir -p "$APP_DIR"/storage/app/private "$APP_DIR"/storage/app/public \
        "$APP_DIR"/storage/framework/{cache/data,sessions,views,testing} \
        "$APP_DIR"/storage/logs "$APP_DIR"/bootstrap/cache
}
