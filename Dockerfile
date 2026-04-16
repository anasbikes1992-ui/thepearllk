FROM php:8.3-fpm-alpine AS base

# Install system dependencies
RUN apk add --no-cache \
    git \
    curl \
    libpng-dev \
    libzip-dev \
    zip \
    unzip \
    postgresql-dev \
    linux-headers \
    $PHPIZE_DEPS

# Install PHP extensions
RUN docker-php-ext-install pdo pdo_pgsql pgsql zip exif pcntl bcmath gd opcache

# Install Redis extension
RUN pecl install redis && docker-php-ext-enable redis

# Install Composer
COPY --from=composer:2.7 /usr/bin/composer /usr/bin/composer

# Install Node.js (for building assets if needed)
RUN apk add --no-cache nodejs npm

WORKDIR /var/www/html

# Development stage
FROM base AS development

# Copy application files
COPY . .

# Install dependencies
RUN composer install --no-interaction --optimize-autoloader --no-dev

# Set permissions
RUN chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache

# Expose ports
EXPOSE 8000 8080

# Start Laravel Octane with Reverb
CMD php artisan octane:start --host=0.0.0.0 --port=8000 & php artisan reverb:start --host=0.0.0.0 --port=8080

# Production stage
FROM base AS production

# Copy application files
COPY . .

# Install production dependencies only
RUN composer install --no-interaction --optimize-autoloader --no-dev --prefer-dist

# Optimize Laravel
RUN php artisan config:cache && \
    php artisan route:cache && \
    php artisan view:cache

# Set permissions
RUN chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache

EXPOSE 8000 8080

CMD php artisan octane:start --host=0.0.0.0 --port=8000 --server=roadrunner
