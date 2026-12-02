# LAPORAN PENGUJIAN PERFORMA & OPTIMASI QUERY — TKIT AL-KAUTSAR

Tanggal: 2 Desember 2026

## 1. Optimasi Query Kritis yang Diterapkan
1. **Laporan Absensi Bulanan (`LaporanAction::absensi` — P0-07):**
   - *Sebelum:* Loop `4N + 1` query (`600+` query untuk 150 santri) memakai `whereMonth`/`whereYear` (tidak memanfaatkan index `tanggal`).
   - *Sesudah:* **1 query agregasi** `GROUP BY siswa_id` dengan `whereBetween('tanggal', [$startDate, $endDate])` (memanfaatkan composite index `absensis_tanggal_status_idx`).
2. **Simpan Batch Presensi (`AbsensiAction::storeBatch` & `Absensi\Index::setBatchStatus` — P0-07):**
   - *Sebelum:* `3N`–`5N` query individual tanpa transaksi.
   - *Sesudah:* Dibungkus `DB::transaction()`, pre-fetch `Siswa`/`SiswaKelas`/`Absensi` via `whereIn()`, batch `insert()` + chunk `Notifikasi::insert()`.
3. **Global Layout & Sidebar (`navigation.blade.php` + `AppServiceProvider` + `TahunAjaran::active()` — P0-08):**
   - *Sebelum:* 7 `COUNT(*)` inline di Blade + 27× panggilan `TahunAjaran::active()` tanpa cache di setiap request.
   - *Sesudah:* View Composer dengan `Cache::remember('sidebar_counts_v1', 120)` + request memoization + `Cache::remember('tahun_ajaran_active', 3600)` dengan auto-invalidation pada model event `saved`/`deleted`.
4. **Broadcast Pengumuman & Matriks Rekap Nilai (`PengumumanService` & `RekapNilai\Index` — P1-19 & P2-30):**
   - `chunkById(200)` + `Notifikasi::insertOrIgnore()` menggantikan `Wali::all()` + `firstOrCreate()` loop; pre-index O(1) menggantikan nested lookup O(S×K×P).

## 2. Hasil Benchmark Terukur (Staging MySQL 8.4)
- **Simulasi Skala 5 Tahun (`50` Guru, `10` Kelas, `300` Santri, `3.000` Absensi):**
  - `AdminDashboard`: `66.0 ms` (`38.0 MB` peak RAM)
  - `Guru\Index`: `43.4 ms` (`42.0 MB` peak RAM)
  - `Siswa\Index`: `20.4 ms` (`42.0 MB` peak RAM)
  - `Rapor\Index`: `14.8 ms` (`42.0 MB` peak RAM)
  - `RekapNilai\Index`: `13.8 ms` (`42.0 MB` peak RAM)
- **Burst Konkurensi HTTP (`1, 5, 10, 25, 50` concurrent requests pada `php artisan serve`):** `0` error HTTP di seluruh level (P95 `54.3 ms` pada 1 req hingga `1785.6 ms` pada 50 req single-worker; produksi memakai Nginx + PHP-FPM multi-worker).
