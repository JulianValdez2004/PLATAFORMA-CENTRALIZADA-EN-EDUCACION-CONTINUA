<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tbl_notificaciones_sistema', function (Blueprint $table) {
            $table->id('notificacion_id');
            $table->foreignId('usuario_id')->nullable()->constrained('usuarios', 'usuario_id')->cascadeOnDelete();
            $table->string('rol_destino', 30)->default('aspirante'); // aspirante | staff
            $table->string('modulo_permiso', 50)->nullable(); // programas | inscripciones | parametros | resumen | aspirantes | docentes
            $table->string('tipo', 60);
            $table->string('titulo', 160);
            $table->text('mensaje');
            $table->string('ruta_destino', 255)->nullable();
            $table->string('clave_unica', 120)->nullable()->unique();
            $table->boolean('leida')->default(false);
            $table->timestampTz('creado_en')->useCurrent();

            $table->index(['usuario_id', 'leida'], 'idx_notif_usuario_leida');
            $table->index(['rol_destino', 'modulo_permiso'], 'idx_notif_rol_modulo');
        });

        Schema::create('tbl_notificaciones_lecturas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('notificacion_id')->constrained('tbl_notificaciones_sistema', 'notificacion_id')->cascadeOnDelete();
            $table->foreignId('usuario_id')->constrained('usuarios', 'usuario_id')->cascadeOnDelete();
            $table->timestampTz('leida_en')->useCurrent();

            $table->unique(['notificacion_id', 'usuario_id'], 'uq_notif_lectura_usuario');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_notificaciones_lecturas');
        Schema::dropIfExists('tbl_notificaciones_sistema');
    }
};
