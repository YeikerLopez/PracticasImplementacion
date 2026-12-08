# Imagen del BACKEND Laravel de la práctica 4.3 (la construye docker compose: build ./backend).

# ---------- Etapa 1: dependencias de producción ----------
# Composer corre en su propia imagen; a la imagen final solo llega vendor/ SIN paquetes de desarrollo.
FROM composer:2 AS dependencias
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --no-progress
COPY . .
RUN composer dump-autoload --no-dev --optimize --no-interaction

# ---------- Etapa 2: imagen que se ejecuta ----------
FROM php:8.3-cli

# pdo_pgsql: conexión con el nodo PostgreSQL (necesita libpq).
# pcntl: "php artisan serve" atiende SIGTERM/SIGINT (docker stop) siendo el proceso 1.
RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev \
    && docker-php-ext-install pdo_pgsql pcntl \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /app
COPY --from=dependencias /app /app

# Carpetas en las que la aplicación escribe; el proceso NO corre como root.
RUN sed -i 's/\r$//' docker/iniciar.sh \
    && chmod +x docker/iniciar.sh \
    && mkdir -p storage/logs storage/framework/cache/data storage/framework/sessions storage/framework/views \
    && chown -R www-data:www-data storage bootstrap/cache
USER www-data

# Solo se expone dentro de la red interna de compose: el acceso público es por el proxy.
EXPOSE 8000
CMD ["docker/iniciar.sh"]
