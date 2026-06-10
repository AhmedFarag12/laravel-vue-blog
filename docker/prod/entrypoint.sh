#!/bin/sh
set -e

# Ensure writable dirs exist and are owned by the PHP-FPM user (www-data)
mkdir -p \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    storage/app/public
chown -R www-data:www-data storage bootstrap/cache || true

# Rebuild the optimized caches against the *runtime* environment variables.
# (All config is read from env in config/*.php — never via env() in app code,
#  so config:cache is safe.)
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache || true

# Wait for the database (RDS or local MySQL) to accept connections before
# starting. This replaces depends_on so the same file works with managed
# services on AWS, where there is no local mysql container to depend on.
echo "⏳ Waiting for database at ${DB_HOST}:${DB_PORT}..."
until php -r "new PDO('mysql:host=' . getenv('DB_HOST') . ';port=' . getenv('DB_PORT'), getenv('DB_USERNAME'), getenv('DB_PASSWORD'));" >/dev/null 2>&1; do
    sleep 2
done
echo "✅ Database reachable."

# NOTE: migrations are intentionally NOT run here. Run them as a one-off:
#   docker compose -f docker-compose.prod.yml run --rm web php artisan migrate --force

exec "$@"
