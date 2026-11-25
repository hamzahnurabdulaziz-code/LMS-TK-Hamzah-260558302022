# PANDUAN ROLLBACK CEPAT (FAST RECOVERY & ROLLBACK)
## SISTEM INFORMASI TKIT AL-KAUTSAR KABUPATEN BEKASI

**Prioritas:** Minimalisasi Downtime & Perlindungan Integritas Sekolah  
**Tanggal:** 11 November 2026

---

## 1. Kriteria Pelaksanaan Rollback

Lakukan rollback segera jika terjadi salah satu kondisi berikut setelah deployment versi baru:
1. Kesalahan fatal `500 Internal Server Error` yang melumpuhkan login atau akses rapor.
2. Kegagalan migrasi skema basis data yang menyebabkan inkonsistensi referensial.
3. Kerusakan tampilan antarmuka (UI/CSS/JS) yang menghentikan fungsi interaktif Livewire.
4. Lonjakan konsumsi memori tak terkendali (OOM error).

---

## 2. Prosedur Rollback Berdasarkan Platform

### A. Vercel Serverless
1. Masuk ke **Vercel Dashboard** > Proyek Anda.
2. Buka tab **Deployments**.
3. Temukan deployment stabil sebelumnya (ditandai dengan centang hijau).
4. Klik tombol titik tiga (`...`) di samping deployment tersebut > Pilih **Instant Rollback**.
5. Lalu lintas pengguna akan dialihkan ke versi sebelumnya dalam hitungan detik.

### B. Railway.app
1. Masuk ke **Railway Dashboard** > Pilih service web Anda.
2. Buka tab **Deployments**.
3. Pilih deployment stabil terakhir > Klik **Rollback to this deploy**.
4. Railway akan segera merestart instance kontainer ke versi image stabil tersebut.

### C. Render Cloud
1. Masuk ke **Render Dashboard** > Buka Web Service.
2. Klik tab **Events** atau **Deploys**.
3. Cari deploy sukses sebelumnya > Klik **Rollback**.

### D. Linux VPS (Ubuntu)
Gunakan Git commit rollback:
```bash
cd /var/www/sistem-informasi-tkit

# Kembalikan ke tag atau commit stabil sebelumnya
git checkout v1.0.0-PROD  # atau git revert / git reset --hard HEAD~1

# Pasang dependency versi stabil
composer install --no-dev --optimize-autoloader
npm run build

# Bersihkan dan cache ulang
php artisan optimize:clear
php artisan optimize

# Restart PHP-FPM dan Nginx
sudo systemctl restart php8.3-fpm
sudo systemctl reload nginx
```

---

## 3. Rollback Migrasi Basis Data (Database Rollback)

> **PERINGATAN:** Jangan pernah menjalankan `migrate:rollback` jika tabel berisi data baru yang diinput pengguna pasca-deploy kecuali kolom baru tersebut terbukti aman dihapus.

1. Jika hanya ada penambahan kolom baru:
   ```bash
   php artisan migrate:rollback --step=1
   ```
2. Jika skema rusak parah, lakukan pemulihan dari snapshot database sesaat sebelum deploy:
   ```bash
   mysql -u [user] -p [database] < pre_deploy_backup.sql
   ```

---

## 4. Checklist Verifikasi Pasca-Rollback

- [ ] Halaman login `/login` dapat diakses dan merespons HTTP 200.
- [ ] Login admin, guru, dan wali murid berfungsi normal.
- [ ] Endpoint `/up` mengembalikan status OK.
- [ ] Pengeditan rapor dan koreksi presensi dapat dibuka tanpa error 500.
- [ ] Log error di `storage/logs/laravel.log` bersih dari exception baru.
