#!/usr/bin/env bash
# Pasang sertifikat SSL gratis (Let's Encrypt) setelah DNS domain mengarah ke VPS ini.
#    sudo bash /var/www/ptpwb/vps/ssl.sh
set -euo pipefail
SKRIP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
# shellcheck source=lib.sh
source "$SKRIP_DIR/lib.sh"
harus_root

DOMAIN="$(get_env "$INFO_FILE" DOMAIN)"
EMAIL="$(get_env "$INFO_FILE" EMAIL)"
IP_VPS="$(get_env "$INFO_FILE" IP_VPS)"
[ -n "$DOMAIN" ] || gagal "Jalankan pasang.sh dulu."

hijau "Memeriksa DNS $DOMAIN"
NAMA=("$DOMAIN")
for d in "$DOMAIN" "www.$DOMAIN"; do
    ip="$(dig +short A "$d" @1.1.1.1 | tail -n1)"
    printf '  %-32s → %s\n' "$d" "${ip:-(tidak ada)}"
    if [ "$d" = "www.$DOMAIN" ]; then
        [ "$ip" = "$IP_VPS" ] && NAMA+=("www.$DOMAIN") || kuning "  www belum mengarah ke VPS → dilewati (bisa jalankan ulang skrip ini nanti)."
    elif [ "$ip" != "$IP_VPS" ]; then
        gagal "$DOMAIN belum mengarah ke $IP_VPS. Ubah record A di hPanel lalu tunggu beberapa menit."
    fi
done
AAAA="$(dig +short AAAA "$DOMAIN" @1.1.1.1 | tail -n1)"
[ -z "$AAAA" ] || kuning "Ada record AAAA ($AAAA). Kalau itu IPv6 hosting lama, hapus di hPanel supaya tidak nyasar."

hijau "Meminta sertifikat"
ARGS=()
for n in "${NAMA[@]}"; do ARGS+=(-d "$n"); done
certbot --nginx "${ARGS[@]}" --non-interactive --agree-tos -m "$EMAIL" --redirect --keep-until-expiring
systemctl reload nginx
systemctl enable --now certbot.timer >/dev/null 2>&1 || true

hijau "SELESAI"
echo "  https://$DOMAIN aktif. Sertifikat diperpanjang otomatis."
curl -fsS -o /dev/null -w "  Cek: https://$DOMAIN/api/supir/pesanan → HTTP %{http_code} (401 = normal, server menjawab)\n" "https://$DOMAIN/api/supir/pesanan" -H 'Accept: application/json' || true
