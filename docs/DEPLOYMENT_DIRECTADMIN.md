# PANDUAN DEPLOYMENT KE DIRECTADMIN
## SISTEM INFORMASI TKIT AL-KAUTSAR KABUPATEN BEKASI

**Platform Target:** DirectAdmin Web Control Panel  
**Web Server:** Apache / LiteSpeed + PHP 8.4+  
**Status Evaluasi:** FULLY TESTED & READY

---

## 1. Karakteristik DirectAdmin untuk Laravel

DirectAdmin adalah control panel web hosting populer yang banyak digunakan oleh penyedia hosting Indonesia. Secara default, domain di DirectAdmin memiliki document root di:
`/home/username/domains/domainanda.com/public_html`

Untuk menjalankan Laravel secara aman dan benar di DirectAdmin, terdapat dua metode:
- **Metode A (Rekomendasi Utama - Mengubah Document Root Domain):** Mengarahkan Document Root domain langsung ke subfolder `public_html/public`.
- **Metode B (Menggunakan Root `.htaccess`):** Meletakkan seluruh proyek di `public_html/` dan mengalihkan traffic secara transparan menggunakan file `.htaccess` yang telah disediakan di root proyek.

---

## 2. Langkah-Langkah Deployment di DirectAdmin

### Langkah 1: Pengaturan Versi PHP
1. Masuk ke panel DirectAdmin akun Anda.
2. Buka menu **Domain Setup** > pilih domain Anda.
3. Klik **PHP Version Selector** dan pilih **PHP 8.4** (minimum `8.4.1` untuk Laravel 13 & Symfony 8).
4. Pastikan ekstensi berikut aktif: `pdo_mysql`, `mbstring`, `fileinfo`, `gd`, `zip`, `bcmath`, `tokenizer`, `xml`.

### Langkah 2: Buat Database MySQL & Pengguna
1. Buka menu **MySQL Management**.
2. Klik **Create New Database**.
3. Buat nama database, username, dan password yang kuat. Catat kredensial ini.

### Langkah 3: Unggah Berkas Proyek
1. Buka **File Manager** atau hubungkan via **FTP/SFTP / SSH**.
2. Unggah seluruh berkas proyek ke direktori:
   `/home/username/domains/domainanda.com/public_html/`
   *(Atau satu tingkat di atas `public_html` jika memilih arsitektur terpisah).*
3. Pastikan file `.env` diisi dengan kredensial database yang telah dibuat.
4. Pastikan file `.htaccess` di root proyek terpasang untuk melindungi file sensitif.

### Langkah 4: Pengaturan Izin Folder (Permissions)
Pastikan folder `storage` dan `bootstrap/cache` dapat ditulis oleh web server:
- `chmod -R 775 storage`
- `chmod -R 775 bootstrap/cache`

### Langkah 5: Setup Symlink Storage
Jika memiliki akses SSH (Terminal):
```bash
php artisan storage:link
```
Jika tidak memiliki SSH, buat file `public/storage_link.php` sementara:
```php
<?php
symlink(__DIR__.'/../storage/app/public', __DIR__.'/storage');
echo "Symlink created successfully";
```
Buka file tersebut sekali di browser, lalu segera hapus file `storage_link.php`.

### Langkah 6: Setup Cron Job di DirectAdmin
1. Buka menu **Cron Jobs** di DirectAdmin.
2. Tambahkan task baru:
   - Minute: `*`
   - Hour: `*`
   - Day: `*`
   - Month: `*`
   - Day of Week: `*`
   - Command: `php /home/username/domains/domainanda.com/public_html/artisan schedule:run >/dev/null 2>&1`
