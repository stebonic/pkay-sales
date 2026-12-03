FROM php:8.3-cli

# PostgreSQL + mbstring extensions. No OpenSSL tweaks: Render's managed
# Postgres speaks TLS 1.2+ natively and the previous MinProtocol/SECLEVEL
# overrides only made the handshake worse.
RUN apt-get update && apt-get install -y --no-install-recommends \
        libpq-dev \
        libonig-dev \
        ca-certificates \
    && docker-php-ext-install pdo pdo_pgsql mbstring \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /app

COPY . .

# Production defaults; DATABASE_URL and APP_URL are injected by Render.
ENV APP_ENV=production
ENV PHP_CLI_SERVER_WORKERS=4

EXPOSE 8000

# Boot sequence: wait for DB + create schema + seed (idempotent), then serve.
# `sh -c` keeps this working even if the checkout lost the exec bit on Windows.
CMD ["sh", "-c", "php /app/db/migrate.php && exec php -S 0.0.0.0:${PORT:-8000} -t /app"]
