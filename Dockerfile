FROM php:8.3-cli

# Install PostgreSQL client and required extensions
RUN apt-get update && apt-get install -y \
    libpq-dev \
    libssl-dev \
    zlib1g-dev \
    libonig-dev \
    ca-certificates \
    && docker-php-ext-install pdo pdo_pgsql mbstring

# Configure OpenSSL for TLS 1.2+ (required by Render's managed PostgreSQL)
RUN echo 'MinProtocol = TLSv1.2' >> /etc/ssl/openssl.cnf
RUN echo 'CipherString = DEFAULT@SECLEVEL=1' >> /etc/ssl/openssl.cnf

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
