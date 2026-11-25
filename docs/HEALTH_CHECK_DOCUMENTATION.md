# DOKUMENTASI LENGKAP SISTEM HEALTH CHECK & READINESS PROBE
## SISTEM INFORMASI TKIT AL-KAUTSAR KABUPATEN BEKASI

**Versi:** 1.0.0-PROD  
**Arsitektur:** Dual-Tier Health Monitoring (Liveness `/up` + Readiness `/internal/health`)  
**Tanggal:** 13 November 2026

---

## 1. Arsitektur Dual-Tier Health Check

Sistem informasi TKIT Al-Kautsar menerapkan pemisahan tugas secara tegas antara pemeriksaan kelangsungan hidup (**Liveness Probe**) dan pemeriksaan kesiapan menyeluruh (**Readiness Probe**):

```
                                  [ Lalu Lintas Pemantauan ]
                                              │
                     ┌────────────────────────┴────────────────────────┐
                     ▼                                                 ▼
       [ Liveness Check: /up ]                           [ Readiness Check: /internal/health ]
  • HTTP 200 / 500 (Bawaan Laravel)                 • HTTP 200 (Healthy/Degraded) / 503 (Unhealthy)
  • Respons Cepat (< 100 ms)                        • Proteksi: Admin Auth & Secret Token
  • Tanpa Otentikasi                                • Inspeksi Komprehensif: DB, Session, Cache,
  • Tanpa Beban Query/AI/Mail                         Storage, Queue, Scheduler, Mail, Gemini AI
  • Digunakan untuk: Cloud Load Balancer,           • Digunakan untuk: DevOps, Admin Dashboard,
    Docker Healthcheck, & Kubernetes Pods             Uptime Monitoring Internal (BetterUptime)
```

---

## 2. Endpoint 1: Liveness Check (`/up`)

- **URL:** `http://127.0.0.1:8000/up` (atau `https://domain-sekolah.sch.id/up`)
- **Konfigurasi:** Terdaftar langsung pada `bootstrap/app.php`:
  ```php
  ->withRouting(
      web: __DIR__.'/../routes/web.php',
      commands: __DIR__.'/../routes/console.php',
      health: '/up',
  )
  ```
- **Karakteristik Operasional:**
  - Menjamin framework Laravel berhasil boot dan siap menerima koneksi HTTP.
  - **Sangat Ringan:** Tidak menjalankan query database, tidak mengirim email, tidak mengonsumsi kuota AI.
  - Mengembalikan halaman HTML status `Application up` dengan status HTTP 200.
  - Jika bootstrap framework gagal (misal file PHP rusak atau fatal error), mengembalikan HTTP 500.

---

## 3. Endpoint 2: Internal System Readiness Check (`/internal/health`)

- **URL:** `http://127.0.0.1:8000/internal/health`
- **Controller:** `App\Http\Controllers\HealthCheckController@index`
- **Proteksi Keamanan:**
  1. Pengguna login dengan peran **Admin** (`role: admin`).
  2. ATAU melampirkan header `X-Monitoring-Secret: <MONITORING_SECRET_TOKEN>`.
  3. ATAU menyertakan query parameter `?token=<MONITORING_SECRET_TOKEN>`.
  4. Pengunjung publik tanpa kredensial di atas akan menerima **HTTP 403 Forbidden**.
  5. Dilindungi **Rate Limiting** `throttle:60,1` (maksimal 60 request per menit).

---

## 4. Daftar Komponen yang Diperiksa (Readiness Checks)

| Komponen | Tingkat Kepentingan | Mekanisme Pemeriksaan | Kondisi Sehat (HEALTHY) |
|---|:---:|---|---|
| **Laravel** | **Kritis** | Memeriksa versi framework, versi PHP, environment, debug mode | Bootstrap aktif, PHP >= 8.2 |
| **Database MySQL** | **Kritis** | Eksekusi `SELECT 1` & cek keberadaan tabel `users` | Respon query < 200ms, PDO terhubung |
| **Session** | **Kritis** | Cek ketersediaan tabel `sessions` atau backend driver | Driver session siap menerima sesi login |
| **Storage** | **Kritis** | Menulis dan membaca file sementara `.health_check.tmp`, lalu dihapus | Izin baca/tulis `storage/app/` valid |
| **Cache Store** | Operasional | Tulis key probe dengan TTL 5s, baca, lalu hapus | Cache store responsif |
| **Queue** | Operasional | Cek driver queue dan jumlah `failed_jobs` | Driver aktif, failed jobs <= 10 |
| **Scheduler** | Operasional | Cek status konfigurasi cron framework | Scheduler terdaftar |
| **Mail System** | Operasional | Cek driver mail dan keberadaan sender address (tanpa kirim email) | `mail.from.address` terisi |
| **Google Gemini AI**| Operasional | Cek ketersediaan API key & model `gemini-3.5-flash-lite` (tanpa panggil API) | Kunci terpasang di environment |

---

## 5. Matriks Status HTTP dan Respons JSON

- **HTTP 200 (HEALTHY):** Seluruh layanan kritis dan operasional dalam kondisi prima.
- **HTTP 200 (DEGRADED):** Layanan kritis sehat, namun terdapat layanan opsional terdegradasi (contoh: sender email belum disetel, atau failed jobs > 10). Aplikasi tetap dapat melayani siswa dan guru.
- **HTTP 503 (UNHEALTHY):** Salah satu layanan kritis (Database, Storage, Session) mengalami kegagalan.

### Contoh Respons JSON (`HEALTHY`):
```json
{
  "status": "HEALTHY",
  "timestamp": "2026-11-13T08:14:08+07:00",
  "duration_ms": 11.64,
  "summary": {
    "critical_services": "HEALTHY",
    "overall_health": "HEALTHY"
  },
  "checks": {
    "laravel": { "status": "HEALTHY", "critical": true, "version": "13.35.0", "php_version": "8.5.11" },
    "database": { "status": "HEALTHY", "critical": true, "latency_ms": 0.65 },
    "session": { "status": "HEALTHY", "critical": true, "driver": "database" },
    "cache": { "status": "HEALTHY", "critical": false, "store": "database" },
    "storage": { "status": "HEALTHY", "critical": true },
    "queue": { "status": "HEALTHY", "critical": false, "driver": "database", "failed_jobs": 0 },
    "scheduler": { "status": "HEALTHY", "critical": false },
    "mail": { "status": "HEALTHY", "critical": false, "mailer": "log" },
    "gemini_ai": { "status": "HEALTHY", "critical": false, "model": "gemini-3.5-flash-lite" }
  }
}
```
