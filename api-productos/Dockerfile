FROM php:8.3-cli-alpine
WORKDIR /app
COPY index.php .
RUN mkdir -p data
ENV PHP_CLI_SERVER_WORKERS=4
EXPOSE 8002
CMD ["php", "-S", "0.0.0.0:8002", "index.php"]
