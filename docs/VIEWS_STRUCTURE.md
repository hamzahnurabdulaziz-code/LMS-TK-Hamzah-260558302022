# STRUKTUR FOLDER RESOURCES/VIEWS FINAL
## SISTEM INFORMASI TKIT AL-KAUTSAR KABUPATEN BEKASI

**Versi:** 1.0.0-PROD  
**Tanggal:** 13 November 2026

---

## 1. Peta Direktori `resources/views`

```text
resources/views/
├── layouts/
│   ├── app.blade.php                 # Kerangka utama aplikasi (Authenticated)
│   ├── guest.blade.php               # Kerangka layar autentikasi & publik
│   ├── navigation.blade.php          # Navigasi sidebar terpadu multi-peran
│   └── partials/
│       ├── navbar.blade.php          # Header topbar, brand title & icons
│       ├── sidebar.blade.php         # Delegasi ke navigation sidebar
│       ├── notification-menu.blade.php # Dropdown notifikasi & pengumuman
│       ├── profile-menu.blade.php    # Dropdown profil, password, logout
│       ├── mobile-navigation.blade.php # Bottom navigation bar untuk smartphone
│       ├── footer.blade.php          # Footer informasi sekolah
│       └── alerts.blade.php          # Flash alerts (success, error, validation)
│
├── components/                       # Reusable UI Components
│   ├── badges/
│   │   ├── status.blade.php          # Badge status hadir, sakit, draft, dll
│   │   └── role.blade.php            # Badge peran admin, guru, wali murid
│   ├── cards/
│   │   ├── card.blade.php            # Kontainer kartu standar
│   │   └── stat.blade.php            # Kartu metrik statistik dashboard
│   ├── empty-states/
│   │   └── empty.blade.php           # Placeholder data kosong
│   ├── application-logo.blade.php
│   ├── auth-session-status.blade.php
│   ├── danger-button.blade.php
│   ├── primary-button.blade.php
│   ├── secondary-button.blade.php
│   ├── modal.blade.php
│   └── text-input.blade.php
│
├── livewire/                         # Komponen Reaktif Livewire 4
│   ├── absensi-realtime.blade.php    # Presensi realtime guru
│   ├── ai-asisten-realtime.blade.php # Chat & prompt AI Gemini
│   ├── pengumuman-realtime.blade.php # Papan pengumuman realtime
│   ├── perkembangan-realtime.blade.php # Catatan observasi santri
│   ├── wali-portal-realtime.blade.php # Portal pemantauan wali santri
│   └── wali-surat-izin-ai.blade.php  # Form pengajuan izin santri
│
├── absensi/                          # Halaman Presensi
├── auth/                             # Halaman Login, Register, Reset Password
├── gurus/                            # Halaman CRUD Guru
├── siswa/                            # Halaman CRUD Siswa
├── wali/                             # Halaman Portal Wali Murid
├── kelas/                            # Halaman Rombongan Belajar
├── tahun-ajaran/                     # Halaman Semester & Tahun Ajaran
├── kegiatan/                         # Halaman Kegiatan Pembelajaran
├── penilaian/                        # Halaman Input Skor Penilaian
├── rapor/                            # Halaman Rapor Santri & Format Cetak
├── pengumuman/                       # Halaman Publikasi Informasi
├── laporan/                          # Halaman Rekapitulasi Laporan
├── profile/                          # Halaman Profil Akun & Password
├── ai-asisten/                       # Halaman Asisten AI
├── dashboard.blade.php               # Halaman Dashboard Utama
└── welcome.blade.php                 # Halaman Beranda Publik
```
