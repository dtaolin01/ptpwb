#!/usr/bin/env bash
# Buat (atau ganti) token unggah APK otomatis dari GitHub Actions.
#    sudo bash /var/www/ptpwb/vps/token-deploy.sh
# Token ditampilkan SEKALI — salin ke GitHub: repo pwb-android → Settings → Secrets and variables → Actions
# → New repository secret, nama: PWB_DEPLOY_TOKEN
set -euo pipefail
SKRIP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
# shellcheck source=lib.sh
source "$SKRIP_DIR/lib.sh"
harus_root
TOKEN="$(openssl rand -hex 32)"
set_env "$APP_DIR/.env" PWB_DEPLOY_TOKEN "$TOKEN"
artisan config:clear >/dev/null
artisan config:cache >/dev/null
hijau "Token deploy baru"
echo
echo "  $TOKEN"
echo
echo "  Salin token di atas ke GitHub Secret bernama  PWB_DEPLOY_TOKEN"
echo "  (token lama, bila ada, sudah tidak berlaku)."
