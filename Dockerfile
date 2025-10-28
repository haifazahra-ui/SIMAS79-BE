# ----------------------------------------------------
# Stage 1: Build dependencies with PHP 8.2 + Composer
# ----------------------------------------------------
FROM php:8.2-cli AS build

# Install dependencies untuk composer
RUN apt-get update && apt-get install -y \
    git unzip zip curl libzip-dev && \
    docker-php-ext-install zip && \
    curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer

WORKDIR /app

# Copy composer files
COPY composer.json composer.lock ./

# Copy seluruh source code
COPY . .

# Install dependencies (tanpa dev)
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader

# ----------------------------------------------------
# Stage 2: Laravel runtime
# ----------------------------------------------------
FROM php:8.2-cli AS runner

# Install PHP extensions yang dibutuhkan Laravel
RUN apt-get update && apt-get install -y \
    libpq-dev zip unzip git libpng-dev libonig-dev libxml2-dev libzip-dev curl && \
    docker-php-ext-install pdo_mysql pdo_pgsql mbstring exif pcntl bcmath gd zip && \
    apt-get clean && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html

# Copy hasil build dari stage pertama
COPY --from=build /app /var/www/html

# Copy environment (jika ada)
COPY --from=build /app/.env .env

# Set permission
RUN chown -R www-data:www-data storage bootstrap/cache && \
    chmod -R 775 storage bootstrap/cache

EXPOSE 8080

# Jalankan Laravel
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8080"]
