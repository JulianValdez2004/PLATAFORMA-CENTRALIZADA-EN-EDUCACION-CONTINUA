<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tbl_categorias_ofertas', function (Blueprint $table) {
            $table->id('categoria_id');
            $table->string('nombre');
            $table->text('descripcion')->nullable();
        });

        Schema::create('tbl_ofertas_academicas', function (Blueprint $table) {
            $table->id('oferta_academica_id');
            $table->foreignId('categoria_id')->constrained('tbl_categorias_ofertas', 'categoria_id')->restrictOnDelete();
            $table->string('nombre');
            $table->text('descripcion')->nullable();
            $table->string('modalidad');
            $table->string('area');
            $table->integer('intensidad_horaria');
            $table->decimal('precio_base', 14, 2);
            $table->string('periodo_academico');
            $table->date('fecha_apertura');
            $table->date('fecha_cierre_inscripciones');
            $table->date('fecha_inicio');
            $table->date('fecha_fin');
            $table->integer('minimo_inscritos')->default(0);
            $table->integer('cupo_maximo');
            $table->string('estado')->default('activo');
            $table->text('url_pago')->nullable();
            $table->timestampTz('creado_en')->useCurrent();

            $table->index('categoria_id', 'idx_ofertas_categoria_id');
            $table->index('estado', 'idx_ofertas_estado');
        });

        Schema::create('tbl_docentes', function (Blueprint $table) {
            $table->id('docente_id');
            $table->string('numero_documento')->unique();
            $table->string('nombres_apellidos');
            $table->string('telefono');
        });

        Schema::create('tbl_oferta_docentes', function (Blueprint $table) {
            $table->id('oferta_docente_id');
            $table->foreignId('oferta_academica_id')->constrained('tbl_ofertas_academicas', 'oferta_academica_id')->cascadeOnDelete();
            $table->foreignId('docente_id')->constrained('tbl_docentes', 'docente_id')->restrictOnDelete();
            $table->decimal('valor_honorarios', 14, 2);

            $table->unique(['oferta_academica_id', 'docente_id'], 'uk_oferta_docente');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_oferta_docentes');
        Schema::dropIfExists('tbl_docentes');
        Schema::dropIfExists('tbl_ofertas_academicas');
        Schema::dropIfExists('tbl_categorias_ofertas');
    }
};
