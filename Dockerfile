FROM php:8.2-apache

# Install PostgreSQL development libraries and PDO pgsql driver (for Supabase connection)
RUN apt-get update && apt-get install -y libpq-dev \
    && docker-php-ext-install pdo pdo_pgsql

# Enable Apache mod_rewrite module
RUN a2enmod rewrite

# Copy project files into the web server directory
COPY . /var/www/html/

# Adjust permissions for uploads and assets
RUN chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html

EXPOSE 80
