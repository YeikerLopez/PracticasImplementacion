<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Solicitudes de atención al cliente de la tienda y lo que escriben sus dos
 * suscriptores (auditoría y notificación simulada).
 */
return new class extends Migration
{
    public function up(): void
    {
        // Quién atiende cada categoría (lo usa NotificarResponsable).
        Schema::create('responsables', function (Blueprint $table) {
            $table->id();
            $table->string('categoria', 30)->unique();
            $table->string('correo', 120);
            $table->timestamps();
        });

        // Lo que guarda el PRODUCTOR antes de publicar el evento.
        Schema::create('solicitudes', function (Blueprint $table) {
            $table->id();
            $table->string('asunto', 120);
            $table->text('descripcion')->nullable();
            $table->string('categoria', 30);
            $table->string('estado', 20)->default('registrada');
            $table->string('correlation_id', 100)->index();
            $table->timestamps();
        });

        // Suscriptor 1: RegistrarAuditoria.
        Schema::create('auditoria_eventos', function (Blueprint $table) {
            $table->id();
            $table->string('evento', 60);
            $table->foreignId('solicitud_id')->constrained('solicitudes');
            $table->string('correlation_id', 100)->index();
            $table->string('ejecutado_por', 40);     // "sync" o "database" (worker)
            $table->unsignedInteger('proceso');       // PID del proceso que reaccionó
            $table->timestamp('registrado_en', 3);
        });

        // Suscriptor 2: NotificarResponsable (notificación SIMULADA: no se envían correos reales).
        Schema::create('notificaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('solicitud_id')->unique()->constrained('solicitudes');
            $table->string('destinatario', 120);
            $table->string('mensaje', 255);
            $table->string('canal', 40);
            $table->string('correlation_id', 100)->index();
            $table->string('ejecutado_por', 40);
            $table->unsignedInteger('proceso');
            $table->timestamp('enviada_en', 3);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notificaciones');
        Schema::dropIfExists('auditoria_eventos');
        Schema::dropIfExists('solicitudes');
        Schema::dropIfExists('responsables');
    }
};
