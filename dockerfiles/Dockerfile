ARG PHP_VERSION=8.5
ARG NODE_VERSION=26

FROM node:${NODE_VERSION}-trixie-slim AS node

FROM php:${PHP_VERSION}-fpm-trixie

ARG UID=1000
ARG GID=1000

COPY --from=mlocati/php-extension-installer:latest /usr/bin/install-php-extensions /usr/local/bin/
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip \
    && rm -rf /var/lib/apt/lists/* \
    && install-php-extensions bcmath exif gd intl opcache pcntl pdo_mysql pdo_pgsql xdebug zip

# Node.js and npm for building front-end assets
COPY --from=node /usr/local/bin/node /usr/local/bin/node
COPY --from=node /usr/local/lib/node_modules /usr/local/lib/node_modules
RUN ln -s /usr/local/lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm \
    && ln -s /usr/local/lib/node_modules/npm/bin/npx-cli.js /usr/local/bin/npx

# Run as a user that matches the host user, so files in the mounted project stay yours
RUN groupadd --force --gid ${GID} app \
    && useradd --no-log-init --non-unique --uid ${UID} --gid ${GID} --create-home app

RUN cp "$PHP_INI_DIR/php.ini-development" "$PHP_INI_DIR/php.ini"
COPY config/php/php.ini $PHP_INI_DIR/conf.d/zz-app.ini
COPY config/php/www.conf /usr/local/etc/php-fpm.d/zz-app.conf

WORKDIR /var/www/laravel-boilerplate
USER app

EXPOSE 9000
