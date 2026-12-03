# Sistem Informasi Akademik & LMS TKIT Al-Kautsar

Aplikasi Sistem Informasi Manajemen Akademik & Learning Management System (LMS) terpadu untuk **Taman Kanak-Kanak Islam Terpadu (TKIT) Al-Kautsar, Kabupaten Bekasi**.

## Teknologi Utama

- **Backend**: Laravel 13 (`^13.0`) & Livewire 4 (`^4.0`)
- **Runtime PHP**: PHP **8.4+** (teruji pada PHP 8.4 & 8.5)
- **Database**: MySQL 8.4 LTS (strict transactional mode, foreign key `RESTRICT` untuk riwayat akademik, serta dukungan SSL CA cloud melalui `MYSQL_ATTR_SSL_CA`)
- **Frontend**: Tailwind CSS 3 + Alpine.js + Vite 7 (`npm run build`)
- **Integrasi AI**: Google Gemini API (`gemini-3.5-flash-lite` dengan fallback offline aman untuk draf catatan perkembangan dan surat izin wali santri)
- **Kualitas Kode & Pengujian**: PHPUnit (MySQL testing terisolasi) & PHP CodeSniffer (PSR-12)

## Fitur Utama

1. **Portal Administrator & Tata Usaha**
   - Wizard Setup Awal Sekolah (`SchoolSetting`), Tahun Ajaran, Rombongan Belajar (Kelas), Manajemen Guru + Import/Export Excel (`PhpSpreadsheet`) + undangan aktivasi token SHA-256 sekali pakai, serta Manajemen Santri + kode undangan wali (`SiswaInvite`).
   - Pengawasan presensi harian, penilaian indikator, rapor semester, cetak laporan resmi (kop surat dinamis dari `SchoolSetting`), health check (`/internal/health`), Audit Log, serta Backup & Restore MySQL berbantuan verifikasi checksum SHA-256.
2. **Portal Guru & Wali Kelas**
   - Presensi harian santri per rombel, input & rekap penilaian capaian (`BB`, `MB`, `BSH`, `BSB`), observasi perkembangan per aspek dengan asisten AI, penyusunan/publikasi/cetak Rapor Digital (snapshot imutabel + histori revisi), serta pengumuman kelas/sekolah.
3. **Portal Wali Murid (Orang Tua)**
   - Registrasi aman berbasis kode undangan sekali pakai, pantauan presensi, jadwal kegiatan, catatan perkembangan anak, pemberitahuan real-time, akses rapor resmi, serta pengajuan **Surat Izin Santri AI**.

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

Pastikan database testing MySQL terpisah (default `sistem_informasi_tkit_testing` pada `phpunit.xml` / `.env.testing`) sudah tersedia sebelum menjalankan suite uji:

```bash
php artisan test
./vendor/bin/phpcs -s
composer validate
composer check-platform-reqs --lock
```

## Panduan Deployment

Dokumentasi teknis operasional dan deployment tersedia pada direktori [`docs/`](docs/):
- VPS Linux / Nginx / Docker (`Dockerfile`, `docker-entrypoint.sh`, `docker/supervisord.conf` dengan scheduler aktif)
- Railway (`railway.json`), Render (`render.yaml`), dan Vercel Serverless (`vercel.json`, `api/index.php` — wajib MySQL cloud eksternal & object storage eksternal untuk unggahan permanen)
