<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * /api/entorno y /api/visitas del backend.
 */
class EntornoTest extends TestCase
{
    use RefreshDatabase;

    public function test_entorno_indica_donde_se_ejecuta_y_que_base_usa_sin_contrasenas(): void
    {
        config(['app.instancia' => 'backend']);

        $respuesta = $this->getJson('/api/entorno')
            ->assertOk()
            ->assertJsonPath('instancia', 'backend')
            ->assertJsonPath('hostname', gethostname())
            ->assertJsonPath('baseDeDatos.motor', 'sqlite')
            ->assertJsonPath('visitas', 0);

        $this->assertArrayNotHasKey('password', $respuesta->json('baseDeDatos'));
    }

    public function test_entorno_muestra_lo_que_agrega_el_proxy(): void
    {
        $this->withHeaders(['X-Forwarded-For' => '10.43.1.10', 'X-Request-ID' => 'abc123'])
            ->getJson('/api/entorno')
            ->assertJsonPath('peticion.reenviadaPara', '10.43.1.10')
            ->assertJsonPath('peticion.idDelProxy', 'abc123');
    }

    public function test_las_visitas_se_guardan_en_la_base_de_datos(): void
    {
        $this->postJson('/api/visitas')->assertCreated()->assertJsonPath('totalVisitas', 1);
        $this->postJson('/api/visitas')->assertCreated()->assertJsonPath('totalVisitas', 2);

        $this->assertDatabaseCount('visitas', 2);
    }
}
