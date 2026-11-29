#!/usr/bin/env sh
set -eu

# Prepare writable runtime directories under /tmp for read-only containers
mkdir -p /tmp/views /tmp/dompdf /tmp/bootstrap /tmp/caddy/data /tmp/caddy/config

# Warm Laravel config and route caches on server start when APP_KEY is set
if [ "${1:-}" = "frankenphp" ]; then
    if [ -n "${APP_KEY:-}" ]; then
        php artisan config:cache --no-interaction
        php artisan route:cache --no-interaction
    fi
fi

exec "$@"
