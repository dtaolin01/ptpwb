'use strict';
/**
 * Server realtime PT Putra Wijaya Berjaya (Express + WebSocket).
 *
 * Laravel tetap pusat data. Setiap HP supir mengirim lokasi ke Laravel → Laravel menyimpan lalu
 * meneruskannya ke sini (POST /internal/siar) → server ini mendorongnya ke semua Peta Armada
 * (website & aplikasi PWB Admin) yang sedang terbuka lewat WebSocket. Truk langsung bergerak
 * tanpa menunggu putaran pembaruan.
 *
 *   Browser / aplikasi Admin ──wss://domain/realtime?token=…──▶ server ini
 *   Laravel ──POST http://127.0.0.1:PORT/internal/siar (X-Rahasia)──▶ server ini
 *
 * Hanya mendengarkan 127.0.0.1; dari luar dijangkau lewat Nginx (/realtime).
 * Token WebSocket dibuat Laravel (App\Support\Realtime::token) dengan rahasia bersama.
 */
const crypto = require('node:crypto');
const http = require('node:http');
const express = require('express');
const { WebSocketServer } = require('ws');

const PORT = Number(process.env.PORT || 3100);
const HOST = process.env.HOST || '127.0.0.1';
const RAHASIA = process.env.RAHASIA || '';
const JALUR_WS = '/realtime';
const DETAK_MS = Number(process.env.DETAK_MS || 25000);

if (RAHASIA.length < 32) {
  console.error('RAHASIA belum diatur (min. 32 karakter). Lihat /etc/pwb-realtime.env');
  process.exit(1);
}

/* ---------------- Token ---------------- */

const b64url = (buf) => Buffer.from(buf).toString('base64').replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
const tandaTangan = (isi) => b64url(crypto.createHmac('sha256', RAHASIA).update(isi).digest());

/** Token: base64url(JSON {sub, exp}) + "." + HMAC-SHA256. Kembalikan isi token atau null. */
function periksaToken(token) {
  if (typeof token !== 'string' || token.length > 1000) return null;
  const [isi, ttd] = token.split('.');
  if (!isi || !ttd) return null;
  const a = Buffer.from(ttd);
  const b = Buffer.from(tandaTangan(isi));
  if (a.length !== b.length || !crypto.timingSafeEqual(a, b)) return null;
  try {
    const data = JSON.parse(Buffer.from(isi.replace(/-/g, '+').replace(/_/g, '/'), 'base64').toString('utf8'));
    if (!data || typeof data.sub !== 'string' || typeof data.exp !== 'number') return null;
    if (data.exp * 1000 < Date.now()) return null;
    return data;
  } catch {
    return null;
  }
}

function rahasiaCocok(nilai) {
  const a = Buffer.from(String(nilai || ''));
  const b = Buffer.from(RAHASIA);
  return a.length === b.length && crypto.timingSafeEqual(a, b);
}

/* ---------------- HTTP (Express) ---------------- */

const app = express();
app.disable('x-powered-by');
app.use(express.json({ limit: '64kb' }));

const mulai = Date.now();
let jumlahSiar = 0;

app.get('/sehat', (req, res) => {
  res.json({ ok: true, klien: wss.clients.size, siar: jumlahSiar, aktif_detik: Math.round((Date.now() - mulai) / 1000) });
});

/** Dari Laravel saja: siarkan pesan ke semua peta yang terbuka. */
app.post('/internal/siar', (req, res) => {
  if (!rahasiaCocok(req.get('X-Rahasia'))) return res.status(403).json({ message: 'Ditolak' });
  const pesan = req.body;
  if (!pesan || typeof pesan.tipe !== 'string') return res.status(422).json({ message: 'Pesan tidak sah' });
  const teks = JSON.stringify(pesan);
  let terkirim = 0;
  for (const ws of wss.clients) {
    if (ws.readyState === ws.OPEN) {
      ws.send(teks);
      terkirim++;
    }
  }
  jumlahSiar++;
  res.json({ ok: true, terkirim });
});

app.use((req, res) => res.status(404).json({ message: 'Tidak ditemukan' }));

/* ---------------- WebSocket ---------------- */

const server = http.createServer(app);
const wss = new WebSocketServer({ noServer: true, maxPayload: 4096 });

server.on('upgrade', (req, socket, head) => {
  const url = new URL(req.url, 'http://lokal');
  const data = url.pathname === JALUR_WS ? periksaToken(url.searchParams.get('token')) : null;
  if (!data) {
    socket.write('HTTP/1.1 401 Unauthorized\r\nConnection: close\r\n\r\n');
    socket.destroy();
    return;
  }
  wss.handleUpgrade(req, socket, head, (ws) => {
    ws.pengguna = data.sub;
    ws.hidup = true;
    wss.emit('connection', ws, req);
  });
});

wss.on('connection', (ws) => {
  ws.on('pong', () => { ws.hidup = true; });
  ws.on('message', (m) => {
    // Klien hanya boleh mengirim "ping" aplikasi (untuk menjaga koneksi di jaringan seluler)
    if (String(m) === 'ping') ws.send('{"tipe":"pong"}');
  });
  ws.send(JSON.stringify({ tipe: 'halo', waktu: Date.now() }));
});

// Putuskan koneksi mati (HP pindah jaringan, tab ditutup paksa)
const detak = setInterval(() => {
  for (const ws of wss.clients) {
    if (!ws.hidup) { ws.terminate(); continue; }
    ws.hidup = false;
    ws.ping();
  }
}, DETAK_MS);
wss.on('close', () => clearInterval(detak));

server.listen(PORT, HOST, () => {
  console.log(`PWB realtime aktif di http://${HOST}:${PORT} (WebSocket ${JALUR_WS})`);
});

function berhenti() {
  for (const ws of wss.clients) ws.close(1001, 'Server dimulai ulang');
  server.close(() => process.exit(0));
  setTimeout(() => process.exit(0), 3000).unref();
}
process.on('SIGTERM', berhenti);
process.on('SIGINT', berhenti);

module.exports = { server, periksaToken };
