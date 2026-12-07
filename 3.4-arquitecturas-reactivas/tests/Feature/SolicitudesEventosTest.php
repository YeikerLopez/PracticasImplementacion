<?php

namespace Tests\Feature;

use App\Events\SolicitudCreada;
use App\Listeners\NotificarResponsable;
use App\Listeners\RegistrarAuditoria;
use App\Models\AuditoriaEvento;
use App\Models\Notificacion;
use App\Models\Solicitud;
use Illuminate\Events\CallQueuedListener;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

/**
 * Laboratorio 3.4: un evento de dominio (SolicitudCreada) y dos reacciones
 * independientes (RegistrarAuditoria y NotificarResponsable).
 */
class SolicitudesEventosTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private string $archivoLog;

    protected function setUp(): void
    {
        parent::setUp();
        $this->archivoLog = storage_path('logs/pruebas-eventos.log');
        @unlink($this->archivoLog);
        config(['logging.channels.eventos.path' => $this->archivoLog]);
    }

    private function crear(array $datos = [], ?string $correlationId = null)
    {
        $peticion = $correlationId ? $this->withHeader('X-Correlation-ID', $correlationId) : $this;

        return $peticion->postJson('/api/solicitudes', $datos + ['asunto' => 'No puedo ver mi pedido', 'categoria' => 'soporte']);
    }

    private function usarColaDatabase(): void
    {
        config(['queue.default' => 'database']);
    }

    public function test_crear_solicitud_responde_201_y_publica_el_evento_con_sus_datos(): void
    {
        Event::fake([SolicitudCreada::class]);

        $respuesta = $this->crear([], 'sol-prueba-1')->assertStatus(201)
            ->assertJsonPath('solicitud.estado', 'registrada')
            ->assertJsonPath('evento.nombre', 'SolicitudCreada')
            ->assertJsonPath('evento.correlationId', 'sol-prueba-1');

        $id = $respuesta->json('solicitud.id');
        Event::assertDispatchedTimes(SolicitudCreada::class, 1);
        Event::assertDispatched(fn (SolicitudCreada $e) => $e->solicitudId === $id
            && $e->correlationId === 'sol-prueba-1'
            && $e->fecha === $respuesta->json('evento.fecha'));
    }

    public function test_sin_asunto_responde_422_y_no_crea_ni_publica(): void
    {
        Event::fake([SolicitudCreada::class]);

        $this->postJson('/api/solicitudes', ['descripcion' => 'Falta el asunto'])
            ->assertStatus(422)
            ->assertJsonPath('errors.asunto.0', 'El asunto es obligatorio.');

        $this->assertDatabaseCount('solicitudes', 0);
        Event::assertNotDispatched(SolicitudCreada::class);
    }

    public function test_laravel_registra_los_dos_suscriptores_del_evento(): void
    {
        $listeners = collect(app('events')->getRawListeners()[SolicitudCreada::class] ?? [])
            ->map(fn ($l) => is_string($l) ? Str::before($l, '@') : $l)
            ->all();

        $this->assertEqualsCanonicalizing([NotificarResponsable::class, RegistrarAuditoria::class], $listeners);
    }

    public function test_en_modo_sincrono_los_dos_suscriptores_reaccionan_dentro_de_la_peticion(): void
    {
        $id = $this->crear()->assertStatus(201)->assertJsonPath('reacciones.modo', 'sync')->json('solicitud.id');

        $auditoria = AuditoriaEvento::where('solicitud_id', $id)->sole();
        $notificacion = Notificacion::where('solicitud_id', $id)->sole();
        $this->assertSame('sync', $auditoria->ejecutado_por);
        $this->assertSame(getmypid(), $auditoria->proceso); // el mismo proceso que atendió la petición
        $this->assertSame('soporte@tienda.test', $notificacion->destinatario);
        $this->assertSame('correo (simulado)', $notificacion->canal);
    }

    public function test_en_modo_cola_cada_suscriptor_queda_como_un_trabajo_independiente(): void
    {
        $this->usarColaDatabase();
        Queue::fake();

        $this->crear()->assertStatus(201)->assertJsonPath('reacciones.modo', 'database');

        Queue::assertPushed(CallQueuedListener::class, 2);
        Queue::assertPushed(CallQueuedListener::class, fn ($job) => $job->class === RegistrarAuditoria::class);
        Queue::assertPushed(CallQueuedListener::class, fn ($job) => $job->class === NotificarResponsable::class);
        $this->assertSame(0, AuditoriaEvento::count()); // todavía nadie reaccionó
    }

    public function test_en_modo_cola_el_worker_ejecuta_las_dos_reacciones(): void
    {
        $this->usarColaDatabase();
        $id = $this->crear([], 'sol-cola-1')->assertStatus(201)->json('solicitud.id');
        $this->assertSame(2, DB::table('jobs')->count());

        $this->artisan('queue:work', ['--stop-when-empty' => true, '--sleep' => 0])->assertSuccessful();

        $this->assertSame(0, DB::table('jobs')->count());
        $this->assertSame('database', AuditoriaEvento::where('solicitud_id', $id)->sole()->ejecutado_por);
        $this->assertSame('database', Notificacion::where('solicitud_id', $id)->sole()->ejecutado_por);
    }

    public function test_el_evento_solo_se_publica_si_la_solicitud_quedo_guardada(): void
    {
        try {
            DB::transaction(function () {
                $solicitud = Solicitud::create(['asunto' => 'Se revertirá', 'categoria' => 'soporte', 'correlation_id' => 'rev-1']);
                SolicitudCreada::dispatch($solicitud->id, now()->toIso8601String(), 'rev-1');
                throw new RuntimeException('falla antes del commit');
            });
        } catch (RuntimeException) {
            // esperado
        }

        // ShouldDispatchAfterCommit: como la transacción se revirtió, nadie reaccionó.
        $this->assertDatabaseCount('solicitudes', 0);
        $this->assertSame(0, AuditoriaEvento::count());
        $this->assertSame(0, Notificacion::count());
    }

    public function test_en_cola_la_falla_de_un_suscriptor_no_afecta_al_otro_y_se_recupera(): void
    {
        $this->usarColaDatabase();
        $id = $this->crear(['categoria' => 'reclamos'])->assertStatus(201)->json('solicitud.id'); // el cliente recibe 201

        // Intento 1: la auditoría se registra; la notificación falla y se reintentará.
        $this->artisan('queue:work', ['--stop-when-empty' => true, '--sleep' => 0]);
        $this->assertSame(1, AuditoriaEvento::where('solicitud_id', $id)->count());
        $this->assertSame(0, Notificacion::count());

        // Intentos 2 y 3 (después de las esperas de 2 y 4 s): falla definitivamente → failed_jobs.
        $this->travel(3)->seconds();
        $this->artisan('queue:work', ['--stop-when-empty' => true, '--sleep' => 0]);
        $this->travel(5)->seconds();
        $this->artisan('queue:work', ['--stop-when-empty' => true, '--sleep' => 0]);
        $this->assertSame(1, DB::table('failed_jobs')->count());
        $this->assertSame(1, AuditoriaEvento::count()); // la auditoría no se repitió ni se perdió

        // Recuperación: se asigna el responsable y se reintenta el trabajo fallido.
        $this->artisan('responsables:asignar', ['categoria' => 'reclamos', 'correo' => 'reclamos@tienda.test'])->assertSuccessful();
        $this->artisan('queue:retry', ['id' => ['all']]);
        $this->artisan('queue:work', ['--stop-when-empty' => true, '--sleep' => 0]);

        $this->assertSame('reclamos@tienda.test', Notificacion::where('solicitud_id', $id)->sole()->destinatario);
        $this->assertStringContainsString('falló definitivamente', file_get_contents($this->archivoLog));
    }

    public function test_en_modo_sincrono_la_falla_de_un_suscriptor_rompe_la_peticion(): void
    {
        $this->crear(['categoria' => 'reclamos'])
            ->assertStatus(500)
            ->assertJsonPath('detalle', 'No hay un responsable asignado para la categoría «reclamos».')
            ->assertJsonPath('solicitudId', Solicitud::value('id'));

        // La solicitud ya estaba guardada, pero el cliente recibió un error: así se acoplan las reacciones.
        $this->assertDatabaseCount('solicitudes', 1);
        $this->assertSame(0, Notificacion::count());
    }

    public function test_consulta_de_reacciones_y_correlacion_en_el_log(): void
    {
        $id = $this->crear([], 'sol-log-1')->assertStatus(201)->json('solicitud.id');

        $this->getJson("/api/solicitudes/{$id}")
            ->assertOk()
            ->assertJsonPath('reacciones.RegistrarAuditoria.estado', 'ejecutada')
            ->assertJsonPath('reacciones.NotificarResponsable.estado', 'ejecutada')
            ->assertJsonPath('reacciones.NotificarResponsable.destinatario', 'soporte@tienda.test');

        $log = file_get_contents($this->archivoLog);
        $this->assertStringContainsString('suscriptor RegistrarAuditoria: auditoría registrada', $log);
        $this->assertStringContainsString('suscriptor NotificarResponsable: notificación simulada', $log);
        $this->assertStringContainsString("productor: solicitud #{$id} guardada", $log);
        $this->assertSame(3, substr_count($log, '"correlation_id":"sol-log-1"'));
    }
}
