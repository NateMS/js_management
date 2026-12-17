# The production image, built by infra's bin/site from the committed tree
# (git archive, so nothing untracked, no vendor/, no node_modules/):
#
#   ../infra/bin/site deploy jsmanagement
#
# Laravel on FrankenPHP: PHP inside Caddy, one process, plain HTTP on 8080
# behind the sites' front door, which terminates TLS. It runs as www-data
# (82) with no capabilities, on a read-only root filesystem; what it writes
# goes to storage/ (a volume), bootstrap/cache/ and /tmp (tmpfs). The same
# image runs the scheduler (php artisan schedule:work), for the course mails.

FROM dunglas/frankenphp:1-php8.4-alpine AS base

# What composer.json's packages need beyond the image's own (bcmath), MySQL
# and MariaDB, intl for Laravel's number and locale helpers, and OPcache.
RUN install-php-extensions pdo_mysql bcmath intl opcache

# PHP's dependencies, without the development ones.
FROM base AS vendor

RUN apk add --no-cache git unzip
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --no-progress --prefer-dist
COPY . .
RUN composer dump-autoload --optimize --no-dev --no-interaction

# The stylesheet and scripts. Tailwind reads the Blade views of Jetstream and
# the paginator in vendor/ for the classes it keeps, so vendor/ comes along.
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
    SERVER_NAME=:8080 \
    XDG_CONFIG_HOME=/tmp/caddy/config \
    XDG_DATA_HOME=/tmp/caddy/data

RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY docker/production/php.ini "$PHP_INI_DIR/conf.d/zz-production.ini"
COPY docker/production/Caddyfile /etc/frankenphp/Caddyfile
COPY docker/production/entrypoint.sh /usr/local/bin/entrypoint.sh

WORKDIR /app
COPY --from=vendor --chown=root:root /app /app
COPY --from=assets --chown=root:root /app/public/build /app/public/build

# The application belongs to root and is only read; www-data writes
# storage/ and bootstrap/cache/ alone. Its port is above 1024, so the binary
# needs no capability to bind it: without the one the image gives it, it
# starts with every capability dropped.
RUN rm -rf .env .env.example tests node_modules .github docker database/docker \
        compose.yaml phpunit.xml \
    && rm -rf bootstrap/cache/* storage \
    && mkdir -p storage bootstrap/cache \
    && chown www-data:www-data storage bootstrap/cache \
    && chmod 0755 /usr/local/bin/entrypoint.sh \
    && setcap -r /usr/local/bin/frankenphp

USER www-data
EXPOSE 8080

# compose.yaml (infra) checks the web container; the scheduler runs the same
# image and has nothing to answer.
HEALTHCHECK NONE

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile"]
