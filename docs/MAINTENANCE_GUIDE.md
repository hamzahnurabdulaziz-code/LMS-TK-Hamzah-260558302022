# PANDUAN PEMELIHARAAN JANGKA PANJANG — TKIT AL-KAUTSAR

## 1. Jadwal Operasional Rutin
- **Harian (Otomatis via Cron/Scheduler):** Backup database MySQL (`php artisan app:backup-db`), retensi 30 hari, dan monitoring endpoint `/up` + `/internal/health`.
- **Mingguan:** Verifikasi log aplikasi (`storage/logs/laravel.log`), cek `failed_jobs`, dan uji pemulihan backup terbaru dengan `php artisan app:restore-db <file.sql> --verify-mysql`.
- **Bulanan:** Jalankan `composer audit` dan `npm audit`; terapkan patch keamanan dependency di staging terlebih dahulu lalu jalankan `php artisan test` sebelum rilis produksi.
- **Per Semester / Tahun Ajaran:** Buat Tahun Ajaran baru melalui menu `/tahun-ajaran`, aktifkan secara atomik, lakukan kenaikan kelas/penempatan santri, dan terbitkan rapor resmi.

## 2. Prosedur Penanganan Insiden & Rollback
1. Aktifkan mode pemeliharaan: `php artisan down`.
2. Buat backup kondisi saat ini sebelum rollback: `php artisan app:backup-db`.
3. Kembalikan rilis kode ke commit stabil sebelumnya dan jalankan `php artisan optimize:clear && php artisan optimize`.
4. Jika diperlukan pemulihan data, uji file backup pada schema terisolasi lalu pulihkan dengan `app:restore-db`.
5. Nonaktifkan mode pemeliharaan: `php artisan up` dan verifikasi `/up` serta login 3 role (Admin, Guru, Wali).

## 3. Rotasi Kredensial
- Rotasi berkala `GEMINI_API_KEY`, `MONITORING_SECRET_TOKEN`, kredensial SMTP, dan sandi Administrator melalui `.env` / panel manajemen tanpa mengubah source code, lalu jalankan `php artisan config:cache`.
