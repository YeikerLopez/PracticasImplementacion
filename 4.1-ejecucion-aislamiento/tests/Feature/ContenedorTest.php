<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Práctica 4.1: la API que se empaqueta en la imagen Docker.
 */
class ContenedorTest extends TestCase
{
    use RefreshDatabase;

    /** La transacción de cada prueba va siempre sobre la base de pruebas, aunque una prueba cambie la conexión por defecto. */
    protected array $connectionsToTransact = ['sqlite'];

    public function test_health_responde_200_con_status_ok(): void
    {
        $this->getJson('/api/health')
            ->assertStatus(200)
            ->assertExactJson(['status' => 'ok']);
    }

    public function test_health_responde_503_si_faltan_las_variables_de_entorno(): void
    {
        config(['app.key' => '']);

        $this->getJson('/api/health')
            ->assertStatus(503)
            ->assertJsonPath('status', 'error')
            ->assertJsonPath('fallos.0', 'APP_KEY no está configurada: faltan las variables de entorno');
    }

    public function test_health_responde_503_si_no_hay_base_de_datos(): void
    {
        // Como un contenedor arrancado sin su variable DB_DATABASE: el archivo de la base no existe.
        config([
            'database.connections.sin_base' => ['driver' => 'sqlite', 'database' => storage_path('no-existe.sqlite'), 'prefix' => ''],
            'database.default' => 'sin_base',
        ]);

        $this->getJson('/api/health')
            ->assertStatus(503)
            ->assertJsonPath('fallos.0', 'No se puede abrir la base de datos');
    }

    public function test_entorno_indica_donde_se_ejecuta_la_api(): void
    {
        config(['app.instancia' => 'api-prueba']); // en Docker llega con -e INSTANCIA=...

        $this->getJson('/api/entorno')
            ->assertOk()
            ->assertJsonPath('instancia', 'api-prueba')
            ->assertJsonPath('enContenedor', false)
            ->assertJsonPath('php', PHP_VERSION)
            ->assertJsonPath('hostname', gethostname())
            ->assertJsonPath('visitas', 0);
    }

    public function test_las_visitas_se_guardan_en_la_base_de_datos(): void
    {
        $this->postJson('/api/visitas')->assertCreated()->assertJsonPath('totalVisitas', 1);
        $this->postJson('/api/visitas')->assertCreated()->assertJsonPath('totalVisitas', 2);

        $this->assertDatabaseCount('visitas', 2);
    }

    public function test_el_dockerfile_sigue_la_guia_y_no_empaqueta_secretos(): void
    {
        $dockerfile = file_get_contents(base_path('Dockerfile'));
        $arranque = file_get_contents(base_path('docker/iniciar.sh'));
        $ignorados = array_map('trim', file(base_path('.dockerignore')));

        $this->assertStringContainsString('FROM php:8.3-cli', $dockerfile);
        $this->assertStringContainsString('composer install --no-dev', $dockerfile);
        $this->assertStringContainsString('EXPOSE 8000', $dockerfile);
        $this->assertStringContainsString('php artisan serve --host=0.0.0.0 --port=8000', $arranque);

        // Ni el .env ni las dependencias locales ni los datos entran a la imagen.
        foreach (['.env', '.env.*', 'vendor', 'database/*.sqlite', 'database/datos'] as $patron) {
            $this->assertContains($patron, $ignorados, "Falta «{$patron}» en .dockerignore");
        }
    }
}
