# LAPORAN INTEGRITAS BASIS DATA
## SISTEM INFORMASI TKIT AL-KAUTSAR KABUPATEN BEKASI

**Status Basis Data:** INTACT, CONSISTENT & TRANSACTION-SAFE  
**Tanggal:** 11 November 2026

---

## 1. Prinsip Utama Pengelolaan Basis Data

Sesuai instruksi mutlak:
- **Dilarang keras menjalankan perintah destruktif** (`migrate:fresh`, `db:wipe`, `migrate:reset`) pada basis data operasional sekolah.
- Seluruh data siswa, guru, wali murid, kelas, tahun ajaran, catatan kehadiran, indikator capaian, dan rapor harus tetap terjaga secara permanen.

---

## 2. Struktur Relasional Inti

1. **`users`:** Akun pengguna (`id`, `name`, `email`, `role`, `password`, `created_at`).
2. **`gurus`:** Profil tenaga pendidik (`id`, `user_id`, `nip`, `nama`, `no_hp`, `status_aktif`).
3. **`siswas`:** Profil santri (`id`, `nisn`, `nama`, `kelas_id`, `wali_murid_id`, `jenis_kelamin`, `tanggal_lahir`, `status_aktif`).
4. **`wali_murids`:** Data orang tua/wali (`id`, `user_id`, `nama`, `no_telepon`, `pekerjaan`, `alamat`).
5. **`kelas`:** Rombongan belajar (`id`, `nama_kelas`, `tingkat`, `guru_id`, `tahun_ajaran_id`, `kapasitas`).
6. **`tahun_ajarans`:** Periode akademik (`id`, `tahun`, `semester`, `is_active`).
7. **`presensis`:** Rekap kehadiran santri harian (`id`, `siswa_id`, `tanggal`, `status`, `keterangan`).
8. **`penilaians`:** Indikator penilaian mingguan/bulanan (`id`, `siswa_id`, `indikator_id`, `skor`, `catatan_observasi`).
9. **`rapor_siswas`:** Rapor semester santri (`id`, `siswa_id`, `kelas_id`, `tahun_ajaran_id`, `status`, `catatan_wali_kelas`, `riwayat_revisi`, `is_locked`).
10. **`audit_logs`:** Jejak riwayat mutasi data (`id`, `user_id`, `action`, `model_type`, `model_id`, `payload`, `ip_address`).

---

## 3. Keamanan Transaksi (Transactional Integrity)

Seluruh operasi pembaruan multi-tabel dibungkus di dalam blok `DB::transaction()`:
- **Pembaruan Rapor & Koreksi Presensi:**
  ```php
  DB::transaction(function () use ($rapor, $validatedData) {
      // 1. Simpan perubahan atribut rapor
      $rapor->update($validatedData);
      
      // 2. Catat riwayat koreksi presensi dan riwayat revisi
      $rapor->catatRevisi(auth()->user(), $validatedData['alasan_revisi'] ?? 'Pembaruan data');
      
      // 3. Tulis jejak audit log permanen
      AuditLog::catat(auth()->user(), 'update_rapor', $rapor);
  });
  ```
- **Jaminan:** Jika terjadi kegagalan jaringan atau server crash di tengah proses, seluruh perubahan dibatalkan secara otomatis (Rollback) sehingga tidak ada data yang berada dalam kondisi parsial/inkonsisten.

---

## 4. Indeks Performa

Indeks telah diterapkan pada kolom kunci yang sering dicari:
- `siswas(nisn)`: Pencarian unik santri.
- `siswas(kelas_id)`: Filter santri per rombel.
- `presensis(siswa_id, tanggal)`: Optimasi query rekap kehadiran bulanan/semester.
- `rapor_siswas(siswa_id, tahun_ajaran_id)`: Optimasi pencarian rapor santri per semester.
- `audit_logs(user_id, created_at)`: Optimasi filter log audit admin.
