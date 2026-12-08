# Imagen de LABORATORIO de la API Laravel (práctica 4.1, IS-803).
#   docker build -t is803-api:v1 .
#   docker run --rm -p 8000:8000 --env-file .env.docker is803-api:v1

# ---------- Etapa 1: dependencias de producción ----------
# Composer corre en su propia imagen; a la imagen final solo llega vendor/ SIN paquetes de desarrollo.
FROM composer:2 AS dependencias
WORKDIR /app
# Primero solo composer.json/lock: si no cambian, Docker reutiliza esta capa y no vuelve a descargar.
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --no-progress
COPY . .
RUN composer dump-autoload --no-dev --optimize --no-interaction

# ---------- Etapa 2: imagen que se ejecuta ----------
FROM php:8.3-cli

# pcntl: permite que "php artisan serve" atienda SIGTERM y SIGINT (docker stop, Ctrl+C) siendo el proceso 1.
# pdo_sqlite, mbstring, openssl y tokenizer ya vienen en php:8.3-cli.
RUN docker-php-ext-install pcntl

WORKDIR /app
COPY --from=dependencias /app /app

# Carpetas en las que la aplicación escribe; el proceso NO corre como root.
RUN sed -i 's/\r$//' docker/iniciar.sh \
    && chmod +x docker/iniciar.sh \
    && mkdir -p database/datos storage/logs storage/framework/cache/data storage/framework/sessions storage/framework/views \
    && chown -R www-data:www-data storage bootstrap/cache database/datos
USER www-data

# La base SQLite vive en /app/database/datos: para conservarla se monta un volumen ahí (-v).
EXPOSE 8000
CMD ["docker/iniciar.sh"]
