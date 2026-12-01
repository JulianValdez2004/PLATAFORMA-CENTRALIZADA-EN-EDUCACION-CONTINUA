<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tbl_inscripciones_empresas', function (Blueprint $table) {
            $table->id('inscripcion_empresa_id');
            $table->foreignId('oferta_academica_id')
                ->constrained('tbl_ofertas_academicas', 'oferta_academica_id')
                ->cascadeOnDelete();
            $table->string('nit', 40);
            $table->string('nombre_empresa', 200);
            $table->string('departamento', 120);
            $table->string('ciudad', 120);
            $table->string('direccion', 200)->nullable();
            $table->string('nombre_contacto', 150);
            $table->string('correo_contacto', 150);
            $table->string('telefono_contacto', 40);
            $table->unsignedInteger('cantidad_inscritos');
            $table->decimal('monto_total', 14, 2);
            $table->string('archivo_ruta', 500)->nullable();
            $table->string('archivo_nombre', 255)->nullable();
            $table->text('observaciones')->nullable();
            $table->foreignId('registrado_por')
                ->nullable()
                ->constrained('usuarios', 'usuario_id')
                ->nullOnDelete();
            $table->timestamp('creado_en')->useCurrent();

            $table->index('oferta_academica_id', 'idx_ins_empresas_oferta_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_inscripciones_empresas');
    }
};
