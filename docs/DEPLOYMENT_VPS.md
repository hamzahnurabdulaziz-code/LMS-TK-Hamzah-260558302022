# PANDUAN DEPLOYMENT KE LINUX VPS (UBUNTU / DEBIAN)
## SISTEM INFORMASI TKIT AL-KAUTSAR KABUPATEN BEKASI

**Platform Target:** Ubuntu 22.04 / 24.04 LTS VPS  
**Web Server:** Nginx + PHP 8.3/8.4-FPM + MariaDB/MySQL 8  
**Status Evaluasi:** PRODUCTION-GRADE (MAXIMUM CONTROL & PERFORMANCE)

---

## 1. Spesifikasi Server yang Direkomendasikan

- **CPU:** 2 vCPU
- **RAM:** 2 GB - 4 GB (disertai 2 GB Swap)
- **Penyimpanan:** 30 GB - 50 GB NVMe/SSD
- **OS:** Ubuntu 22.04 LTS atau 24.04 LTS

---

## 2. Instalasi Paket Sistem

Jalankan perintah berikut di terminal SSH VPS Anda:
```bash
sudo apt update && sudo apt upgrade -y
sudo apt install -y nginx curl git unzip ufw supervisor mariadb-server certbot python3-certbot-nginx

# Tambahkan repositori PHP Ondrej
sudo add-apt-repository ppa:ondrej/php -y
sudo apt update
sudo apt install -y php8.3-fpm php8.3-cli php8.3-mysql php8.3-mbstring php8.3-xml \
    php8.3-curl php8.3-zip php8.3-gd php8.3-bcmath php8.3-intl

# Instal Composer
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer
```

---

## 3. Clone Proyek dan Persiapan Lingkungan

```bash
cd /var/www
sudo git clone https://github.com/akun-anda/sistem-informasi-tkit.git
cd sistem-informasi-tkit

# Install dependency backend dan build frontend
composer install --no-dev --optimize-autoloader
npm install
npm run build

# Salin .env dan generate APP_KEY
cp .env.example .env
php artisan key:generate

# Konfigurasi hak akses kepemilikan
sudo chown -R www-data:www-data /var/www/sistem-informasi-tkit/storage
sudo chown -R www-data:www-data /var/www/sistem-informasi-tkit/bootstrap/cache
sudo chmod -R 775 /var/www/sistem-informasi-tkit/storage
sudo chmod -R 775 /var/www/sistem-informasi-tkit/bootstrap/cache

# Buat symlink storage
php artisan storage:link
```

---

## 4. Konfigurasi Nginx Virtual Host

Salin file `nginx.conf` dari repositori ke konfigurasi Nginx:
```bash
sudo cp nginx.conf /etc/nginx/sites-available/tkit-alkautsar.conf
sudo ln -s /etc/nginx/sites-available/tkit-alkautsar.conf /etc/nginx/sites-enabled/
sudo rm /etc/nginx/sites-enabled/default
sudo nginx -t
sudo systemctl reload nginx
```

---

## 5. Sertifikat SSL Gratis (Let's Encrypt)

```bash
sudo certbot --nginx -d tkit-alkautsar.sch.id -d www.tkit-alkautsar.sch.id
```

---

## 6. Setup Crontab untuk Laravel Scheduler

Jalankan `sudo crontab -e -u www-data` dan tambahkan baris berikut:
```bash
* * * * * cd /var/www/sistem-informasi-tkit && php artisan schedule:run >> /dev/null 2>&1
```

---

## 7. Optimasi Produksi

Jalankan perintah cache optimasi:
```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```
Aplikasi kini berjalan dengan performa maksimal, latensi rendah, dan perlindungan penuh.
