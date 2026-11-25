# PANDUAN PEMANTAUAN (MONITORING) & PERINGATAN (ALERTING) SISTEM
## SISTEM INFORMASI TKIT AL-KAUTSAR KABUPATEN BEKASI

**Status:** PRODUCTION READY  
**Tanggal:** 13 November 2026

---

## 1. Strategi Pemantauan Produksi

Sistem Informasi TKIT Al-Kautsar dirancang untuk dapat dipantau oleh berbagai layanan monitoring eksternal (seperti **BetterUptime**, **UptimeRobot**, **StatusCake**, **Grafana**, atau cloud load balancer) secara efisien tanpa membebani server:

### A. Uptime / Liveness Monitoring (Frekuensi: Setiap 1 - 3 Menit)
- **Target URL:** `https://domain-sekolah.sch.id/up`
- **Metode:** `GET`
- **Ekspektasi Respon:** HTTP 200
- **Tujuan:** Memastikan web server dan proses Laravel hidup.

### B. Deep Readiness Monitoring (Frekuensi: Setiap 5 - 15 Menit)
- **Target URL:** `https://domain-sekolah.sch.id/internal/health`
- **Metode:** `GET`
- **Headers:** `X-Monitoring-Secret: <MONITORING_SECRET_TOKEN>` (atau via parameter `?token=...`)
- **Ekspektasi Respon:** HTTP 200 dengan JSON `{"status": "HEALTHY"}`
- **Tujuan:** Memastikan basis data MySQL, session store, dan disk storage berfungsi normal.

---

## 2. Matriks Kondisi dan Peringatan (Alerting Rules)

| Kondisi Sistem | Tingkat Peringatan | Respon Endpoint | Tindakan DevOps / Admin |
|---|:---:|:---:|---|
| Endpoint `/up` tidak merespon / Timeout | **CRITICAL (P1)** | Connection Refused / 502 / 504 | Periksa Nginx, PHP-FPM service, atau restart kontainer. |
| `/internal/health` mengembalikan HTTP 503 | **CRITICAL (P1)** | HTTP 503 (`status: UNHEALTHY`) | Periksa koneksi basis data MySQL, kredensial DB, atau disk penuh. |
| Status `DEGRADED` (Email sender belum disetel) | **WARNING (P2)** | HTTP 200 (`status: DEGRADED`) | Periksa konfigurasi `MAIL_*` di file `.env`. |
| Queue failed jobs > 10 | **WARNING (P2)** | HTTP 200 (`queue: DEGRADED`) | Jalankan `php artisan queue:failed` untuk melihat error. |
| Penyimpanan disk mendekati 90% | **WARNING (P2)** | HTTP 200 (`storage: DEGRADED`) | Bersihkan log usang di `storage/logs/` atau lakukan backup rotasi. |

---

## 3. Jadwal Pemeliharaan Berkala

- **Harian (Pukul 07:00 WIB):** Cek dashboard admin untuk memverifikasi kesiapan presensi pagi santri.
- **Mingguan (Hari Jumat):** Tinjau `storage/logs/laravel.log` dan pastikan tidak ada exception berulang.
- **Bulanan:** Jalankan `php artisan auth:clear-resets` dan periksa ukuran database backup.
- **Semesteran:** Lakukan uji coba pemulihan (restore testing) database pada server cadangan.
