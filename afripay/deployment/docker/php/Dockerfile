# =============================================================================
# AfriPay Backend — Production PHP 8.2-FPM Image
# =============================================================================
FROM php:8.2-fpm-bookworm

LABEL maintainer="AfriPay Engineering <devops@afripay.com>"

# Install system dependencies & build libraries for PHP extensions
RUN apt-get update && apt-get install -y --no-install-recommends \
    git \
    curl \
    unzip \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    libwebp-dev \
    libzip-dev \
    libicu-dev \
    libonig-dev \
    libxml2-dev \
    supervisor \
    && rm -rf /var/lib/apt/lists/*

# Configure and install required PHP extensions
RUN docker-php-ext-configure gd \
        --with-freetype \
        --with-jpeg \
        --with-webp \
    && docker-php-ext-install -j$(nproc) \
        pdo_mysql \
        gd \
        zip \
        bcmath \
        intl \
        opcache \
        pcntl \
        mbstring \
        xml

# Install PHP Redis extension via PECL
RUN pecl install redis \
    && docker-php-ext-enable redis

# Install Composer 2
COPY --from=composer:2.7 /usr/bin/composer /usr/bin/composer

# Production PHP & OPcache Configuration
RUN { \
        echo "expose_php = Off"; \
        echo "display_errors = Off"; \
        echo "display_startup_errors = Off"; \
        echo "log_errors = On"; \
        echo "error_log = /proc/self/fd/2"; \
        echo "memory_limit = 512M"; \
        echo "upload_max_filesize = 20M"; \
        echo "post_max_size = 25M"; \
        echo "max_execution_time = 120"; \
        echo "realpath_cache_size = 4096K"; \
        echo "realpath_cache_ttl = 600"; \
        echo "date.timezone = UTC"; \
    } > /usr/local/etc/php/conf.d/99-afripay-production.ini

RUN { \
        echo "opcache.enable=1"; \
        echo "opcache.enable_cli=0"; \
        echo "opcache.memory_consumption=256"; \
        echo "opcache.interned_strings_buffer=16"; \
        echo "opcache.max_accelerated_files=20000"; \
        echo "opcache.validate_timestamps=0"; \
        echo "opcache.save_comments=1"; \
        echo "opcache.fast_shutdown=1"; \
        echo "opcache.jit=1255"; \
        echo "opcache.jit_buffer_size=64M"; \
    } > /usr/local/etc/php/conf.d/99-opcache.ini

# Tune PHP-FPM pool for production concurrency
RUN { \
        echo "[www]"; \
        echo "pm = dynamic"; \
        echo "pm.max_children = 50"; \
        echo "pm.start_servers = 5"; \
        echo "pm.min_spare_servers = 5"; \
        echo "pm.max_spare_servers = 20"; \
        echo "pm.max_requests = 1000"; \
        echo "clear_env = no"; \
        echo "catch_workers_output = yes"; \
    } > /usr/local/etc/php-fpm.d/zz-afripay-pool.conf

# Scheduler entrypoint script (runs Laravel schedule:run every minute cleanly)
RUN printf '#!/bin/sh\nset -e\ntrap "exit 0" TERM INT\nwhile true; do\n  php /var/www/backend/artisan schedule:run --verbose --no-interaction\n  sleep 60 &\n  wait $!\ndone\n' \
    > /usr/local/bin/scheduler-entrypoint.sh \
    && chmod +x /usr/local/bin/scheduler-entrypoint.sh

# Set working directory & permissions
WORKDIR /var/www/backend
RUN chown -R www-data:www-data /var/www

USER www-data

EXPOSE 9000

CMD ["php-fpm"]
