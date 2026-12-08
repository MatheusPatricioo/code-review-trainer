FROM php:8.5-cli-alpine

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /opt/code-runner

# PHPUnit is a runtime dependency: it runs the hidden tests of the exercises.
COPY composer.json composer.lock ./
RUN composer install --no-interaction --no-progress --prefer-dist --no-autoloader

COPY src src
COPY public public
COPY tests tests
COPY phpunit.xml ./

# Everything stays owned by root: the runner user can read the service but never change it.
RUN composer dump-autoload --optimize \
    && rm /usr/bin/composer \
    && adduser -D -H -u 10001 runner

USER runner

ENV PHP_CLI_SERVER_WORKERS=4

EXPOSE 8080

CMD ["php", "-S", "0.0.0.0:8080", "public/index.php"]
