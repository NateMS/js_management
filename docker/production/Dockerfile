# The production image, built by infra's bin/site from the committed tree
# (git archive, so nothing untracked, no vendor/, no node_modules/):
#
#   ../infra/bin/site deploy jsmanagement
#
# The sites' image pattern (infra's docs/sites.md, "Images"), the same in
# every Laravel site's image but for the block marked as this
# application's: Laravel on FrankenPHP, plain HTTP on 8080 behind the
# sites' front door, which terminates TLS. It runs as www-data (82) with no
# capabilities, on a read-only root filesystem: the application belongs to
# root and is only read; what it writes goes to storage/ (a volume),
# bootstrap/cache/ and /tmp. /up answers once the database does. The same
# image runs the scheduler (php artisan schedule:work), for the course mails.

FROM dunglas/frankenphp:1-php8.4-alpine AS base

# Every Laravel site's: Postgres, intl with all of ICU's locales (de_CH),
# bcmath, OPcache, and tzdata, so TZ (infra's settings) is the time.
RUN install-php-extensions pdo_pgsql intl bcmath opcache \
    && apk add --no-cache icu-data-full tzdata

# This application's: nothing more.

# PHP's dependencies, without the development ones.
FROM base AS vendor

RUN apk add --no-cache git unzip
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --no-progress --prefer-dist
COPY . .
RUN composer dump-autoload --optimize --no-dev --no-interaction

# The stylesheet and scripts. vendor/ comes along for a Tailwind that reads
# the Blade views of a package for the classes it keeps.
FROM node:22-alpine AS assets

RUN npm install --global pnpm@12.23.0

WORKDIR /app
COPY package.json pnpm-lock.yaml pnpm-workspace.yaml ./
RUN pnpm install --frozen-lockfile
COPY . .
COPY --from=vendor /app/vendor ./vendor
RUN pnpm run build

FROM base

ENV APP_ENV=production \
    XDG_CONFIG_HOME=/tmp/caddy/config \
    XDG_DATA_HOME=/tmp/caddy/data

RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY docker/production/php.ini "$PHP_INI_DIR/conf.d/zz-production.ini"
COPY docker/production/Caddyfile /etc/frankenphp/Caddyfile
COPY docker/production/entrypoint.sh /usr/local/bin/entrypoint.sh

# This application's: no PHP settings of its own.

WORKDIR /app
COPY --from=vendor --chown=root:root /app /app
COPY --from=assets --chown=root:root /app/public/build /app/public/build

# www-data writes storage/ and bootstrap/cache/ alone; public/storage leads
# to the files the application shows. Its port is above 1024, so the binary
# needs no capability to bind it: without the one the image gives it, it
# starts with every capability dropped.
RUN rm -rf .env .env.example tests node_modules .github docker database/docker \
        compose.yaml phpunit.xml .mcp.json \
    && rm -rf bootstrap/cache/* storage public/storage \
    && mkdir -p storage bootstrap/cache \
    && chown www-data:www-data storage bootstrap/cache \
    && ln -s /app/storage/app/public public/storage \
    && chmod 0755 /usr/local/bin/entrypoint.sh \
    && setcap -r /usr/local/bin/frankenphp

USER www-data
EXPOSE 8080

# The same in every site's image. A container of this image that runs no
# web server (a scheduler) turns it off in its compose file.
HEALTHCHECK --interval=30s --timeout=5s --start-period=120s --start-interval=2s --retries=3 \
    CMD wget -q -O /dev/null http://127.0.0.1:8080/up || exit 1

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile"]
