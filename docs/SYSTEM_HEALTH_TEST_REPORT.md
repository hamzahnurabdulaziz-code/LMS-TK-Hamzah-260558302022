# LAPORAN PENGUJIAN KESEHATAN SISTEM & OBSERVABILITAS (SYSTEM HEALTH TEST REPORT)
## SISTEM INFORMASI TKIT AL-KAUTSAR KABUPATEN BEKASI

**Status Uji:** 100% LULUS (ALL PASS)  
**File Pengujian:** `tests/Feature/SystemHealthAndMonitoringTest.php`  
**Total Uji Health:** 14 Test Methods (50 Assertions)  
**Total Keseluruhan Test Suite:** 201 Tests (607 Assertions)  
**Tanggal Pengujian:** 13 November 2026

---

## 1. Rincian Eksekusi Test Skenario Kesehatan (Section 11)

| No | Nama Skenario Uji | Deskripsi & Verifikasi | Hasil | Durasi |
|:---:|---|---|:---:|:---:|
| **01** | `test_01_native_up_endpoint_returns_ok_liveness` | Akses `/up` mengembalikan HTTP 200 liveness | **PASS** | 0.61s |
| **02** | `test_02_internal_health_requires_authorization` | Permintaan unauthenticated tanpa token ditolak HTTP 403 | **PASS** | 0.08s |
| **03** | `test_03_internal_health_accessible_by_admin` | Admin terautentikasi dapat melihat rincian kesehatan sistem | **PASS** | 0.11s |
| **04** | `test_04_internal_health_accessible_with_valid_monitoring_token` | Akses via header `X-Monitoring-Secret` & query token berhasil (HTTP 200) | **PASS** | 0.04s |
| **05** | `test_05_internal_health_database_check` | Pemeriksaan konektivitas database MySQL berjalan aman dan mencatat latensi | **PASS** | 0.03s |
| **06** | `test_06_internal_health_session_check` | Pemeriksaan kesiapan backend session (database/file) valid | **PASS** | 0.04s |
| **07** | `test_07_internal_health_cache_check_does_not_flush_cache` | Pemeriksaan cache menggunakan probe key temporer tanpa menghapus data bisnis | **PASS** | 0.04s |
| **08** | `test_08_internal_health_storage_check` | Menulis/membaca berkas sementara di storage lokal tanpa merusak file sekolah | **PASS** | 0.04s |
| **09** | `test_09_internal_health_queue_check` | Pemeriksaan status queue dan failed jobs tanpa menambah job palsu | **PASS** | 0.04s |
| **10** | `test_10_internal_health_mail_check_does_not_send_mail` | Validasi mail transport dan sender tanpa mengirim email nyata | **PASS** | 0.10s |
| **11** | `test_11_internal_health_gemini_ai_check_does_not_call_api` | Validasi model `gemini-3.5-flash-lite` dan API key tanpa mengonsumsi kuota | **PASS** | 0.04s |
| **12** | `test_12_internal_health_does_not_leak_sensitive_credentials` | Response JSON bebas dari APP_KEY, DB_PASSWORD, dan hash rahasia | **PASS** | 0.03s |
| **13** | `test_13_simulated_optional_degradation_returns_http_200` | Layanan opsional yang terdegradasi mengembalikan status DEGRADED (HTTP 200) | **PASS** | 0.06s |
| **14** | `test_14_internal_health_performance_latency_under_threshold` | Latensi respons endpoint readiness berada di bawah 500 ms (aktual ~11.6ms) | **PASS** | 0.04s |

---

## 2. Pengujian Regresi Terhadap 187 Fitur Lama

Penambahan modul Health Check dan rute `/internal/health` diverifikasi tidak menyebabkan bentrokan atau regresi terhadap modul lain:
```text
Total Test Suites: 201 passed
Total Assertions:  607 assertions
Total Duration:    46.24s
Status Akhir:      OK (100% ALL PASS)
```
- Modul Otentikasi: PASS
- Modul Siswa & Guru: PASS
- Modul Absensi Harian & Koreksi: PASS
- Modul Penilaian & Rapor Santri: PASS
- Modul Google Gemini AI: PASS
