FROM php:8.5-fpm-alpine
RUN apk add --no-cache postgresql-dev libzip-dev icu-dev $PHPIZE_DEPS \
 && docker-php-ext-install pdo_pgsql zip intl bcmath \
 && pecl install redis && docker-php-ext-enable redis \
 && apk del $PHPIZE_DEPS
# Em dev o código é montado do host: o php-fpm roda com o mesmo uid/gid do dono da pasta
# para conseguir gravar em storage/ (logs, comprovantes).
ARG UID=1000
ARG GID=1000
RUN apk add --no-cache shadow && groupmod -o -g ${GID} www-data && usermod -o -u ${UID} -g ${GID} www-data
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html
