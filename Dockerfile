# ----------------------------------------------------
# Stage 1: Build dependencies dengan Composer
# ----------------------------------------------------
FROM composer:2.7 AS vendor

WORKDIR /app

# Copy semua file
COPY . .

# Install dependency Laravel
RUN composer install --no-dev --optimize-autoloader --no-interaction

# ----------------------------------------------------
# Stage 2: Setup Laravel App di PHP-FPM
# ----------------------------------------------------
FROM php:8.2-fpm

# Install ekstensi PHP yang dibutuhkan Laravel
RUN apt-get update && apt-get install -y \
    zip unzip git libpng-dev libonig-dev libxml2-dev libzip-dev curl && \
    docker-php-ext-install pdo_mysql pdo_pgsql mbstring exif pcntl bcmath gd zip && \
    apt-get clean && rm -rf /var/lib/apt/lists/*

# Set working directory
WORKDIR /var/www/html

# Copy file aplikasi
COPY . .

# Copy vendor dari stage composer
COPY --from=vendor /app/vendor ./vendor

# Set permission untuk storage & bootstrap
RUN chown -R www-data:www-data storage bootstrap/cache && \
    chmod -R 775 storage bootstrap/cache

# Expose port PHP-FPM
EXPOSE 9000

# Jalankan PHP-FPM
CMD ["php-fpm"]