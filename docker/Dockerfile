FROM php:8.3-fpm-alpine

RUN apk add --no-cache git unzip postgresql-dev $PHPIZE_DEPS \
    && docker-php-ext-install pdo_pgsql opcache \
    && apk del $PHPIZE_DEPS

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
COPY composer.json composer.lock symfony.lock ./
RUN composer install --no-interaction --no-scripts --prefer-dist
COPY . .
RUN composer dump-autoload --optimize && mkdir -p var && chown -R www-data:www-data var
