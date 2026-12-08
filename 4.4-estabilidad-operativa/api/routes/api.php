<?php

use App\Http\Controllers\EstadoController;
use App\Http\Controllers\VisitaController;
use Illuminate\Support\Facades\Route;

// Laravel antepone /api. Todas pasan por el middleware Observabilidad (bootstrap/app.php).

// Prueba de vida: 200 si el proceso responde.
Route::get('/health', [EstadoController::class, 'health'])->name('health');

// Prueba de dependencias: 200 si PostgreSQL responde, 503 si no.
Route::get('/ready', [EstadoController::class, 'ready'])->name('ready');

// Operación no idempotente (para la discusión de reintentos y POST).
Route::post('/visitas', [VisitaController::class, 'store'])->name('visitas.registrar');
