#!/bin/sh
# Arranque del backend: aplica las migraciones en PostgreSQL y levanta la API.
set -e

# Con dos instancias, solo una aplica las migraciones (MIGRAR=si) para que no compitan.
if [ "${MIGRAR:-si}" = "si" ]; then
    php artisan migrate --force --no-interaction
fi

# Servidor de desarrollo de PHP: válido para el laboratorio, NO para producción
# (en producción: Nginx + PHP-FPM, FrankenPHP u Octane).
exec php artisan serve --host=0.0.0.0 --port=8000
