# PANDUAN BACKUP, RESTORE & DISASTER RECOVERY MYSQL — TKIT AL-KAUTSAR

## 1. Perintah Backup Aman (`app:backup-db`)
```powershell
php artisan app:backup-db
```
- Menggunakan `Illuminate\Support\Facades\Process` dengan `MYSQL_PWD` melalui environment variable (password tidak pernah muncul di daftar proses OS atau log).
- Menghasilkan file `.sql` di `storage/app/backups/database/`, menghitung checksum **SHA-256**, dan mencatat ke tabel `backup_logs`.

## 2. Uji Pemulihan Terisolasi (`app:restore-db`)
```powershell
php artisan app:restore-db <nama_file.sql> --verify-mysql
```
- Memverifikasi checksum SHA-256 secara ketat (`hash_equals`) terhadap `backup_logs` — file yang rusak/berubah langsung ditolak (`exit code 1`).
- Membuat schema sementara MySQL terisolasi, memulihkan seluruh tabel & data menggunakan `mysql` CLI dengan `MYSQL_PWD`, memverifikasi jumlah tabel & baris data (`users`, `gurus`), lalu menghapus schema sementara secara otomatis.

## 3. Pemulihan Penuh ke Database Target (Disaster Recovery)
```powershell
php artisan app:restore-db <nama_file.sql> --target-database=<nama_schema_target> --force
```
> **Peringatan:** Uji terlebih dahulu pada schema staging/sementara sebelum menimpa database operasional.

## 4. Bukti Pengujian Nyata (2 Desember 2026)
- **File Backup:** `backup_tkit_mysql_2026_12_02_085655.sql` (`215.46 KB`, SHA-256 `579d6856737f9e0fef5d288d4432b5bbda48aa7783f80ccf337e09ec71774ef4`)
- **Hasil Uji Restore Nyata (`--verify-mysql`):** `UJI PEMULIHAN MYSQL BERHASIL: 34 tabel dipulihkan (users=16, gurus=10) lalu schema sementara dibersihkan.` (`exit code 0`)
- **Hasil Uji File Korup:** Ditolak oleh `Audit34FindingsRemediationTest::test_p0_01_restore_rejects_corrupted_checksum` dengan pesan `VERIFIKASI CHECKSUM GAGAL`.
