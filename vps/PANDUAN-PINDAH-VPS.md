# Pindah website PWB dari web hosting ke VPS (KVM 2)

Website, database, foto bukti, APK, dan foto truk dipindah semuanya ke VPS.
Alamat website **tidak berubah** (putrawijayaberjaya.com), jadi aplikasi Supir, Checker,
dan Admin **tidak perlu di-build ulang**.

Waktu yang dibutuhkan: ±30 menit pemasangan + ±15 menit pemindahan akhir.
Lakukan pemindahan akhir (langkah 5–7) di jam sepi, misalnya malam hari.

---

## 0. Persiapan (sehari sebelumnya)

1. **JANGAN pasang ulang OS VPS.** VPS ini juga berisi **database PostgreSQL aplikasi POS NTT**.
   Pasang ulang OS akan menghapusnya. Skrip ini dibuat untuk berjalan berdampingan dengan POS:
   - tidak menjalankan `apt upgrade` dan tidak me-restart PostgreSQL;
   - firewall: aturan lama dipertahankan, port yang sedang dipakai (mis. 5432 PostgreSQL) tetap dibuka;
   - website PWB memakai database terpisah (MariaDB, hanya dari dalam VPS).

   **Sebelum mulai, backup database POS dulu** (di Terminal VPS):
   ```bash
   sudo -u postgres pg_dump -Fc postoko > /root/backup-postoko-$(date +%F).dump
   ```
   Kerjakan pemasangan di luar jam buka toko Betun/Kupang.
2. **Turunkan TTL DNS** supaya perpindahan cepat: hPanel → Domain → *DNS / Nameserver* →
   ubah TTL record **A** untuk `@` dan `www` menjadi **300**.
3. **Aktifkan SSH di web hosting lama:** hPanel → Website → *Lanjutan* → **Akses SSH** → aktifkan.
   Catat **IP, port (biasanya 65002), username**, dan password SSH-nya.

## 1. Buka Terminal VPS

hPanel → VPS → **Terminal Browser** (atau dari komputer: `ssh root@IP-VPS`).

## 2. Pasang website di VPS

```bash
curl -fsSL https://raw.githubusercontent.com/dtaolin01/ptpwb/main/vps/pasang.sh -o pasang.sh
sudo bash pasang.sh
```

Jawab pertanyaan domain dan email (tekan Enter untuk memakai bawaan).
Skrip memasang Nginx, PHP 8.4, MariaDB, SSL tool, firewall, jadwal otomatis, dan backup harian.

Setelah selesai, buka `http://IP-VPS` di browser: halaman depan website muncul (data masih kosong).

## 3. Uji coba salin data (website lama tetap jalan)

```bash
sudo bash /var/www/ptpwb/vps/ambil-data.sh
```

Isi IP/port/username SSH hosting lama, lalu password SSH **sekali**. Skrip menyalin database,
.env lama (APP_KEY, email, token WhatsApp tersimpan di database), foto bukti, APK, dan foto truk.

Cek di `http://IP-VPS/admin`: login seperti biasa, lihat pengiriman, truk, dan foto bukti.
Kalau ada yang kurang, kabari dulu sebelum lanjut.

## 4. (Opsional) Uji aplikasi sebelum pindah

Tidak perlu — aplikasi HP baru memakai VPS setelah DNS dipindah (langkah 6).

## 5. Pemindahan akhir

```bash
sudo bash /var/www/ptpwb/vps/ambil-data.sh --final
```

Website lama otomatis masuk **mode perawatan** lebih dulu. Selama itu aplikasi HP supir
**menyimpan lokasi di antrean HP** dan mengirimkannya lagi setelah pindah — tidak ada lokasi yang hilang.

## 6. Arahkan domain ke VPS

hPanel → Domain → **DNS / Nameserver**:

| Tipe | Nama | Isi (Points to) | TTL |
|---|---|---|---|
| A | `@` | **IP VPS** | 300 |
| A | `www` | **IP VPS** | 300 |

- Hapus record **AAAA** untuk `@`/`www` bila ada (IPv6 hosting lama).
- **Jangan ubah** record MX / TXT (email domain tetap jalan seperti biasa).

## 7. Pasang SSL (https)

Tunggu 5–15 menit setelah DNS diubah, lalu:

```bash
sudo bash /var/www/ptpwb/vps/ssl.sh
```

Kalau muncul "belum mengarah ke IP VPS", tunggu beberapa menit lagi lalu ulangi.

## 8. Cek akhir

- [ ] `https://putrawijayaberjaya.com/admin` bisa login, Dashboard & Peta Armada tampil.
- [ ] Di HP supir: PWB Supir → ikon lokasi → **Cek Pelacakan** → *Kirim lokasi sekarang* → truk bergerak di Peta Armada.
- [ ] Aplikasi Checker & Admin bisa login dan menerima notifikasi.
- [ ] Menu **WhatsApp Otomatis** → kirim uji coba.
- [ ] Buka satu surat jalan & foto bukti lama.
- [ ] **POS NTT tetap jalan:** di Back Office Surabaya klik *Cari* di menu Barang; di server toko cek status sinkron (online).

## Sesudah pindah

- **Update website berikutnya** (ganti "git pull + migrate + optimize:clear"):
  ```bash
  sudo pwb-perbarui
  ```
- **Backup database** otomatis tiap malam ke `/var/backups/ptpwb` (disimpan 14 hari).
- **Info password database VPS** ada di `/root/pwb-info.txt`.
- **Web hosting lama**: biarkan 1–2 minggu sebagai cadangan (tetap mode perawatan), baru diberhentikan.
  Kalau perlu kembali ke hosting lama: ubah DNS ke IP lama, lalu di hosting lama jalankan
  `php artisan up` di folder website.

## Kalau ada masalah

- Log website: `sudo tail -n 50 /var/www/ptpwb/storage/logs/laravel-$(date +%F).log`
- Log Nginx: `sudo tail -n 50 /var/log/nginx/error.log`
- Mulai ulang layanan: `sudo systemctl restart nginx php8.4-fpm mariadb`

Kirim hasil perintah di atas bila ada error.
