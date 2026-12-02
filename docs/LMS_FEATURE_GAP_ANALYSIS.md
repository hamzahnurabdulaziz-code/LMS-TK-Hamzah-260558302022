# LMS FEATURE GAP ANALYSIS — TKIT AL-KAUTSAR (PAUD / TK)

Tanggal Analisis: 2 Desember 2026  
Fokus Kurikulum: Kurikulum Merdeka PAUD + Kekhasan Islam Terpadu (JSIT) — berorientasi observasi perkembangan 6 aspek (Agama-Moral, Fisik-Motorik, Kognitif, Bahasa, Sosial-Emosional, Seni) dan pendampingan orang tua.

## 1. Klasifikasi Ketersediaan Fitur LMS PAUD

| No | Kebutuhan LMS TKIT / PAUD | Status | Implementasi Saat Ini / Catatan |
|---:|---|---|---|
| 1 | **Kalender Akademik** | **PARTIAL** | Tahun Ajaran multi-tahun (`tanggal_mulai`, `tanggal_selesai`, status aktif/arsip/mendatang) dan jadwal kegiatan harian tersedia; tampilan kalender visual bulanan acara sekolah dapat ditambahkan pada fase berikutnya. |
| 2 | **Materi Pembelajaran** | **PARTIAL** | Modul Pelajaran & Kegiatan TK (`kegiatans` + `kategori_kegiatans`) sudah aktif; repositori berkas bahan ajar/RPPH terstruktur dapat dikembangkan pada fase 2. |
| 3 | **Jurnal Pembelajaran Harian** | **AVAILABLE** | Tercover oleh modul Pelajaran & Kegiatan (`Kegiatan\*`), Penilaian Harian (`BB/MB/BSH/BSB`), dan Observasi Perkembangan (`Perkembangan\*`). |
| 4 | **Portofolio Perkembangan Anak** | **AVAILABLE** | Tersedia lengkap melalui Observasi Perkembangan 6 aspek, Rekap Nilai, Rapor Semester + Snapshot JSON, dan Portal Wali Murid (`/wali/perkembangan`, `/wali/rapor`, cetak A4 PDF). |
| 5 | **Kegiatan Belajar di Rumah** | **PARTIAL** | Rekomendasi konkret pendampingan orang tua di rumah sudah dihasilkan di Observasi Perkembangan & Asisten AI Gemini; modul tugas/aktivitas kolaboratif rumah dengan unggah foto orang tua dapat menjadi pengembangan tahap 2. |
| 6 | **Kenaikan Kelas** | **AVAILABLE** | Didukung oleh `TahunAjaran` multi-tahun, `SiswaKelas` historis, fitur Reuse Kelas Lama lintas TA, dan pemindahan kelas atomik (`SiswaAction::update`). |
| 7 | **Mutasi Siswa** | **AVAILABLE** | Status santri mendukung `aktif`, `pindah`, `keluar`, dan `lulus` serta histori penempatan kelas tetap terlindungi (`RESTRICT` FK). |
| 8 | **Kelulusan** | **AVAILABLE** | Status `lulus` tersedia dengan perlindungan arsip rapor & presensi historis. |
| 9 | **Arsip Alumni** | **PARTIAL** | Data santri berstatus `lulus` tersimpan permanen dan dapat difilter di `/siswa`; halaman direktori khusus Alumni/Tracer dapat ditambahkan pada fase 2. |
| 10 | **Pengaturan Identitas Sekolah** | **AVAILABLE** | Tersedia di `/setup-sekolah` (`InitialSetup`, `SchoolSetting`, `config/school.php`) untuk nama sekolah, kepala sekolah, NIP, kop surat, dan tahun ajaran tanpa menyentuh source code. |
| 11 | **Panduan Pengguna** | **AVAILABLE** | Dokumentasi lengkap tersedia di `docs/TEACHER_MANAGEMENT_GUIDE.md`, `docs/PRODUCTION_SETUP_GUIDE.md`, `docs/BACKUP_RESTORE_GUIDE.md`, dan `docs/MAINTENANCE_GUIDE.md`. |
| 12 | **Sistem Ujian / CBT Pilihan Ganda** | **NOT REQUIRED** | Tidak sesuai pendekatan pedagogi PAUD/TKIT yang berbasis observasi otentik (`BB/MB/BSH/BSB`), bukan ujian kognitif tertulis. |

## 2. Roadmap Pengembangan Fase Berikutnya (Non-Blocking Produksi)
1. **Fase 2A — Kalender Akademik Visual & RPPH:** Tampilan kalender bulanan kegiatan sekolah + unggah rencana pembelajaran mingguan (RPPM/RPPH).
2. **Fase 2B — Aktivitas Belajar di Rumah:** Kanal unggah dokumentasi kegiatan anak di rumah dari Portal Wali Murid ke Guru Kelas.
3. **Fase 2C — Direktori Alumni & Kelulusan Batch:** Wizard kelulusan massal akhir tahun ajaran + ekspor buku induk alumni.
