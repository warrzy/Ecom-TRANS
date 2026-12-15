# syntax=docker/dockerfile:1.7
# ECOM TRANS — image PHP-FPM (dev & prod). PHP 8.3 = version cible du composer.lock.
FROM php:8.3-fpm-bookworm AS base

ARG UID=1000
ARG GID=1000

RUN apt-get update && apt-get install -y --no-install-recommends \
        git unzip libpq-dev libicu-dev libzip-dev libpng-dev \
    && docker-php-ext-install -j"$(nproc)" pdo_pgsql pgsql intl zip bcmath pcntl opcache gd \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && apt-get purge -y --auto-remove && rm -rf /var/lib/apt/lists/* /tmp/pear

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
ENV COMPOSER_HOME=/tmp/composer
COPY docker/php/php.ini /usr/local/etc/php/conf.d/zz-ecomtrans.ini

RUN groupmod -o -g ${GID} www-data && usermod -o -u ${UID} -g www-data www-data
WORKDIR /var/www/html

# ---------- Étape de build des assets ----------
FROM node:22-bookworm-slim AS assets
WORKDIR /app
COPY package.json package-lock.json .npmrc ./
RUN npm ci --no-audit --no-fund
COPY . .
RUN npm run build:only

# ---------- Image de production ----------
FROM base AS production
ENV APP_ENV=production APP_DEBUG=false
COPY --chown=www-data:www-data . .
RUN composer install --no-dev --prefer-dist --no-interaction --no-progress --optimize-autoloader \
    && rm -rf node_modules tests
COPY --from=assets --chown=www-data:www-data /app/public/build public/build
USER www-data
EXPOSE 9000
CMD ["php-fpm"]

# ---------- Image de développement ----------
FROM base AS development
USER www-data
CMD ["php-fpm"]
