# STRUKTUR DATABASE MYSQL 8.4 — LMS TKIT AL-KAUTSAR

- **Engine:** MySQL `8.4.9 LTS` (`InnoDB`, `utf8mb4`, `utf8mb4_unicode_ci`)
- **Total Migrasi:** 24 file migrasi (`0001_01_01_000000` s.d. `2026_12_02_000002`), seluruhnya `[Ran]`
- **Total Tabel:** `34` tabel (termasuk `siswa_invites` baru untuk undangan Wali Murid aman)

## Pemisahan Database MySQL
| Database | Koneksi | Peruntukan |
|---|---|---|
| `sistem_informasi_tkit` | `mysql` | Database operasional sekolah |
| `sistem_informasi_tkit_production` | `mysql_production` | Instalasi produksi bersih (`ProductionSeeder`, 0 dummy) |
| `sistem_informasi_tkit_demo` | `mysql_demo` | Lingkungan demo sintetis terisolasi (`DemoSeeder`) |
| `sistem_informasi_tkit_testing` | `mysql_testing` | Database PHPUnit otomatis (`tests/TestCase.php` menolak DB produksi/operasional) |

## Penguatan Constraint & Integritas Historis (Migrasi `2026_12_02_000002`)
- **UNIQUE Constraints:**
  - `absensis_siswa_tanggal_unique` (`siswa_id`, `tanggal`) — mencegah presensi ganda harian.
  - `siswa_wali_murid_unique` (`wali_murid_id`, `siswa_id`) — mencegah duplikat tautan Wali-Santri.
  - `notifikasis_wali_pengumuman_unique` (`wali_murid_id`, `pengumuman_id`) — menjamin deduplikasi broadcast pengumuman.
  - `siswa_invites.token_hash` (`UNIQUE`, 64 char SHA-256).
- **Composite Indexes:** `absensis(tanggal, status_hadir)`, `notifikasis(wali_murid_id, dibaca_pada)`, `notifikasis(user_id, dibaca_pada)`, `pengumumans(status, is_active, tanggal_publish)`, `perkembangan_siswas(siswa_id, tanggal)`, `kegiatans(kelas_id, tahun_ajaran_id, semester)`.
- **Proteksi Riwayat Akademik (`ON DELETE RESTRICT`):** Foreign key pada `rapor_siswas(siswa_id, kelas_id)`, `penilaian_siswas(siswa_id, kegiatan_id)`, `kegiatans(kelas_id, guru_id)`, `absensis(siswa_id)`, dan `perkembangan_siswas(siswa_id)` menggunakan `RESTRICT` agar penghapusan master data tidak pernah menghapus histori rapor, nilai, atau absensi secara destruktif.
