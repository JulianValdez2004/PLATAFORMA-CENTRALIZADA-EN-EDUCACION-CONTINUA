<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Tabla de Administradores
        Schema::create('tbl_administradores', function (Blueprint $table) {
            $table->id('administrador_id');
            $table->foreignId('usuario_id')
                ->unique()
                ->constrained('usuarios', 'usuario_id')
                ->onDelete('cascade');
            $table->string('nombres', 100);
            $table->string('apellidos', 100);
            $table->string('telefono', 20)->nullable();
            $table->string('cargo', 100);
            $table->timestamp('creado_en')->useCurrent();
        });

        // 2. Tabla de Monitores
        Schema::create('tbl_monitores', function (Blueprint $table) {
            $table->id('monitor_id');
            $table->foreignId('usuario_id')
                ->unique()
                ->constrained('usuarios', 'usuario_id')
                ->onDelete('cascade');
            $table->string('nombres', 100);
            $table->string('apellidos', 100);
            $table->boolean('es_estudiante')->default(false);
            $table->string('codigo_estudiante', 20)->nullable();
            $table->foreignId('carrera_id')
                ->nullable()
                ->constrained('tbl_carreras_univalle', 'carrera_id')
                ->nullOnDelete();
            $table->string('carrera', 150)->nullable();
            $table->string('numero_telefono', 20)->nullable();
            $table->unsignedTinyInteger('semestre_actual')->nullable();
            $table->timestamp('creado_en')->useCurrent();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tbl_monitores');
        Schema::dropIfExists('tbl_administradores');
    }
};
