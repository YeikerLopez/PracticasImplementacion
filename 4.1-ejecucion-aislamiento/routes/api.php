<?php

use App\Http\Controllers\EntornoController;
use App\Http\Controllers\SaludController;
use Illuminate\Support\Facades\Route;

// Laravel antepone /api.

// Salud: 200 {"status":"ok"} si la API puede atender; 503 con el motivo si no.
Route::get('/health', SaludController::class)->name('salud');

// Dónde se ejecuta el proceso: sirve para comparar fuera y dentro del contenedor.
Route::get('/entorno', [EntornoController::class, 'mostrar'])->name('entorno');

// Guarda un dato en la base para comprobar qué persiste al recrear el contenedor.
Route::post('/visitas', [EntornoController::class, 'registrarVisita'])->name('visitas.registrar');
