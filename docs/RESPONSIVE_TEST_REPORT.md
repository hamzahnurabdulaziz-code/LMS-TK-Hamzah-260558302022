# LAPORAN PENGUJIAN RESPONSIF & AKSESIBILITAS MULTI-VIEWPORT
**Project:** SIAKAD & LMS TKIT Al-Kautsar | **Acuan Standar UI:** *Modern Web Guidance*  
**Alat Uji Aktual:** Headless Chromium 1248 (`playwright-core`) pada server lokal terisolasi `http://127.0.0.1:8012` pasca `npm run build` terbaru

> **Catatan Kejujuran Lingkungan Alat:**  
> Subagent Chrome DevTools MCP tidak dapat terhubung ke browser Chrome host karena *remote debugging* Chrome (`DevToolsActivePort`) tidak aktif di mesin host. Pengukuran DOM nyata, komputasi bounding-box, event klik, dan metrik viewport tetap dieksekusi menggunakan biner **Chromium 1248** terpasang.

---

## 1. Ringkasan Perbaikan UI/UX & Aksesibilitas

1. **Perbaikan CSS `hidden` vs `flex` pada `#notifDropdown` (`notification-menu.blade.php`):** Saat pengujian Chromium perdana, ditemukan kelas `hidden ... flex` pada `#notifDropdown` menyebabkan panel notifikasi tampil otomatis sebelum diklik akibat urutan spesifisitas `.flex` Tailwind. Konflik telah dihapus dan diverifikasi tertutup awalnya lalu terbuka rapi dalam batas viewport (`boxRight = 1131 <= 1366`).
2. **`[x-cloak]` Global (`resources/css/app.css`):** Ditambahkan aturan `[x-cloak] { display: none !important; }` untuk mencegah *flash of unstyled/hidden content* sebelum Alpine terhidrasi.
3. **Konsistensi Bahasa & Label Form:** Menu profil (`profile-menu.blade.php`) dan sidebar (`navigation.blade.php`) diseragamkan ke Bahasa Indonesia (`Profil Saya`, `Ubah Kata Sandi`, `Keluar`). Form `register.blade.php` disinkronkan dengan backend agar `no_hp` dan `alamat` bersifat opsional serta mendukung opsi `Orang Tua`.
4. **Halaman Rekap Nilai Mobile (`livewire/rekap-nilai/index.blade.php`):** Kolom sticky `Nama Santri` dibatasi hanya aktif di `sm:` ke atas (`sm:sticky sm:left-0`) agar kolom `No` dan `Nama Santri` tidak saling tumpang tindih pada layar `320px`; ditambah petunjuk geser samping, `tabindex="0" role="region"`, `<th scope="col|row">`, dan tombol catatan sentuh (`@click`) menggantikan ketergantungan `title` hover-only.
5. **Login Tab Portal & Eye Toggle:** Tab `Portal Guru` vs `Portal Wali Santri` merespons state aktif `$selectedPortal` dengan atribut `role="tab"` + `aria-selected`, serta tombol eye toggle `password-input.blade.php` memenuhi `type="password"`, `:type`, `aria-label`, dan `:aria-pressed`.

---

## 2. Hasil Pengukuran Multi-Viewport Terobservasi (`33 / 33` Bebas Overflow)

| Peran / Halaman Diuji | `320px` | `360px` | `390px` | `768px` | `1024px` | `1366px` | `1920px` | Status |
|---|---|---|---|---|---|---|---|---|
| **Guest `/login` & Tab/Eye Toggle** | `0 overflow` | — | — | — | — | `PASS` (E2E) | — | `PASS` |
| **Guest `/register`** | — | `0 overflow` | — | — | — | — | — | `PASS` |
| **Admin `/dashboard` + Hamburger Drawer** | `0 overflow` (drawer buka) | `0 overflow` | `0 overflow` | `0 overflow` | `0 overflow` | `0 overflow` | `0 overflow` | `PASS` |
| **Admin `/siswa`** | `0 overflow` | `0 overflow` | `0 overflow` | `0 overflow` | `0 overflow` | `0 overflow` | `0 overflow` | `PASS` |
| **Admin `/jadwal` (CRUD & Modal)** | `0 overflow` | `0 overflow` | `0 overflow` | `0 overflow` | `0 overflow` | `0 overflow` | `0 overflow` | `PASS` |
| **Guru `/rekap-nilai` (Tabel Matriks)** | `scrollWidth=320`, `colOverlap=false` | — | `scrollWidth=390`, `colOverlap=false` | — | — | `PASS` (E2E) | — | `PASS` |
| **Guru Delegasi `/gurus`** | — | `0 overflow` | — | — | — | `PASS` (E2E) | — | `PASS` |
| **Wali Portal (8 halaman `/wali/*`)** | — | — | `8/8` `0 overflow` | — | — | — | — | `PASS` |

**Ringkasan Agregat Chromium (`60 / 60 PASS`):**
- `totalFlows`: `60` *(Guest, Admin, Guru, Guru Delegasi `can_manage_teachers`, Wali Murid)*, `passedFlows`: `60`, `failedFlows`: `[]`
- `viewportChecks`: `33`, `viewportOverflows`: `[]`, `pageErrors`: `[]`, `unexpectedHttpErrors`: `[]`

*Catatan Atribusi: Peningkatan pola popover viewport-aware, tabel responsif, aksesibilitas `<label>`/`aria`, dan kontrol fokus mengikuti pedoman **Modern Web Guidance**.*
