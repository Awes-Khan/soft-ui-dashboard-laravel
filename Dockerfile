FROM composer:2 AS builder

WORKDIR /app
COPY . .
RUN composer install --no-dev --optimize-autoloader --no-interaction

FROM php:8.2-fpm

WORKDIR /var/www

RUN apt-get update && apt-get install -y \
    nginx \
    supervisor \
    git curl zip unzip \
    libpng-dev libonig-dev libxml2-dev \
&& docker-php-ext-install pdo pdo_mysql mbstring bcmath gd opcache \
&& rm -rf /var/lib/apt/lists/*

COPY --from=builder /app /var/www

# REMOVE DEFAULT NGINX CONFIG
RUN rm -f /etc/nginx/sites-enabled/default

RUN chown -R www-data:www-data /var/www \
&& chmod -R 775 storage bootstrap/cache

COPY docker/nginx/default.conf /etc/nginx/conf.d/default.conf
COPY docker/supervisor/supervisord.conf /etc/supervisor/conf.d/supervisord.conf

EXPOSE 80

CMD ["/usr/bin/supervisord"]
