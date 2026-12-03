#!/bin/sh
set -e

PORT=${PORT:-8080}
sed -ri "s/listen[[:space:]]+(\[::\]:)?80(80)?([[:space:]]+default_server)?;/listen \1${PORT}\3;/g" /etc/nginx/http.d/default.conf 2>/dev/null || true

# Pastikan symlink public/storage tersedia secara idempoten agar foto/PDF tidak 404
if [ ! -e /var/www/html/public/storage ]; then
    php artisan storage:link --no-interaction || true
fi

# Jalankan cache optimization secara ketat (tanpa || true agar kegagalan tidak tersembunyi)
if [ -n "$APP_KEY" ]; then
    php artisan config:cache
    php artisan route:cache
    php artisan view:cache
fi

# Pastikan permission storage dan bootstrap/cache benar setelah cache dibangun
chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache
chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

# Jalankan supervisord (Nginx + PHP-FPM + Scheduler)
exec /usr/bin/supervisord -n -c /etc/supervisord.conf
