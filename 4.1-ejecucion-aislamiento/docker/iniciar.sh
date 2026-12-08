#!/bin/sh
# Arranque del contenedor de LABORATORIO.
set -e

# Prepara la base SQLite (en el volumen, si se montó uno) y aplica las migraciones pendientes.
if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ] && [ -n "${DB_DATABASE:-}" ]; then
    [ -f "$DB_DATABASE" ] || touch "$DB_DATABASE"
    php artisan migrate --force --no-interaction
fi

# Servidor de desarrollo de PHP: válido para el laboratorio, NO para producción
# (en producción: Nginx + PHP-FPM, FrankenPHP u Octane).
exec php artisan serve --host=0.0.0.0 --port=8000
