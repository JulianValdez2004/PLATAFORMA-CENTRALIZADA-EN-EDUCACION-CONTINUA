<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tbl_notificaciones_outbox', function (Blueprint $table) {
            $table->id('outbox_id');
            $table->foreignId('usuario_destinatario_id')->nullable()->constrained('usuarios', 'usuario_id')->nullOnDelete();
            $table->string('destinatario');
            $table->string('tipo');
            $table->jsonb('payload');
            $table->string('clave_idempotencia')->unique();
            $table->string('estado')->default('pendiente');
            $table->integer('intentos')->default(0);
            $table->timestampTz('proximo_intento_en')->nullable();
            $table->uuid('token_bloqueo')->nullable();
            $table->timestampTz('bloqueado_hasta')->nullable();
            $table->text('ultimo_error')->nullable();
            $table->timestampTz('creado_en')->useCurrent();
            $table->timestampTz('enviado_en')->nullable();

            $table->index(['estado', 'proximo_intento_en'], 'idx_outbox_queue');
        });

        Schema::create('tbl_logs_administrativos', function (Blueprint $table) {
            $table->id('log_id');
            $table->foreignId('usuario_id')->constrained('usuarios', 'usuario_id')->restrictOnDelete();
            $table->string('nombre_usuario');
            $table->string('rol_al_actuar');
            $table->string('accion');
            $table->timestampTz('fecha')->useCurrent();
            $table->foreignId('inscripcion_id')->nullable()->constrained('tbl_inscripciones', 'inscripcion_id')->nullOnDelete();
            $table->foreignId('oferta_academica_id')->nullable()->constrained('tbl_ofertas_academicas', 'oferta_academica_id')->nullOnDelete();
            $table->string('entidad_afectada');
            $table->string('identificador_entidad');
            $table->jsonb('detalle')->nullable();

            $table->index(['entidad_afectada', 'identificador_entidad'], 'idx_logs_entidad');
            $table->index('fecha', 'idx_logs_fecha');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_logs_administrativos');
        Schema::dropIfExists('tbl_notificaciones_outbox');
    }
};
