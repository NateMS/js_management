#!/usr/bin/env bash

# First-run setup, then the service's command. Composer and pnpm only run when
# their output is missing, so a restart is instant.
set -euo pipefail

cd /var/www/html

[ -f .env ] || cp .env.example .env

# Before anything that runs artisan, which needs vendor/autoload.php.
if [ ! -f vendor/autoload.php ]; then
    composer install --no-interaction --no-progress
fi

if ! grep -q '^APP_KEY=base64:' .env; then
    php artisan key:generate --force --no-interaction
fi

if [ ! -d node_modules ]; then
    pnpm install --frozen-lockfile
fi

# Profile photos are served from the public disk.
if [ ! -L public/storage ]; then
    php artisan storage:link --no-interaction
fi

# Reported rather than fatal: the dev stack is more useful up and logged than dead.
if ! php artisan migrate --force --no-interaction; then
    echo "!! migrate failed — see the output above; starting the stack anyway"
fi

exec "$@"
