FROM php:8.3-cli-alpine

COPY --from=composer /usr/bin/composer /usr/bin/composer

WORKDIR /app
