FROM php:8.3-fpm

# Install dependencies
RUN apt-get update && apt-get install -y \
    zip unzip git curl libpq-dev libpng-dev libjpeg-dev libfreetype6-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install gd pdo pdo_mysql

# Install Composer globally
RUN curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer

# Set working directory
WORKDIR /var/www/html

# Copy project code
COPY --chown=www-data:www-data . .

# Install PHP dependencies
RUN composer install

# Fix permissions for Symfony
RUN chown -R www-data:www-data /var/www/html \
    && chmod -R 775 var

EXPOSE 9000

CMD ["php-fpm"]
