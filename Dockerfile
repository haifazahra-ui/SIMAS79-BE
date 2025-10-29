# ----------------------------------------------------
# Single Stage: Laravel PHP 8.2 + Composer
# ----------------------------------------------------
FROM php:8.2-cli

# Install dependencies system + PHP extensions
RUN apt-get update && apt-get install -y \
    git unzip zip curl libpq-dev libpng-dev libonig-dev libxml2-dev libzip-dev && \
    docker-php-ext-install pdo_mysql pdo_pgsql mbstring exif pcntl bcmath gd zip && \
    apt-get clean && rm -rf /var/lib/apt/lists/*

# Install Composer
RUN curl -sS https://getcomposer.org/installer | php \
    -- --install-dir=/usr/local/bin --filename=composer

# Set working directory
WORKDIR /var/www/html

# Copy seluruh source code
COPY . .

# Copy dependency files first (for cache efficiency)
COPY composer.json composer.lock ./

# Install dependencies (tanpa dev)
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader

# Copy environment (aktifkan bila digunakan untuk local build)
# COPY .env .env

# Set permission (untuk Laravel)
RUN chown -R www-data:www-data storage bootstrap/cache && \
    chmod -R 775 storage bootstrap/cache

# Expose port Laravel
EXPOSE 8080

# Jalankan Laravel dev server
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8080"]