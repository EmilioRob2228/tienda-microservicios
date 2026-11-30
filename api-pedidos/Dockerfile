FROM php:8.3-cli-alpine
RUN apk add --no-cache postgresql-dev && docker-php-ext-install pdo_pgsql
WORKDIR /app
COPY index.php .
ENV PHP_CLI_SERVER_WORKERS=4
EXPOSE 8006
CMD ["php", "-S", "0.0.0.0:8006", "index.php"]
