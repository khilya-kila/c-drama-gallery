
# ==========================================
# NODE.JS SOURCE
# ==========================================
FROM node:22-bookworm AS node


# ==========================================
# FRONTEND BUILD: PHP + NODE.JS + LARAVEL
# ==========================================
FROM php:8.4-cli-bookworm AS frontend

RUN apt-get update && apt-get install -y \
    git \
    unzip \
    libicu-dev \
    libzip-dev \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    libxml2-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install \
        bcmath \
        exif \
        gd \
        intl \
        pdo_mysql \
        zip \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Node.js + NPM
COPY --from=node /usr/local/bin/node /usr/local/bin/node
COPY --from=node /usr/local/lib/node_modules/npm /usr/local/lib/node_modules/npm

RUN ln -s /usr/local/lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm \
    && ln -s /usr/local/lib/node_modules/npm/bin/npx-cli.js /usr/local/bin/npx

# Laravel source
WORKDIR /app

ARG APP_URL=http://localhost:8000
ARG APP_NAME="C-Drama Gallery"

COPY . .
RUN rm -f public/hot public/fonts-manifest.dev.json

# PHP dependencies
RUN composer install \
    --no-dev \
    --no-interaction \
    --prefer-dist \
    --optimize-autoloader

# Generate Wayfinder routes using deployment URL
RUN APP_URL=${APP_URL} php artisan wayfinder:generate --with-form

# Build Vue + Vite
RUN npm ci

RUN APP_URL=${APP_URL} VITE_APP_NAME="${APP_NAME}" npm run build

# ==========================================
# PRODUCTION: PHP 8.4 + APACHE
# ==========================================
FROM php:8.4-apache AS production

RUN apt-get update && apt-get install -y \
    git \
    unzip \
    libicu-dev \
    libzip-dev \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    libxml2-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install \
        bcmath \
        exif \
        gd \
        intl \
        pdo_mysql \
        zip \
        opcache \
    && a2enmod rewrite \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Laravel working directory
WORKDIR /var/www/html

# Copy Laravel source
COPY . .
RUN rm -f public/hot public/fonts-manifest.dev.json

# Install PHP dependencies
RUN composer install \
    --no-dev \
    --no-interaction \
    --prefer-dist \
    --optimize-autoloader

# Copy frontend build assets
COPY --from=frontend /app/public/build ./public/build

# Apache document root -> Laravel public
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public

RUN printf "upload_max_filesize = 25M\npost_max_size = 64M\n" > /usr/local/etc/php/conf.d/uploads.ini

RUN sed -ri \
    -e 's!/var/www/html!/var/www/html/public!g' \
    /etc/apache2/sites-available/000-default.conf \
    /etc/apache2/apache2.conf

# Storage symlink
RUN rm -f public/storage \
    && php artisan storage:link

# Laravel cache directories
RUN mkdir -p \
    storage/framework/cache \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

# Permissions
RUN chown -R www-data:www-data \
    storage \
    bootstrap/cache

# Apache port
EXPOSE 80

CMD ["apache2-foreground"]
