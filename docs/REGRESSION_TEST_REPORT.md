# LAPORAN PENGUJIAN REGRESI PASCA-REFACTORING (REGRESSION TEST REPORT)
## SISTEM INFORMASI TKIT AL-KAUTSAR KABUPATEN BEKASI

**Status:** 100% LULUS (ALL 201 TESTS PASS)  
**Total Assertions:** 607 assertions  
**Durasi Eksekusi:** ~64.84 detik  
**Tanggal Pengujian:** 13 November 2026

---

## 1. Tabel Hasil Verifikasi Regresi 36 Modul (Section 20)

| No | Modul / Komponen Sistem | Status | Keterangan Verifikasi |
|:---:|---|:---:|---|
| **1** | Views Structure | **PASS** | Struktur `resources/views` rapi, modular, dan terorganisir per domain. |
| **2** | Layout System | **PASS** | `layouts/app.blade.php` berhasil dipecah ke 7 partials di `layouts/partials/`. |
| **3** | Reusable Components | **PASS** | Komponen Badges, Cards, dan Empty States berfungsi normal. |
| **4** | Livewire Structure | **PASS** | Seluruh 6 komponen Livewire terintegrasi mulus. |
| **5** | Controller Migration | **PASS** | Controller dan Service Layer terpisah dengan batasan tanggung jawab yang jelas. |
| **6** | Routing System | **PASS** | Rute terlindungi middleware, demo-login dibatasi untuk non-production. |
| **7** | Authentication | **PASS** | Login, Logout, dan Session Invalidation bekerja normal. |
| **8** | Authorization | **PASS** | Hak akses Admin, Guru, dan Wali Murid terisolasi ketat. |
| **9** | Email Verification | **PASS** | Signed URL pencegah pemalsuan hash bekerja normal. |
| **10** | Password Reset | **PASS** | Token reset bertanda tangan kedaluwarsa 60 menit dan aman dari enumerasi. |
| **11** | Dashboard Admin | **PASS** | Statistik total guru, siswa, kelas, dan tahun ajaran tampil akurat. |
| **12** | Dashboard Guru | **PASS** | Menampilkan kelas pengampu, jadwal, dan status pengisian nilai. |
| **13** | Dashboard Wali Murid | **PASS** | Menampilkan profil anak, kehadiran, dan rapor published. |
| **14** | CRUD Guru | **PASS** | Pengelolaan data pendidik (NIP, identitas, status) berfungsi normal. |
| **15** | CRUD Siswa | **PASS** | Pengelolaan santri (NISN, biodata, relasi orang tua) berjalan lancar. |
| **16** | Data Wali Murid | **PASS** | Penautan santri ke akun wali murid tersimpan konsisten. |
| **17** | Tahun Ajaran | **PASS** | Penetapan tahun ajaran dan semester aktif tunggal berfungsi normal. |
| **18** | Kelas | **PASS** | Alokasi rombel TK-A dan TK-B serta wali kelas pengampu tersimpan. |
| **19** | Absensi | **PASS** | Pencatatan Hadir, Sakit, Izin, Alpa tanpa duplikasi data. |
| **20** | Rekap Kehadiran | **PASS** | Perhitungan agregasi presensi semesteran akurat. |
| **21** | Kegiatan | **PASS** | Tambah dan edit kegiatan pembelajaran kurikulum TKIT berfungsi. |
| **22** | Penilaian | **PASS** | Input capaian indikator (BB, MB, BSH, BSB) tersimpan permanen. |
| **23** | Rekap Nilai | **PASS** | Agregasi capaian per kegiatan dan per siswa tersimpan konsisten. |
| **24** | Rapor | **PASS** | Alur pembuatan draf rapor digital santri berjalan mulus. |
| **25** | Edit Rapor | **PASS** | Guru pengampu dapat memperbarui capaian dan catatan draf rapor. |
| **26** | Koreksi Presensi | **PASS** | Koreksi presensi resmi mencatat jejak audit dan riwayat revisi JSON. |
| **27** | PDF Rapor | **PASS** | Format cetak dokumen standar fisik TKIT siap cetak dan ekspor. |
| **28** | Pengumuman | **PASS** | Publikasi informasi sekolah ke dashboard dan portal orang tua berjalan. |
| **29** | Notifikasi | **PASS** | Sistem notifikasi in-app untuk pengajuan izin santri aktif. |
| **30** | Foto Profil | **PASS** | Upload foto dengan validasi format dan ukuran gambar. |
| **31** | Gemini AI | **PASS** | Generasi narasi evaluasi santri via `gemini-3.5-flash-lite` stabil. |
| **32** | Health Check | **PASS** | Liveness `/up` dan Readiness `/internal/health` berfungsi 100%. |
| **33** | Responsive | **PASS** | Responsif di semua viewport (320px - 1920px) dengan mobile drawer. |
| **34** | Security | **PASS** | Parameterized query, CSRF protection, dan XSS sanitasi terverifikasi. |
| **35** | Production Build | **PASS** | Kompilasi Vite berhasil dalam 4.30 detik (`manifest.json` tersedia). |
| **36** | Regression Testing | **PASS** | **Seluruh 201 automated tests lulus 100% tanpa kegagalan.** |
