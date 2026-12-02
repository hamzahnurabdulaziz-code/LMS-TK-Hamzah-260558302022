# Panduan Pemisahan Database & Setup Produksi Bersih — TKIT Al-Kautsar

Dokumen ini menjelaskan arsitektur pemisahan lingkungan database MySQL (`Demo`, `Testing`, `Production`, dan `Operasional`) serta langkah instalasi awal produksi yang bersih tanpa data dummy.

## 1. Pemisahan 4 Database MySQL (`config/database.php`)
Website mewajibkan **MySQL 8.0 / 8.4 LTS** (`strict => true`, charset `utf8mb4`, collation `utf8mb4_unicode_ci`):

| Koneksi Laravel | Nama Database Default | Tujuan Penggunaan | Isi Data Awal |
|---|---|---|---|
| `mysql` (default lokal) | `sistem_informasi_tkit` | Database operasional sekolah yang sudah bermigrasi dari SQLite | Data asli sekolah (`30` tabel) |
| `mysql_production` | `sistem_informasi_tkit_production` | Instalasi produksi bersih untuk serah terima sekolah baru | `1` Admin + `RoleSeeder` + `ReferenceDataSeeder` (`0` dummy Guru/Siswa) |
| `mysql_demo` | `sistem_informasi_tkit_demo` | Presentasi, pelatihan guru, dan simulasi tanpa mengganggu data asli | Data sintetis via `DemoSeeder` |
| `mysql_testing` | `sistem_informasi_tkit_testing` | Eksekusi otomatis `php artisan test` (`phpunit.xml` & `.env.testing`) | Dihapus-bangun otomatis per test |

> **Catatan Keamanan:** Tidak ada tombol publik pada UI untuk berpindah database atau mode demo. Rute `/demo-login/{role}` otomatis mengembalikan `HTTP 404` apabila `APP_ENV` bukan `local`/`testing` atau apabila database aktif adalah `sistem_informasi_tkit_production`.

## 2. Struktur Seeder Resmi (`database/seeders/`)
- **`RoleSeeder.php`:** Mencatat konfigurasi daftar peran resmi (`admin`, `guru`, `wali_murid`) pada `school_settings`.
- **`AdminSeeder.php`:**
  - Jika sudah ada akun `admin`, **password tidak pernah di-reset**.
  - Jika belum ada `admin`, membaca `ADMIN_INITIAL_EMAIL` dan `ADMIN_INITIAL_PASSWORD` dari `.env`. Jika `ADMIN_INITIAL_PASSWORD` kosong, sistem otomatis membuat kata sandi acak sepanjang 20 karakter (`Str::password(20)`) dan menampilkannya satu kali di konsol instalasi. Tidak ada password produksi default yang di-hardcode di source code.
- **`ReferenceDataSeeder.php`:** Menambahkan 8 kategori kegiatan PAUD TKIT Al-Kautsar, tahun ajaran aktif awal (hanya bila tabel `tahun_ajarans` kosong), serta konfigurasi dasar `school_settings` secara idempoten.
- **`ProductionSeeder.php`:** Memanggil `RoleSeeder`, `AdminSeeder`, dan `ReferenceDataSeeder` saja (`0` guru dummy, `0` siswa dummy, `0` absensi/rapor dummy).
- **`DemoSeeder.php`:** Memiliki pengaman keras (*Runtime Guard*) yang langsung melempar `RuntimeException` apabila dijalankan di `APP_ENV=production` atau pada koneksi `mysql_production` / database `sistem_informasi_tkit_production` / `sistem_informasi_tkit`.

## 3. Langkah Instalasi Produksi Baru (Clean Production Install)
1. Salin `.env.production.example` menjadi `.env` pada server produksi.
2. Pastikan parameter berikut terisi dengan benar:
   ```dotenv
   APP_ENV=production
   APP_DEBUG=false
   APP_KEY=<GUNAKAN_APP_KEY_YANG_AMAN>
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=sistem_informasi_tkit_production
   DB_USERNAME=tkit_app_user
   DB_PASSWORD=<PASSWORD_MYSQL_KUAT>
   ADMIN_INITIAL_NAME="Administrator TKIT Al-Kautsar"
   ADMIN_INITIAL_EMAIL=admin@tkit-alkautsar.sch.id
   ADMIN_INITIAL_PASSWORD=<SANDI_ADMIN_KUAT_MIN_12_KARAKTER>
   ```
3. Jalankan migrasi dan seeder produksi:
   ```bash
   php artisan migrate --force
   php artisan db:seed --class=ProductionSeeder --force
   ```
4. Build asset frontend dan cache konfigurasi:
   ```bash
   npm run build
   php artisan storage:link
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```
5. Hapus nilai `ADMIN_INITIAL_PASSWORD` dari `.env` setelah admin pertama berhasil masuk dan mengganti sandi di menu `/change-password`.

## 4. Menggunakan Wizard Setup Awal Sekolah (`/setup-sekolah`)
Setelah login pertama kali sebagai Administrator pada database produksi bersih, buka menu **Setup Awal Sekolah** (`/setup-sekolah`). Wizard berbasis Livewire 4 ini membimbing 9 langkah berbasis kondisi database MySQL nyata:
1. Identitas Sekolah & Yayasan (`school_settings`).
2. Tahun Ajaran Aktif (`tahun_ajarans`).
3. Tambah / Import Data Guru (`/gurus/create` atau `/gurus/import`).
4. Tambah Kelas / Rombel (`kelas`).
5. Tentukan Wali Kelas (`riwayat_mengajar_gurus`).
6. Tambah Siswa & Wali Murid (opsional, dapat dilanjutkan kapan saja).
7. Atur Kegiatan & Pelajaran.
8. Verifikasi koneksi MySQL, Mailer, dan Gemini AI.
9. Tandai Pengaturan Awal Selesai (`initial_setup_completed = 1`).
