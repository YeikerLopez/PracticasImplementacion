<?php

namespace App\Listeners;

use App\Events\SolicitudCreada;
use App\Exceptions\SinResponsable;
use App\Models\Notificacion;
use App\Models\Responsable;
use App\Models\Solicitud;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * SUSCRIPTOR 2: avisa al responsable de la categoría (notificación SIMULADA:
 * se registra en la tabla notificaciones y en el log; no se envían correos).
 *
 * Si la categoría no tiene responsable, falla. En modo cola se reintenta y,
 * si sigue fallando, queda en failed_jobs SIN afectar a la auditoría.
 */
class NotificarResponsable implements ShouldQueue
{
    use InteractsWithQueue;

    public int $tries = 3;

    /** Segundos de espera entre reintentos. */
    public array $backoff = [2, 4];

    public function handle(SolicitudCreada $evento): void
    {
        $ejecutadoPor = $this->job?->getConnectionName() ?? 'sync';
        $solicitud = Solicitud::findOrFail($evento->solicitudId);
        // El correlation_id lo agrega Context a cada línea (también dentro del worker).
        $contexto = ['solicitud_id' => $solicitud->id, 'ejecutado_por' => $ejecutadoPor, 'proceso' => getmypid()];

        $responsable = Responsable::firstWhere('categoria', $solicitud->categoria);
        if (! $responsable) {
            Log::channel('eventos')->warning('suscriptor NotificarResponsable: falló el intento '.($this->attempts() ?: 1), $contexto + [
                'motivo' => "sin responsable para «{$solicitud->categoria}»",
            ]);

            throw new SinResponsable("No hay un responsable asignado para la categoría «{$solicitud->categoria}».", $solicitud->id);
        }

        // firstOrCreate: si el trabajo se reintentara después de enviar, no se duplica la notificación.
        Notificacion::firstOrCreate(['solicitud_id' => $solicitud->id], [
            'destinatario' => $responsable->correo,
            'mensaje' => "Nueva solicitud #{$solicitud->id} ({$solicitud->categoria}): {$solicitud->asunto}",
            'canal' => 'correo (simulado)',
            'correlation_id' => $evento->correlationId,
            'ejecutado_por' => $ejecutadoPor,
            'proceso' => getmypid(),
            'enviada_en' => now(),
        ]);

        Log::channel('eventos')->info("suscriptor NotificarResponsable: notificación simulada enviada a {$responsable->correo}", $contexto);
    }

    /** Se llama cuando la reacción no se pudo completar. */
    public function failed(SolicitudCreada $evento, Throwable $error): void
    {
        $mensaje = config('queue.default') === 'sync'
            ? 'suscriptor NotificarResponsable: falló en modo síncrono; el error llegó a la petición (sin reintentos ni failed_jobs)'
            : "suscriptor NotificarResponsable: falló definitivamente tras {$this->tries} intentos; el trabajo queda en failed_jobs";

        Log::channel('eventos')->error($mensaje, [
            'solicitud_id' => $evento->solicitudId,
            'motivo' => $error->getMessage(),
        ]);
    }
}
