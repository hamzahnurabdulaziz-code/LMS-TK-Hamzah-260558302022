# PANDUAN DEPLOYMENT KE RAILWAY
## SISTEM INFORMASI TKIT AL-KAUTSAR KABUPATEN BEKASI

**Platform Target:** Railway.app  
**Metode:** Railway Docker Service & Managed MySQL  
**Status Evaluasi:** FULLY CONFIGURED & READY

---

## 1. Keunggulan Railway untuk Sistem Sekolah

Railway menawarkan arsitektur modern yang sangat ramah pengembang dan sekolah:
1. **Penyediaan MySQL Otomatis:** Cukup 1 klik untuk menambahkan MySQL service yang saling terhubung dalam jaringan internal privat.
2. **Persistent Volumes:** Memungkinkan penyimpanan berkas foto siswa dan dokumen rapor secara permanen pada folder `/var/www/html/storage/app/public`.
3. **Healthcheck Bawaan:** Mendukung verifikasi kesehatan server di rute `/up`.
4. **Deploy Otomatis dari Git:** Setiap push ke branch utama langsung di-deploy tanpa downtime (zero-downtime rolling deploys).

---

## 2. Struktur Konfigurasi `railway.json`

File `railway.json` telah disiapkan:
```json
{
  "$schema": "https://railway.com/railway.schema.json",
  "build": {
    "builder": "DOCKERFILE",
    "dockerfilePath": "Dockerfile"
  },
  "deploy": {
    "numReplicas": 1,
    "restartPolicyType": "ON_FAILURE",
    "restartPolicyMaxRetries": 10,
    "healthcheckPath": "/up",
    "healthcheckTimeout": 120
  }
}
```

---

## 3. Langkah-Langkah Deployment di Railway

### Langkah 1: Buat Project Baru di Railway
1. Kunjungi [railway.app](https://railway.app) dan login dengan akun GitHub Anda.
2. Klik **New Project** > **Deploy from GitHub repo**.
3. Pilih repositori `sistem-informasi-tkit`.

### Langkah 2: Tambahkan Database MySQL
1. Pada kanvas proyek Railway, klik **New** > **Database** > **Add MySQL**.
2. Railway akan membuat instance MySQL dan menyediakan variabel lingkungan privat:
   - `MYSQLHOST`
   - `MYSQLPORT`
   - `MYSQLDATABASE`
   - `MYSQLUSER`
   - `MYSQLPASSWORD`

### Langkah 3: Konfigurasi Environment Variables Layanan Web
Pilih layanan web Laravel Anda di Railway, lalu masuk ke tab **Variables** dan tambahkan:
- `APP_NAME`: `TKIT Al-Kautsar`
- `APP_ENV`: `production`
- `APP_DEBUG`: `false`
- `APP_KEY`: *[Kunci aplikasi Laravel]*
- `APP_URL`: `${{RAILWAY_PUBLIC_DOMAIN}}`
- `DB_CONNECTION`: `mysql`
- `DB_HOST`: `${{MySQL.MYSQLHOST}}`
- `DB_PORT`: `${{MySQL.MYSQLPORT}}`
- `DB_DATABASE`: `${{MySQL.MYSQLDATABASE}}`
- `DB_USERNAME`: `${{MySQL.MYSQLUSER}}`
- `DB_PASSWORD`: `${{MySQL.MYSQLPASSWORD}}`
- `SESSION_DRIVER`: `database`
- `CACHE_STORE`: `database`
- `GEMINI_API_KEY`: *[Kunci API Google Gemini]*
- `GEMINI_MODEL`: `gemini-3.5-flash-lite`

### Langkah 4: Hubungkan Persistent Volume (Penting untuk Upload File)
1. Pada layanan web, buka tab **Settings** > **Volumes**.
2. Klik **Add Volume**.
3. Set Mount Path ke: `/var/www/html/storage/app/public`.
4. Simpan perubahan. Dengan ini, seluruh berkas foto siswa dan tanda tangan digital rapor tersimpan aman dan tidak akan hilang saat redeploy.
