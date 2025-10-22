# ----------------------------------------------------
# Stage 1: Build dependencies dengan Composer
# ----------------------------------------------------
FROM composer:2.7 AS vendor

WORKDIR /app

# Copy composer file terlebih dahulu untuk caching layer
COPY composer.json composer.lock ./

# Install dependency Laravel tanpa dev
RUN composer install --no-dev --optimize-autoloader --no-interaction --no-progress

# Copy seluruh source code
COPY . .

# ----------------------------------------------------
# Stage 2: Setup Laravel App di PHP-FPM
# ----------------------------------------------------
FROM php:8.2-fpm-alpine

# Install ekstensi PHP yang dibutuhkan Laravel
RUN apk add --no-cache \
    libpng-dev \
    libzip-dev \
    libjpeg-turbo-dev \
    freetype-dev \
    oniguruma-dev \
    bash \
    git \
    zip \
    unzip \
    curl && \
    docker-php-ext-configure gd --with-freetype --with-jpeg && \
    docker-php-ext-install \
        pdo_mysql \
        pdo_pgsql \
        mbstring \
        exif \
        pcntl \
        bcmath \
        gd \
        zip && \
    rm -rf /tmp/*

# Set working directory
WORKDIR /var/www/html

# Copy semua file source code dari stage vendor
COPY --from=vendor /app ./

# Set permission untuk Laravel writable directories
RUN chown -R www-data:www-data storage bootstrap/cache && \
    chmod -R 775 storage bootstrap/cache

# Ubah PHP-FPM listen port ke 9000 (default, agar cocok dengan Nginx)
RUN sed -i 's|listen = .*$|listen = 9000|' /usr/local/etc/php-fpm.d/www.conf

EXPOSE 9000

CMD ["php-fpm"]