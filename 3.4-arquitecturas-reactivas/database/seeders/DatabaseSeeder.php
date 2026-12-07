<?php

namespace Database\Seeders;

use App\Models\Responsable;
use Illuminate\Database\Seeder;

/**
 * Responsables FICTICIOS por categoría (dominio .test).
 * "reclamos" queda a propósito SIN responsable: sirve para el caso de fallo.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        Responsable::create(['categoria' => 'soporte', 'correo' => 'soporte@tienda.test']);
        Responsable::create(['categoria' => 'devoluciones', 'correo' => 'devoluciones@tienda.test']);
    }
}
