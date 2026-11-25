# ARSITEKTUR DOMAIN SERVICE LAYER
## SISTEM INFORMASI TKIT AL-KAUTSAR KABUPATEN BEKASI

**Status:** REFACTORED & EXTRACTED  
**Tanggal:** 13 November 2026

---

## 1. Tujuan Service Layer

Memisahkan logika bisnis (business logic) dari HTTP Controller dan Livewire Component. Dengan demikian:
1. Tidak ada duplikasi rumus perhitungan absensi atau penilaian antara Controller dan Livewire.
2. Seluruh transaksi database kritis terlindungi oleh `DB::transaction`.
3. Mudah diuji secara terisolasi melalui Unit Test.

---

## 2. Rincian Service yang Disediakan (`app/Services/`)

### 1. `AttendanceService.php`
- `getRekapHarian(?string $tanggal, ?int $kelasId): array`: Menghitung total Hadir, Sakit, Izin, Alpa harian.
- `hitungPresensiSemester(int $siswaId, ?int $tahunAjaranId): array`: Menghitung akumulasi kehadiran siswa selama satu periode semester.
- `simpanBatch(array $items, string $tanggal): int`: Menyimpan presensi banyak siswa secara atomik.

### 2. `ReportService.php`
- `generateDraft(int $siswaId, int $kelasId, int $tahunAjaranId, string $semester): RaporSiswa`: Membuat draf rapor awal terintegrasi data absensi riil.
- `updateRapor(RaporSiswa $rapor, array $data, $user): RaporSiswa`: Memperbarui data capaian dan catatan rapor disertai log audit.
- `koreksiPresensi(RaporSiswa $rapor, array $presensi, string $alasan, $user): RaporSiswa`: Memperbarui presensi resmi dan mencatat riwayat revisi JSON.

### 3. `AssessmentService.php`
- `rekapNilaiSiswa(int $siswaId, ?int $kegiatanId): array`: Mengagregasi capaian skor indikator santri (BSB, BSH, MB, BB).

### 4. `GeminiAiService.php`
- Mengelola prompt pedagogis dan generasi narasi evaluasi perkembangan santri via Google Gemini API (`gemini-3.5-flash-lite`).
