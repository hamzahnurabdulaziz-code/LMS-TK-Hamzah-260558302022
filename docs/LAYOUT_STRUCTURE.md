# STRUKTUR DAN KONSOLIDASI SISTEM LAYOUT
## SISTEM INFORMASI TKIT AL-KAUTSAR KABUPATEN BEKASI

**Status:** CONSOLIDATED & MODULAR  
**Tanggal:** 13 November 2026

---

## 1. Konsolidasi `resources/views/layouts/app.blade.php`

Sebelum refactoring, file `app.blade.php` memiliki panjang 479 baris yang mencampurkan kerangka HTML, navbar, notifikasi dropdown, user dropdown, flash alerts, slot konten, footer, bottom mobile navigation, dan skrip JavaScript dalam satu file monolitik.

Setelah refactoring:
- **Ukuran:** Berkurang dari 479 baris menjadi 199 baris.
- **Pemisahan Modul:** Setiap komponen tampilan bersama diekstrak ke subdirektori `resources/views/layouts/partials/`:
  1. `navbar.blade.php` (Header, Brand, Hamburger)
  2. `sidebar.blade.php` (Navigasi samping responsif)
  3. `notification-menu.blade.php` (Menu notifikasi dan pengumuman)
  4. `profile-menu.blade.php` (Menu pengguna, ganti password, logout)
  5. `alerts.blade.php` (Pemberitahuan sukses, error, dan validasi)
  6. `footer.blade.php` (Hak cipta dan identitas sekolah)
  7. `mobile-navigation.blade.php` (Navigasi bawah khusus layar sentuh/smartphone)

---

## 2. Struktur Guest Layout (`layouts/guest.blade.php`)

Digunakan khusus untuk halaman tanpa otentikasi (Guest/Publik):
- Halaman Login (`/login`)
- Halaman Registrasi (`/register`)
- Halaman Lupa Password (`/forgot-password`)
- Halaman Reset Password (`/reset-password`)
- Halaman Verifikasi Email (`/verify-email`)

Mencegah pemuatan sidebar dashboard atau menu internal pada layar publik, menjamin keamanan dan kenyamanan tampilan.
