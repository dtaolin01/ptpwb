#!/usr/bin/env bash
# Pasang / perbarui server realtime (folder realtime/, Express + WebSocket) di VPS.
# Dipanggil otomatis oleh pwb-perbarui. Aman dijalankan berulang kali.
#    sudo bash /var/www/ptpwb/vps/realtime.sh
#
# - Node.js dipasang HANYA bila belum ada (Node milik aplikasi lain, mis. POS, tidak diubah)
# - Port dipilih yang kosong (3100–3120) dan disimpan di /etc/pwb-realtime.env
# - Nginx: menambah "location /realtime" lewat snippet; bila uji nginx gagal, perubahan dibatalkan
set -euo pipefail
DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
source "$DIR/lib.sh"
harus_root

ENV_RT=/etc/pwb-realtime.env
UNIT=/etc/systemd/system/pwb-realtime.service
SNIPPET=/etc/nginx/snippets/pwb-realtime.conf
SITE=/etc/nginx/sites-available/ptpwb

hijau "Realtime: Node.js"
versi_node() { node -p 'process.versions.node.split(".")[0]' 2>/dev/null || echo 0; }
if [ "$(versi_node)" -lt 18 ]; then
    apt-get update -qq
    apt-get install -y --no-upgrade nodejs npm
fi
[ "$(versi_node)" -ge 18 ] || gagal "Node.js 18+ dibutuhkan (terpasang: $(node -v 2>/dev/null || echo tidak ada))"
command -v npm >/dev/null || apt-get install -y --no-upgrade npm
echo "Node $(node -v)"

hijau "Realtime: pustaka (npm ci)"
mkdir -p /var/www/.npm && chown www-data:www-data /var/www/.npm
(cd "$APP_DIR/realtime" && sudo -u www-data HOME=/var/www npm ci --omit=dev --no-audit --no-fund --loglevel=error)

hijau "Realtime: pengaturan"
if [ ! -f "$ENV_RT" ]; then
    PORT=""
    for p in $(seq 3100 3120); do
        if ! ss -ltnH "sport = :$p" | grep -q .; then PORT=$p; break; fi
    done
    [ -n "$PORT" ] || gagal "Tidak ada port kosong di 3100–3120"
    umask 027
    printf 'PORT=%s\nHOST=127.0.0.1\nRAHASIA=%s\n' "$PORT" "$(openssl rand -hex 32)" > "$ENV_RT"
    chown root:www-data "$ENV_RT"; chmod 640 "$ENV_RT"
fi
PORT="$(get_env "$ENV_RT" PORT)"
RAHASIA="$(get_env "$ENV_RT" RAHASIA)"
set_env "$APP_DIR/.env" PWB_REALTIME_SECRET "$RAHASIA"
set_env "$APP_DIR/.env" PWB_REALTIME_INTERNAL "http://127.0.0.1:$PORT"
echo "Port $PORT"

hijau "Realtime: layanan systemd (pwb-realtime)"
cat > "$UNIT" <<UNITEOF
[Unit]
Description=PT PWB server realtime (Express + WebSocket)
After=network.target

[Service]
Type=simple
User=www-data
Group=www-data
WorkingDirectory=$APP_DIR/realtime
EnvironmentFile=$ENV_RT
ExecStart=$(command -v node) server.js
Restart=always
RestartSec=3
NoNewPrivileges=true
ProtectSystem=strict
ProtectHome=true
PrivateTmp=true
MemoryMax=256M

[Install]
WantedBy=multi-user.target
UNITEOF
systemctl daemon-reload
systemctl enable pwb-realtime >/dev/null 2>&1
systemctl restart pwb-realtime

hijau "Realtime: Nginx (/realtime)"
mkdir -p /etc/nginx/snippets
cat > "$SNIPPET" <<NGXEOF
# Server realtime PT PWB (dipasang vps/realtime.sh)
location ^~ /realtime {
    proxy_pass http://127.0.0.1:$PORT;
    proxy_http_version 1.1;
    proxy_set_header Upgrade \$http_upgrade;
    proxy_set_header Connection "upgrade";
    proxy_set_header Host \$host;
    proxy_set_header X-Forwarded-For \$proxy_add_x_forwarded_for;
    proxy_read_timeout 3600s;
    proxy_send_timeout 3600s;
}
NGXEOF
if [ -f "$SITE" ] && ! grep -q "snippets/pwb-realtime.conf" "$SITE"; then
    cp "$SITE" "$SITE.sebelum-realtime"
    # Tambahkan di setiap blok server PWB (http & https buatan certbot), tepat setelah server_name
    awk '{print} /^[[:space:]]*server_name[[:space:]]/ {print "    include snippets/pwb-realtime.conf;"}' "$SITE.sebelum-realtime" > "$SITE"
fi
if nginx -t 2>/dev/null; then
    systemctl reload nginx
else
    merah "Uji Nginx gagal → pengaturan Nginx dikembalikan (website tetap jalan, peta memakai pembaruan berkala)"
    [ -f "$SITE.sebelum-realtime" ] && cp "$SITE.sebelum-realtime" "$SITE"
    nginx -t && systemctl reload nginx
fi

artisan config:clear >/dev/null
sleep 1
if curl -fsS "http://127.0.0.1:$PORT/sehat" >/dev/null; then
    hijau "Realtime aktif ✓  (status: systemctl status pwb-realtime)"
else
    merah "Server realtime belum menjawab. Lihat: journalctl -u pwb-realtime -n 50"
    exit 1
fi
