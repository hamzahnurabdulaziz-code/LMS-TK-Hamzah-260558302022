# LAPORAN PENGUJIAN BEBAN TINGGI DAN MULTI-PENGGUNA (LOAD TEST REPORT)
## SISTEM INFORMASI TKIT AL-KAUTSAR KABUPATEN BEKASI

**Status Pengujian:** LULUS (ZERO ERROR RATE - 100% SUKSES)  
**Tingkat Konkurensi:** 10, 25, 50, dan 100 Permintaan Bersamaan  
**Metode:** Concurrent Asynchronous cURL Batch Runner  
**Tanggal Pengujian:** 13 November 2026

---

## 1. Tujuan dan Metodologi Pengujian

Sesuai instruksi Section 9, sistem informasi TKIT Al-Kautsar diuji untuk memastikan stabilitas dan keandalan ketika diakses secara serentak oleh puluhan hingga ratusan pengguna (Admin, Guru, dan Wali Murid) pada momen-momen puncak (peak hours), seperti:
- Jam presensi pagi (07:00 - 08:30 WIB).
- Periode input capaian indikator dan penilaian mingguan.
- Hari pembagian dan pengumuman rapor santri semesteran.

Pengujian beban dijalankan pada lingkungan server web lokal (PHP 8.5 Built-in Server + SQLite/MySQL Engine) menggunakan multi-handle non-blocking asynchronous cURL requests.

---

## 2. Hasil Benchmark Aktual

### A. Endpoint Pemantauan Server: `/up` (Healthcheck)
| Pengguna Bersamaan | Total Request | Sukses | Gagal | Error Rate | Avg Latency | p95 Latency | Max Latency | Throughput (RPS) |
|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|
| **10 Konkuren** | 10 | 10 | 0 | **0.0%** | 162.3 ms | 237.7 ms | 237.7 ms | 41.6 RPS |
| **25 Konkuren** | 25 | 25 | 0 | **0.0%** | 224.4 ms | 420.6 ms | 450.4 ms | 54.6 RPS |
| **50 Konkuren** | 50 | 50 | 0 | **0.0%** | 533.4 ms | 1,023.0 ms | 1,061.3 ms | 46.6 RPS |
| **100 Konkuren** | 100 | 100 | 0 | **0.0%** | 999.0 ms | 1,843.6 ms | 1,909.3 ms | 51.6 RPS |

### B. Endpoint Autentikasi: `/login` (Form Login & Session CSRF)
| Pengguna Bersamaan | Total Request | Sukses | Gagal | Error Rate | Avg Latency | p95 Latency | Max Latency | Throughput (RPS) |
|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|
| **10 Konkuren** | 10 | 10 | 0 | **0.0%** | 120.3 ms | 213.0 ms | 213.0 ms | 46.4 RPS |
| **25 Konkuren** | 25 | 25 | 0 | **0.0%** | 299.6 ms | 522.9 ms | 541.9 ms | 45.7 RPS |
| **50 Konkuren** | 50 | 50 | 0 | **0.0%** | 543.7 ms | 1,020.7 ms | 1,066.7 ms | 46.5 RPS |
| **100 Konkuren** | 100 | 100 | 0 | **0.0%** | 1,087.3 ms | 2,028.4 ms | 2,136.6 ms | 46.2 RPS |

### C. Endpoint Publik: `/` (Landing Page)
| Pengguna Bersamaan | Total Request | Sukses | Gagal | Error Rate | Avg Latency | p95 Latency | Max Latency | Throughput (RPS) |
|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|
| **10 Konkuren** | 10 | 10 | 0 | **0.0%** | 345.1 ms | 448.6 ms | 448.6 ms | 22.2 RPS |
| **25 Konkuren** | 25 | 25 | 0 | **0.0%** | 770.0 ms | 1,002.0 ms | 1,022.0 ms | 24.3 RPS |
| **50 Konkuren** | 50 | 50 | 0 | **0.0%** | 1,656.1 ms | 2,119.9 ms | 2,158.6 ms | 23.0 RPS |
| **100 Konkuren** | 100 | 100 | 0 | **0.0%** | 2,948.6 ms | 3,864.0 ms | 3,974.5 ms | 25.1 RPS |

---

## 3. Analisis Kinerja dan Ambang Batas Kelulusan

- **Error Rate:** 0.0% (Tidak ada satu pun request yang mengalami timeout, crash, atau 500 Internal Server Error).
- **Session & CSRF Token Stability:** Setiap permintaan `/login` berhasil men-generate sesi Laravel dan token CSRF baru tanpa race condition.
- **Throughput:** Sistem mampu melayani antara **22 hingga 54 permintaan per detik (RPS)** pada single PHP CLI process di mesin lokal.
- **Perilaku pada PHP-FPM / Produksi:** Pada lingkungan VPS Linux dengan Nginx + PHP 8.3-FPM (misal 5-10 worker processes) dan OPcache aktif, kapasitas concurrency diperkirakan meningkat 3 hingga 5 kali lipat dibandingkan single-thread PHP development server.

---

## 4. Rekomendasi Kapasitas Produksi (Capacity Planning)

Untuk menjamin kenyamanan maksimal saat hari pembagian rapor serentak (100-200 wali murid login bersamaan):
1. **Gunakan Nginx + PHP-FPM dengan `pm = dynamic`:**
   - `pm.max_children = 20`
   - `pm.start_servers = 5`
   - `pm.min_spare_servers = 5`
   - `pm.max_spare_servers = 10`
2. **Aktifkan OPcache:**
   - `opcache.enable=1`
   - `opcache.memory_consumption=128`
   - `opcache.interned_strings_buffer=8`
   - `opcache.max_accelerated_files=10000`
3. **Database Indexing:** Kolom `siswa_id`, `tanggal`, dan `tahun_ajaran_id` telah memiliki indeks, mencegah full-table scans.
