<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Resto de la API (la misma de la práctica 4.1): /api/entorno y /api/visitas.
 */
class EntornoTest extends TestCase
{
    use RefreshDatabase;

    public function test_entorno_indica_donde_se_ejecuta_la_api(): void
    {
        config(['app.instancia' => 'api-prueba']);

        $this->getJson('/api/entorno')
            ->assertOk()
            ->assertJsonPath('instancia', 'api-prueba')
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
}
