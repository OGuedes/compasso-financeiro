# Imagem de produção da API (T-106). Contexto: ./api
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --optimize --classmap-authoritative --no-dev

FROM php:8.5-fpm-alpine AS app
RUN apk add --no-cache postgresql-dev libzip-dev icu-dev $PHPIZE_DEPS \
 && docker-php-ext-install pdo_pgsql zip intl bcmath \
 && pecl install redis && docker-php-ext-enable redis \
 && apk del $PHPIZE_DEPS \
 && apk add --no-cache postgresql-libs libzip icu-libs
COPY deploy-php.ini /usr/local/etc/php/conf.d/zz-compasso.ini
WORKDIR /var/www/html
COPY --from=vendor --chown=www-data:www-data /app /var/www/html
RUN mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs storage/app/private bootstrap/cache \
 && chown -R www-data:www-data storage bootstrap/cache
COPY --chmod=755 deploy-entrypoint.sh /usr/local/bin/compasso-entrypoint
USER www-data
ENTRYPOINT ["compasso-entrypoint"]
CMD ["php-fpm"]

# Servidor web da API: só os arquivos públicos do Laravel.
FROM nginx:1.27-alpine AS web
COPY --from=vendor /app/public /var/www/html/public
COPY deploy-nginx.conf /etc/nginx/conf.d/default.conf
