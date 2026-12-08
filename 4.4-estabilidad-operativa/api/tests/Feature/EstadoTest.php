<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Práctica 4.4: /api/health (vida), /api/ready (dependencias) y el registro con correlation_id.
 */
class EstadoTest extends TestCase
{
    use RefreshDatabase;

    /** La transacción de cada prueba va sobre la base de pruebas, aunque una prueba cambie la conexión por defecto. */
    protected array $connectionsToTransact = ['sqlite'];

    private string $log;

    protected function setUp(): void
    {
        parent::setUp();
        $this->log = storage_path('logs/pruebas-operaciones.log');
        @unlink($this->log);
        config(['logging.channels.operaciones.path' => $this->log, 'app.instance_id' => 'api-prueba']);
    }

    /** Simula la base de datos caída: la conexión por defecto apunta a un archivo que no existe. */
    private function sinBaseDeDatos(): void
    {
        config([
            'database.connections.caida' => ['driver' => 'sqlite', 'database' => storage_path('no-existe.sqlite'), 'prefix' => ''],
            'database.default' => 'caida',
        ]);
    }

    public function test_health_responde_200_con_la_instancia(): void
    {
        $this->getJson('/api/health')
            ->assertStatus(200)
            ->assertExactJson(['status' => 'up', 'instance_id' => 'api-prueba'])
            ->assertHeader('X-Instance-ID', 'api-prueba');
    }

    public function test_ready_responde_200_si_la_base_responde(): void
    {
        $this->getJson('/api/ready')
            ->assertStatus(200)
            ->assertExactJson(['ready' => true, 'instance_id' => 'api-prueba']);
    }

    public function test_sin_base_ready_responde_503_sin_datos_internos_y_health_sigue_en_200(): void
    {
        $this->sinBaseDeDatos();

        $ready = $this->getJson('/api/ready')->assertStatus(503)->assertExactJson(['ready' => false, 'instance_id' => 'api-prueba']);
        $this->assertStringNotContainsString('sqlite', $ready->getContent());

        // La prueba de vida no depende de la base.
        $this->getJson('/api/health')->assertStatus(200);
    }

    public function test_conserva_el_correlation_id_recibido_o_genera_uno(): void
    {
        $this->withHeader('X-Correlation-ID', 'g6-prueba-1')->getJson('/api/health')
            ->assertHeader('X-Correlation-ID', 'g6-prueba-1');

        $this->flushHeaders();
        $generado = $this->getJson('/api/health')->headers->get('X-Correlation-ID');
        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}$/', $generado);

        // Un valor con caracteres no permitidos se reemplaza: no se escribe tal cual en los registros.
        $reemplazado = $this->withHeader('X-Correlation-ID', 'valor con espacios; DROP')->getJson('/api/health')
            ->headers->get('X-Correlation-ID');
        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}$/', $reemplazado);
    }

    public function test_cada_operacion_queda_registrada_con_su_correlation_id_y_sin_secretos(): void
    {
        config(['database.connections.sqlite.password' => 'clave-que-no-debe-aparecer']);

        $this->withHeader('X-Correlation-ID', 'g6-log-1')->getJson('/api/ready')->assertOk();
        $this->sinBaseDeDatos();
        $this->withHeader('X-Correlation-ID', 'g6-log-2')->getJson('/api/ready')->assertStatus(503);

        $log = file_get_contents($this->log);
        $this->assertMatchesRegularExpression('/GET \/api\/ready → 200 \{"instancia":"api-prueba","ms":[\d.]+\} \{"correlation_id":"g6-log-1"\}/u', $log);
        $this->assertMatchesRegularExpression('/GET \/api\/ready → 503 .*"correlation_id":"g6-log-2"/u', $log);
        $this->assertStringContainsString('ready: PostgreSQL no responde', $log);
        $this->assertStringNotContainsString('clave-que-no-debe-aparecer', $log);
    }

    public function test_post_de_visitas_crea_una_fila_por_llamada(): void
    {
        $this->postJson('/api/visitas')->assertCreated()->assertJsonPath('totalVisitas', 1);
        $this->postJson('/api/visitas')->assertCreated()->assertJsonPath('totalVisitas', 2);
    }
}
