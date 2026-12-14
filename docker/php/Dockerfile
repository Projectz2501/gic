# syntax=docker/dockerfile:1
ARG PHP_IMAGE=php:8.5.12-apache-bookworm
ARG COMPOSER_IMAGE=composer:2.11.1

FROM ${COMPOSER_IMAGE} AS composer_binary

FROM ${PHP_IMAGE} AS base
RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        ca-certificates curl libicu-dev libonig-dev libzip-dev unzip \
    && docker-php-ext-install -j"$(nproc)" intl mbstring mysqli zip \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*
COPY docker/php/apache.conf /etc/apache2/sites-available/000-default.conf
COPY docker/php/php.ini /usr/local/etc/php/conf.d/gic.ini
WORKDIR /var/www/html

FROM base AS development
ARG LOCAL_UID=1000
ARG LOCAL_GID=1000
RUN groupmod --non-unique --gid "${LOCAL_GID}" www-data \
    && usermod --non-unique --uid "${LOCAL_UID}" --gid "${LOCAL_GID}" www-data \
    && mkdir -p /var/www/.composer \
    && chown -R www-data:www-data /var/www/.composer /var/www/html \
    && cp /usr/local/etc/php/php.ini-development /usr/local/etc/php/php.ini
ENV COMPOSER_HOME=/var/www/.composer
COPY --from=composer_binary /usr/bin/composer /usr/local/bin/composer

FROM development AS dependencies
COPY scripts/install-ai-detection-assets.sh /tmp/install-ai-detection-assets.sh
COPY src/ /var/www/html/
RUN bash /tmp/install-ai-detection-assets.sh /var/www/html/public/assets/vendor/ai-detection \
    && composer install --no-dev --no-interaction --prefer-dist \
        --no-scripts --optimize-autoloader

FROM base AS production
COPY --from=dependencies /var/www/html/ /var/www/html/
RUN mkdir -p writable/cache writable/debugbar writable/logs writable/session writable/uploads \
    && chown -R www-data:www-data writable \
    && find writable -type d -exec chmod 750 {} + \
    && find writable -type f -exec chmod 640 {} + \
    && cp /usr/local/etc/php/php.ini-production /usr/local/etc/php/php.ini
