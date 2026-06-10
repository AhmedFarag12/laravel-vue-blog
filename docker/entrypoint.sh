#!/bin/sh
set -e

# ---------------------------------------------------------------------------
# Make .env authoritative inside the container by syncing the connection
# settings from the environment variables provided by docker-compose. This
# removes any ambiguity between the baked-in .env and the OS environment.
# ---------------------------------------------------------------------------
set_env() {
    key="$1"; val="$2"
    [ -z "$val" ] && return 0
    if grep -q "^${key}=" .env; then
        sed -i "s|^${key}=.*|${key}=${val}|" .env
    else
        echo "${key}=${val}" >> .env
    fi
}

set_env APP_ENV "$APP_ENV"
set_env APP_DEBUG "$APP_DEBUG"
set_env APP_URL "$APP_URL"
set_env DB_CONNECTION "$DB_CONNECTION"
set_env DB_HOST "$DB_HOST"
set_env DB_PORT "$DB_PORT"
set_env DB_DATABASE "$DB_DATABASE"
set_env DB_USERNAME "$DB_USERNAME"
set_env DB_PASSWORD "$DB_PASSWORD"
set_env REDIS_CLIENT "$REDIS_CLIENT"
set_env REDIS_HOST "$REDIS_HOST"
set_env REDIS_PORT "$REDIS_PORT"
set_env CACHE_STORE "$CACHE_STORE"
set_env SESSION_DRIVER "$SESSION_DRIVER"
set_env QUEUE_CONNECTION "$QUEUE_CONNECTION"

# Ensure Laravel's writable directories exist (the storage volume may start empty)
mkdir -p \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    storage/app/public
chmod -R 775 storage bootstrap/cache || true

# Start from a clean config/cache state
php artisan config:clear >/dev/null 2>&1 || true

echo "⏳ Waiting for MySQL at ${DB_HOST}:${DB_PORT}..."
until php -r "new PDO('mysql:host=' . getenv('DB_HOST') . ';port=' . getenv('DB_PORT'), getenv('DB_USERNAME'), getenv('DB_PASSWORD'));" >/dev/null 2>&1; do
    sleep 2
done
echo "✅ MySQL is up."

# Make sure the app key exists (no-op if already set in .env)
php artisan key:generate --force --no-interaction || true

echo "📦 Running migrations..."
php artisan migrate --force --no-interaction

echo "🌱 Seeding (idempotent — skips if data exists)..."
php artisan db:seed --force --no-interaction

echo "🚀 Starting Laravel on 0.0.0.0:8000"
exec php artisan serve --host=0.0.0.0 --port=8000
