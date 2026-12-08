# LAPORAN PRE-PUSH VERIFICATION & KESELARASAN CI GITHUB ACTIONS
**Project:** SIAKAD & LMS TKIT Al-Kautsar | **Acuan Workflow:** `.github/workflows/ci.yml`  
**Target Branch Push:** `fix/mentor-audit-remediation` *(PR ke `main`; tidak push paksa dan tidak merge langsung ke `main`)*

---

## 1. Perbandingan Step-by-Step Terhadap `.github/workflows/ci.yml`

| Langkah Workflow CI (`.github/workflows/ci.yml`) | Perintah Lokal Dijalankan | Hasil Aktual |
|---|---|---|
| Setup PHP `8.4` (`composer.json` `^8.4`) + extensions | PHP CLI lokal (`8.5.11` memenuhi `^8.4`) + ekstensi `mbstring, xml, dom, intl, pdo_mysql, bcmath, gd, zip` aktif | **COMPATIBLE** |
| **Validate Composer** | `composer validate --strict` | **PASS** (`./composer.json is valid`) |
| **Run PHP CodeSniffer (PSR-12)** | `.\vendor\bin\phpcs.bat --standard="d:\ProjectTKIT\sistem-informasi-tkit\phpcs.xml" -s` *(plus perbaikan path absolut `.vscode/settings.json`)* | **PASS** (`0` errors, `4.61s`) |
| **Dependency Security Audits & Non-Breeze** | `composer audit`, `npm audit --audit-level=moderate`, cek absen Laravel Breeze | **PASS** (`0` advisories, `0` vulnerabilities, `0` Breeze) |
| **Build Assets** | `npm run build` (`vite v7.3.7`) | **PASS** (`public/build/manifest.json` + CSS/JS terkompilasi) |
| **Production Cache Simulation** | `php artisan config:cache`, `route:cache` (`157` routes), `view:cache`, `optimize:clear` | **PASS** (0 route closure, 0 blade error) |
| **Execute Tests (PHPUnit MySQL)** | `php -d memory_limit=512M artisan test` pada MySQL `8.4.9` (`sistem_informasi_tkit_testing`) | **PASS** (`422 passed, 2.086 assertions, 0 failed, 0 skipped`, `109.46s`) |
| **Clean Diff & Secret Hygiene** | `git diff --check` + Repo Doctor scan + pemindaian pola secret/`.env`/dump | **PASS** (`0` whitespace error, `0` secret dalam commit, `0` temuan statis Repo Doctor) |

---

## 2. Daftar Pengecualian Commit (Zero Secret & Zero Artifact Pollution)

Pastikan berkas-berkas berikut **TIDAK pernah ikut di-stage/commit ke Git**:
- `.env` dan semua backup `.env.*` (kecuali template sanitasi `.env.example` & `.env.production.example`)
- `*.zip`, `*.bundle`, `*.sql` dump, database `*.sqlite` sementara
- `public/build/` (di-gitignore; dibangun ulang di CI & disisipkan ke paket HostData ZIP)
- Folder sementara di luar workspace (`scratch/`)

---

## 3. Evaluasi Skipped Tests & Peringatan Runner Node.js 20 di CI

- **Alasan `5 tests skipped` pada GitHub Actions:** `tests/Feature/DatabaseMigrationZeroDataLossTest.php` menjalankan 5 test (`test_01`, `test_02`, `test_03`, `test_05`, `test_06`) terhadap snapshot historis lokal `database/database.sqlite` & `storage/app/backups/sqlite/*.sqlite`. Karena berkas database lokal tersebut sengaja di-gitignore (`0` dump DB masuk repo), metode `skipIfCleanCiCheckout()` melewati ke-5 test tersebut saat `CI=true` dan arsip SQLite tidak tersedia. Test `test_04` tetap berjalan di CI, sementara ke-5 test tersebut tetap berjalan penuh secara lokal ketika snapshot SQLite tersedia.
- **Evaluasi Peringatan `Node.js 20 is deprecated`:** Anotasi peringatan pada CI berasal dari runtime GitHub Actions untuk `actions/checkout@v4` dan `actions/setup-node@v4` yang oleh GitHub otomatis diarahkan ke runtime Node 24 (`FORCE_JAVASCRIPT_ACTIONS_TO_NODE24`). Peringatan ini tidak memengaruhi build Vite atau dependensi npm (`0` vulnerabilities) dan dievaluasi terpisah untuk pembaruan workflow action di iterasi maintenance berikutnya tanpa mengubah dependensi proyek secara sembarangan.
