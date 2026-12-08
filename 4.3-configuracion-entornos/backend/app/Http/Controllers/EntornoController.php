<?php

namespace App\Http\Controllers;

use App\Models\Visita;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

/**
 * Muestra dónde se ejecuta el backend y por dónde llegó la petición.
 * Detrás del proxy: la IP remota es la del proxy y el cliente real viaja en X-Forwarded-For.
 * Nunca muestra contraseñas: de la base solo el motor, el host, el puerto y el nombre.
 */
class EntornoController extends Controller
{
    /** Tildes y barras sin escapar, para leer la respuesta con curl. */
    private const JSON_LEGIBLE = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;

    /** GET /api/entorno */
    public function mostrar(Request $request): JsonResponse
    {
        try {
            $visitas = Visita::count();
        } catch (Throwable) {
            $visitas = null; // sin base de datos disponible
        }

        $conexion = config('database.connections.'.config('database.default'));

        return response()->json([
            'instancia' => config('app.instancia'),
            'hostname' => gethostname(),
            'php' => PHP_VERSION,
            'peticion' => [
                'ipRemota' => $request->server('REMOTE_ADDR'),          // quien abrió la conexión (el proxy)
                'reenviadaPara' => $request->header('X-Forwarded-For'), // cliente original, según el proxy
                'idDelProxy' => $request->header('X-Request-ID'),
            ],
            'baseDeDatos' => [
                'motor' => $conexion['driver'],
                'host' => $conexion['host'] ?? null,
                'puerto' => $conexion['port'] ?? null,
                'nombre' => $conexion['driver'] === 'sqlite' ? basename((string) $conexion['database']) : $conexion['database'],
            ],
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
