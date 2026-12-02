'use strict';
// Uji server realtime: token, penolakan, siaran ke klien WebSocket.
const { test, before, after } = require('node:test');
const assert = require('node:assert');
const crypto = require('node:crypto');
const { spawn } = require('node:child_process');
const path = require('node:path');
const WebSocket = require('ws');

const RAHASIA = 'r'.repeat(40);
const PORT = 3199;
let proses;

const b64 = (b) => Buffer.from(b).toString('base64').replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
function token(sub, exp, rahasia = RAHASIA) {
  const isi = b64(JSON.stringify({ sub, exp }));
  return isi + '.' + b64(crypto.createHmac('sha256', rahasia).update(isi).digest());
}
const sambung = (t) => new Promise((ok, gagal) => {
  const ws = new WebSocket(`ws://127.0.0.1:${PORT}/realtime?token=${encodeURIComponent(t)}`);
  const pesan = [];
  ws.on('message', (m) => pesan.push(JSON.parse(m)));
  ws.on('open', () => ok({ ws, pesan }));
  ws.on('unexpected-response', (_q, r) => gagal(new Error('HTTP ' + r.statusCode)));
  ws.on('error', gagal);
});
const siar = (isi, rahasia = RAHASIA) => fetch(`http://127.0.0.1:${PORT}/internal/siar`, {
  method: 'POST', headers: { 'Content-Type': 'application/json', 'X-Rahasia': rahasia }, body: JSON.stringify(isi),
});
const tunggu = (ms) => new Promise((r) => setTimeout(r, ms));

before(async () => {
  proses = spawn(process.execPath, [path.join(__dirname, '..', 'server.js')], { env: { ...process.env, RAHASIA, PORT: String(PORT) } });
  await new Promise((ok) => proses.stdout.on('data', (d) => String(d).includes('aktif') && ok()));
});
after(() => proses.kill('SIGTERM'));

test('token sah diterima & mendapat salam', async () => {
  const { ws, pesan } = await sambung(token('web:1', Math.floor(Date.now() / 1000) + 60));
  await tunggu(100);
  assert.equal(pesan[0].tipe, 'halo');
  ws.close();
});

test('token salah / kedaluwarsa / tanpa token ditolak', async () => {
  const kini = Math.floor(Date.now() / 1000);
  await assert.rejects(sambung(token('web:1', kini + 60, 'x'.repeat(40))), /401/);
  await assert.rejects(sambung(token('web:1', kini - 1)), /401/);
  await assert.rejects(sambung(''), /401/);
});

test('siaran sampai ke semua klien; tanpa rahasia ditolak', async () => {
  const exp = Math.floor(Date.now() / 1000) + 60;
  const a = await sambung(token('web:1', exp));
  const b = await sambung(token('admin:2', exp));
  const lokasi = { tipe: 'lokasi', truk: { id: 7, lat: -0.55, lng: 117.15, waktu_ms: Date.now() } };
  assert.equal((await siar(lokasi, 'salah')).status, 403);
  const r = await siar(lokasi);
  assert.deepEqual(await r.json(), { ok: true, terkirim: 2 });
  await tunggu(100);
  for (const k of [a, b]) {
    assert.deepEqual(k.pesan.at(-1), lokasi);
    k.ws.close();
  }
});

test('/sehat', async () => {
  const j = await (await fetch(`http://127.0.0.1:${PORT}/sehat`)).json();
  assert.equal(j.ok, true);
});
