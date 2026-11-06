<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tbl_inscripciones', function (Blueprint $table) {
            $table->id('inscripcion_id');
            $table->foreignId('aspirante_id')->constrained('tbl_aspirantes', 'aspirante_id')->restrictOnDelete();
            $table->foreignId('oferta_academica_id')->constrained('tbl_ofertas_academicas', 'oferta_academica_id')->restrictOnDelete();
            $table->string('estado_inscripcion')->default('pendiente');
            $table->timestampTz('fecha_inscripcion')->useCurrent();
            $table->foreignId('aceptado_por')->nullable()->constrained('usuarios', 'usuario_id')->nullOnDelete();
            $table->timestampTz('aceptado_en')->nullable();

            $table->index(['aspirante_id', 'oferta_academica_id'], 'idx_inscripcion_aspirante_oferta');
            $table->index('estado_inscripcion', 'idx_inscripcion_estado');
        });

        Schema::create('tbl_documentos_inscripcion', function (Blueprint $table) {
            $table->id('documento_inscripcion_id');
            $table->foreignId('inscripcion_id')->constrained('tbl_inscripciones', 'inscripcion_id')->cascadeOnDelete();
            $table->string('tipo_soporte');
            $table->text('ruta_relativa'); // Almacena exclusivamente el ID alfanumérico en Google Drive
            $table->integer('version')->default(1);
            $table->boolean('es_actual')->default(true);
            $table->string('estado')->default('cargado');
            $table->timestampTz('cargado_en')->useCurrent();
            $table->foreignId('revisado_por')->nullable()->constrained('usuarios', 'usuario_id')->nullOnDelete();
            $table->timestampTz('revisado_en')->nullable();

            $table->index('inscripcion_id', 'idx_docs_inscripcion_id');
            $table->index(['inscripcion_id', 'es_actual'], 'idx_docs_actual');
        });

        Schema::create('tbl_revisiones_inscripcion', function (Blueprint $table) {
            $table->id('revision_id');
            $table->foreignId('inscripcion_id')->constrained('tbl_inscripciones', 'inscripcion_id')->cascadeOnDelete();
            $table->foreignId('usuario_revisor_id')->constrained('usuarios', 'usuario_id')->restrictOnDelete();
            $table->string('estado_resultante');
            $table->text('observacion_general')->nullable();
            $table->timestampTz('fecha_revision')->useCurrent();

            $table->index('inscripcion_id', 'idx_revisiones_inscripcion_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_revisiones_inscripcion');
        Schema::dropIfExists('tbl_documentos_inscripcion');
        Schema::dropIfExists('tbl_inscripciones');
    }
};
