FROM php:8.4-fpm-alpine

RUN apk add --no-cache icu-dev libzip-dev oniguruma-dev postgresql-dev zip git unzip ca-certificates \
    && docker-php-ext-install intl pdo_pgsql zip opcache bcmath

RUN apk add --no-cache --virtual .build-deps $PHPIZE_DEPS linux-headers \
    && pecl install xdebug \
    && docker-php-ext-enable xdebug \
    && apk del .build-deps

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

RUN addgroup -g 1000 app && adduser -u 1000 -G app -D -s /bin/sh -h /home/app app
COPY www.conf /usr/local/etc/php-fpm.d/www.conf

COPY ssl/gorn_ca.crt /usr/local/share/ca-certificates/gorn_ca.crt
RUN update-ca-certificates

WORKDIR /var/www/app
