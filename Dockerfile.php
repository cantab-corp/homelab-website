FROM ghcr.io/teaspoon-de/prod-php:latest

WORKDIR /var/www/html

COPY composer.json composer.lock ./
RUN composer install --no-dev --prefer-dist --no-interaction --no-progress --optimize-autoloader

COPY public ./public
COPY src ./src

EXPOSE 9000
