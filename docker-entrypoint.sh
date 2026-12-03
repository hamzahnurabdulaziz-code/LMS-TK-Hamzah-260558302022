#!/bin/sh
set -e

PORT=${PORT:-8080}
sed -i "s/listen 8080;/listen ${PORT};/g" /etc/nginx/http.d/default.conf 2>/dev/null || true
sed -i "s/listen 80;/listen ${PORT};/g" /etc/nginx/http.d/default.conf 2>/dev/null || true

# Pastikan permission storage dan bootstrap/cache benar
chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache
chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

# Jalankan cache optimization secara ketat (tanpa || true agar kegagalan tidak tersembunyi)
if [ -n "$APP_KEY" ]; then
    php artisan config:cache
    php artisan route:cache
    php artisan view:cache
fi

# Pastikan symlink public/storage tersedia secara idempoten agar foto/PDF tidak 404
if [ ! -e /var/www/html/public/storage ]; then
    php artisan storage:link --no-interaction || true
fi

# Jalankan supervisord (Nginx + PHP-FPM + Scheduler)
exec /usr/bin/supervisord -n -c /etc/supervisord.conf
