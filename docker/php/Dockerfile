FROM php:8.5-fpm-alpine

# Runtime libraries stay in the image; build tools are removed after compiling the extensions.
# docker-cli lets the app start throwaway containers that run exercise code (see DockerCodeRunner).
RUN apk add --no-cache icu-libs libpq libzip docker-cli \
    && apk add --no-cache --virtual .build-dependencies $PHPIZE_DEPS icu-dev libzip-dev postgresql-dev \
    && docker-php-ext-install intl pcntl pdo_pgsql zip \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && apk del .build-dependencies

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY docker/php/conf.d/app.ini /usr/local/etc/php/conf.d/app.ini

ENV COMPOSER_HOME=/tmp/composer

WORKDIR /var/www/html

# vendor/ lives in a Docker volume (reading it from the Windows folder is very slow).
# Docker copies this folder's owner into the empty volume, so www-data can write to it.
RUN mkdir vendor && chown www-data:www-data vendor

# PHP-FPM listens on port 9000, so the whole container can run without root.
USER www-data
