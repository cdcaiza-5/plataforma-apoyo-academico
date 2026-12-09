FROM php:8.4-cli
WORKDIR /var/www/html

RUN apt-get update && apt-get install -y libpq-dev libicu-dev git unzip libzip-dev && docker-php-ext-install pdo_pgsql intl zip pcntl

# RNF-06: archivos de hasta 10 MB. Por defecto PHP solo acepta 2 MB por archivo y 8 MB por petición.
COPY docker/php/subidas.ini /usr/local/etc/php/conf.d/subidas.ini

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
ENV COMPOSER_ALLOW_SUPERUSER=1
