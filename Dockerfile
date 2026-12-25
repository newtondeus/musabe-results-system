FROM php:8.3-apache

# Install PDO MySQL and common PHP extensions
RUN docker-php-ext-install pdo pdo_mysql mysqli

# Enable Apache mod_rewrite
RUN a2enmod rewrite

# Copy application files
COPY . /var/www/html/

# Set safe ownership
RUN chown -R www-data:www-data /var/www/html

EXPOSE 80
