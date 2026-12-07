FROM php:8.3-apache

RUN docker-php-ext-install pdo_mysql \
    && echo "date.timezone=Europe/Ljubljana" > /usr/local/etc/php/conf.d/tz.ini

WORKDIR /var/www/html
