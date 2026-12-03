FROM php:8.3-fpm-alpine

# Install system build dependencies and runtime libraries
RUN apk add --no-cache \
    postgresql-dev \
    sqlite-dev \
    libzip-dev \
    icu-dev \
    libpng-dev \
    oniguruma-dev \
    bash \
    curl

# Install and enable PHP core extensions
RUN docker-php-ext-install -j$(nproc) \
    pdo_sqlite \
    pdo_pgsql \
    pdo_mysql \
    opcache \
    zip \
    intl \
    bcmath

# Copy custom production OPcache settings
COPY docker/php/opcache.ini /usr/local/etc/php/conf.d/opcache.ini

# Set working directory
WORKDIR /var/www/html

# Copy application source code
COPY --chown=www-data:www-data . /var/www/html

# Ensure storage and log directories exist and have proper permissions
RUN mkdir -p /var/www/html/storage/logs \
    && chown -R www-data:www-data /var/www/html/storage \
    && chmod -R 775 /var/www/html/storage

# Switch to non-root user
USER www-data

EXPOSE 9000

CMD ["php-fpm"]
