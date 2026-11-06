<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tbl_aspirantes', function (Blueprint $table) {
            $table->id('aspirante_id');
            $table->foreignId('usuario_id')->unique()->constrained('usuarios', 'usuario_id')->cascadeOnDelete();
            $table->foreignId('tipo_aspirante_id')->constrained('tbl_tipos_aspirantes', 'tipo_aspirante_id')->restrictOnDelete();
            $table->foreignId('tipo_documento_id')->constrained('tbl_tipos_documento_identidad', 'tipo_documento_id')->restrictOnDelete();
            $table->string('numero_documento');
            $table->string('nombres');
            $table->string('apellidos');
            $table->date('fecha_nacimiento');
            $table->string('ciudad');
            $table->string('genero');

            $table->index(['tipo_documento_id', 'numero_documento'], 'idx_aspirante_doc');
        });

        Schema::create('tbl_acudientes', function (Blueprint $table) {
            $table->id('acudiente_id');
            $table->foreignId('aspirante_id')->constrained('tbl_aspirantes', 'aspirante_id')->cascadeOnDelete();
            $table->string('numero_documento');
            $table->string('nombres');
            $table->string('apellidos');
            $table->string('correo');
            $table->string('telefono');

            $table->index('aspirante_id', 'idx_acudientes_aspirante_id');
        });

        Schema::create('tbl_informacion_laboral', function (Blueprint $table) {
            $table->id('info_laboral_id');
            $table->foreignId('aspirante_id')->unique()->constrained('tbl_aspirantes', 'aspirante_id')->cascadeOnDelete();
            $table->string('empresa');
            $table->string('profesion');
        });

        Schema::create('tbl_informacion_escolar', function (Blueprint $table) {
            $table->id('info_escolar_id');
            $table->foreignId('aspirante_id')->unique()->constrained('tbl_aspirantes', 'aspirante_id')->cascadeOnDelete();
            $table->string('colegio');
            $table->string('grado');
        });

        Schema::create('tbl_informacion_aspirante_univalle', function (Blueprint $table) {
            $table->id('info_univalle_id');
            $table->foreignId('aspirante_id')->unique()->constrained('tbl_aspirantes', 'aspirante_id')->cascadeOnDelete();
            $table->foreignId('carrera_id')->constrained('tbl_carreras_univalle', 'carrera_id')->restrictOnDelete();

            $table->index('carrera_id', 'idx_aspirante_univalle_carrera');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_informacion_aspirante_univalle');
        Schema::dropIfExists('tbl_informacion_escolar');
        Schema::dropIfExists('tbl_informacion_laboral');
        Schema::dropIfExists('tbl_acudientes');
        Schema::dropIfExists('tbl_aspirantes');
    }
};
