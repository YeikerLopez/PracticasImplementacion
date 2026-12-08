<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Observabilidad de cada operación de la API (práctica 4.4):
 * - Toma el X-Correlation-ID que envía el proxy o el cliente; si falta o no es válido, genera uno.
 * - Lo devuelve en la respuesta junto con X-Instance-ID.
 * - Registra la operación en storage/logs/operaciones.log: instante, método, ruta, código HTTP,
 *   duración e instancia. NO registra cabeceras, cuerpos ni credenciales.
 */
class Observabilidad
{
    public const CABECERA = 'X-Correlation-ID';

    public function handle(Request $request, Closure $next): Response
    {
        $inicio = microtime(true);

        // Entre 1 y 100 letras, números, puntos, guiones o guiones bajos: evita inyectar texto en los registros.
        $recibido = $request->header(self::CABECERA);
        $correlationId = is_string($recibido) && preg_match('/^[A-Za-z0-9._-]{1,100}$/D', $recibido)
            ? $recibido
            : (string) Str::uuid();

        $request->attributes->set('correlation_id', $correlationId);
        Context::add('correlation_id', $correlationId); // se agrega solo a cada línea del log

        $respuesta = $next($request);

        $respuesta->headers->set(self::CABECERA, $correlationId);
        $respuesta->headers->set('X-Instance-ID', (string) config('app.instance_id'));

        Log::channel('operaciones')->info(
            sprintf('%s /%s → %d', $request->method(), $request->path(), $respuesta->getStatusCode()),
            ['instancia' => config('app.instance_id'), 'ms' => round((microtime(true) - $inicio) * 1000, 1)],
        );

        return $respuesta;
    }
}
