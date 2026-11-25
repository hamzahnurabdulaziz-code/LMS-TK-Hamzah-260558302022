# DOKUMENTASI KOMPONEN UI REUSABLE (COMPONENT STRUCTURE)
## SISTEM INFORMASI TKIT AL-KAUTSAR KABUPATEN BEKASI

**Status:** REUSABLE & MODULAR  
**Tanggal:** 13 November 2026

---

## 1. Daftar Komponen UI Reusable

### A. Badges (`resources/views/components/badges/`)
- **`status.blade.php`:** Menampilkan status kehadiran atau dokumen dengan warna tematik islami modern.
  - Penggunaan: `<x-badges.status status="hadir" />`
  - Varian: `hadir` (emerald), `sakit` (amber), `izin` (blue), `alpa` (rose), `published` (emerald), `draft` (slate), `BSB`, `BSH`, `MB`, `BB`.
- **`role.blade.php`:** Menampilkan peran pengguna.
  - Penggunaan: `<x-badges.role role="guru" />`

### B. Cards (`resources/views/components/cards/`)
- **`card.blade.php`:** Kontainer kartu serbaguna dengan slot header, body, dan footer.
- **`stat.blade.php`:** Kartu metrik ringkasan angka statistik untuk dashboard.
  - Penggunaan: `<x-cards.stat title="Total Santri" value="124" color="emerald" icon="🎒" />`

### C. Empty States (`resources/views/components/empty-states/`)
- **`empty.blade.php`:** Menampilkan placeholder visual ketika data tabel/pencarian kosong.
  - Penggunaan: `<x-empty-states.empty title="Belum Ada Rapor" description="Silakan buat draf rapor terlebih dahulu." />`
