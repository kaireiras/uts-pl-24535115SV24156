# Stage 1: Install dependensi PHP produksi dengan versi Composer terkunci
FROM composer:2.8.6 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --no-scripts \
    --no-autoloader \
    --prefer-dist \
    --no-interaction

COPY . .
RUN composer dump-autoload --optimize --no-dev

# Stage 2: Runtime FrankenPHP Alpine terkunci & non-root
FROM dunglas/frankenphp:1.4.4-php8.4.4-alpine

RUN apk update && apk upgrade --no-cache

RUN install-php-extensions \
    pdo_mysql \
    zip

# Buat grup dan user non-root (UID 1000)
RUN addgroup -g 1000 -S appgroup \
    && adduser -u 1000 -S appuser -G appgroup

WORKDIR /app

# Salin kode & vendor dari stage build dengan kepemilikan langsung ke appuser
COPY --from=vendor --chown=appuser:appgroup /app /app

# Siapkan direktori tulis untuk Laravel & Caddy/FrankenPHP agar non-root tidak gagal menulis
RUN mkdir -p /app/storage /app/bootstrap/cache /data/caddy /config/caddy \
    && chown -R appuser:appgroup /app/storage /app/bootstrap/cache /data/caddy /config/caddy \
    && chmod -R 775 /app/storage /app/bootstrap/cache

# Gunakan port non-privileged (>= 1024) karena berjalan sebagai non-root
ENV SERVER_NAME=":8000"
ENV CADDY_GLOBAL_OPTIONS="auto_https off"

EXPOSE 8000

USER appuser

CMD ["frankenphp", "run", "--config", "/etc/caddy/Caddyfile"]
