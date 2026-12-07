# syntax=docker/dockerfile:1

FROM dunglas/frankenphp:1.14-php8.6-trixie AS base
RUN install-php-extensions intl mbstring pdo_mysql zip \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY docker/php.ini $PHP_INI_DIR/conf.d/zz-app.ini
WORKDIR /app

FROM base AS vendor
ENV COMPOSER_ALLOW_SUPERUSER=1
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --no-progress
COPY . .
RUN mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && composer dump-autoload --optimize --no-dev --no-interaction

# The Filament theme imports CSS from vendor/, so the build needs the installed packages.
FROM node:26-trixie-slim AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY . .
COPY --from=vendor /app/vendor ./vendor
RUN npm run build

FROM base
ENV SERVER_NAME=:8080
COPY docker/Caddyfile /etc/frankenphp/Caddyfile
COPY --chown=www-data:www-data --from=vendor /app /app
COPY --chown=www-data:www-data --from=assets /app/public/build /app/public/build
# Caddy and PsySH (tinker) keep their state under these XDG folders.
RUN chown -R www-data:www-data /config /data
USER www-data
EXPOSE 8080
CMD ["sh", "/app/docker/start.sh"]
