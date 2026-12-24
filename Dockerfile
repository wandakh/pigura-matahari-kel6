# ==============================================================================
# Stage 1: Base PHP 8.3-FPM + ekstensi yang dibutuhkan Laravel 13 & Nginx
# ==============================================================================
FROM php:8.3-fpm-alpine AS php-base

RUN apk add --no-cache \
        nginx \
        gettext \
        icu-libs \
        libzip \
        libpng \
        libjpeg-turbo \
        freetype \
        libwebp \
        oniguruma \
        tzdata \
    && apk add --no-cache --virtual .build-deps \
        $PHPIZE_DEPS \
        icu-dev \
        libzip-dev \
        libpng-dev \
        libjpeg-turbo-dev \
        freetype-dev \
        libwebp-dev \
        oniguruma-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j$(nproc) \
        pdo_mysql \
        mbstring \
        bcmath \
        gd \
        intl \
        zip \
        opcache \
        exif \
    && apk del .build-deps

ENV TZ=Asia/Jakarta

WORKDIR /app

# ==============================================================================
# Stage 2: Install dependensi PHP (production only, tanpa dev packages)
# ==============================================================================
FROM php-base AS vendor

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --no-interaction \
    --prefer-dist \
    --no-scripts \
    --no-autoloader

# ==============================================================================
# Stage 3: Build aset frontend (Vite 8 + Tailwind CSS v4, butuh Node 22)
# ==============================================================================
FROM node:22-alpine AS assets

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci

COPY vite.config.js ./
COPY resources ./resources
COPY public ./public
COPY app ./app
# Tailwind v4 membaca template pagination Laravel lewat @source di resources/css/app.css
COPY --from=vendor /app/vendor/laravel/framework/src/Illuminate/Pagination ./vendor/laravel/framework/src/Illuminate/Pagination

RUN npm run build

# ==============================================================================
# Stage 4: Image production final
# ==============================================================================
FROM php-base AS production

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Salin kode aplikasi, vendor PHP, dan aset hasil Vite build
COPY . /app
COPY --from=vendor /app/vendor /app/vendor
COPY --from=assets /app/public/build /app/public/build

# Pastikan folder storage & cache tersedia, lalu generate autoload & package discovery
RUN rm -f /app/public/hot /app/public/fonts-manifest.dev.json \
    && mkdir -p \
        /app/storage/app/public \
        /app/storage/app/private \
        /app/storage/framework/cache/data \
        /app/storage/framework/sessions \
        /app/storage/framework/views \
        /app/storage/logs \
        /app/bootstrap/cache \
        /etc/nginx/templates \
        /run/nginx \
    && composer dump-autoload --optimize --no-dev --no-interaction \
    && php /app/artisan package:discover --ansi \
    && rm -f /usr/bin/composer \
    && chown -R www-data:www-data /app/storage /app/bootstrap/cache

# Salin konfigurasi Nginx, PHP, PHP-FPM, dan script startup
COPY docker/nginx.conf.template /etc/nginx/templates/default.conf.template
COPY docker/php.ini /usr/local/etc/php/conf.d/99-production.ini
COPY docker/zz-fpm.conf /usr/local/etc/php-fpm.d/zz-railway.conf
COPY docker/start.sh /usr/local/bin/start.sh

# Pastikan LF dan executable agar aman walau di-push dari Windows
RUN sed -i 's/\r$//' /usr/local/bin/start.sh && chmod +x /usr/local/bin/start.sh

EXPOSE 8080

CMD ["/usr/local/bin/start.sh"]
