<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Dos pruebas distintas (guía del Grupo 06):
 * - /api/health: prueba de VIDA. Si el proceso responde, 200. No consulta dependencias.
 * - /api/ready:  prueba de DEPENDENCIAS. SELECT 1 en PostgreSQL: 200 si responde, 503 si no.
 * Ninguna devuelve datos internos (ni mensajes de error, ni host, ni usuario de la base).
 */
class EstadoController extends Controller
{
    public function health(): JsonResponse
    {
        return response()->json(['status' => 'up', 'instance_id' => config('app.instance_id')]);
    }

    public function ready(): JsonResponse
    {
        try {
            DB::select('SELECT 1');

            return response()->json(['ready' => true, 'instance_id' => config('app.instance_id')]);
        } catch (Throwable $e) {
            // El diagnóstico queda en el log (solo el tipo de error), no en la respuesta.
            Log::channel('operaciones')->warning('ready: PostgreSQL no responde', [
                'instancia' => config('app.instance_id'),
                'error' => class_basename($e),
            ]);

            return response()->json(['ready' => false, 'instance_id' => config('app.instance_id')], 503);
        }
    }
}
