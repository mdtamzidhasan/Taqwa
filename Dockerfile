# syntax=docker/dockerfile:1

# Build PHP dependencies against the same PHP version/extensions as production.
FROM php:8.4-fpm-bookworm AS php-base

WORKDIR /var/www/html

# Required additions: exact donation arithmetic, Laravel strings, worker signals,
# MySQL access and production opcode caching. Other core extensions come with PHP.
RUN apt-get update \
    && apt-get install -y --no-install-recommends ca-certificates curl libonig5 libonig-dev \
    && docker-php-ext-install -j"$(nproc)" bcmath mbstring opcache pcntl pdo_mysql \
    && apt-get purge -y --auto-remove libonig-dev \
    && rm -rf /var/lib/apt/lists/*

FROM composer:2 AS composer-binary

########################################
# 1) Production PHP dependencies
########################################
FROM php-base AS vendor
COPY --from=composer-binary /usr/bin/composer /usr/local/bin/composer
ENV COMPOSER_ALLOW_SUPERUSER=1
# Composer archive extraction is a build-time requirement only.
RUN apt-get update \
    && apt-get install -y --no-install-recommends unzip \
    && rm -rf /var/lib/apt/lists/*

COPY composer.json composer.lock ./
RUN composer install \
    --no-dev --no-interaction --no-progress --prefer-dist \
    --no-scripts --no-autoloader

COPY . .
RUN mkdir -p bootstrap/cache storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs \
    && composer dump-autoload --no-dev --classmap-authoritative --no-scripts \
    && composer check-platform-reqs --no-dev \
    && php artisan package:discover --ansi

########################################
# 2) Frontend assets (npm lockfile)
########################################
FROM node:22-bookworm-slim AS frontend
WORKDIR /var/www/html
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY . .
# Tailwind scans Laravel's pagination templates inside vendor/.
COPY --from=vendor /var/www/html/vendor ./vendor
RUN npm run build

########################################
# 3) Nginx + PHP-FPM + workers + scheduler
########################################
FROM php-base AS production

ENV APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    LOG_LEVEL=warning

RUN apt-get update \
    && apt-get install -y --no-install-recommends nginx supervisor gosu \
    && rm -rf /var/lib/apt/lists/* /etc/nginx/sites-enabled/default

# Application source is root-owned; only runtime data/cache is writable by PHP.
COPY --from=vendor /var/www/html /var/www/html
COPY --from=frontend /var/www/html/public/build ./public/build

COPY docker/nginx.conf /etc/nginx/nginx.conf
COPY docker/supervisord.conf /etc/supervisor/supervisord.conf
COPY docker/php.ini /usr/local/etc/php/conf.d/zz-taqwa.ini
COPY docker/php-fpm.conf /usr/local/etc/php-fpm.d/zz-taqwa.conf
COPY docker/entrypoint.sh /usr/local/bin/taqwa-entrypoint
COPY docker/healthcheck.sh /usr/local/bin/taqwa-healthcheck

RUN chmod 755 /usr/local/bin/taqwa-entrypoint /usr/local/bin/taqwa-healthcheck \
    && mkdir -p storage/app/private storage/app/public storage/framework/cache/data \
        storage/framework/sessions storage/framework/views storage/logs bootstrap/cache /run/nginx \
    && ln -s /var/www/html/storage/app/public /var/www/html/public/storage \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R ug+rwX,o-rwx storage bootstrap/cache \
    && nginx -t \
    && php-fpm -t

EXPOSE 80
STOPSIGNAL SIGTERM
HEALTHCHECK --interval=30s --timeout=10s --start-period=60s --retries=3 CMD ["/usr/local/bin/taqwa-healthcheck"]

ENTRYPOINT ["/usr/local/bin/taqwa-entrypoint"]
CMD ["/usr/bin/supervisord", "-n", "-c", "/etc/supervisor/supervisord.conf"]
