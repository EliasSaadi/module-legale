# syntax=docker/dockerfile:1
FROM php:8.5-apache AS php-base

RUN apt-get update \
    && apt-get install -y --no-install-recommends libicu-dev libpq-dev unzip \
    && docker-php-ext-install -j"$(nproc)" intl pdo_pgsql \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
COPY --chmod=755 docker/entrypoint.sh /usr/local/bin/legal-entrypoint
WORKDIR /var/www/html

FROM node:24-bookworm-slim AS frontend
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY . .
RUN npm run build

FROM php-base AS app
COPY --chown=www-data:www-data composer.json composer.lock ./
RUN COMPOSER_ALLOW_SUPERUSER=1 composer install \
    --no-interaction --no-dev --prefer-dist --no-plugins --no-scripts --no-autoloader
COPY --chown=www-data:www-data . .
RUN COMPOSER_ALLOW_SUPERUSER=1 composer dump-autoload --no-dev --classmap-authoritative --no-scripts
COPY --from=frontend --chown=www-data:www-data /app/public/build ./public/build
ENTRYPOINT ["legal-entrypoint"]
CMD ["apache2-foreground"]
