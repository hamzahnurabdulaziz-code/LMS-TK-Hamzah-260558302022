# PANDUAN DEPLOYMENT KE RENDER
## SISTEM INFORMASI TKIT AL-KAUTSAR KABUPATEN BEKASI

**Platform Target:** Render Cloud Platform  
**Metode:** Docker Web Service & Managed Database  
**Status Evaluasi:** FULLY CONFIGURED & READY

---

## 1. Keunggulan Render untuk Laravel

Render adalah cloud platform modern berbasis kontainer yang ideal untuk aplikasi Laravel monolitik:
1. Menjalankan Dockerfile multi-stage dengan PHP 8.3/8.4, Nginx, dan Composer.
2. Mendukung health check otomatis bawaan Laravel pada endpoint `/up`.
3. Menyediakan database MySQL dan PostgreSQL terkelola dengan automated daily backups.
4. Otomatisasi sertifikat SSL Let's Encrypt gratis dan custom domain.

---

## 2. Blueprint `render.yaml`

File `render.yaml` di root proyek telah dikonfigurasi:
```yaml
services:
  - type: web
    name: tkit-alkautsar-web
    runtime: docker
    plan: free
    region: singapore
    dockerfilePath: ./Dockerfile
    healthCheckPath: /up
    envVars:
      - key: APP_ENV
        value: production
      - key: APP_DEBUG
        value: false
      - key: APP_KEY
        generateValue: true
      - key: LOG_CHANNEL
        value: stderr
      - key: DB_CONNECTION
        value: mysql
      - key: SESSION_DRIVER
        value: database
      - key: CACHE_STORE
        value: database
      - key: GEMINI_MODEL
        value: gemini-3.5-flash-lite
```

---

## 3. Langkah-Langkah Deployment di Render

### Langkah 1: Push Repositori ke GitHub / GitLab
Pastikan file `Dockerfile`, `render.yaml`, `docker-entrypoint.sh`, dan folder `docker/` telah ter-commit ke repositori Git Anda.

### Langkah 2: Buat Akun & New Web Service di Render
1. Masuk ke [dashboard.render.com](https://dashboard.render.com).
2. Klik tombol **New +** > **Blueprint** (atau **Web Service**).
3. Hubungkan repositori GitHub proyek ini.
4. Render akan mendeteksi `render.yaml` atau `Dockerfile`.

### Langkah 3: Konfigurasi Environment Variables Tambahan
Pada tab **Environment** di Render Dashboard, isi:
- `APP_URL`: URL yang diberikan oleh Render (misal `https://tkit-alkautsar-web.onrender.com`).
- `DB_HOST`: Host MySQL (misal dari Aiven, PlanetScale, atau Render PostgreSQL/MySQL).
- `DB_PORT`: `3306`
- `DB_DATABASE`: Nama database produksi.
- `DB_USERNAME`: Pengguna database.
- `DB_PASSWORD`: Password database.
- `GEMINI_API_KEY`: Kunci API Google Gemini Anda.

### Langkah 4: Deploy & Healthcheck
Render akan menjalankan tahapan:
1. Build frontend Vite (`npm run build`).
2. Build image PHP-FPM + Nginx.
3. Menjalankan kontainer dan memverifikasi endpoint `/up`.
4. Setelah berstatus **Live**, sistem siap digunakan secara penuh.
