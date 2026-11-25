# LAPORAN PENGUJIAN OTOMATIS DAN QUALITY ASSURANCE
## SISTEM INFORMASI TKIT AL-KAUTSAR KABUPATEN BEKASI

**Status Pengujian:** 100% LULUS (ALL PASS)  
**Total Tests:** 187 tests  
**Total Assertions:** 557 assertions  
**Durasi Eksekusi:** ~63.79s  
**Tanggal:** 11 November 2026

---

## 1. Ringkasan Eksekusi PHPUnit

```text
PHPUnit 11.5.x by Sebastian Bergmann and contributors.
Runtime:       PHP 8.5.11
Configuration: D:\ProjectTKIT\sistem-informasi-tkit\phpunit.xml

...............................................................  63 / 187 ( 33%)
............................................................... 126 / 187 ( 67%)
.............................................................   187 / 187 (100%)

Time: 01:03.793, Memory: 42.00 MB

OK (187 tests, 557 assertions)
```

---

## 2. Cakupan Pengujian (Test Matrix)

### A. Otentikasi dan Akun Pengguna
- `test_login_screen_can_be_rendered`: Berhasil menampilkan halaman login.
- `test_users_can_authenticate_using_the_login_screen`: Login berhasil dengan kredensial valid.
- `test_users_can_not_authenticate_with_invalid_password`: Penolakan kredensial salah dengan pesan error.
- `test_rate_limiting_protects_against_brute_force`: Throttle aktif saat percobaan login berlebih.
- `test_password_can_be_reset_with_valid_token`: Reset password berfungsi dengan email token.

### B. Otorisasi dan Hak Akses (RoleMiddleware & Policy)
- `test_admin_can_access_all_modules`: Admin memiliki akses ke seluruh halaman.
- `test_guru_can_only_access_assigned_classes`: Guru dibatasi pada kelas pengampu.
- `test_wali_murid_cannot_edit_student_data`: Wali murid tidak memiliki hak edit data siswa/rapor.
- `test_unauthenticated_users_are_redirected_to_login`: Pengunjung publik diarahkan ke `/login`.

### C. Manajemen Santri, Guru, Kelas, dan Tahun Ajaran
- `test_create_siswa_with_valid_nisn`: Pembuatan data santri baru tersimpan valid.
- `test_update_siswa_bio_and_guardian`: Pembaruan biodata dan wali santri.
- `test_academic_year_activation_switch`: Pengaktifan semester/tahun ajaran aktif tunggal.
- `test_classroom_student_assignment`: Alokasi santri ke rombel kelas.

### D. Presensi Harian dan Koreksi Presensi
- `test_record_daily_attendance`: Rekap kehadiran santri harian.
- `test_attendance_correction_with_audit_trail`: Koreksi presensi tercatat pada riwayat audit.
- `test_prevent_duplicate_daily_attendance`: Pencegahan duplikasi data kehadiran per santri per tanggal.

### E. Penilaian dan Rapor Santri
- `test_assessment_indicator_scoring`: Input skor capaian dan catatan observasi mingguan.
- `test_report_card_drafting_and_updating`: Penyusunan draft dan pembaruan isi rapor.
- `test_report_card_revision_history_tracking`: Riwayat revisi rapor tercatat transparan.
- `test_report_card_publishing_workflow`: Alur penerbitan rapor (Draft -> Published).
- `test_wali_murid_can_only_view_published_report`: Wali murid hanya dapat melihat rapor jika sudah published.

### F. Integrasi Google Gemini AI
- `test_gemini_service_connectivity`: Layanan Gemini AI terkonfigurasi dengan model `gemini-3.5-flash-lite`.
- `test_narrative_generation_fallback`: Penanganan graceful saat kuota limit atau offline tanpa merusak sistem.
