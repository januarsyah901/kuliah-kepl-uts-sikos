# Tahap 1: Base image FrankenPHP versi terkunci berbasis Alpine
FROM dunglas/frankenphp:1.14.1-php8.4-alpine AS base

WORKDIR /app

# Terapkan pembaruan keamanan paket OS dan pasang ekstensi PHP yang dibutuhkan
RUN apk upgrade --no-cache \
    && install-php-extensions \
    pdo_mysql \
    pcntl \
    opcache \
    bcmath \
    zip \
    && printf 'expose_php = Off\n' > /usr/local/etc/php/conf.d/security.ini

# Tahap 2: Instalasi dependensi PHP produksi tanpa menyertakan Composer di runtime
FROM base AS vendor

COPY --from=composer:2.8.5 /usr/bin/composer /usr/bin/composer

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-autoloader --no-scripts --prefer-dist

COPY . ./
RUN composer dump-autoload --optimize --no-dev

# Tahap 3: Image runtime minimal dengan user non-root (www-data)
FROM base AS runner

WORKDIR /app

# Salin artefak aplikasi dengan kepemilikan langsung ke www-data
COPY --chown=www-data:www-data --from=vendor /app /app
COPY --chown=www-data:www-data Caddyfile /etc/caddy/Caddyfile

# Pastikan direktori tulis Laravel dan Caddy dimiliki oleh www-data
RUN mkdir -p storage/logs storage/framework/cache/data storage/framework/sessions storage/framework/views bootstrap/cache /data/caddy /config/caddy \
    && chown -R www-data:www-data /app /data /config \
    && chmod -R 775 storage bootstrap/cache \
    && chmod +x /app/docker-entrypoint.sh

USER www-data

EXPOSE 8000

ENTRYPOINT ["/app/docker-entrypoint.sh"]
