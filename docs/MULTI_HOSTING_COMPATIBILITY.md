# LAPORAN KOMPATIBILITAS MULTI-HOSTING DEPLOYMENT
## SISTEM INFORMASI TKIT AL-KAUTSAR KABUPATEN BEKASI

**Prinsip Arsitektur:** One Core Laravel Application — Multiple Deployment Configurations  
**Tanggal Evaluasi:** 13 November 2026

---

## 1. Ringkasan Evaluasi 8 Target Hosting

| No | Platform / Lingkungan Hosting | Status Evaluasi | Kategori Arsitektur | Kesiapan Operasional |
|:---:|---|:---:|---|---|
| **1** | **Vercel** | **CONFIGURED** | Serverless Edge Function | Siap via `vercel.json` dan `api/index.php`. Cache/views dialihkan ke `/tmp`. Memerlukan basis data MySQL cloud terpisah (Aiven/Supabase). |
| **2** | **Netlify** | **CONFIGURED** | Edge Gateway & Reverse Proxy / Static Host | Netlify tidak menjalankan PHP native. Diimplementasikan via **Opsi B (Reverse Proxy Edge Gateway ke backend Render/Railway)** atau **Opsi A (Static Frontend Demo)**. |
| **3** | **Render** | **CONFIGURED** | Docker Web Service + Managed DB | Siap via `render.yaml` dan multi-stage `Dockerfile`. Mendukung auto-healing via endpoint `/up`. |
| **4** | **Railway** | **CONFIGURED** | Docker Service + MySQL Private Network | Siap via `railway.json` dan `Dockerfile`. Dilengkapi persistent volume untuk foto santri dan rapor. |
| **5** | **VPS Linux (Ubuntu/Debian)** | **VERIFIED (LOCAL/DOCKER READY)** | Nginx + PHP-FPM + MariaDB/MySQL | Arsitektur utama dengan performa tertinggi, kontrol penuh, Let's Encrypt SSL, dan cron scheduler. |
| **6** | **DirectAdmin** | **CONFIGURED** | Apache/LiteSpeed Shared Hosting | Siap via file `.htaccess` root + `public/.htaccess`. Mendukung PHP Selector 8.4+. |
| **7** | **cPanel** | **CONFIGURED** | Apache/LiteSpeed Shared Hosting | Siap via struktur aman terpisah di luar `public_html` atau redirect `.htaccess`. |
| **8** | **Paid Laravel Hosting (Niagahoster, DomaiNesia, Biznet, dll)** | **CONFIGURED** | Cloud VPS / Managed Laravel | Kompatibel penuh selama mendukung PHP 8.4+, ekstensi `pdo_mysql`, `mbstring`, `gd`, `zip`, serta akses SSH/Terminal. |

---

## 2. Rincian Teknis per Platform

### A. Vercel Serverless
- **File:** [`vercel.json`](file:///d:/ProjectTKIT/sistem-informasi-tkit/vercel.json), [`api/index.php`](file:///d:/ProjectTKIT/sistem-informasi-tkit/api/index.php)
- **Solusi Error Terdahulu:** Error `STATIC_BUILD_NO_OUT_DIR` diselesaikan dengan menetapkan `"framework": null` dan memetakan rute statis `/build/(.*)` serta dynamic catch-all ke `api/index.php`.
- **Catatan Filesystem:** Seluruh direktori bersifat read-only kecuali `/tmp`. Session dialihkan ke `cookie` atau `database`, dan compiled views diarahkan ke `/tmp/views`.

### B. Netlify
- **File:** [`netlify.toml`](file:///d:/ProjectTKIT/sistem-informasi-tkit/netlify.toml)
- **Evaluasi Jujur:** Netlify tidak memiliki native PHP runtime. Memaksakan Laravel berjalan di Netlify Functions murni akan menimbulkan inkonsistensi sesi Livewire.
- **Strategi Terbaik:** Netlify Edge Reverse Proxy (Opsi B) meneruskan permintaan ke Render/Railway, sementara Netlify bertindak sebagai CDN dan pelindung DDoS.

### C. Render & Railway (Kontainer Modern)
- **File:** [`Dockerfile`](file:///d:/ProjectTKIT/sistem-informasi-tkit/Dockerfile), [`render.yaml`](file:///d:/ProjectTKIT/sistem-informasi-tkit/render.yaml), [`railway.json`](file:///d:/ProjectTKIT/sistem-informasi-tkit/railway.json)
- **Karakteristik:** Multi-stage build (Node 20 Alpine untuk Vite build, dilanjutkan PHP 8.4-FPM + Nginx di Alpine). Port dinamis diinjeksikan secara otomatis melalui `docker-entrypoint.sh` dengan `storage:link` otomatis dan Laravel Scheduler aktif di `supervisord.conf`.

### D. VPS Linux & Shared Hosting (cPanel / DirectAdmin)
- **File:** [`nginx.conf`](file:///d:/ProjectTKIT/sistem-informasi-tkit/nginx.conf), [`.htaccess`](file:///d:/ProjectTKIT/sistem-informasi-tkit/.htaccess), [`public/.htaccess`](file:///d:/ProjectTKIT/sistem-informasi-tkit/public/.htaccess)
- **Keamanan:** Root `.htaccess` mencegah pengunduhan langsung file `.env`, `composer.json`, dan direktori `app/` atau `storage/logs/`.
