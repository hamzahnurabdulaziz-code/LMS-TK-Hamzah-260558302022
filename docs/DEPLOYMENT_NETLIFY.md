# PANDUAN DAN EVALUASI DEPLOYMENT NETLIFY
## SISTEM INFORMASI TKIT AL-KAUTSAR KABUPATEN BEKASI

**Platform Target:** Netlify  
**Status Evaluasi:** TRANSPARENT ARCHITECTURAL EVALUATION & HYBRID CONFIGURATION

---

## 1. Analisis Teknis Netlify dan Ekosistem PHP

Secara arsitektural, **Netlify dibangun khusus untuk arsitektur Jamstack, Edge CDN statis, dan Serverless Functions berbasis JavaScript (Node.js), TypeScript, Go, atau Rust**.

Netlify **TIDAK menyediakan lingkungan runtime PHP-FPM, Apache, atau Nginx bawaan**. Oleh karena itu:
> **Pernyataan Teknis:** Menjalankan monolith Laravel murni secara mandiri 100% langsung di server Netlify tanpa runtime eksternal adalah hal yang secara teknis tidak didukung oleh platform Netlify.

Namun, terdapat dua pendekatan arsitektur profesional yang valid dan teruji untuk memanfaatkan Netlify bagi proyek ini:

---

## 2. Dua Opsi Strategi Deployment Netlify

### Opsi A: Netlify sebagai Static Frontend & Demo Assets CDN
- **Deskripsi:** Netlify digunakan untuk menyajikan halaman landing page profil sekolah, formulir pendaftaran santri statis, dan mendistribusikan seluruh file statis hasil build Vite (`/public/build/`).
- **Keunggulan:** Kecepatan akses ultra-cepat global CDN, SSL otomatis gratis, DDoS shield tak terbatas.
- **Batasan:** Fitur backend dinamis (seperti login guru, perhitungan rapor, dan absensi Livewire) memerlukan backend aktif yang dituju via API.
- **Konfigurasi `netlify.toml` untuk Opsi A:**
  ```toml
  [build]
    publish = "public"
    command = "npm run build"
  ```

---

### Opsi B: Netlify Edge Gateway & Reverse Proxy (Direkomendasikan)
- **Deskripsi:** Netlify berperan sebagai **Reverse Proxy dan Edge Security Gateway** yang berada di garis terdepan (menggunakan domain utama sekolah, misal `tkit-alkautsar.sch.id`), sementara backend Laravel berjalan stabil di platform kontainer seperti **Render, Railway, atau VPS**.
- **Mekanisme Kerja:**
  1. Pengguna membuka `https://tkit-alkautsar.sch.id`.
  2. Netlify Edge menyajikan aset statis (gambar, CSS, JS) langsung dari cache edge Netlify yang sangat cepat.
  3. Seluruh rute aplikasi (`/*`) diteruskan secara transparan (status code 200 HTTP Rewrite) ke server backend Laravel di Render/Railway.
  4. Pengguna melihat domain Netlify tanpa pernah mengetahui URL backend di belakangnya.
- **Diagram Alur Opsi B:**
  ```
  Pengguna (Browser)
          │
          ▼
  [Netlify Edge CDN] ── (File Statis /build/*) ──> Cache Global Netlify
          │
          ▼ (Permintaan Dinamis /*, /login, /rapor, Livewire)
  [Reverse Proxy Netlify (Status 200)]
          │
          ▼
  [Backend Laravel di Render / Railway / VPS] ──> Basis Data MySQL
  ```

---

## 3. Konfigurasi `netlify.toml` untuk Opsi B (Reverse Proxy)

File `netlify.toml` di root proyek telah disiapkan:
```toml
[build]
  publish = "public"
  command = "npm run build"

[build.environment]
  NODE_VERSION = "20"

# Header Keamanan Produksi
[[headers]]
  for = "/*"
  [headers.values]
    X-Frame-Options = "SAMEORIGIN"
    X-Content-Type-Options = "nosniff"
    X-XSS-Protection = "1; mode=block"
    Referrer-Policy = "strict-origin-when-cross-origin"

# Cache Selama 1 Tahun untuk Aset Build Vite
[[headers]]
  for = "/build/*"
  [headers.values]
    Cache-Control = "public, max-age=31536000, immutable"

# Proxy ke Backend Utama (Render / Railway)
# Aktifkan jika backend telah aktif:
# [[redirects]]
#   from = "/*"
#   to = "https://backend-tkit.up.railway.app/:splat"
#   status = 200
#   force = true
#   headers = { X-From = "Netlify-Edge" }
```

---

## 4. Penanganan Sesi, CORS, dan Cookie pada Reverse Proxy

Saat menggunakan Netlify Reverse Proxy (Opsi B):
1. **Domain Cookie:** Karena Netlify melakukan rewrite internal (`status = 200`), browser melihat permintaan berasal dari domain yang sama (Origin sama). Sesi Laravel dan cookie CSRF bekerja mulus tanpa masalah CORS.
2. **Trust Proxies:** Di file `bootstrap/app.php`, Laravel telah dikonfigurasi dengan:
   ```php
   $middleware->trustProxies(at: '*');
   ```
   Hal ini menjamin bahwa IP asli pengguna dan protokol HTTPS diteruskan dengan benar ke Laravel melalui header `X-Forwarded-For` dan `X-Forwarded-Proto`.
