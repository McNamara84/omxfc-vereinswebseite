FROM composer/composer:2.11.4-bin@sha256:d3e0428ae2845c9a97ffc106720a3eacd8316729f976b760b29c226a84fce6af AS composer-bin

# Gemeinsame PHP-Basis für Production und Development
FROM php:8.6.1-fpm-trixie@sha256:cc26e15a96c62e9851b836c8f4ebf275092f6c0ae7205b0b768dbb281396b7e7 AS php-base

# Install available security updates before adding required system packages.
# The base image digest stays pinned, while rebuilt images still receive fixes
# published by Debian between upstream PHP image releases.
RUN apt-get update \
    && apt-get upgrade -y \
    && apt-get install -y --no-install-recommends \
    git \
    curl \
    libfreetype6-dev \
    libjpeg62-turbo-dev \
    libpng-dev \
    libwebp-dev \
    libonig-dev \
    libicu-dev \
    libzip-dev \
    libsqlite3-dev \
    libxml2-dev \
    zip \
    unzip \
    mariadb-client \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install pdo_mysql pdo_sqlite mbstring exif pcntl bcmath gd sockets intl zip \
    && rm -rf /var/lib/apt/lists/*

# Verify the same Composer PHAR used by setup-php in CI.
COPY --from=composer-bin --chmod=0755 /composer /usr/bin/composer
RUN echo '564e8ef1c09f08d3e3244b652e61379ee5153a8ea014debce0490ac9f81ec8de  /usr/bin/composer' | sha256sum --check --strict

# Set working directory
WORKDIR /var/www/html

# PHP upload limits (3D-Modelle bis 100 MB + Thumbnail bis 2 MB)
RUN echo 'upload_max_filesize = 110M' > /usr/local/etc/php/conf.d/uploads.ini \
    && echo 'post_max_size = 120M' >> /usr/local/etc/php/conf.d/uploads.ini

# Ensure PHP-FPM runs as www-data
RUN sed -i 's/^user = .*/user = www-data/' /usr/local/etc/php-fpm.d/www.conf \
    && sed -i 's/^group = .*/group = www-data/' /usr/local/etc/php-fpm.d/www.conf

# Production-Abhängigkeiten werden einmal reproduzierbar aus dem Lockfile
# installiert und sowohl vom Asset-Builder als auch vom finalen Image genutzt.
FROM php-base AS production-vendor

COPY composer.json composer.lock ./

RUN composer install --no-dev --optimize-autoloader --no-scripts --no-interaction

# Build Stage für Node/Vite. Die Tailwind-Quellen aus Composer-Paketen stammen
# aus demselben frischen Vendor-Baum, der später im Production-Image landet.
FROM node:26.15.1-alpine3.25@sha256:5f34ae846dc28d3666d2929d94301a3cf79ca946c36f467525ee869dfb171e33 AS node-base

COPY docker/patch-npm-security.sh /opt/npm-patches/patch-npm-security.sh
COPY docker/npm-security/ /opt/npm-patches/npm-security/
RUN apk upgrade --no-cache \
    && npm install --global npm@12.2.3 --ignore-scripts \
    && sh /opt/npm-patches/patch-npm-security.sh \
    && test "$(npm --version)" = "12.2.3"

FROM node-base AS node-builder

WORKDIR /app

COPY package.json package-lock.json* .npmrc ./

RUN npm ci

# Vite imports only the JSON metadata of the maps. Leaving the tiles out keeps
# several gigabytes from being duplicated in this stage.
COPY --exclude=resources/maps/**/*.webp --exclude=resources/maps/**/*.png --exclude=resources/maps/**/*.bin . .
COPY --from=production-vendor /var/www/html/vendor ./vendor

RUN npm run build

# Development target used by docker-compose for the Vite process. This keeps
# local containers on the same reviewed npm version and install-script policy.
FROM node-base AS node-development

WORKDIR /workspace

# PHP Production Stage
FROM production-vendor AS production

# Copy project files with their final ownership and mode. Changing either in a
# later instruction would store all map tiles in a second image layer.
COPY --chown=www-data:www-data --chmod=755 . .

