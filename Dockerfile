# Multi-stage Dockerfile for Laravel 11 + Octane + Swoole
# Optimized for PHP 8.3 on ARM64 (Apple Silicon)

# Build stage
FROM php:8.3-cli-alpine AS builder

# Install system dependencies and PHP extensions
RUN apk add --no-cache \
    postgresql-dev \
    libpq \
    libzip-dev \
    zip \
    unzip \
    git \
    curl \
    oniguruma-dev \
    autoconf \
    g++ \
    make \
    linux-headers \
    openssl-dev \
    pcre-dev \
    brotli-dev \
    icu-dev \
    && docker-php-ext-install \
    pdo \
    pdo_pgsql \
    pgsql \
    zip \
    mbstring \
    pcntl \
    bcmath \
    sockets \
    intl

# Install Swoole
RUN pecl install swoole \
    && docker-php-ext-enable swoole

# Install Redis extension
RUN pecl install redis \
    && docker-php-ext-enable redis

# Install MongoDB extension
RUN pecl install mongodb \
    && docker-php-ext-enable mongodb

# Install EDOT PHP (Elastic Distribution for OpenTelemetry)
# Download and install the APK package for ARM64 (Apple Silicon)
RUN cd /tmp \
    && curl -L -o elastic-otel-php.apk \
       https://github.com/elastic/elastic-otel-php/releases/download/v1.2.0/elastic-otel-php_1.2.0_aarch64.apk \
    && apk add --allow-untrusted elastic-otel-php.apk \
    && rm elastic-otel-php.apk

# Copy EDOT PHP configuration
COPY elastic-otel.ini /usr/local/etc/php/conf.d/99-elastic-otel.ini

# Install Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Set working directory
WORKDIR /var/www/html

# Copy composer files
COPY composer.json composer.lock ./

# Install dependencies (skip autoloader generation for now)
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist

# Production stage
FROM php:8.3-cli-alpine

# Install runtime dependencies only
RUN apk add --no-cache \
    postgresql-libs \
    libzip \
    oniguruma \
    brotli-libs \
    icu-libs

# Copy PHP extensions from builder
COPY --from=builder /usr/local/lib/php/extensions/ /usr/local/lib/php/extensions/
COPY --from=builder /usr/local/etc/php/conf.d/ /usr/local/etc/php/conf.d/

# Copy EDOT PHP installation from builder
COPY --from=builder /opt/elastic /opt/elastic

# Copy Composer from builder
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Set working directory
WORKDIR /var/www/html

# Copy vendor from builder
COPY --from=builder /var/www/html/vendor ./vendor

# Copy application files
COPY . .

# Set permissions
RUN chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html/storage \
    && chmod -R 755 /var/www/html/bootstrap/cache

# Generate optimized autoloader
RUN composer dump-autoload --optimize --no-dev

# Create a non-root user
USER www-data

# Expose Octane port
EXPOSE 8000

# Health check
HEALTHCHECK --interval=30s --timeout=3s --start-period=40s --retries=3 \
    CMD curl -f http://localhost:8000/api/health || exit 1

# Start Octane server
CMD ["php", "artisan", "octane:start", "--host=0.0.0.0", "--port=8000"]
