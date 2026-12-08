<?php

namespace App\Http\Controllers;

use App\Models\Visita;
use Illuminate\Http\JsonResponse;

/**
 * POST /api/visitas: una operación NO idempotente (cada llamada crea una fila).
 * Sirve para explicar por qué el proxy no debe reintentar un POST que ya llegó al backend.
 */
class VisitaController extends Controller
{
    public function store(): JsonResponse
    {
        $visita = Visita::create(['hostname' => (string) config('app.instance_id')]);

        return response()->json([
            'visita' => $visita->id,
            'instance_id' => config('app.instance_id'),
            'totalVisitas' => Visita::count(),
        ], 201);
    }
}