# Copy built assets from node stage
COPY --chown=www-data:www-data --chmod=755 --from=node-builder /app/public/build /var/www/html/public/build

# CRITICAL: Remove any cached config files that might contain old provider references
RUN rm -rf bootstrap/cache/*.php \
    && rm -rf storage/framework/cache/* \
    && rm -rf storage/framework/sessions/* \
    && rm -rf storage/framework/views/*

# Generate optimized autoload files
RUN composer dump-autoload --optimize

# Copy Livewire assets manually to avoid symlink issues
RUN mkdir -p public/vendor/livewire \
    && cp -r vendor/livewire/livewire/dist/* public/vendor/livewire/

# Create storage directories and correct only paths that still differ, such as
# vendor and generated files. Unchanged map tiles stay in their original layer.
RUN mkdir -p storage/app/public \
    && mkdir -p storage/framework/sessions \
    && mkdir -p storage/framework/views \
    && mkdir -p storage/framework/cache \
    && mkdir -p storage/framework/testing \
    && mkdir -p storage/logs \
    && touch storage/logs/laravel.log \
    && mkdir -p bootstrap/cache \
    && find /var/www/html \( ! -user www-data -o ! -group www-data \) -exec chown -h www-data:www-data {} + \
    && find /var/www/html ! -type l ! -perm 755 -exec chmod 755 {} + \
    && chmod -R 775 storage bootstrap/cache

EXPOSE 9000

# PHP Development Stage
FROM php-base AS development

# Copy composer files first for better caching
COPY composer.json composer.lock ./

# Install development dependencies, but defer project scripts until the code is present.
RUN composer install --optimize-autoloader --no-scripts --no-interaction

# Copy project files
COPY . .

# Generate autoload files once the full application is available.
RUN composer dump-autoload --optimize --no-interaction \
    && mkdir -p public/vendor/livewire \
    && cp -r vendor/livewire/livewire/dist/* public/vendor/livewire/ \
    && mkdir -p storage/app/public \
    && mkdir -p storage/framework/sessions \
    && mkdir -p storage/framework/views \
    && mkdir -p storage/framework/cache \
    && mkdir -p storage/framework/testing \
    && mkdir -p storage/logs \
    && touch storage/logs/laravel.log \
    && mkdir -p bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache public/vendor/livewire \
    && chmod -R 775 storage bootstrap/cache public/vendor/livewire

# File-backed SQLite browser tests load Laravel's schema dump through this CLI.
RUN apt-get update \
    && apt-get install -y --no-install-recommends sqlite3 \
    && rm -rf /var/lib/apt/lists/*

EXPOSE 9000

# Native Linux test tools avoid Windows bind-mount overhead for dependencies.
# Both stages reuse the same PHP/dependency build as the isolated test runner.
FROM node:26.15.1-trixie-slim@sha256:a74d637856659a6f5bb7e8e815a0c9c0be1901711ae0d0279c1e8a53e8d0c27e AS test-node-bin

FROM development AS test-node

COPY --from=test-node-bin /usr/local/bin/node /usr/local/bin/node
COPY --from=test-node-bin /usr/local/lib/node_modules/npm /usr/local/lib/node_modules/npm
RUN ln -sf /usr/local/lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm \
    && ln -sf /usr/local/lib/node_modules/npm/bin/npx-cli.js /usr/local/bin/npx \
    && npm install --global npm@12.2.3 --ignore-scripts \
    && sh docker/patch-npm-security.sh \
    && npm ci

FROM test-node AS test-browser

RUN node node_modules/playwright/cli.js install --with-deps chromium firefox webkit

# Coverage remains an explicit test-only target; production has no Xdebug.
FROM test-node AS test-coverage

RUN sh tools/ci/install-xdebug.sh /opt/php-coverage

ENV PHP_INI_SCAN_DIR=:/opt/php-coverage \
    XDEBUG_MODE=coverage

# Preserve the previous default build result; test tools are explicit targets.
FROM development AS development-default
