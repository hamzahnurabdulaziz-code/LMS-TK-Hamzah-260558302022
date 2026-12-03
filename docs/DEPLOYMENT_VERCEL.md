# PANDUAN DEPLOYMENT KE VERCEL
## SISTEM INFORMASI TKIT AL-KAUTSAR KABUPATEN BEKASI

**Platform Target:** Vercel Serverless  
**Runtime:** `vercel-php@0.8.0` (PHP `8.4`)  
**Status Evaluasi:** CONFIGURED (Dengan Batasan Serverless: Tanpa Storage Persisten & Wajib MySQL Cloud Eksternal)

---

## 1. Arsitektur Serverless Vercel untuk Laravel

Vercel adalah platform cloud edge yang mengeksekusi kode dalam bentuk **Serverless Functions** (AWS Lambda di latar belakang).
Karakteristik penting Vercel:
1. **Filesystem Read-Only:** Kecuali direktori temporer `/tmp`, seluruh filesystem tidak dapat ditulis saat runtime.
2. **Stateless:** Sesi berbasis file lokal di server akan hilang antar request.
3. **Frontend Compilation:** Vite assets harus dikompilasi sebelum dideploy atau melalui build pipeline.

---

## 2. Analisis dan Solusi Masalah `STATIC_BUILD_NO_OUT_DIR`

### Akar Masalah:
Saat Vercel mendeteksi `package.json`, Vercel mengasumsikan proyek ini adalah Static Single Page Application (SPA) dan mencari direktori output statis seperti `dist` atau `out`. Ketika direktori tersebut tidak ditemukan, Vercel memunculkan error `STATIC_BUILD_NO_OUT_DIR`.

### Solusi Permanen:
1. **Tetapkan `"framework": null` pada `vercel.json`:**
   Menghindari Vercel menebak-nebak tipe proyek sebagai static frontend.
2. **Gunakan Serverless Bridge `api/index.php`:**
   Mengarahkan seluruh permintaan dinamis ke handler PHP serverless.
3. **Alihkan Seluruh Path Cache & Storage ke `/tmp`:**
   Handler `api/index.php` dan `vercel.json` mengarahkan `LARAVEL_STORAGE_PATH` ke `/tmp/storage` serta cache Laravel ke `/tmp` agar Laravel tidak menulis ke direktori read-only:
   ```json
   "env": {
     "LARAVEL_STORAGE_PATH": "/tmp/storage",
     "VIEW_COMPILED_PATH": "/tmp/storage/framework/views",
     "APP_CONFIG_CACHE": "/tmp/config.php",
     "APP_EVENTS_CACHE": "/tmp/events.php",
     "APP_PACKAGES_CACHE": "/tmp/packages.php",
     "APP_ROUTES_CACHE": "/tmp/routes.php",
     "APP_SERVICES_CACHE": "/tmp/services.php",
     "CACHE_STORE": "array",
     "SESSION_DRIVER": "cookie",
     "LOG_CHANNEL": "stderr"
   }
   ```
   > **Catatan Storage & SSL Database:** `/tmp` pada Vercel bersifat sementara per instance serverless. Untuk produksi penuh (upload foto profil, santri, PDF pengumuman, backup), konfigurasikan object storage eksternal (`FILESYSTEM_DISK=s3` atau Cloudflare R2) serta set `MYSQL_ATTR_SSL_CA` apabila MySQL cloud mewajibkan TLS.

---

## 3. Struktur Konfigurasi `vercel.json`

File `vercel.json` di root direktori telah dikonfigurasi:
```json
{
  "version": 2,
  "framework": null,
  "buildCommand": "npm run build",
  "outputDirectory": "public",
  "functions": {
    "api/index.php": {
      "runtime": "vercel-php@0.8.0"
    }
  },
  "routes": [
    {
      "handle": "filesystem"
    },
    {
      "src": "/build/(.*)",
      "dest": "/build/$1"
    },
    {
      "src": "/(.*)",
      "dest": "/api/index.php"
    }
  ]
}
```

---

## 4. Langkah-Langkah Deployment ke Vercel

### Langkah 1: Persiapan Asset Frontend
Sebelum melakukan commit dan deploy, pastikan asset Vite sudah terkompilasi:
```bash
npm run build
```

### Langkah 2: Setup Basis Data Cloud
Karena Vercel tidak menyediakan MySQL internal, gunakan basis data cloud:
- **Aiven MySQL** (Free tier)
- **Supabase / Neon** (Jika menggunakan PostgreSQL)
- **PlanetScale / Railway MySQL / TiDB Cloud**

### Langkah 3: Konfigurasi Environment Variables di Vercel Dashboard
Masuk ke menu **Project Settings > Environment Variables** di Vercel dan tambahkan:
- `APP_KEY`: *[Nilai APP_KEY dari .env]*
- `APP_ENV`: `production`
- `APP_DEBUG`: `false`
- `APP_URL`: `https://nama-project-anda.vercel.app`
- `DB_CONNECTION`: `mysql`
- `DB_HOST`: `[host-mysql-cloud]`
- `DB_PORT`: `3306`
- `DB_DATABASE`: `[nama-db]`
- `DB_USERNAME`: `[user-db]`
- `DB_PASSWORD`: `[password-db]`
- `MYSQL_ATTR_SSL_CA`: `/etc/ssl/certs/ca-certificates.crt` *(opsional bila MySQL cloud mewajibkan koneksi TLS)*
- `FILESYSTEM_DISK`: `s3` *(direkomendasikan untuk persistensi upload foto & lampiran PDF)*
- `SESSION_DRIVER`: `database` *(atau `cookie`)*
- `GEMINI_API_KEY`: *[Kunci API Google Gemini Anda]*
- `GEMINI_MODEL`: `gemini-3.5-flash-lite`

### Langkah 4: Deploy Menggunakan Vercel CLI atau GitHub
```bash
# Melalui Vercel CLI
npx vercel --prod
```
Aplikasi akan aktif dengan URL resmi dari Vercel dengan proteksi SSL otomatis.
