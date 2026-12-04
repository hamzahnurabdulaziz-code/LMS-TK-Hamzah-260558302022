# ==============================================================================
# Multi-Stage Dockerfile for Sistem Informasi TKIT Al-Kautsar
# Target: Render, Railway, VPS, Cloud Containers
# ==============================================================================

# STAGE 1: Frontend Asset Compilation (Vite + Tailwind CSS)
FROM node:20-alpine AS frontend
WORKDIR /app
COPY package*.json ./
RUN npm ci --silent
COPY vite.config.js tailwind.config.js postcss.config.js ./
COPY resources ./resources
RUN npm run build

# STAGE 2: PHP Application Runtime (PHP 8.4 untuk Laravel 13 & Symfony 8)
FROM php:8.4-fpm-alpine

# Install system dependencies & PHP extensions
RUN apk add --no-cache \
    nginx \
    supervisor \
    curl \
    git \
    unzip \
    icu-dev \
    libpng-dev \
    libjpeg-turbo-dev \
    freetype-dev \
    libzip-dev \
    oniguruma-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) \
        pdo_mysql \
        mbstring \
        intl \
        zip \
        gd \
        bcmath \
        opcache \
    && printf "upload_max_filesize=10M\npost_max_size=12M\nmemory_limit=256M\n" > /usr/local/etc/php/conf.d/uploads.ini

# Salin Composer binary
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Setup working directory
WORKDIR /var/www/html

# Salin composer files dan install dependency production
COPY composer.json composer.lock ./
RUN composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist

# Salin source code proyek
COPY . .

# Salin compiled frontend assets dari Stage 1
COPY --from=frontend /app/public/build ./public/build

# Konfigurasi Nginx
COPY ./docker/nginx.conf /etc/nginx/http.d/default.conf

# Konfigurasi Supervisord
COPY ./docker/supervisord.conf /etc/supervisord.conf

# Entrypoint script
COPY docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN chmod +x /usr/local/bin/docker-entrypoint.sh

# Permission storage & cache
RUN chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache \
    && chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

EXPOSE 8080

HEALTHCHECK --interval=30s --timeout=5s --start-period=15s --retries=3 CMD sh -c "curl -fsS http://127.0.0.1:\${PORT:-8080}/up >/dev/null || exit 1"

ENTRYPOINT ["docker-entrypoint.sh"]
