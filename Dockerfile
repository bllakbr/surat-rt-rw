FROM node:24-alpine AS assets

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci

COPY resources ./resources
COPY public ./public
COPY vite.config.js tailwind.config.js postcss.config.js ./
RUN npm run build

FROM dunglas/frankenphp:1-php8.4-bookworm

RUN install-php-extensions pdo_pgsql gd zip

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --no-scripts --no-autoloader

COPY . .
COPY --from=assets /app/public/build ./public/build

ENV LARAVEL_STORAGE_PATH=/tmp/storage
ENV VIEW_COMPILED_PATH=/tmp/storage/framework/views
ENV XDG_CONFIG_HOME=/tmp/caddy/config
ENV XDG_DATA_HOME=/tmp/caddy/data

RUN mkdir -p /tmp/storage/framework/cache/data \
        /tmp/storage/framework/sessions \
        /tmp/storage/framework/views \
        /tmp/storage/logs \
        /tmp/caddy/config \
        /tmp/caddy/data \
        bootstrap/cache \
    && composer dump-autoload --no-dev --classmap-authoritative --no-scripts --no-interaction \
    && php artisan package:discover --ansi --no-interaction

COPY Caddyfile /etc/caddy/Caddyfile

ENTRYPOINT ["sh", "-c", "php artisan migrate --force --no-interaction && exec /usr/local/bin/frankenphp run --config /etc/caddy/Caddyfile"]
