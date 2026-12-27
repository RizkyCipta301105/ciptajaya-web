# syntax=docker/dockerfile:1

FROM php:8.3-fpm-alpine3.25 AS php-base

RUN --mount=type=cache,target=/etc/apk/cache,sharing=locked \
    apk upgrade && \
    apk add \
        freetype \
        icu-libs \
        libjpeg-turbo \
        libpng \
        libwebp \
        libzip \
        mariadb-client \
        mariadb-connector-c && \
    apk add --virtual .build-deps \
        $PHPIZE_DEPS \
        freetype-dev \
        icu-dev \
        libjpeg-turbo-dev \
        libpng-dev \
        libwebp-dev \
        libzip-dev \
        linux-headers && \
    docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp && \
    docker-php-ext-install -j"$(nproc)" \
        bcmath \
        gd \
        intl \
        opcache \
        pcntl \
        pdo_mysql \
        zip && \
    pecl install redis-6.1.0 && \
    docker-php-ext-enable redis && \
    apk del --no-network .build-deps

FROM php-base AS composer-deps

WORKDIR /app

COPY --from=composer:2.11 /usr/bin/composer /usr/bin/composer

RUN --mount=type=bind,source=composer.json,target=composer.json \
    --mount=type=bind,source=composer.lock,target=composer.lock \
    --mount=type=cache,target=/tmp/composer-cache \
    COMPOSER_CACHE_DIR=/tmp/composer-cache \
    composer install \
        --no-dev \
        --no-interaction \
        --no-progress \
        --prefer-dist \
        --no-scripts \
        --no-autoloader

COPY --link composer.json composer.lock ./
COPY --link app ./app
COPY --link database ./database

RUN composer dump-autoload --optimize --no-dev --classmap-authoritative --no-scripts

FROM node:22-alpine3.25 AS assets

WORKDIR /app

RUN --mount=type=bind,source=package.json,target=package.json \
    --mount=type=bind,source=package-lock.json,target=package-lock.json \
    --mount=type=cache,target=/root/.npm \
    npm ci

COPY --link package.json vite.config.js ./
COPY --link resources ./resources
COPY --link app ./app
COPY --from=composer-deps --link /app/vendor/laravel/framework/src/Illuminate/Pagination/resources/views ./vendor/laravel/framework/src/Illuminate/Pagination/resources/views

RUN npm run build

FROM php-base AS runtime

LABEL org.opencontainers.image.source="https://github.com/RizkyCipta301105/ciptajaya-web"

WORKDIR /var/www/html

RUN addgroup -S -g 1001 appgroup && \
    adduser -S -u 1001 -G appgroup appuser

COPY --link docker/php/php.ini /usr/local/etc/php/conf.d/99-app.ini
COPY --link docker/php/zz-app.conf /usr/local/etc/php-fpm.d/zz-app.conf
COPY --link --chmod=755 docker/entrypoint.sh /usr/local/bin/entrypoint.sh

COPY --link --chown=1001:1001 . /var/www/html
COPY --from=composer-deps --link --chown=1001:1001 /app/vendor /var/www/html/vendor
COPY --from=assets --link --chown=1001:1001 /app/public/build /var/www/html/public/build

RUN mkdir -p \
        /var/www/html/storage/app/private \
        /var/www/html/storage/app/public \
        /var/www/html/storage/app/backups \
        /var/www/html/storage/framework/cache/data \
        /var/www/html/storage/framework/sessions \
        /var/www/html/storage/framework/views \
        /var/www/html/storage/logs \
        /var/www/html/bootstrap/cache && \
    ln -sfn /var/www/html/storage/app/public /var/www/html/public/storage && \
    chown -R 1001:1001 /var/www/html/storage /var/www/html/bootstrap/cache

USER appuser

RUN php artisan package:discover --ansi

EXPOSE 9000

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["php-fpm"]

FROM nginx/nginx-unprivileged:1.31-alpine3.24-slim AS web

LABEL org.opencontainers.image.source="https://github.com/RizkyCipta301105/ciptajaya-web"

WORKDIR /var/www/html/public

COPY --link docker/nginx/default.conf /etc/nginx/conf.d/default.conf
COPY --link --chown=101:101 public/ /var/www/html/public/
COPY --from=assets --link --chown=101:101 /app/public/build /var/www/html/public/build

RUN ln -sfn /var/www/html/storage/app/public /var/www/html/public/storage

EXPOSE 8080
