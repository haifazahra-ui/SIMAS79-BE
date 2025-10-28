# ----------------------------------------------------
# Stage 1: Build dependencies with Composer
# ----------------------------------------------------
FROM composer:2.7-php8.2 AS build
# ⬆️ Ganti dari "docker.io/composer:2.7" menjadi "composer:2.7-php8.2"
# agar composer install berjalan di PHP 8.2 environment

WORKDIR /app

# Copy dependency files
COPY composer.json composer.lock ./

# Copy full source code
COPY . .

# Install PHP dependencies (no dev)
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader

# ----------------------------------------------------
# Stage 2: Run Laravel App (without PHP-FPM)
# ----------------------------------------------------
FROM php:8.2-cli AS runner

# Install PHP extensions required by Laravel
RUN apt-get update && apt-get install -y \
    libpq-dev zip unzip git libpng-dev libonig-dev libxml2-dev libzip-dev curl && \
    docker-php-ext-install pdo_mysql pdo_pgsql mbstring exif pcntl bcmath gd zip && \
    apt-get clean && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html

# Copy vendor and source code
COPY --from=build /app /var/www/html

# Copy environment (can override via CI/CD variables)
COPY --from=build /app/.env .env

# Set correct permissions
RUN chown -R www-data:www-data storage bootstrap/cache && \
    chmod -R 775 storage bootstrap/cache

# Expose the port Laravel will run on
EXPOSE 8080

# Run Laravel built-in web server
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8080"]
