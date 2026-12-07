<?php

use App\Exceptions\SinResponsable;
use App\Http\Middleware\CorrelationId;
use Illuminate\Validation\ValidationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Genera o propaga X-Correlation-ID en todas las rutas /api.
        $middleware->api(append: [CorrelationId::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // La API responde siempre en JSON, aunque el cliente no envíe "Accept: application/json".
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson()
        );

        // 422 con un mensaje general en español y el detalle por campo.
        $exceptions->render(function (ValidationException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'message' => 'Los datos no son válidos: no se creó la solicitud ni se publicó el evento.',
                    'errors' => $e->errors(),
                ], 422);
            }
        });

        // Solo ocurre en modo SÍNCRONO: la falla de un suscriptor llega hasta la petición.
        // (En modo cola el trabajo falla aparte y la petición ya respondió 201.)
        $exceptions->render(function (SinResponsable $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'error' => 'La solicitud se guardó y el evento se publicó, pero un suscriptor falló dentro de la misma petición (modo síncrono).',
                    'solicitudId' => $e->solicitudId,
                    'detalle' => $e->getMessage(),
                    'sugerencia' => 'Con QUEUE_CONNECTION=database cada suscriptor es un trabajo independiente que se reintenta sin afectar al resto.',
                ], 500);
            }
        });

        // 404 en JSON, sin exponer clases internas.
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json(['error' => 'El recurso solicitado no existe.'], 404);
            }
        });
    })->create();
