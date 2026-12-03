#!/bin/sh
set -eu

# Secrets are provided at runtime, never baked into an image or generated per boot.
if [ -z "${APP_KEY:-}" ]; then
    echo 'APP_KEY must be configured before starting Pickle Geng.' >&2
    exit 1
fi

mkdir -p /tmp/pickle-cache "$LARAVEL_STORAGE_PATH/framework/views" \
    "$LARAVEL_STORAGE_PATH/framework/cache/data" "$LARAVEL_STORAGE_PATH/framework/sessions" \
    "$LARAVEL_STORAGE_PATH/app/reports" "$LARAVEL_STORAGE_PATH/logs"

# Package manifests are build artifacts; runtime caches live on writable scratch storage.
cp /app/bootstrap/cache/packages.php "$APP_PACKAGES_CACHE"
cp /app/bootstrap/cache/services.php "$APP_SERVICES_CACHE"

# Never run migrations, create an administrator, or seed data on a function cold start.
exec frankenphp run --config /etc/caddy/Caddyfile
