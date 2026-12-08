<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Práctica 4.2: pruebas de GET /api/health que el pipeline de GitHub Actions ejecuta en cada cambio.
 */
class SaludTest extends TestCase
{
    use RefreshDatabase;

    /** La transacción de cada prueba va sobre la base de pruebas, aunque una prueba cambie la conexión por defecto. */
    protected array $connectionsToTransact = ['sqlite'];

    public function test_health_responde_200_con_status_ok(): void
    {
        $this->getJson('/api/health')
            ->assertStatus(200)
            ->assertExactJson(['status' => 'ok']);
    }

    public function test_health_responde_503_si_falta_app_key(): void
    {
        config(['app.key' => '']);

        $this->getJson('/api/health')
            ->assertStatus(503)
            ->assertJsonPath('status', 'error')
            ->assertJsonPath('fallos.0', 'APP_KEY no está configurada: faltan las variables de entorno');
    }

    public function test_health_responde_503_si_no_hay_base_de_datos(): void
    {
        config([
            'database.connections.sin_base' => ['driver' => 'sqlite', 'database' => storage_path('no-existe.sqlite'), 'prefix' => ''],
            'database.default' => 'sin_base',
        ]);

        $this->getJson('/api/health')
            ->assertStatus(503)
            ->assertJsonPath('fallos.0', 'No se puede abrir la base de datos');
    }
}
