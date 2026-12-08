<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * GET /api/health
 *
 * 200 {"status":"ok"} cuando la API tiene su configuración y su base de datos.
 * 503 {"status":"error","fallos":[...]} cuando no: quien supervise el contenedor
 * (Docker, un balanceador o un orquestador) sabe que no debe enviarle tráfico.
 */
class SaludController extends Controller
{
    /** Tildes y barras sin escapar, para leer la respuesta con curl. */
    private const JSON_LEGIBLE = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;

    public function __invoke(): JsonResponse
    {
        $fallos = [];

        // La configuración llega por variables de entorno (--env-file); la imagen no trae .env.
        if (blank(config('app.key'))) {
            $fallos[] = 'APP_KEY no está configurada: faltan las variables de entorno';
        }

        try {
            if (! Schema::hasTable('visitas')) {
                $fallos[] = 'La base de datos no tiene sus tablas: faltan las migraciones';
            }
        } catch (Throwable) {
            $fallos[] = 'No se puede abrir la base de datos';
        }

        return $fallos
            ? response()->json(['status' => 'error', 'fallos' => $fallos], 503, [], self::JSON_LEGIBLE)
            : response()->json(['status' => 'ok']); // contrato de la guía: {"status":"ok"}
    }
}
