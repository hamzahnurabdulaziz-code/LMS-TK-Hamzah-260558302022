# Panduan Pengelolaan Tenaga Pendidik (Guru) — Sistem Informasi TKIT Al-Kautsar

Dokumen ini menjadi panduan resmi bagi **Administrator Sekolah** dan **Koordinator SDM** untuk mengelola data Guru secara mandiri tanpa membuka source code atau mengedit database secara manual.

## 1. Akses Halaman Data Tenaga Pendidik
- **URL:** `http://<domain-sekolah>/gurus`
- **Hak Akses:**
  - **Administrator:** Akses penuh (Tambah, Edit, Atur Wali Kelas, Riwayat Mengajar, Import/Export Excel, Cetak PDF, Undangan Email, Nonaktifkan, Arsipkan, Aktifkan Kembali, Delegasi Koordinator SDM, serta Hapus Permanen bersyarat).
  - **Guru Koordinator SDM (`can_manage_teachers = true`):** Dapat melihat, menambah, mengedit, mengatur wali kelas, import/export Excel, mengundang akun, menonaktifkan, mengarsipkan, dan mengaktifkan kembali (tanpa hak menghapus permanen atau mengatur permission Admin).
  - **Guru Biasa:** Dapat melihat daftar guru aktif dan memperbarui profil miliknya sendiri.
  - **Wali Murid:** Ditolak penuh dari pengelolaan data Guru.

## 2. Membaca Kartu Statistik & Tab Status
Empat kartu statistik di bagian atas dihitung secara langsung (*real-time*) dari database **MySQL**:
1. **Total Guru:** Seluruh data guru tersimpan (`Aktif + Tidak Aktif + Arsip`).
2. **Guru Aktif:** Tenaga pendidik berstatus `aktif`.
3. **Wali Kelas:** Guru aktif yang saat ini menjabat sebagai wali kelas pada Tahun Ajaran aktif.
4. **Nonaktif / Arsip:** Tenaga pendidik berstatus `tidak_aktif` atau `arsip`.

Tab navigasi di atas tabel memungkinkan penyaringan cepat (`Guru Aktif`, `Tidak Aktif`, `Arsip Guru`, `Semua Data`), dilengkapi pencarian nama/NIP/email, filter Jabatan, filter Kelas, filter Tahun Ajaran, serta pengurutan kolom.

## 3. Menambah Guru Baru & Mengirim Undangan Akun
1. Klik **+ Tambah Guru Baru** (`/gurus/create`).
2. Isi data wajib (**Nama Lengkap & Gelar**, **Jenis Kelamin**, **Jabatan**) serta data opsional (**NIP** — boleh dikosongkan tanpa konflik duplikat, **Email**, **Nomor HP** disimpan sebagai teks, **Tanggal Mulai Mengajar**, **Penugasan Wali Kelas** & **Tahun Ajaran**, serta **Foto Profil** format JPG/PNG/WEBP maks 2 MB).
3. Centang **Kirim undangan pembuatan akun melalui email** bila ingin Guru mengaktifkan akunnya sendiri:
   - Sistem membuat akun dengan peran `guru` (tidak pernah otomatis menjadi `admin`) dan status `Menunggu Aktivasi`.
   - Tautan undangan dikirim dengan token acak yang di-hash SHA-256, berlaku **48 jam**, dan hanya dapat dipakai **1 kali**.
   - Jika email gagal terkirim karena gangguan SMTP, data Guru **tetap tersimpan** dan Anda dapat menekan tombol **Kirim Undangan Akun** pada menu aksi tiga titik (`⋮`) atau halaman Detail Guru (`/gurus/{id}`).

## 4. Edit Data, Penugasan Wali Kelas & Riwayat Mengajar
- **Edit Guru (`/gurus/{id}/edit`):** Validasi keunikan NIP dan Email otomatis mengabaikan data Guru yang sedang diedit. Perubahan profil **tidak mereset kata sandi** pengguna. Perubahan email pada akun terverifikasi akan mengirimkan tautan verifikasi ke alamat baru terlebih dahulu.
- **Atur Wali Kelas & Riwayat Mengajar (`/gurus/{id}/riwayat-mengajar`):** Setiap penugasan wali kelas dicatat per `tahun_ajaran_id` di tabel `riwayat_mengajar_gurus`. Pergantian tahun ajaran atau mutasi wali kelas **tidak menimpa histori tahun ajaran sebelumnya**.

## 5. Menu Aksi Tiga Titik (`⋮`) & Pengelolaan Status
Pada setiap baris Guru tersedia menu tiga titik (`⋮`) dengan opsi sesuai status & izin pengguna:
- **Nonaktifkan Guru:** Mengeluarkan Guru dari daftar aktif, mewajibkan pengalihan atau pelepasan tugas jika masih menjadi Wali Kelas aktif, memutus seluruh sesi login aktif di tabel `sessions`, serta menolak login baru sambil mempertahankan seluruh histori absensi, penilaian, observasi, dan rapor.
- **Arsipkan Guru:** Memindahkan data Guru lama/pensiun ke tab **Arsip Guru** (`status = arsip`) tanpa menghapus catatan akademik historis.
- **Aktifkan Kembali:** Mengembalikan Guru berstatus `tidak_aktif` atau `arsip` menjadi `aktif`.
- **Hapus Permanen (Khusus Admin):** Hanya diizinkan apabila Guru tersebut belum memiliki relasi historis (`kelas`, `absensi`, `penilaian`, `perkembangan`, `kegiatan`, `rapor`, `pengumuman`, `laporan`, atau `audit log`). Pemeriksaan relasi diulang dalam transaksi database (`LOCK FOR UPDATE`) untuk mencegah *race condition*.

## 6. Tindakan Massal (*Bulk Actions*)
Administrator atau Koordinator SDM dapat mencentang beberapa baris Guru sekaligus untuk melakukan:
- **Nonaktifkan Terpilih** (ditolak per baris apabila Guru masih menjadi Wali Kelas aktif).
- **Arsipkan Terpilih**.
- **Export Terpilih (.xlsx)**.
*(Sistem sengaja tidak menyediakan tombol "Hapus Semua" demi perlindungan data sekolah.)*

## 7. Import Excel, Export Excel & Cetak PDF
- **Import Excel (`/gurus/import`):**
  1. Unduh template resmi via **Download Template Excel (.xlsx)**.
  2. Isi kolom: `Nama Lengkap | NIP | Jenis Kelamin | Email | Nomor HP | Jabatan | Tanggal Mulai Mengajar`.
  3. Unggah file `.xlsx` atau `.csv` (maks 5 MB; file `.xlsm`/macro dan file ZIP berlebih otomatis ditolak).
  4. Periksa tabel **Preview & Validasi Data** untuk mendeteksi duplikasi internal file maupun duplikasi terhadap MySQL.
  5. Klik **Konfirmasi & Import** — seluruh proses berjalan *all-or-nothing* dalam satu transaksi database.
- **Export Excel (`/gurus-export`):** Mengikuti filter aktif tab/pencarian/seleksi, menghasilkan file `.xlsx` rapi tanpa kolom rahasia (`password`/`token`), serta memberi prefix teks aman terhadap karakter formula (`=`, `+`, `-`, `@`).
- **Cetak Rekap Guru (`/gurus-pdf` & `/laporan/guru`):** Menghasilkan dokumen PDF standar (`%PDF-1.4`) maupun tampilan siap cetak.
