FROM php:8.2-apache

# Устанавливаем расширения PDO для PostgreSQL
RUN apt-get update && apt-get install -y libpq-dev \
    && docker-php-ext-install pdo pdo_pgsql \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# Копируем все файлы сайта
COPY . /var/www/html/

# Права
RUN chown -R www-data:www-data /var/www/html

# Apache будет слушать порт 80
EXPOSE 80
