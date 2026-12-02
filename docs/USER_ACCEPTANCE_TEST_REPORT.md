# LAPORAN USER ACCEPTANCE TEST (UAT) — TKIT AL-KAUTSAR

Tanggal: 2 Desember 2026  
Lingkungan Pengujian: MySQL `8.4.9` terisolasi (`sistem_informasi_tkit_testing`) + Verifikasi HTTP Staging

## Skenario Penerimaan Pengguna Sekolah

| Skenario | Aktor | Alur yang Diuji | Hasil | Bukti Automated Test |
|---|---|---|---|---|
| **A. Manajemen Guru & Undangan** | Administrator & Guru | Tambah Guru → Kirim Undangan Email SHA-256 → Aktivasi Akun → Login → Penugasan Wali Kelas | **PASS** | `TeacherManagementCompleteSystemTest`, `PostImplementationDeepAuditTest::test_02` |
| **B. Siklus Santri & Rapor Wali** | Admin, Guru, Wali | Tambah Santri → Tautkan Wali via `SiswaInvite` → Absensi → Rekap Semester → Publikasi Rapor → Wali Lihat & Cetak PDF (`wali.rapor.print`) | **PASS** | `Audit34FindingsRemediationTest`, `PostImplementationDeepAuditTest::test_03` |
| **C. Penilaian PAUD BB–BSB** | Guru Kelas | Buat Kegiatan → Input BB/MB/BSH/BSB → Rekap Nilai O(1) → Observasi Perkembangan → Rapor | **PASS** | `TkitAkademikDanPenilaianFinalTest`, `PostImplementationDeepAuditTest::test_03` |
| **D. Pengumuman & Notifikasi** | Guru & Wali | Buat Pengumuman Kelas Tertentu / Semua Kelas → Publikasi (`chunkById` + `insertOrIgnore`) → Isolasi Draf & Kelas Lain di Dashboard Wali | **PASS** | `PengumumanGuruKeWaliMuridTest`, `PostImplementationDeepAuditTest::test_04` |
| **E. Surat Izin AI Wali → Absensi** | Wali & Guru | Wali kirim Surat Izin (terproteksi kepemilikan anak) → Tercatat atomik 1 baris di `absensis` → Notifikasi hanya ke Wali Kelas & Admin | **PASS** | `Audit34FindingsRemediationTest::test_p0_04`, `SuratIzinAiRestorationAndFunctionalTest` |
| **F. Nonaktif & Arsip Guru** | Administrator | Nonaktifkan Guru + wajib pengganti wali kelas + putus sesi aktif → Arsip → Rapor & histori tetap utuh | **PASS** | `TeacherManagementCompleteSystemTest`, `PostImplementationDeepAuditTest::test_05` |
| **G. Pergantian Tahun Ajaran** | Administrator | Aktivasi TA baru atomik (`lockForUpdate`) → Pindah kelas nonaktifkan `SiswaKelas` lama (`pindah`) → Histori lama utuh | **PASS** | `Audit34FindingsRemediationTest`, `PostImplementationDeepAuditTest::test_05` |
| **H. Backup & Restore MySQL** | Administrator | `app:backup-db` → Uji file rusak ditolak → `app:restore-db --verify-mysql` memulihkan 34 tabel utuh | **PASS** | `Audit34FindingsRemediationTest::test_p0_01` + CLI `--verify-mysql` |

> **Catatan UAT Visual Browser Fisik:** Pemeriksaan klik manual oleh pihak sekolah di layar HP (`375px`), tablet (`768px`), dan laptop (`1440px`) tetap disarankan sebagai persetujuan akhir sebelum go-live publik.
