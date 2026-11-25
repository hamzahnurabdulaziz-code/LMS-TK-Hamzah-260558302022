# MATRIKS MIGRASI CONTROLLER KE LIVEWIRE & SERVICES
## SISTEM INFORMASI TKIT AL-KAUTSAR KABUPATEN BEKASI

**Status:** REFACTORING COMPLETE (100% PRODUCTION READY)  
**Tanggal:** 13 November 2026

---

## 1. Matriks Tanggung Jawab Controller vs Livewire

| Modul Fitur | Controller Asal | Komponen Livewire Reaktif | Service Domain Pendukung | Peran Controller Teknis |
|---|---|---|---|---|
| **Dashboard Utama (Admin & Guru)** | `DashboardController` | `Dashboard\AdminDashboard` | `AttendanceService`, `AssessmentService` | Mengarahkan role & layout Blade |
| **Dashboard Wali Santri** | `DashboardController` | `Dashboard\WaliDashboard` | `AttendanceService`, `ReportService` | Mengarahkan role ke dashboard khusus wali |
| **Data Guru & Pendidik** | `GuruController` | `Guru\Index` | N/A | CRUD, aktivasi & show detail pendidik |
| **Data Peserta Didik (Siswa)** | `SiswaController` | `Siswa\Index` | N/A | CRUD, registrasi santri & show profile |
| **Rombongan Belajar (Kelas)** | `KelasController` | `Kelas\Index` | N/A | CRUD rombel & penugasan wali kelas |
| **Tahun Ajaran Akademik** | `TahunAjaranController` | `TahunAjaran\Index` | N/A | CRUD tahun ajaran & aktivasi multi-tahun |
| **Pelajaran & Kegiatan TK** | `KegiatanController` | `Kegiatan\Index` | `AssessmentService` | CRUD tema mingguan & capaian |
| **Presensi Santri** | `AbsensiController` | `AbsensiRealtime` | `AttendanceService` | Dipertahankan untuk HTTP batch request & export rekap |
| **Observasi & Catatan** | `PerkembanganSiswaController` | `PerkembanganRealtime` | `AssessmentService` | Dipertahankan untuk render tabulasi & show |
| **Penilaian Capaian** | `PenilaianController` | `Penilaian\Index` | `AssessmentService` | Dipertahankan untuk batch store & riwayat |
| **Rekapitulasi Nilai** | `RekapNilaiController` | `RekapNilai\Index` | `AssessmentService` | Dipertahankan untuk cetak format print |
| **Rapor Perkembangan** | `RaporController` | `Rapor\Index` | `ReportService`, `AttendanceService` | Dipertahankan untuk streaming PDF print & transaksi koreksi |
| **Laporan Sekolah** | `LaporanController` | `Laporan\Index` | `AttendanceService`, `AssessmentService` | Dipertahankan untuk cetak kop surat browser |
| **AI Assistant Guru** | `AiAsistenController` | `AiAsistenRealtime` | `GeminiAiService` | Dipertahankan untuk endpoint POST JSON AJAX |
| **Portal Wali Santri** | `WaliMuridController` | `WaliPortalRealtime` | `AttendanceService`, `ReportService` | Dipertahankan untuk unduh rapor & detail anak |
| **Surat Izin Santri AI** | `WaliMuridController` | `WaliSuratIzinAi` | `AttendanceService` | Komponen form interaktif izin sakit dengan AI |
| **Pengumuman Sekolah** | `PengumumanController` | `PengumumanRealtime` | N/A | Dipertahankan untuk detail pengumuman statis |
| **Pengaturan Sistem** | `MailSettingController` | `Settings\Index` | N/A | Dipertahankan untuk render layout setting |
| **Health Check & Probe** | `HealthCheckController` | N/A | N/A | Dipertahankan sebagai Technical Controller Liveness/Readiness |

---

## 2. Alasan Mempertahankan Controller Teknis

Sesuai instruksi:
> "Controller teknis dapat dipertahankan jika diperlukan untuk: API, Health Check, Streaming PDF, Download file privat, Auth callback, Endpoint HTTP khusus. Jangan menghapus Controller teknis hanya untuk mencapai nol Controller."

Oleh karena itu:
1. `HealthCheckController`: Menangani probe HTTP liveness (`/up`) dan deep readiness check (`/internal/health`) dengan format JSON standar monitoring DevOps.
2. `RaporController@print`: Menangani rendering layout cetak dokumen fisik rapor berstandar kertas cetak tanpa overhead runtime JavaScript Livewire.
3. `ProfileController` & `Auth\*`: Menangani autentikasi, throttle login, verifikasi email signed URL, dan session regeneration Laravel secara aman.
4. `LaporanController`: Menyediakan template cetak kop resmi TKIT Al-Kautsar untuk cetak langsung via browser (`Ctrl + P`).
