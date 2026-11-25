# PANDUAN PENCADANGAN, PEMULIHAN & MIGRASI DATABASE (BACKUP & RESTORE GUIDE)
## SISTEM INFORMASI TKIT AL-KAUTSAR KABUPATEN BEKASI

**Prioritas:** Data Safety, Zero Data Loss, Disaster Recovery & Seamless Migration  
**Target DBMS:** MySQL 8.4 LTS / MariaDB (Primary Operational & Testing DBMS) | SQLite (Pre-Migration Archive Only)  
**Terakhir Diperbarui:** 25 November 2026  

---

## 1. Komponen yang Wajib Dicadangkan

1. **Basis Data Utama (MySQL/MariaDB & SQLite):**
   - Seluruh master data (users, gurus, siswas, walis, kelas, tahun_ajarans).
   - Catatan kehadiran harian (absensis).
   - Catatan observasi & penilaian capaian santri (perkembangan_siswas, penilaian_siswas).
   - Rapor semesteran (rapor_siswas).
   - Surat pengumuman & notifikasi (pengumumans, pengumuman_kelas, notifikasis).
   - Rekam jejak audit & laporan (audit_logs, laporan_aktivitas, backup_logs).
2. **Berkas Unggahan Publik (`storage/app/public`):**
   - Pas foto santri & foto guru.
   - Lampiran dokumen/surat izin wali murid.
   - Lampiran PDF pengumuman resmi sekolah.
3. **Konfigurasi Lingkungan (`.env`):**
   - `APP_KEY` (Sangat krusial untuk dekripsi sesi dan token).
   - Kredensial koneksi MySQL (`DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`).
   - `GEMINI_API_KEY` dan konfigurasi model AI.

---

## 2. Pencadangan SQLite (Pra-Migrasi)

Sebelum melakukan transisi atau pemindahan ke MySQL, backup SQLite konsisten telah dibuat dan disimpan di direktori privat:
- **Lokasi Backup Biner:** `storage/app/backups/sqlite/database_backup_[TIMESTAMP]_pre_migration.sqlite`
- **Lokasi Dump Teks SQL:** `storage/app/backups/sqlite/database_dump_[TIMESTAMP]_pre_migration.sql`

Verifikasi integritas backup SQLite:
```bash
php -r "
\$pdo = new PDO('sqlite:storage/app/backups/sqlite/database_backup_YYYYMMDD_HHMMSS_pre_migration.sqlite');
echo 'Integritas: ' . \$pdo->query('PRAGMA integrity_check')->fetchColumn() . PHP_EOL;
"
```

---

## 3. Eksekusi Migrasi SQLite ke MySQL (Zero Data Loss)

Aplikasi telah dilengkapi dengan artisan command otomatis:
```bash
# 1. Uji kesiapan koneksi dan skema (tanpa mengubah data)
php artisan db:migrate-sqlite-to-mysql --dry-run

# 2. Eksekusi pemindahan skema dan seluruh data historis
php artisan db:migrate-sqlite-to-mysql

# 3. Verifikasi integritas kecocokan data (100% record-level check)
php artisan db:migrate-sqlite-to-mysql --verify-only

# 4. Melakukan cutover .env ke MySQL otomatis setelah verifikasi lulus
php artisan db:migrate-sqlite-to-mysql --cutover
```

Command ini secara otomatis:
- Menjaga integritas foreign key dan urutan tabel (*topological order*).
- Mempertahankan ID asli seluruh tabel (`users`, `gurus`, `siswas`, `kelas`, `absensis`).
- Mempertahankan password hash asli tanpa melakukan *rehash*.
- Memperbarui counter *auto-increment* pada MySQL (`MAX(id) + 1`).
- Membandingkan jumlah baris dan integritas data per tabel.

---

## 4. Pencadangan Rutin MySQL (mysqldump)

### A. Pencadangan Manual Server & Lokal (Windows / Linux)
Gunakan opsi `--single-transaction` untuk konsistensi InnoDB tanpa mengunci tabel:
```bash
# Linux / Production Server (dengan kompresi gzip)
mysqldump -u [username] -p[password] --single-transaction --quick --routines --triggers --no-tablespaces sistem_informasi_tkit | gzip > /var/backups/tkit-alkautsar/db_backup_$(date +\%Y\%m\%d_\%H\%M\%S).sql.gz

# Windows Development / Staging (gunakan --result-file agar bebas stderr/UTF-16 encoding PowerShell)
"D:\mysql8\PFiles64\MySQL\MySQL Server 8.4\bin\mysqldump.exe" -h 127.0.0.1 -P 3306 -u [username] -p[password] --single-transaction --quick --routines --triggers --no-tablespaces --result-file="storage/app/backups/mysql/sistem_informasi_tkit_mysql_YYYYMMDD_HHMMSS.sql" sistem_informasi_tkit
```

