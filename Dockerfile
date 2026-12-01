FROM php:8.3-apache

# Install PostgreSQL client and required extensions
RUN apt-get update && apt-get install -y \
    libpq-dev \
    && docker-php-ext-install pdo pdo_pgsql

# Enable Apache mod_rewrite (needed for .htaccess routing)
RUN a2enmod rewrite

# Set working directory
WORKDIR /app

# Copy project files
COPY . .

# Expose port 80 for Render
EXPOSE 80

# Start Apache in foreground
CMD ["apache2-foreground"]
