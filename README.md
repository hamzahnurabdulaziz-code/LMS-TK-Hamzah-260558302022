# Sistem Informasi Akademik & LMS TKIT Al-Kautsar

Aplikasi Sistem Informasi Manajemen Akademik & Learning Management System (LMS) terpadu untuk **Taman Kanak-Kanak Islam Terpadu (TKIT) Al-Kautsar, Kabupaten Bekasi**.

## Teknologi Utama

- **Backend**: Laravel 13 (`^13.0`) & Livewire 4 (`^4.0`) — Custom Authentication tanpa Laravel Breeze
- **Runtime PHP**: PHP **8.4+** (sesuai target CI PHP `8.4` & HostData DirectAdmin PHP `8.4`)
- **Database**: MySQL 8.0 / 8.4 LTS & MariaDB (strict transactional mode, foreign key `RESTRICT` untuk riwayat akademik, serta dukungan SSL CA melalui `MYSQL_ATTR_SSL_CA`)
- **Spreadsheet Engine**: **Native PHP OOXML (`ZipArchive` + `XMLWriter` + `DOMDocument`)** dengan proteksi CSV/formula injection, ZIP bomb guard, dan penolakan file macro `.xlsm` (tanpa dependensi eksternal `phpoffice/phpspreadsheet`)
- **Frontend**: Tailwind CSS 3 + Alpine.js + Vite 7 (`npm run build`)
- **Integrasi AI**: Google Gemini API (`gemini-3.5-flash-lite` dengan fallback model dan Fallback Pedagogical Engine lokal untuk catatan perkembangan, pengumuman, dan Surat Izin AI)
- **Kualitas Kode & Pengujian**: PHPUnit (Unit + Feature + Security Regression Matrix di MySQL terisolasi) & PHP CodeSniffer (PSR-12)

## Arsitektur Hybrid (`Livewire + Actions + Service Layer`)

- **Presentation Layer (`app/Livewire/*`)**: Full-page reactive Livewire 4 components untuk halaman interaktif Admin, Guru, dan Portal Wali Murid.
- **HTTP Handlers (`app/Livewire/Actions/*`)**: Handler rute HTTP klasik (`POST/PUT/DELETE` form, download template/export XLSX, cetak rapor, dan JSON endpoint `/internal/health`, AI, koreksi presensi) — sengaja dipertahankan pada namespace ini untuk menjaga stabilitas kontrak route serta pengujian regresi, sambil mendelegasikan seluruh logika bisnis inti ke `app/Services/*`.
- **Service Layer (`app/Services/*`)**: *Single Source of Truth* untuk `AttendanceService`, `SuratIzinService`, `ReportService`, `AssessmentService`, `PerkembanganService`, `PengumumanService`, `SiswaService`, `GuruManagementService`, `GuruExcelService`, `SiswaExcelService`, `ParentVerificationService`, `GeminiAiService`, dan `System\MysqlBinaryResolver`.
- **Authorization & Validation**: 7 Eloquent Policies dengan `isAccountActive()` dan cast `(int)`, `Kelas::authorizedIdsFor()` untuk isolasi kelas Guru, serta validator terpusat di `app/Support/AcademicValidationRules.php`.

## Fitur Utama

1. **Portal Administrator & Tata Usaha**
   - Wizard Setup Awal Sekolah (`SchoolSetting`), Pengaturan Sekolah & Diagnostik Status Email/SMTP (`Settings\Index` — read-only aman tanpa membuka kata sandi + uji handshake SMTP nyata), Tahun Ajaran, Kelas Dinamis, Kenaikan Kelas & Kelulusan Massal (`Kelas\Promosi`), Master Kategori Kegiatan (`KategoriKegiatan\Index`), serta Pemantauan Audit Log & Riwayat Backup (`System\AuditMonitor`).
   - Manajemen Guru & Import/Export Excel Native + undangan aktivasi token SHA-256 sekali pakai, serta Manajemen Santri + Import Excel Santri + Manajemen Wali Murid (`WaliManagement\Index`) & siklus kode undangan `SiswaInvite` (terbitkan, salin tautan, masa berlaku 72 jam, cabut).
   - Health check internal terproteksi (`/internal/health`) serta Backup & Restore database MySQL/MariaDB berbantuan verifikasi checksum SHA-256 dengan fallback PHP dump bila `proc_open` dinonaktifkan di shared hosting.
2. **Portal Guru & Wali Kelas**
   - Jadwal Kegiatan Sekolah & Kelas (`Jadwal\Index`), Presensi Harian & persetujuan Surat Izin Wali (`pending/approved/rejected`), Pelajaran & Kegiatan, Input & Rekap Penilaian (`BB`, `MB`, `BSH`, `BSB`), Observasi Perkembangan dengan AI Asisten, Rapor Digital (Generate Draft Massal, Publikasi Massal, Cetak Resmi, `data_snapshot` imutabel & revisi/koreksi terversi), Pengumuman kelas/sekolah, dan Laporan Administrasi.
3. **Portal Wali Murid (Orang Tua)**
   - Registrasi mandiri tanpa kode undangan wajib maupun via kode undangan opsional, verifikasi email otomatis, penautan multi-anak terverifikasi, pantauan absensi, pengajuan Surat Izin AI, jadwal kegiatan, catatan perkembangan, pengumuman, kotak masuk notifikasi terisolasi per pengguna, dan Rapor Digital.

## Panduan Menjalankan Secara Lokal

1. Salin berkas environment dan sesuaikan kredensial MySQL serta `GEMINI_API_KEY`:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
2. Pasang dependensi PHP dan Node.js:
   ```bash
   composer install
   npm ci
   npm run build
   ```
3. Jalankan migrasi basis data MySQL, tautkan storage publik, dan jalankan aplikasi:
   ```bash
   php artisan migrate
   php artisan storage:link
   php artisan serve
   ```

## Pengujian & Pemeriksaan Kualitas

Pastikan database testing MySQL terpisah (default `sistem_informasi_tkit_testing` pada `phpunit.xml` — dilindungi oleh guard `Tests\TestCase` agar tidak pernah menyentuh database operasional) sudah tersedia sebelum menjalankan suite uji:

```bash
php -d memory_limit=512M artisan test
./vendor/bin/phpcs -s
composer validate --strict
npm run build
```

## Peta Konfigurasi & Panduan Deployment (`docs/`)

- **HostData DirectAdmin (Target Produksi Utama)**: Lihat [`docs/HOSTDATA_DEPLOYMENT_GUIDE.md`](docs/HOSTDATA_DEPLOYMENT_GUIDE.md) dan [`docs/ROLLBACK_GUIDE.md`](docs/ROLLBACK_GUIDE.md).
- **Platform Multi-Hosting Lain**: `Dockerfile`, `docker-entrypoint.sh`, `nginx.conf`, `.htaccess`, `railway.json`, `render.yaml`, `netlify.toml`, `vercel.json` dipertahankan untuk fleksibilitas deploy — catat bahwa target serverless (mis. Vercel) memerlukan MySQL cloud eksternal & object storage eksternal untuk persistensi unggahan/sesi.
- **Dokumentasi Audit Mentor & Verifikasi**: Lihat [`docs/MENTOR_AUDIT_TRACKER.md`](docs/MENTOR_AUDIT_TRACKER.md) dan [`docs/MENTOR_AUDIT_FINAL_REPORT.md`](docs/MENTOR_AUDIT_FINAL_REPORT.md).
