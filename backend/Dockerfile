# Base Image FrankenPHP PHP 8.4 Alpine (Versi terkunci, varian kecil Alpine)
FROM dunglas/frankenphp:1.4-php8.4-alpine AS runner

# Patch paket OS Alpine terbaru untuk menutup CVE CRITICAL/HIGH pada base image
RUN apk update && apk upgrade --no-cache

# Salin Composer binary resmi (versi terkunci 2.8.9)
COPY --from=composer:2.8.9 /usr/bin/composer /usr/bin/composer

# Pasang ekstensi PHP yang dibutuhkan untuk MySQL, optimasi, dan Laravel
# apcu: menyimpan angka metrik Prometheus antar request (Pertemuan 11)
RUN install-php-extensions pdo_mysql bcmath pcntl opcache zip intl apcu

WORKDIR /app

# Layer Caching: Salin dependensi composer terlebih dahulu dengan ownership non-root
COPY --chown=www-data:www-data composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-scripts --no-autoloader --prefer-dist

# Salin seluruh kode aplikasi backend dengan ownership non-root
COPY --chown=www-data:www-data . .

# Dump autoloader teroptimasi untuk production
RUN composer dump-autoload --optimize --no-dev

# Konfigurasi Caddyfile untuk FrankenPHP
COPY --chown=www-data:www-data Caddyfile /etc/caddy/Caddyfile

# Pastikan kepemilikan folder runtime Caddy dan Laravel dimiliki user non-root (www-data)
RUN mkdir -p /data/caddy /config/caddy \
        /app/storage/framework/cache \
        /app/storage/framework/sessions \
        /app/storage/framework/views \
        /app/storage/logs \
        /app/bootstrap/cache \
    && chown -R www-data:www-data /data/caddy /config/caddy /app/vendor /app/storage /app/bootstrap/cache \
    && chmod -R 775 /app/storage /app/bootstrap/cache \
    && chmod +x /app/docker-entrypoint.sh

# Jalankan container sebagai user non-root (least privilege)
USER www-data

EXPOSE 8000

ENTRYPOINT ["/app/docker-entrypoint.sh"]
