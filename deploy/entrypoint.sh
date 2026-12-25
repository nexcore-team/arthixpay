#!/bin/sh
set -eu
cd /app

php deploy/fonepay-connectivity-check.php

# Vercel containers are ephemeral. Keep writable framework files under /tmp.
export LARAVEL_STORAGE_PATH="${LARAVEL_STORAGE_PATH:-/tmp/arthixpay-storage}"
mkdir -p "$LARAVEL_STORAGE_PATH"/framework/cache/data \
         "$LARAVEL_STORAGE_PATH"/framework/sessions \
         "$LARAVEL_STORAGE_PATH"/framework/views \
         "$LARAVEL_STORAGE_PATH"/logs \
         "$LARAVEL_STORAGE_PATH"/app/private \
         "$LARAVEL_STORAGE_PATH"/app/public \
         bootstrap/cache
chown -R www-data:www-data "$LARAVEL_STORAGE_PATH" bootstrap/cache 2>/dev/null || true

if [ -z "${APP_KEY:-}" ]; then
  echo "ERROR: Set APP_KEY in Vercel Project Settings > Environment Variables." >&2
  echo "Generate one with: php artisan key:generate --show" >&2
  exit 1
fi

if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ]; then
  export DB_DATABASE="${DB_DATABASE:-/tmp/arthixpay.sqlite}"
  mkdir -p "$(dirname "$DB_DATABASE")"
  touch "$DB_DATABASE"
  chmod 666 "$DB_DATABASE"
fi

# Run migrations at container start. With SQLite on Vercel, preview data is per-instance and temporary.
php artisan migrate --force --no-interaction

# Build Laravel's config, route, event, and Blade caches after runtime env vars are present.
php artisan optimize --no-interaction

exec "$@"
