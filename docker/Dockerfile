FROM php:8.3-apache
RUN apt-get update && apt-get install -y --no-install-recommends libzip-dev libonig-dev libpng-dev libjpeg62-turbo-dev libfreetype6-dev libcurl4-openssl-dev unzip git \
 && docker-php-ext-configure gd --with-freetype --with-jpeg \
 && docker-php-ext-install -j$(nproc) pdo_mysql mysqli mbstring zip gd curl \
 && a2enmod rewrite headers expires \
 && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
COPY docker/php.ini /usr/local/etc/php/conf.d/project.ini
COPY docker/entrypoint.sh /usr/local/bin/qldt-entrypoint
# Bỏ ký tự CR nếu file được checkout trên Windows
RUN sed -i 's/\r$//' /usr/local/bin/qldt-entrypoint && chmod +x /usr/local/bin/qldt-entrypoint
WORKDIR /var/www/html
COPY scr/composer.json scr/composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist
ENTRYPOINT ["qldt-entrypoint"]
CMD ["apache2-foreground"]
