FROM composer:2 AS vendor

WORKDIR /app

COPY composer.json composer.lock ./
RUN composer install --no-interaction --prefer-dist --no-scripts --no-autoloader

COPY . .
RUN composer dump-autoload --optimize --no-scripts

FROM node:22-bookworm-slim AS assets

WORKDIR /app

COPY package.json vite.config.js ./
COPY resources ./resources
RUN npm install && npm run build

FROM php:8.5-cli-bookworm

RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip libzip-dev libsqlite3-dev \
    && docker-php-ext-install pdo_mysql pdo_sqlite zip \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html

COPY . .
COPY --from=vendor /app/vendor ./vendor
COPY --from=assets /app/public/build ./public/build
COPY docker/entrypoint.sh /entrypoint.sh

RUN chmod +x /entrypoint.sh \
    && mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chmod -R a+rwx storage bootstrap/cache

# Used when the process has no database variables. Compose env_file overrides these.
ENV DB_CONNECTION=sqlite \
    DB_DATABASE=/data/database.sqlite

LABEL org.opencontainers.image.title="CVE Monitor" \
    org.opencontainers.image.description="Watches selected products against the public CVE feed and sends a daily Telegram report." \
    org.opencontainers.image.url="https://hub.docker.com/r/santoscaio/cve-monitor" \
    org.opencontainers.image.source="https://github.com/santoscaio/cve" \
    org.opencontainers.image.version="1.0.0" \
    org.opencontainers.image.licenses="MIT"

EXPOSE 8000

ENTRYPOINT ["/entrypoint.sh"]
