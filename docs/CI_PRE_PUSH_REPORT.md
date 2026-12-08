# LAPORAN PRE-PUSH VERIFICATION & KESELARASAN CI GITHUB ACTIONS
**Project:** SIAKAD & LMS TKIT Al-Kautsar | **Acuan Workflow:** `.github/workflows/ci.yml`  
**Target Branch Push:** `fix/mentor-audit-remediation` *(PR ke `main`; tidak push paksa dan tidak merge langsung ke `main`)*

---

## 1. Perbandingan Step-by-Step Terhadap `.github/workflows/ci.yml`

| Langkah Workflow CI (`.github/workflows/ci.yml`) | Perintah Lokal Dijalankan | Hasil Aktual |
|---|---|---|
| Setup PHP `8.4` (`composer.json` `^8.4`) + extensions | PHP CLI lokal (`8.5.11` memenuhi `^8.4`) + ekstensi `mbstring, xml, dom, intl, pdo_mysql, bcmath, gd, zip` aktif | **COMPATIBLE** |
| **Validate Composer** | `composer validate --strict` | **PASS** (`./composer.json is valid`) |
| **Run PHP CodeSniffer (PSR-12)** | `.\vendor\bin\phpcs.bat --standard="d:\ProjectTKIT\sistem-informasi-tkit\phpcs.xml" -s` *(plus perbaikan path absolut `.vscode/settings.json`)* | **PASS** (`0` errors, `3.83s`) |
| **Dependency Security Audits & Non-Breeze** | `composer audit`, `npm audit --audit-level=moderate`, cek absen Laravel Breeze | **PASS** (`0` advisories, `0` vulnerabilities, `0` Breeze) |
| **Build Assets** | `npm run build` (`vite v7.3.7`) | **PASS** (`public/build/manifest.json` + CSS/JS terkompilasi) |
| **Production Cache Simulation** | `php artisan config:cache`, `route:cache` (`157` routes), `view:cache`, `optimize:clear` | **PASS** (0 route closure, 0 blade error) |
| **Execute Tests (PHPUnit MySQL)** | `php -d memory_limit=512M artisan test` pada MySQL `8.4.9` (`sistem_informasi_tkit_testing`) | **PASS** (`419 passed, 2.049 assertions, 0 failed, 0 skipped`, `202.35s`) |
| **Clean Diff & Secret Hygiene** | `git diff --check` + Repo Doctor scan + pemindaian pola secret/`.env`/dump | **PASS** (`0` whitespace error, `0` secret dalam commit, `0` temuan statis Repo Doctor) |

---

## 2. Daftar Pengecualian Commit (Zero Secret & Zero Artifact Pollution)

Pastikan berkas-berkas berikut **TIDAK pernah ikut di-stage/commit ke Git**:
- `.env` dan semua backup `.env.*` (kecuali template sanitasi `.env.example` & `.env.production.example`)
- `*.zip`, `*.bundle`, `*.sql` dump, database `*.sqlite` sementara
- `public/build/` (di-gitignore; dibangun ulang di CI & disisipkan ke paket HostData ZIP)
- Folder sementara di luar workspace (`scratch/`)
