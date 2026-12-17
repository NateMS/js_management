#!/bin/sh
# Every start of the production image (Dockerfile beside this one), the same
# in every Laravel site's image: Laravel's directories on the storage
# volume, and its configuration, routes, views and events cached from the
# settings the container was given. The web server then migrates the
# database before it serves; another command the image runs (a scheduler)
# finds that done.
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