### A.1. Uji Pemulihan Terisolasi (Restore Verification Drill)
Jangan pernah memulihkan langsung ke database operasional sebelum memverifikasi arsip pada database uji terisolasi:
```bash
mysql -h 127.0.0.1 -P 3306 -u [username] -p[password] -e "CREATE DATABASE sistem_informasi_tkit_restore_verify CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -h 127.0.0.1 -P 3306 -u [username] -p[password] sistem_informasi_tkit_restore_verify < storage/app/backups/mysql/sistem_informasi_tkit_mysql_YYYYMMDD_HHMMSS.sql
mysql -h 127.0.0.1 -P 3306 -u [username] -p[password] -e "DROP DATABASE sistem_informasi_tkit_restore_verify;"
```

### B. Pencadangan Berkas Unggahan
```bash
tar -czvf /var/backups/tkit-alkautsar/storage_backup_$(date +\%Y\%m\%d).tar.gz storage/app/public/
```

### C. Skrip Otomatisasi Harian Linux (`/var/scripts/backup_tkit.sh`)
```bash
#!/bin/bash
BACKUP_DIR="/var/backups/tkit-alkautsar"
DATE=$(date +%Y%m%d_%H%M%S)
DB_NAME="sistem_informasi_tkit"
DB_USER="tkit_user"
DB_PASS="PasswordRahasiaAnda"

mkdir -p $BACKUP_DIR

# 1. Backup Basis Data MySQL
mysqldump -u $DB_USER -p$DB_PASS --single-transaction --quick --routines --triggers $DB_NAME | gzip > $BACKUP_DIR/db_$DATE.sql.gz

# 2. Backup File Media/Uploads
tar -czf $BACKUP_DIR/files_$DATE.tar.gz /var/www/sistem-informasi-tkit/storage/app/public

# 3. Retention Policy: Hapus backup yang lebih lama dari 30 hari
find $BACKUP_DIR -type f -name "*.gz" -mtime +30 -exec rm {} \;

# Catat log
echo "Backup berhasil diselesaikan pada: $(date)" >> $BACKUP_DIR/backup.log
```

---

## 5. Prosedur Pemulihan Bencana (Disaster Recovery)

Jika terjadi gangguan fatal, migrasi server, atau kehilangan data:

### Langkah 1: Siapkan Server Baru & Deploy Source Code
```bash
git clone <repository_url> /var/www/sistem-informasi-tkit
cd /var/www/sistem-informasi-tkit
composer install --no-dev --optimize-autoloader
npm install && npm run build
```

### Langkah 2: Pulihkan File `.env`
Salin kembali berkas `.env` cadangan. Pastikan `APP_KEY` identik dengan sistem sebelumnya.

### Langkah 3: Pulihkan Basis Data MySQL
```bash
# Ekstrak arsip SQL
gunzip /var/backups/tkit-alkautsar/db_YYYYMMDD_HHMMSS.sql.gz

# Impor ke database MySQL
mysql -u [username] -p[password] [nama_database] < /var/backups/tkit-alkautsar/db_YYYYMMDD_HHMMSS.sql
```

### Langkah 4: Pulihkan Berkas Media / Unggahan
```bash
tar -xzvf /var/backups/tkit-alkautsar/files_YYYYMMDD.tar.gz -C /
php artisan storage:link
```

### Langkah 5: Bersihkan dan Cache Ulang Sistem
```bash
php artisan config:clear
php artisan cache:clear
php artisan route:clear
php artisan view:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

### Langkah 6: Jalankan Pengujian Validasi
```bash
php artisan test --filter=DatabaseMigrationZeroDataLossTest
```

---

## 6. Prosedur Rollback Cepat ke SQLite

Jika setelah cutover ke MySQL terjadi kendala koneksi tak terduga pada server MySQL:
1. Kembalikan variabel koneksi pada `.env`:
   ```dotenv
   DB_CONNECTION=sqlite
   # DB_HOST=127.0.0.1
   # DB_PORT=3306
   # DB_DATABASE=sistem_informasi_tkit
   # DB_USERNAME=root
   # DB_PASSWORD=
   ```
2. Jalankan pembersihan cache:
   ```bash
   php artisan config:clear
   php artisan cache:clear
   ```
3. Sistem secara instan kembali menggunakan database SQLite lokal tanpa kehilangan data historis.
