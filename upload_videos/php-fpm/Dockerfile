# php-fpm/Dockerfile

FROM php:8.3-fpm

# Install system deps: ffmpeg + mariadb client libs + unzip basics
RUN apt-get update && apt-get install -y --no-install-recommends \
    ffmpeg \
    libmariadb-dev \
    libonig-dev \
    libzip-dev \
    zip \
    unzip \
    && rm -rf /var/lib/apt/lists/*

# Install PHP extensions: pdo_mysql
RUN docker-php-ext-install pdo_mysql

# Set working dir
WORKDIR /var/www/html

# Copy application code into image (we still mount volume at runtime, but this makes image self-contained)
COPY ../app /var/www/html

# Make sure uploads and hls exist and are writable
RUN mkdir -p /var/www/html/uploads /var/www/html/hls \
 && chown -R www-data:www-data /var/www/html

USER www-data

CMD ["php-fpm"]
