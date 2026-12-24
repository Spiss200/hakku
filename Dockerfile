# Stage 1: Build frontend assets (Tailwind v3, Alpine, self-hosted fonts)
FROM node:22-alpine AS frontend
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY resources ./resources
COPY tailwind.config.js postcss.config.js vite.config.js ./
RUN npm run build

# Stage 2: Install PHP production dependencies
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-scripts

# Stage 3: Production runtime (PHP 8.4 sesuai lockfile symfony/* >= 8.4.1, tanpa Ollama)
FROM php:8.4-cli-alpine AS runtime

RUN apk add --no-cache \
        libpq-dev \
        sqlite-dev \
        icu-dev \
        libzip-dev \
        oniguruma-dev \
        bash \
        curl \
    && docker-php-ext-install -j"$(nproc)" \
        pdo \
        pdo_pgsql \
        pgsql \
        pdo_sqlite \
        mbstring \
        intl \
        zip \
        pcntl \
        opcache

WORKDIR /var/www/html

COPY --from=vendor /app/vendor ./vendor
COPY . .
COPY --from=frontend /app/public/build ./public/build

RUN mkdir -p storage/app/private storage/app/public storage/framework/cache storage/framework/sessions storage/framework/views bootstrap/cache \
    && php artisan package:discover --ansi \
    && chown -R www-data:www-data storage bootstrap/cache

ENV APP_ENV=production \
    APP_DEBUG=false \
    APP_TIMEZONE=Asia/Jakarta \
    LLM_PROVIDER=fallback

EXPOSE 8000

CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000"]
