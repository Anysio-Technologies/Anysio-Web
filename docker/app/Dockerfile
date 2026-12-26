# Anysio Web: PHP + Apache for local development only (the live server runs its own PHP).
ARG PHP_VERSION=8.4
FROM php:${PHP_VERSION}-apache

COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions pdo_mysql bcmath intl zip gd exif pcntl opcache \
    && apt-get update \
    && apt-get install -y --no-install-recommends unzip git ca-certificates \
    && a2enmod rewrite headers ssl \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY docker/app/php.ini /usr/local/etc/php/conf.d/zz-anysio.ini
COPY docker/app/vhost.conf /etc/apache2/sites-available/000-default.conf

WORKDIR /var/www/html
