FROM php:8.3-cli

# Install PostgreSQL client and required extensions
RUN apt-get update && apt-get install -y \
    libpq-dev \
    zlib1g-dev \
    libonig-dev \
    ca-certificates \
    && docker-php-ext-install pdo pdo_pgsql mbstring

# Set working directory
WORKDIR /app

# Copy project files
COPY . .

# Expose port for Render (Render injects $PORT at runtime)
EXPOSE 8000

# Render's managed PostgreSQL requires TLS
ENV PGSSLMODE=require

# Start PHP built-in server on Render's PORT
CMD php -S 0.0.0.0:$PORT -t /app
