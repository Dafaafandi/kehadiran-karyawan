#!/usr/bin/env sh
set -e

PORT="${PORT:-80}"

sed -ri "s/^Listen [0-9]+/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

mkdir -p storage/framework/sessions storage/framework/views storage/framework/cache storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache

if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ]; then
    DB_PATH="${DB_DATABASE:-/var/www/html/database/database.sqlite}"
    mkdir -p "$(dirname "$DB_PATH")"
    touch "$DB_PATH"
    chown www-data:www-data "$DB_PATH"
fi

if [ -z "$APP_URL" ] && [ -n "$RENDER_EXTERNAL_URL" ]; then
    export APP_URL="$RENDER_EXTERNAL_URL"
fi

if [ -z "$APP_KEY" ]; then
    export APP_KEY="$(php artisan key:generate --show)"
elif [ "${APP_KEY#base64:}" = "$APP_KEY" ] && [ "${#APP_KEY}" -ne 32 ]; then
    APP_KEY_HASH="$(printf '%s' "$APP_KEY" | php -r 'echo "base64:" . base64_encode(hash("sha256", stream_get_contents(STDIN), true));')"
    export APP_KEY="$APP_KEY_HASH"
fi

php artisan config:clear
php artisan migrate --force
php artisan app:seed-if-empty

php artisan config:cache
php artisan route:cache
php artisan view:cache

exec apache2-foreground
