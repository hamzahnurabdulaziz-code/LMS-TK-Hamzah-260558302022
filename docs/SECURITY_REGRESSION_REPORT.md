# LAPORAN REGRESI KEAMANAN & ISOLASI HAK AKSES
**Project:** SIAKAD & LMS TKIT Al-Kautsar | **Branch:** `fix/mentor-audit-remediation`

---

## 1. Penutupan Seluruh Subtemuan Keamanan Mentor (`SEC-01` s.d. `SEC-03`)

| Kode | Tingkat | Masalah Teridentifikasi | Kontrol Keamanan yang Diterapkan | Verifikasi Pengujian |
|---|---|---|---|---|
| **SEC-01** | High | Kebocoran & mutasi silang `notifikasis.user_id` antara Guru/Admin pembuat dan Wali penerima | Penghapusan fallback `?? Auth::id()`, filter target wali `terverifikasi` di `PengumumanService`, scoping mutlak `Notifikasi::ownedBy($user)` di seluruh reader/bulk action, isolasi cache per `user_id` (`header_notif_u_{id}`), plus migrasi idempoten data legacy | `MentorAuditRemediationTest::test_bug01...` (PASS) |
| **SEC-02A** | Medium | Bypass `Kelas::authorizedIdsFor(null)` & absensi lintas kelas | `Kelas::authorizedIdsFor(?User $user)` mengembalikan `[]` bila `$user === null` (hanya `null` untuk admin aktif); `AttendanceService` & `Absensi\Index` melakukan otorisasi kelas | `SecurityRegressionMatrixTest` (PASS) |
| **SEC-02B** | Medium | `Penilaian\Riwayat` & `RaporPolicy` lintas kelas/status nonaktif | `Penilaian\Riwayat` membatasi query ke `kegiatan.kelas_id` kelas terotorisasi; `RaporPolicy` memeriksa `isAccountActive()` & profil guru aktif | `SecurityRegressionMatrixTest` (PASS) |
| **SEC-02C** | Medium | `AiAsistenRealtime` memuat semua santri & kirim ke AI tanpa cek kelas | Dropdown santri disaring `authorizedIdsFor()`; `simpanPengumuman()` mengecek `canTargetClass`; `PerkembanganRealtime::rapikanDenganAi()` mengecek `authorizeClassAccess`; `saveApiKey` khusus Admin | `SecurityRegressionMatrixTest` & `LivewireAndAiTest` (PASS) |
| **SEC-02D** | Medium | Ekspor/PDF daftar guru terbuka tanpa hak `export` | `LaporanAction::guru()` & `GuruAction::downloadPdf()` menegakkan `Gate::authorize('export', Guru::class)` di baris pertama sebelum query/audit log | `SecurityRegressionMatrixTest::test_cross_class_idor...` (PASS) |
| **SEC-02E** | Medium | Guru biasa dapat mengakses santri tanpa kelas (`kelas_id === null`) | `SiswaPolicy` hanya mengizinkan Admin atau guru delegasi berwenang membuka santri tanpa penempatan rombel | `SecurityRegressionMatrixTest` (PASS) |
| **SEC-02F** | Medium | `isAccountActive()` & `(int)` cast tidak seragam di Policy | Seluruh 7 Policy (`GuruPolicy`, `KegiatanPolicy`, `KelasPolicy`, `PenilaianPolicy`, `RaporPolicy`, `SiswaPolicy`, `TahunAjaranPolicy`) & `PerkembanganSiswa::authorizeClassAccess` diseragamkan | `SecurityRegressionMatrixTest` (PASS) |
| **SEC-03A** | Low | Bypass `HealthCheckAction` & eksposur detail diagnostik | Cek `isAccountActive()` admin, wajib `X-Monitoring-Secret` (`hash_equals`) saat token disetel, hilangkan eksposur path/driver internal mentah | `SystemHealthAndMonitoringTest` & `SecurityRegressionMatrixTest` (PASS) |
| **SEC-03B** | Low | `demoLogin()` hanya andalkan nama DB | Tambah flag eksplisit `config('school.demo_mode')` (`DEMO_MODE=false` di `.env.production.example`), cek `environment(['local','testing'])`, blokir DB `sistem_informasi_tkit_production`, & cek `isAccountActive()` | `SecurityRegressionMatrixTest::test_production_blocks_demo_login...` (PASS) |
| **SEC-03C** | Low | Header CSP, HSTS & batas Livewire temp upload | Tambah `object-src 'none'`, `Strict-Transport-Security` saat HTTPS, & batas `temporary_file_upload.rules` `10MB` tanpa merusak interaksi Alpine/Livewire maupun pesan penolakan `.xlsm` | `SecurityHeadersMiddleware`, `TeacherManagementCompleteSystemTest::test_36` (PASS) |
| **SEC-03D** | Low | `can_manage_teachers` ada di `Guru::$fillable` & default skema `users.role` bernilai `'admin'` | Dikeluarkan dari `$fillable`; hanya dapat di-set oleh Administrator via `forceFill` di `GuruManagementService`; default `User::booted()` & kolom `users.role` dikeraskan ke `'wali_murid'` | `SecurityRegressionMatrixTest` & `MentorAuditRemediationTest` (PASS) |
| **AF-SEC-03E** | Medium | Kebocoran path server lintas platform (`Windows \`, `Linux /`, `UNC \\`) di `BackupLog::getFileNameAttribute()`, JSON model, dan `AuditMonitor` (pada Linux `basename('C:\...')` tidak memecah `\`) | `PathSanitizer::safeBasename()` + `PathSanitizer::redactSensitivePaths()` lintas OS; `BackupLog::$hidden = ['file_path', 'error_message']`; transformasi aman `AuditMonitor::render()` | `PathSanitizerTest` & `MentorAuditRemediationTest` (HTML + Livewire snapshot + HTTP GET `/audit-monitoring` PASS) |

---

## 2. Matriks Uji Negatif Antar Peran (`SecurityRegressionMatrixTest` & Suite Terkait)

- **Aktor Uji Sintetis:** `Admin`, `Guru Kelas A`, `Guru Kelas B`, `Guru Delegasi SDM`, `Guru Arsip/Nonaktif`, `Wali Santri A`, `Wali Santri B`, dan `Guest`.
- **Hasil Pengujian Negatif:**
  - Guru A akses/edit/hapus Siswa, Kelas, Penilaian, Perkembangan, Rapor, dan Ekspor Laporan Kelas B -> **`403 Forbidden`**
  - Guru A akses `/laporan/guru` & `/gurus-pdf` -> **`403 Forbidden`**
  - Wali A lihat/cetak Rapor Anak B, ajukan Surat Izin untuk Anak B (`WaliMuridAction::kirimIzin`), atau hapus Notifikasi Wali B -> **`403 Forbidden`**
  - Pengunjung mengirim `role=admin` saat `/register` atau mengisi `can_manage_teachers=true` via `$fillable` -> **Ditolak (`ValidationException` / diabaikan `$fillable`)**
  - Guru biasa & Guru Delegasi (`can_manage_teachers`) mengakses rute Admin eksklusif (`setup.index`, `kelas.promosi`, `kategori-kegiatan.index`, `system.audit`, `settings.index`, `wali-management.index`) -> **Ditolak (`403 Forbidden` / redirect blokir); Guru Delegasi tetap dapat mengelola `/gurus*` & `/pengumuman`**
  - Guru berstatus `arsip` mengakses endpoint terproteksi -> **Sesi diinvalidasi & diarahkan keluar ke `/login`**
  - Upload berkas `.php` (disamarkan ke input foto) & macro `.xlsm` -> **Ditolak dengan pesan validasi eksplisit**
  - `composer audit` & `npm audit` -> **`0` advisory kerentanan diketahui**, Repo Doctor -> **`0` temuan deterministik**.
