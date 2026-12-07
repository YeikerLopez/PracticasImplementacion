<?php

namespace App\Listeners;

use App\Events\SolicitudCreada;
use App\Models\AuditoriaEvento;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;

/**
 * SUSCRIPTOR 1: deja constancia del evento en la tabla de auditoría.
 *
 * ShouldQueue: con QUEUE_CONNECTION=sync corre dentro de la petición; con
 * QUEUE_CONNECTION=database se encola y lo ejecuta "php artisan queue:work".
 */
class RegistrarAuditoria implements ShouldQueue
{
    use InteractsWithQueue;

    public int $tries = 3;

    public function handle(SolicitudCreada $evento): void
    {
        $ejecutadoPor = $this->job?->getConnectionName() ?? 'sync';

        AuditoriaEvento::create([
            'evento' => 'SolicitudCreada',
            'solicitud_id' => $evento->solicitudId,
            'correlation_id' => $evento->correlationId,
            'ejecutado_por' => $ejecutadoPor,
            'proceso' => getmypid(),
            'registrado_en' => now(),
        ]);

        // El correlation_id no se repite aquí: Context lo agrega a la línea (también dentro del worker).
        Log::channel('eventos')->info('suscriptor RegistrarAuditoria: auditoría registrada', [
            'solicitud_id' => $evento->solicitudId,
            'ejecutado_por' => $ejecutadoPor,
            'proceso' => getmypid(),
        ]);
    }
}
