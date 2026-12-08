# PANDUAN ROLLBACK CEPAT PRODUKSI (HOSTDATA DIRECTADMIN & GIT)
**Project:** SIAKAD & LMS TKIT Al-Kautsar (`https://lms-tkit.nexora-code.my.id`)  
**Baseline Produksi Sebelum Update:** Commit `64fbc24` + Backup HostData `7 Desember 2026`

---

## 1. Kapan Rollback Harus Dilakukan?

Lakukan rollback segera apabila setelah deployment paket `hostdata-update-mentor-final.zip` terjadi salah satu kondisi berikut:
- Halaman utama `/login` atau `/dashboard` mengembalikan HTTP 500 yang tidak terselesaikan oleh `php artisan optimize:clear`.
- Endpoint `/internal/health` (via `X-Monitoring-Secret`) melaporkan status `UNHEALTHY`.
- Proses login, presensi, atau akses rapor wali gagal akibat ketidakcocokan environment server.

---

## 2. Prosedur Rollback HostData DirectAdmin (Aplikasi + Database)

1. **Aktifkan Maintenance Mode** (via DirectAdmin Terminal / SSH pada root aplikasi):
   ```bash
   php artisan down --retry=60
   ```
2. **Rollback Migrasi Database Terbaru (Hanya Jika Diperlukan):**
   Jika masalah berasal dari perubahan skema terbaru `2026_12_08_000001_mentor_audit_remediation_and_features`:
   ```bash
   php artisan migrate:rollback --step=1 --force
   ```
   > **PERINGATAN:** Dilarang menjalankan `migrate:fresh`, `migrate:reset`, atau `db:wipe` pada server produksi. Bila harus mengembalikan data utuh ke titik sebelum deployment, restore dump SQL **7 Desember 2026** (atau backup pra-deploy terbaru) lewat **DirectAdmin -> Account Manager -> MySQL Management**.
3. **Kembalikan Kode Aplikasi ke Snapshot 7 Desember 2026 / Commit `64fbc24`:**
   - Ekstrak ulang arsip backup aplikasi HostData tanggal **7 Desember 2026** menggunakan **DirectAdmin File Manager**, **TANPA menimpa `.env` produksi dan `storage/app/public/`**, ATAU jalankan:
     ```bash
     git checkout 64fbc24 -- app bootstrap config database resources routes composer.json composer.lock README.md
     ```
   - Pastikan folder `public/build/` juga dikembalikan ke build snapshot `64fbc24`.
4. **Segarkan Cache Laravel & Matikan Maintenance Mode:**
   ```bash
   php artisan optimize:clear
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   php artisan up
   ```
5. **Verifikasi Pasca-Rollback:** Cek `https://lms-tkit.nexora-code.my.id/up` (HTTP 200) dan login sampel Admin, Guru, serta Wali.

---

## 3. Rollback Repositori Git (Branch Remediasi)

Tag pengaman lokal `backup/pre-mentor-remediation-64fbc24` dan bundel cadangan `backup-pre-mentor-64fbc24.bundle` tetap tersedia pada `64fbc24` bila diperlukan `git revert` per commit pada PR.
