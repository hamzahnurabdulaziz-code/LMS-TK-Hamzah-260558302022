# PANDUAN DEPLOYMENT KE CPANEL SHARED HOSTING
## SISTEM INFORMASI TKIT AL-KAUTSAR KABUPATEN BEKASI

**Platform Target:** cPanel Shared Hosting / Cloud Hosting  
**Web Server:** Apache / LiteSpeed + PHP 8.4+  
**Status Evaluasi:** FULLY TESTED & READY

---

## 1. Arsitektur Aman Laravel di cPanel

Banyak pengguna cPanel melakukan kesalahan fatal dengan mengunggah seluruh proyek langsung ke `public_html`, sehingga file `.env` dan kode sumber backend berisiko diunduh publik.

### Arsitektur Terbaik (Struktur Terpisah):
Letakkan file inti Laravel di **luar** `public_html`:
- Folder Inti Laravel: `/home/username/sistem-informasi-tkit/`
- Folder Publik: `/home/username/public_html/`

Atau jika harus berada dalam satu folder, gunakan file `.htaccess` di root yang telah disediakan untuk memblokir akses ke `.env` dan me-rewrite semua trafik ke folder `public/`.

---

## 2. Langkah-Langkah Deployment di cPanel

### Langkah 1: Konfigurasi Versi PHP & Ekstensi
1. Masuk ke cPanel dashboard.
2. Cari menu **MultiPHP Manager** dan pilih domain Anda, lalu set ke **PHP 8.4** (minimum `8.4.1` untuk Laravel 13 & Symfony 8).
3. Buka menu **Select PHP Version** > **Extensions**.
4. Aktifkan: `pdo_mysql`, `mbstring`, `fileinfo`, `gd`, `zip`, `bcmath`, `intl`, `opcache`.

### Langkah 2: Pembuatan Database MySQL
1. Buka menu **MySQL Databases** di cPanel.
2. Buat database baru: misal `user_tkit_db`.
3. Buat user baru: misal `user_tkit_admin`.
4. Tambahkan user ke database dengan hak akses **ALL PRIVILEGES**.

### Langkah 3: Pengunggahan File
1. Kompres proyek Anda menjadi file `.zip` (tanpa menyertakan `node_modules` atau `vendor`).
2. Masuk ke **File Manager** cPanel dan unggah file `.zip`.
3. Ekstrak file zip ke direktori `/home/username/sistem-informasi-tkit/`.
4. Salin seluruh isi dari `/home/username/sistem-informasi-tkit/public/` ke `/home/username/public_html/`.
5. Buka file `/home/username/public_html/index.php` dan sesuaikan path autoload:
   ```php
   require __DIR__.'/../sistem-informasi-tkit/vendor/autoload.php';
   $app = require_once __DIR__.'/../sistem-informasi-tkit/bootstrap/app.php';
   ```

### Langkah 4: Pengaturan `.env`
1. Di cPanel File Manager, aktifkan opsi **Show Hidden Files (dotfiles)** pada Settings.
2. Edit file `.env` di `/home/username/sistem-informasi-tkit/.env`.
3. Atur:
   ```env
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://tkit-alkautsar.sch.id
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_DATABASE=user_tkit_db
   DB_USERNAME=user_tkit_admin
   DB_PASSWORD=PasswordKuatAnda
   GEMINI_API_KEY=KunciApiGeminiAnda
   ```

### Langkah 5: Setup Cron Job di cPanel
1. Buka menu **Cron Jobs** di cPanel.
2. Pilih common settings: **Once Per Minute (* * * * *)**.
3. Masukkan perintah:
   ```bash
   /usr/local/bin/php /home/username/sistem-informasi-tkit/artisan schedule:run >/dev/null 2>&1
   ```
4. Klik **Add New Cron Job**.
