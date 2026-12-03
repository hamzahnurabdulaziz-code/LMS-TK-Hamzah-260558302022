# PANDUAN DEPLOYMENT PRODUKSI — LMS TKIT AL-KAUTSAR

## 1. Rekomendasi Platform Hosting
Platform yang didukung penuh (PHP 8.4/8.5 + MySQL 8.4 + Persistent Storage + Queue + Scheduler):
- **VPS Linux (Ubuntu/Debian + Nginx + PHP-FPM + Supervisor + MySQL 8.4)** — *Direkomendasikan utama*.
- **Docker Container** (`Dockerfile` + `docker-entrypoint.sh` + `docker/nginx.conf`) pada VPS, Railway, atau Render Web Service dengan Managed MySQL.
- **cPanel / DirectAdmin** dengan PHP >= 8.4, document root diarahkan ke `public/`, dan cron job `* * * * * php artisan schedule:run`.
- *Catatan:* Jangan mendeploy aplikasi Laravel/Livewire sebagai situs statis di Vercel/Netlify.

## 2. Konfigurasi Wajib `.env` Produksi
```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://lms.tkit-alkautsar.sch.id
DB_CONNECTION=mysql
DB_DATABASE=sistem_informasi_tkit_production
SESSION_SECURE_COOKIE=true
TRUSTED_PROXIES=<IP_REVERSE_PROXY_ANDA>
MONITORING_SECRET_TOKEN=<TOKEN_ACAK_32_KARAKTER>
GEMINI_API_KEY=<KEY_BARU_HASIL_ROTASI>
GEMINI_MODEL=gemini-3.5-flash-lite
```

## 3. Langkah Deployment & Verifikasi Cache
```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan db:seed --class=ProductionSeeder --force
php artisan storage:link
php artisan config:cache
php artisan route:cache
php artisan view:cache
```
- `docker-entrypoint.sh` menjalankan `config:cache`, `route:cache`, dan `view:cache` tanpa `|| true` sehingga kegagalan konfigurasi langsung terdeteksi.
- **Health Check:**
  - Liveness: `GET /up` (HTTP `200`).
  - Readiness: `GET /internal/health` dengan header `X-Monitoring-Secret: <TOKEN>` (tanpa query `?token=`).
