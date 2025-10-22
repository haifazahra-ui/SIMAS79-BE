# ----------------------------------------------------
# Stage 1: Build dependencies dengan Composer
# ----------------------------------------------------
FROM composer:2.7 AS vendor

WORKDIR /app

# Install dependency Laravel
COPY composer.json composer.lock ./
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
    docker-php-ext-install pdo_mysql pdo_pgsql mbstring exif pcntl bcmath gd zip && \
    apt-get clean && rm -rf /var/lib/apt/lists/*

# Set working directory
WORKDIR /var/www/html

# Copy vendor dari stage composer
COPY --from=vendor /app/vendor ./vendor

# Set permission untuk storage & bootstrap
COPY --chown=www-data:www-data . .
RUN chmod -R 775 storage bootstrap/cache

# Ubah PHP-FPM listen port ke 8080
RUN sed -i 's/listen = .*/listen = 0.0.0.0:8080/' /usr/local/etc/php-fpm.d/www.conf

# Expose port PHP-FPM
EXPOSE 8080

# Jalankan PHP-FPM
CMD ["php-fpm"]