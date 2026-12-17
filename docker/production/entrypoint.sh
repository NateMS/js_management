#!/bin/sh
# Every start of the production image, in the web container and the
# scheduler's: Laravel's directories on the storage volume, and its
# configuration, routes, views and events cached from the settings the
# container was given. The web container then migrates the database before it
# serves; the scheduler (depends_on the web container's health) finds it done.
set -eu

cd /app

mkdir -p storage/app/public \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs

php artisan optimize --no-interaction

if [ "${1:-}" = frankenphp ]; then
    php artisan migrate --force --no-interaction
fi

exec "$@"
