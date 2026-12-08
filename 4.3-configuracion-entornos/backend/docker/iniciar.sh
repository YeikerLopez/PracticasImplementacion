#!/bin/sh
# Arranque del backend: aplica las migraciones en PostgreSQL y levanta la API.
set -e

php artisan migrate --force --no-interaction

# Servidor de desarrollo de PHP: válido para el laboratorio, NO para producción
# (en producción: Nginx + PHP-FPM, FrankenPHP u Octane).
exec php artisan serve --host=0.0.0.0 --port=8000
