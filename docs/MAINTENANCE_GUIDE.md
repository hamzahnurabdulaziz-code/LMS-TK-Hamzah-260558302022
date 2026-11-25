# PANDUAN PEMELIHARAAN SISTEM JANGKA PANJANG
## SISTEM INFORMASI TKIT AL-KAUTSAR KABUPATEN BEKASI

**Tujuan:** Menjaga Keandalan, Stabilitas & Kecepatan Respons Sistem  
**Tanggal:** 11 November 2026

---

## 1. Mode Pemeliharaan Aman (Maintenance Mode)

Ketika melakukan pembaruan besar pada jam operasional sekolah, aktifkan maintenance mode dengan bypass secret:
```bash
# Aktifkan mode maintenance dengan secret key
php artisan down --secret="rahasia-admin-tkit-2026" --render="errors.503"

# Akses khusus administrator untuk verifikasi:
# Buka di browser: https://tkit-alkautsar.sch.id/rahasia-admin-tkit-2026

# Setelah pembaruan selesai, nonaktifkan kembali:
php artisan up
```

---

## 2. Pemeliharaan Rutin Mingguan & Bulanan

### A. Pembersihan Cache dan Log Kedaluwarsa
```bash
# Bersihkan cache framework
php artisan cache:clear
php artisan route:clear
php artisan view:clear
php artisan config:clear

# Hapus log usang (simpan log 14 hari terakhir)
find storage/logs/ -type f -name "*.log" -mtime +14 -exec rm {} \;
```

### B. Optimasi Ulang Performa Produksi
```bash
php artisan optimize
php artisan view:cache
```

### C. Pemangkasan Log Audit & Sesi Usang
```bash
# Hapus session database yang telah kedaluwarsa
php artisan auth:clear-resets
```

---

## 3. Pemantauan Kuota dan Kesehatan Integrasi AI Gemini

- **Model Aktif:** `gemini-3.5-flash-lite` (hemat kuota, latensi rendah, ideal untuk generasi evaluasi santri).
- **Monitoring Konsumsi Token:**
  - Buka Google Cloud Console > APIs & Services > Gemini API.
  - Pantau metric Request Count, Errors, dan Latency.
- **Strategi Graceful Fallback:** Jika kuota API habis atau ada gangguan konektivitas, sistem secara otomatis memberikan notifikasi tanpa memutus aliran input rapor guru. Guru dapat tetap menyimpan draf nilai manual.

---

## 4. Pembaruan Paket Dependensi Berkala (Security Patches)

Setiap 3 atau 6 bulan, periksa celah keamanan dependensi baru:
```bash
# Periksa audit composer
composer audit

# Periksa audit npm
npm audit

# Uji pembaruan minor secara aman
composer update --dry-run
```
Selalu jalankan `php artisan test` di lingkungan staging sebelum menerapkan pembaruan ke server produksi.
