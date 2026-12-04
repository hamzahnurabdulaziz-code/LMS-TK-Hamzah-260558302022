# STRUKTUR DAN KEAMANAN ROUTING (ROUTING STRUCTURE)
## SISTEM INFORMASI TKIT AL-KAUTSAR KABUPATEN BEKASI

**Status:** AUDITED, SECURED & PRODUCTION-READY  
**Tanggal:** 13 November 2026

---

## 1. Pengelompokan Rute Berbasis Peran

File `routes/web.php` dikelompokkan dengan isolasi middleware ketat:

1. **Rute Publik / Tamu:**
   - `/`: Pengalihan pintar (ke `/dashboard` jika login, ke `/login` jika belum).
   - `/login`, `/register`, `/undangan-guru/{token}`: Login ter-rate-limit, registrasi khusus Wali Murid dengan undangan token SHA-256, dan aktivasi akun guru. (`demo-login` telah dihapus demi keamanan produksi.)
2. **Rute Umum Terotentikasi (`auth`):**
   - `/dashboard`: Dashboard multi-peran.
   - `/profile`: Pengaturan akun dan pergantian email bertanda tangan.
   - `/change-password`: Pergantian kata sandi dengan verifikasi password lama.
   - `/pengumuman`: Papan informasi sekolah.
3. **Rute Khusus Tenaga Pendidik & Admin (`role:guru,admin`):**
   - Manajemen Guru (`/gurus`)
   - Manajemen Siswa (`/siswa`)
   - Tahun Ajaran & Kelas (`/tahun-ajaran`, `/kelas`)
   - Absensi Siswa (`/absensi`)
   - Kegiatan & Penilaian (`/kegiatan`, `/penilaian`, `/rekap-nilai`)
   - Rapor Siswa (`/rapor`)
   - AI Asisten Guru (`/ai-asisten`)
4. **Rute Khusus Wali Murid (`role:wali_murid,admin`):**
   - Data Anak (`/wali/anak`)
   - Presensi Anak (`/wali/absensi`)
   - Permohonan Izin Sakit (`/wali/kirim-izin`)
   - Rapor Santri Published (`/wali/rapor`)
5. **Rute Pemantauan Sistem (Monitoring):**
   - `/up`: Liveness probe bawaan Laravel.
   - `/internal/health`: Deep readiness probe dengan proteksi token dan role admin (`throttle:60,1`).
