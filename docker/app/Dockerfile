FROM composer:2 AS composer

# The development image: PHP, Composer and Node, so a machine needs Docker and
# nothing else. Production is not built from it: it runs on a web host the
# deploy workflow copies the application to (.github/workflows/deploy.yml).
FROM php:8.4-cli-bookworm

# The host user's ids, so files written in the container are the host's.
ARG WWWUSER=1000
ARG WWWGROUP=1000

ENV DEBIAN_FRONTEND=noninteractive

COPY --from=mlocati/php-extension-installer /usr/bin/install-php-extensions /usr/local/bin/

# What composer.json's packages need beyond the image's own (pdo_mysql,
# bcmath), intl as the deploy workflow installs it for production, and pcntl
# for `artisan pail`. The MariaDB client is for `artisan db`; concurrently
# finds the processes it stops with `ps` (procps).
RUN apt-get update && apt-get install -y --no-install-recommends \
        ca-certificates \
        curl \
        git \
        gnupg \
        unzip \
        mariadb-client \
        procps \
    && install-php-extensions pdo_mysql bcmath intl pcntl \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

RUN curl -fsSL https://deb.nodesource.com/setup_22.x | bash - \
    && apt-get install -y --no-install-recommends nodejs \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Installed as root because npm's global prefix is not writable by `dev`.
RUN npm install --global pnpm@12.23.0

COPY --from=composer /usr/bin/composer /usr/bin/composer

COPY docker/app/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

RUN groupadd --force -g "${WWWGROUP}" dev \
    && useradd --create-home --shell /bin/bash --gid dev --uid "${WWWUSER}" dev

USER dev
WORKDIR /var/www/html

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
# `artisan serve`, the queue worker, Pail and Vite, under concurrently
# (composer.json's `dev` script; Laravel 11 has no `artisan dev`).
CMD ["composer", "run", "dev"]
