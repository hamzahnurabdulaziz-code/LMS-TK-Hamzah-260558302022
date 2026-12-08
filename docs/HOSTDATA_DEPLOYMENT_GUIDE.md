# PANDUAN DEPLOYMENT AMAN HOSTDATA DIRECTADMIN
**Target Produksi:** `https://lms-tkit.nexora-code.my.id`  
**Paket Rilis:** `hostdata-update-mentor-final.zip` *(dihitung dari baseline `64fbc24` yang terpasang di HostData)*

**Verifikasi Integritas:** Cocokkan SHA-256 `hostdata-update-mentor-final.zip` terhadap `docs/HOSTDATA_DEPLOYMENT_PLAN.md` / berkas `.sha256` rilis final, serta periksa hash seluruh isi ekstrak melalui `HOSTDATA_DEPLOYMENT_MANIFEST.json`.

**Isi Arsip:** Seluruh file runtime berubah/baru (`app/`, `config/`, `database/migrations/`, `resources/`, `routes/`) + `public/build/*` + `HOSTDATA_OBSOLETE_FILES_TO_DELETE.txt` + `HOSTDATA_DEPLOYMENT_MANIFEST.json` + `docs/HOSTDATA_DEPLOYMENT_GUIDE.md` + `docs/ROLLBACK_GUIDE.md`.

> **GARANSI PERLINDUNGAN DATA & KONFIGURASI PRODUKSI:**  
> Paket `hostdata-update-mentor-final.zip` **TIDAK** mengandung `.env`, `APP_KEY`, konfigurasi SMTP, folder `storage/`, dump database, `vendor/`, `node_modules/`, maupun `tests/`. Mengekstrak paket ini pada DirectAdmin **tidak akan menimpa** `.env` maupun berkas upload pengguna di `storage/app/public/`.

---

## 1. Catatan Dependensi & Kompatibilitas Server HostData

- **Perubahan Dependensi Composer & NPM vs `64fbc24`:** **0 perubahan** (`composer.json`, `composer.lock`, `package.json`, `package-lock.json` identik — `vendor/` produksi eksisting tetap kompatibel tanpa perlu `composer install`).
- **PHP & Ekstensi DirectAdmin:** Pastikan PHP `8.4` terpilih pada **DirectAdmin -> Select PHP Version** dengan ekstensi aktif: `pdo_mysql`, `mbstring`, `xml`, `dom`, `zip`, `gd`, `intl`, `bcmath`, `openssl`, `fileinfo`.
- **Kompatibilitas MariaDB & Shared Hosting:** Migrasi terbaru serta `MysqlBinaryResolver` telah mendukung driver `mariadb` maupun `mysql` dan fallback otomatis pure-PHP dump bila `proc_open` dinonaktifkan di shared hosting.
- **Konfigurasi `.env` Produksi:** Pastikan `APP_ENV=production`, `APP_DEBUG=false`, `DEMO_MODE=false`, `SESSION_SECURE_COOKIE=true`, `MONITORING_SECRET_TOKEN` terisi acak minimal 32 karakter, serta `MAIL_MAILER=smtp` & `GEMINI_API_KEY` tetap terjaga.

---

## 2. Langkah Deployment Aman Melalui DirectAdmin (Hanya Saat Siap Rilis)

1. **Verifikasi Backup Pra-Deploy:** Pastikan backup database MariaDB & berkas HostData terbaru sudah tersimpan aman (melanjutkan backup tanggal `7 Desember 2026`).
2. **Aktifkan Maintenance Mode:**
   ```bash
   php artisan down --retry=60
   ```
3. **Verifikasi SHA-256 & Ekstrak Paket ZIP:**
   - Unggah `hostdata-update-mentor-final.zip` ke direktori root Laravel aplikasi.
   - Verifikasi checksum sebelum mengekstrak:
     ```bash
     sha256sum hostdata-update-mentor-final.zip
     # Cocokkan tepat terhadap nilai SHA-256 resmi di docs/HOSTDATA_DEPLOYMENT_PLAN.md / laporan rilis
     ```
   - Ekstrak paket ZIP menimpa file runtime yang diperbarui dan aset `public/build/*`.
   - *(Opsional disarankan)* Verifikasi keutuhan file hasil ekstrak memakai `HOSTDATA_DEPLOYMENT_MANIFEST.json`.
4. **Hapus File Usang Terverifikasi (Zero Dead Files):**
   Baca `HOSTDATA_OBSOLETE_FILES_TO_DELETE.txt` yang ikut di akar ekstrak dan hapus ke-24 berkas usang tersebut (seluruhnya view/stub yatim yang sudah tergantikan atau ter-redirect), lalu hapus `HOSTDATA_OBSOLETE_FILES_TO_DELETE.txt` dan `HOSTDATA_DEPLOYMENT_MANIFEST.json` apabila tidak ingin tersimpan di root web:
   - `app/Livewire/WaliSuratIzinAi.php`
   - `app/Notifications/ResetPasswordOtpNotification.php`
   - `resources/views/absensi/index.blade.php`
   - `resources/views/livewire/wali-murid/{absensi,anak,jadwal,notifikasi,pengumuman,perkembangan}.blade.php`
   - `resources/views/livewire/wali-surat-izin-ai.blade.php`, `resources/views/livewire/wali/notifikasi.blade.php`
   - `resources/views/profile/{change-password,edit}.blade.php`, `resources/views/rapor/{edit,index}.blade.php`
   - `resources/views/wali/{absensi,anak,dashboard,jadwal,notifikasi,pengumuman,perkembangan,rapor,surat-izin-ai}.blade.php`
   - Hapus berkas `HOSTDATA_OBSOLETE_FILES_TO_DELETE.txt` setelah selesai.
5. **Jalankan Migrasi Non-Destruktif (`--force`):**
   ```bash
   php artisan migrate --force
   ```
   *(Menjalankan migrasi baru `2026_12_08_000001_mentor_audit_remediation_and_features` secara idempoten tanpa merusak data akademik eksisting. Jangan pernah menjalankan `migrate:fresh`, `migrate:reset`, atau `db:wipe`!)*
6. **Segarkan Cache Produksi & Hidupkan Aplikasi:**
   ```bash
   php artisan optimize:clear
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   php artisan up
   ```
7. **Verifikasi Pasca-Deploy (`https://lms-tkit.nexora-code.my.id`):**
   - Uji `/up` (HTTP 200) dan `/demo-login/admin` (wajib **HTTP 404** di produksi).
   - Login Administrator -> buka `/pengaturan-sekolah` -> klik **Uji Handshake Transport Email** untuk memastikan koneksi SMTP host/port produksi aktif.
   - Pastikan Cron Job DirectAdmin menjalankan `* * * * * cd /path/ke/app && php artisan schedule:run >> /dev/null 2>&1`.
