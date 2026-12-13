# Das offizielle Image liefert Composer 2.11.3. Das geprüfte Phar 2.11.4 bringt die Sicherheitskorrekturen in das Image.
FROM composer:2.11.3@sha256:7300b1d7254fa3d1db0d6b30f006f7898fc768f28db6720607cb66e59566032f AS composer-bin

ADD --chmod=0755 --checksum=sha256:564e8ef1c09f08d3e3244b652e61379ee5153a8ea014debce0490ac9f81ec8de https://getcomposer.org/download/2.11.4/composer.phar /usr/bin/composer

RUN apk upgrade --no-cache

# Gemeinsame PHP-Basis für Production und Development
FROM php:8.6.0-fpm-trixie@sha256:df9ead21fc3a43c80587a5461db3b859b0f6e3effe5da33a22fc762d5d8a4364 AS php-base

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

# Install Composer
COPY --from=composer-bin /usr/bin/composer /usr/bin/composer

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
FROM node:26.15.0-alpine3.25@sha256:86e5f875d14818ce8131f24a3e8936c20694140045b8f03b645e60534852424e AS node-base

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

COPY . .
COPY --from=production-vendor /var/www/html/vendor ./vendor

RUN npm run build

# Development target used by docker-compose for the Vite process. This keeps
# local containers on the same reviewed npm version and install-script policy.
FROM node-base AS node-development

WORKDIR /workspace

# PHP Production Stage
FROM production-vendor AS production

# Copy project files
COPY . .

# Copy built assets from node stage
COPY --from=node-builder /app/public/build /var/www/html/public/build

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

# Create storage directories and set permissions once. Repeating the recursive
# ownership pass needlessly copies the same vendor tree into another layer.
RUN mkdir -p storage/app/public \
    && mkdir -p storage/framework/sessions \
    && mkdir -p storage/framework/views \
    && mkdir -p storage/framework/cache \
    && mkdir -p storage/framework/testing \
    && mkdir -p storage/logs \
    && touch storage/logs/laravel.log \
    && mkdir -p bootstrap/cache \
    && chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html \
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
FROM node:26.15.0-trixie-slim@sha256:d1bc497dd8ceb2b022365a924f667bca16d1cfe64079911ede70f426a8346818 AS test-node-bin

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
