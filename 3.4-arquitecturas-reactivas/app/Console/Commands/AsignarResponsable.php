<?php

namespace App\Console\Commands;

use App\Models\Responsable;
use App\Models\Solicitud;
use Illuminate\Console\Command;

/**
 * Asigna (o cambia) el responsable de una categoría. Sirve para corregir el caso
 * de fallo y luego reintentar las notificaciones con: php artisan queue:retry all
 *
 *   php artisan responsables:asignar reclamos reclamos@tienda.test
 */
class AsignarResponsable extends Command
{
    protected $signature = 'responsables:asignar {categoria} {correo}';

    protected $description = 'Asigna el responsable que recibe las notificaciones de una categoría';

    public function handle(): int
    {
        $categoria = (string) $this->argument('categoria');
        $correo = (string) $this->argument('correo');

        if (! in_array($categoria, Solicitud::CATEGORIAS, true)) {
            $this->error('Categoría no válida. Use: '.implode(', ', Solicitud::CATEGORIAS));

            return self::INVALID;
        }
        if (! filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $this->error('El correo no es válido.');

            return self::INVALID;
        }

        Responsable::updateOrCreate(['categoria' => $categoria], ['correo' => $correo]);
        $this->info("Responsable de «{$categoria}»: {$correo}. Para reintentar las notificaciones fallidas: php artisan queue:retry all");

        return self::SUCCESS;
    }
}
