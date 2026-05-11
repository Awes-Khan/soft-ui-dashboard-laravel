FROM composer:2 AS builder

WORKDIR /app
COPY . .
# Remove .env before composer runs — artisan package:discover
# runs during composer install and will fail if .env is present
# but malformed or missing required keys
RUN rm -f .env
RUN composer install --no-dev --optimize-autoloader --no-interaction

FROM php:8.2-fpm

WORKDIR /var/www

# Install system packages
RUN apt-get update && apt-get install -y \
 nginx \
 supervisor \
 git curl zip unzip \
 libpng-dev libonig-dev libxml2-dev \
 procps net-tools \
&& docker-php-ext-install pdo pdo_mysql mbstring bcmath gd opcache \
&& rm -rf /var/lib/apt/lists/*

# Copy application from builder (no .env yet)
COPY --from=builder /app /var/www

# PHP config
COPY docker/php/99-uploads.ini /usr/local/etc/php/conf.d/99-uploads.ini

# Nginx config
COPY docker/nginx/default.conf /etc/nginx/conf.d/default.conf
# Supervisor config
COPY docker/supervisor/supervisord.conf /etc/supervisor/conf.d/supervisord.conf

# Copy .env fetched from Secrets Manager by Jenkins into the final image
COPY .env /var/www/.env
RUN rm -f /etc/nginx/sites-enabled/default || true \
&& rm -f /etc/nginx/conf.d/default.conf.bak || true

# Permissions
RUN chown -R www-data:www-data /var/www \
&& chmod -R 775 storage bootstrap/cache

# Run artisan optimizations now that .env is present and valid
RUN php artisan storage:link || true \
&& php artisan config:cache || true \
&& php artisan route:cache || true \
&& php artisan view:cache || true

EXPOSE 80

CMD ["/usr/bin/supervisord", "-n"]
