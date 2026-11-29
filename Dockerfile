# Stage 1: Build frontend Vite assets
FROM node:22-bookworm-slim AS frontend-assets

WORKDIR /app

COPY package.json package-lock.json vite.config.js ./
COPY resources/ resources/
COPY public/ public/

RUN npm ci --ignore-scripts && npm run build

# Stage 2: Base PHP 8.4 + FrankenPHP image with required extensions and ini tuning
FROM dunglas/frankenphp:1-php8.4-bookworm AS php-base

WORKDIR /app

RUN install-php-extensions pdo_pgsql pgsql gd intl zip opcache

RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && printf '%s\n' \
        'expose_php = Off' \
        'memory_limit = 256M' \
        'opcache.enable = 1' \
        'opcache.enable_cli = 0' \
        'opcache.validate_timestamps = 0' \
        'opcache.memory_consumption = 128' \
        'opcache.max_accelerated_files = 10000' \
        > "$PHP_INI_DIR/conf.d/zz-puskesmap.ini"

# Stage 3: Install production Composer dependencies without dev packages
FROM php-base AS composer-deps

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

RUN apt-get update \
    && apt-get install -y --no-install-recommends unzip \
    && rm -rf /var/lib/apt/lists/*

COPY composer.json composer.lock artisan ./
COPY app/ app/
COPY bootstrap/ bootstrap/
COPY config/ config/
COPY database/ database/
COPY routes/ routes/

RUN mkdir -p bootstrap/cache storage/framework/views storage/framework/sessions storage/framework/cache/data storage/logs \
    && composer install --no-dev --no-interaction --no-progress --prefer-dist --optimize-autoloader

# Stage 4: Final stateless production runtime image
FROM php-base AS runtime

COPY artisan composer.json ./
COPY app/ app/
COPY bootstrap/ bootstrap/
COPY config/ config/
COPY database/ database/
COPY public/ public/
COPY resources/ resources/
COPY routes/ routes/

# Copy vendor and package discovery caches after bootstrap/ so caches are preserved
COPY --from=composer-deps /app/vendor /app/vendor
COPY --from=composer-deps /app/bootstrap/cache /app/bootstrap/cache
COPY --from=frontend-assets /app/public/build /app/public/build

COPY Caddyfile /etc/caddy/Caddyfile
COPY docker/entrypoint.sh /usr/local/bin/docker-entrypoint.sh

RUN mkdir -p storage/app/private storage/app/public storage/fonts storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs \
    && sed -i 's/\r$//' /usr/local/bin/docker-entrypoint.sh \
    && chmod +x /usr/local/bin/docker-entrypoint.sh

ENV PORT=80 \
    APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    SESSION_DRIVER=database \
    CACHE_STORE=database \
    QUEUE_CONNECTION=database \
    VIEW_COMPILED_PATH=/tmp/views \
    DOMPDF_FONT_DIR=/tmp/dompdf \
    DOMPDF_FONT_CACHE=/tmp/dompdf \
    DOMPDF_TEMP_DIR=/tmp/dompdf \
    APP_CONFIG_CACHE=/tmp/bootstrap/config.php \
    APP_ROUTES_CACHE=/tmp/bootstrap/routes-v7.php \
    APP_EVENTS_CACHE=/tmp/bootstrap/events.php \
    XDG_DATA_HOME=/tmp/caddy/data \
    XDG_CONFIG_HOME=/tmp/caddy/config

EXPOSE 80

ENTRYPOINT ["/usr/local/bin/docker-entrypoint.sh"]
CMD ["frankenphp", "run", "--config", "/etc/caddy/Caddyfile"]
