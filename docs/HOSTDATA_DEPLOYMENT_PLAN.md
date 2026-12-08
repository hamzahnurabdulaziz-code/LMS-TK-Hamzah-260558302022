# RENCANA RILIS PRODUKSI HOSTDATA (DEPLOYMENT PLAN)
**Paket:** `hostdata-update-mentor-final.zip` (`382.367 bytes`, SHA-256: `16369ef5aaf33f2bb9eb9cf495b248d5003a4d343f9be87eae963f4d20472717`)

**Target Domain:** `https://lms-tkit.nexora-code.my.id` | **Baseline Server:** `64fbc24` | **Isi:** `152` file (`144` runtime + `4` build assets + `HOSTDATA_DEPLOYMENT_MANIFEST.json` + `HOSTDATA_OBSOLETE_FILES_TO_DELETE.txt` + `HOSTDATA_DEPLOYMENT_GUIDE.md` + `ROLLBACK_GUIDE.md`)

| Fase | Aktivitas | Jendela Waktu Estimasi | Validasi Sukses |
|---|---|---|---|
| **1. Pra-Deploy** | Ambil snapshot SQL MariaDB + verifikasi `.env` (`DEMO_MODE=false`, `APP_ENV=production`, `MONITORING_SECRET_TOKEN`) | 5 menit | Dump SQL tersimpan di DirectAdmin |
| **2. Maintenance & Ekstrak** | `php artisan down`, verifikasi SHA-256 ZIP, ekstrak paket `hostdata-update-mentor-final.zip`, hapus 24 file usang sesuai `HOSTDATA_OBSOLETE_FILES_TO_DELETE.txt` | 5 menit | `public/build/manifest.json` & file migrasi baru terpasang tanpa menyentuh `.env`/`storage/` |
| **3. Migrasi & Cache** | `php artisan migrate --force`, `optimize:clear`, `config:cache`, `route:cache`, `view:cache`, `php artisan up` | 3 menit | `migrate` exit 0, `157` rute ter-cache tanpa error |
| **4. Smoke Test Pasca-Rilis** | Cek `/up`, pastikan `/demo-login/*` -> `404`, cek login Admin/Guru/Wali, `/jadwal`, `/wali-management`, `/pengaturan-sekolah` (Uji SMTP nyata) & `/internal/health` | 7 menit | Status `HEALTHY`/`PASS`, zero HTTP 500 di log Laravel |

Detail teknis perintah lihat [`docs/HOSTDATA_DEPLOYMENT_GUIDE.md`](HOSTDATA_DEPLOYMENT_GUIDE.md). Apabila terjadi kegagalan, ikuti [`docs/ROLLBACK_GUIDE.md`](ROLLBACK_GUIDE.md).
