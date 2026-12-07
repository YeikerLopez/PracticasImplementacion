<?php

use App\Http\Controllers\SolicitudController;
use Illuminate\Support\Facades\Route;

// Laravel antepone /api.
// Productor: crea la solicitud y publica el evento SolicitudCreada.
Route::post('/solicitudes', [SolicitudController::class, 'store'])->name('solicitudes.crear');

// Comprobación: la solicitud y lo que hizo cada suscriptor.
Route::get('/solicitudes/{solicitud}', [SolicitudController::class, 'show'])
    ->whereNumber('solicitud')
    ->name('solicitudes.mostrar');
