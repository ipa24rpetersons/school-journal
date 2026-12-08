FROM php:8.4-cli

# PostgreSQL bibliotēkas un PHP paplašinājums pdo_pgsql
RUN apt-get update \
 && apt-get install -y libpq-dev \
 && docker-php-ext-install pdo_pgsql \
 && rm -rf /var/lib/apt/lists/*

WORKDIR /app
CMD ["php", "-S", "0.0.0.0:8000", "-t", "public"]