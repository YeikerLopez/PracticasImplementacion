<?php

namespace App\Http\Controllers;

use App\Models\Visita;
use Illuminate\Http\JsonResponse;
use Throwable;

/**
 * Muestra dónde y con qué se ejecuta la API, para evidenciar el aislamiento:
 * fuera del contenedor responde el PHP de Windows; dentro, el PHP 8.3 de la imagen
 * (Linux), con su propio hostname, sus propios procesos y sus propias variables.
 */
class EntornoController extends Controller
{
    /** Tildes y barras sin escapar, para leer la respuesta con curl. */
    private const JSON_LEGIBLE = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;

    /** GET /api/entorno */
    public function mostrar(): JsonResponse
    {
        try {
            $visitas = Visita::count();
        } catch (Throwable) {
            $visitas = null; // sin base de datos disponible
        }

        return response()->json([
            'instancia' => config('app.instancia'),
            'enContenedor' => file_exists('/.dockerenv'),
            'hostname' => gethostname(),
            'sistema' => PHP_OS_FAMILY,
            'php' => PHP_VERSION,
            'proceso' => getmypid(),
            'appEnv' => config('app.env'),
            'baseDeDatos' => config('database.connections.sqlite.database'),
            'visitas' => $visitas,
        ], 200, [], self::JSON_LEGIBLE);
    }

    /** POST /api/visitas: escribe una fila en la base de datos. */
    public function registrarVisita(): JsonResponse
    {
        $visita = Visita::create(['hostname' => gethostname()]);

        return response()->json([
            'visita' => $visita->id,
            'registradaPor' => $visita->hostname,
            'totalVisitas' => Visita::count(),
        ], 201, [], self::JSON_LEGIBLE);
    }
}
