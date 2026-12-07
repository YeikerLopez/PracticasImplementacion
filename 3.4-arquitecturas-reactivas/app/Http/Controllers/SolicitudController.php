<?php

namespace App\Http\Controllers;

use App\Events\SolicitudCreada;
use App\Http\Requests\CrearSolicitudRequest;
use App\Models\Solicitud;
use App\Support\Fecha;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SolicitudController extends Controller
{
    private const SUSCRIPTORES = ['RegistrarAuditoria', 'NotificarResponsable'];

    /**
     * PRODUCTOR: valida, guarda la solicitud y publica SolicitudCreada.
     * El evento se publica dentro de la transacción, pero por ShouldDispatchAfterCommit
     * Laravel lo entrega SOLO cuando la solicitud ya quedó guardada.
     */
    public function store(CrearSolicitudRequest $request): JsonResponse
    {
        $correlationId = $request->attributes->get('correlation_id');

        $solicitud = DB::transaction(function () use ($request, $correlationId) {
            $solicitud = Solicitud::create([
                'asunto' => $request->validated('asunto'),
                'descripcion' => $request->validated('descripcion'),
                'categoria' => $request->validated('categoria', 'soporte'),
                'correlation_id' => $correlationId,
            ]);

            SolicitudCreada::dispatch($solicitud->id, Fecha::iso($solicitud->created_at), $correlationId);

            return $solicitud;
        });

        $modo = config('queue.default');
        Log::channel('eventos')->info("productor: solicitud #{$solicitud->id} guardada; se publicó SolicitudCreada", [
            'solicitud_id' => $solicitud->id,
            'categoria' => $solicitud->categoria,
            'modo' => $modo,
            'proceso' => getmypid(),
        ]);

        return response()->json([
            'solicitud' => $this->resumen($solicitud),
            'evento' => [
                'nombre' => 'SolicitudCreada',
                'solicitudId' => $solicitud->id,
                'fecha' => Fecha::iso($solicitud->created_at),
                'correlationId' => $correlationId,
            ],
            'reacciones' => [
                'suscriptores' => self::SUSCRIPTORES,
                'modo' => $modo,
                'explicacion' => $modo === 'sync'
                    ? 'Síncrono: los suscriptores ya se ejecutaron dentro de esta misma petición.'
                    : 'Asíncrono: los suscriptores quedaron en la cola y los ejecuta "php artisan queue:work".',
            ],
            'consultarReacciones' => route('solicitudes.mostrar', $solicitud->id),
        ], 201);
    }

    /** Muestra la solicitud y lo que hizo cada suscriptor (o si aún está pendiente). */
    public function show(Solicitud $solicitud): JsonResponse
    {
        $auditoria = $solicitud->auditoria()->get();
        $notificacion = $solicitud->notificacion;

        return response()->json([
            'solicitud' => $this->resumen($solicitud),
            'reacciones' => [
                'RegistrarAuditoria' => $auditoria->isEmpty() ? ['estado' => 'pendiente'] : [
                    'estado' => 'ejecutada',
                    'registros' => $auditoria->map(fn ($a) => [
                        'evento' => $a->evento,
                        'ejecutadoPor' => $a->ejecutado_por,
                        'proceso' => $a->proceso,
                        'registradoEn' => Fecha::iso($a->registrado_en),
                    ])->all(),
                ],
                'NotificarResponsable' => ! $notificacion ? ['estado' => 'pendiente o fallida'] : [
                    'estado' => 'ejecutada',
                    'destinatario' => $notificacion->destinatario,
                    'mensaje' => $notificacion->mensaje,
                    'canal' => $notificacion->canal,
                    'ejecutadoPor' => $notificacion->ejecutado_por,
                    'proceso' => $notificacion->proceso,
                    'enviadaEn' => Fecha::iso($notificacion->enviada_en),
                ],
            ],
        ]);
    }

    private function resumen(Solicitud $solicitud): array
    {
        return [
            'id' => $solicitud->id,
            'asunto' => $solicitud->asunto,
            'categoria' => $solicitud->categoria,
            'estado' => $solicitud->estado,
            'correlationId' => $solicitud->correlation_id,
            'creadaEn' => Fecha::iso($solicitud->created_at),
        ];
    }
}
