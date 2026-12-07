# PHP 8.4 FPM (앱 컨테이너). 운영 호스팅과 같은 PHP 마이너 버전을 유지함
FROM php:8.4-fpm-alpine

ADD --chmod=0755 https://github.com/mlocati/docker-php-extension-installer/releases/latest/download/install-php-extensions /usr/local/bin/

RUN install-php-extensions pdo_mysql mysqli intl zip gd exif bcmath opcache \
    && apk add --no-cache git unzip

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY php.ini /usr/local/etc/php/conf.d/zz-app.ini

WORKDIR /var/www/html

# compose 의 vendor 볼륨이 처음 만들어질 때 이 소유자를 물려받아 www-data 로 composer install 가능
RUN mkdir -p /var/www/html/vendor && chown www-data:www-data /var/www/html/vendor
