FROM php:8.2-apache

# Install system packages and PHP extensions required for MySQL and PDF parsing
RUN apt-get update && apt-get install -y --no-install-recommends \
        ca-certificates \
        git \
        unzip \
        libpq-dev \
        libzip-dev \
        zlib1g-dev \
    && docker-php-ext-install -j"$(nproc)" pdo pdo_mysql pdo_pgsql zip \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Enable Apache modules and allow .htaccess overrides (protects uploads/resumes/)
RUN a2enmod rewrite headers \
    && sed -i 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf

# Configure PHP production & upload defaults
RUN { \
        echo 'expose_php = Off'; \
        echo 'error_log = /proc/self/fd/2'; \
        echo 'upload_max_filesize = 8M'; \
        echo 'post_max_size = 10M'; \
        echo 'memory_limit = 256M'; \
        echo 'session.cookie_httponly = 1'; \
        echo 'session.use_strict_mode = 1'; \
    } > /usr/local/etc/php/conf.d/app.ini

WORKDIR /var/www/html

# Install Composer dependencies (smalot/pdfparser) first for better layer caching
COPY composer.json ./
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader \
    && rm -f /usr/bin/composer

# Copy application source
COPY . .

# Ensure upload directory exists and is writable by Apache
RUN mkdir -p /var/www/html/uploads/resumes \
    && chown -R www-data:www-data /var/www/html/uploads

# Entrypoint binds Apache to Render's dynamic $PORT (falls back to 80)
COPY docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/docker-entrypoint.sh \
    && chmod +x /usr/local/bin/docker-entrypoint.sh

EXPOSE 10000

ENTRYPOINT ["/usr/local/bin/docker-entrypoint.sh"]
