# ----------------------------------------------------
# Stage 1: Build dependencies dengan Composer
# ----------------------------------------------------
FROM composer:2.7 AS vendor

WORKDIR /app

# Copy composer files terlebih dahulu
COPY composer.json composer.lock ./

# Install dependency Laravel
RUN composer install --no-dev --optimize-autoloader --no-interaction

# Copy semua file
COPY . .

# ----------------------------------------------------
# Stage 2: Setup Laravel App di PHP-FPM
# ----------------------------------------------------
FROM php:8.2-fpm

# Install ekstensi PHP yang dibutuhkan Laravel
RUN apt-get update && apt-get install -y \
    zip unzip git libpng-dev libonig-dev libxml2-dev libzip-dev curl && \
    docker-php-ext-install pdo_mysql mbstring exif pcntl bcmath gd zip && \
    apt-get clean && rm -rf /var/lib/apt/lists/*

# Set working directory
WORKDIR /var/www/html

# Copy vendor dari stage composer
COPY --from=vendor /app/vendor ./vendor

# Copy file aplikasi
COPY . .

# Ubah port listen PHP-FPM dari 9000 ke 8080
RUN sed -i 's|listen = 9000|listen = 8080|' /usr/local/etc/php-fpm.d/www.conf

# Set permission untuk storage & bootstrap
RUN chown -R www-data:www-data storage bootstrap/cache && \
    chmod -R 775 storage bootstrap/cache

# Expose port PHP-FPM
EXPOSE 9000

# Jalankan PHP-FPM
CMD ["php-fpm"]