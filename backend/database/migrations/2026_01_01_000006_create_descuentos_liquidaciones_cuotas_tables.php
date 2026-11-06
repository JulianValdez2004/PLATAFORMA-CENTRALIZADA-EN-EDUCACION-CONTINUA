<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tbl_descuentos', function (Blueprint $table) {
            $table->id('descuento_id');
            $table->foreignId('tipo_aspirante_id')->constrained('tbl_tipos_aspirantes', 'tipo_aspirante_id')->restrictOnDelete();
            $table->string('nombre');
            $table->decimal('porcentaje', 5, 2);
            $table->boolean('activo')->default(true);
        });

        Schema::create('tbl_liquidaciones_inscripcion', function (Blueprint $table) {
            $table->id('liquidacion_id');
            $table->foreignId('inscripcion_id')->unique()->constrained('tbl_inscripciones', 'inscripcion_id')->cascadeOnDelete();
            $table->foreignId('descuento_id')->nullable()->constrained('tbl_descuentos', 'descuento_id')->nullOnDelete();
            $table->decimal('valor_base', 14, 2);
            $table->decimal('porcentaje_aplicado', 5, 2)->default(0.00);
            $table->decimal('valor_descuento', 14, 2)->default(0.00);
            $table->decimal('total_a_pagar', 14, 2);
            $table->string('modalidad_pago');
            $table->timestampTz('creado_en')->useCurrent();
        });

        Schema::create('tbl_cuotas_inscripcion', function (Blueprint $table) {
            $table->id('cuota_id');
            $table->foreignId('liquidacion_id')->constrained('tbl_liquidaciones_inscripcion', 'liquidacion_id')->cascadeOnDelete();
            $table->smallInteger('numero_cuota');
            $table->decimal('valor_esperado', 14, 2);
            $table->decimal('valor_reportado', 14, 2)->nullable();
            $table->decimal('valor_confirmado', 14, 2)->nullable();
            $table->string('estado_pago')->default('pendiente');
            $table->date('fecha_vencimiento');
            $table->foreignId('comprobante_documento_id')->nullable()->constrained('tbl_documentos_inscripcion', 'documento_inscripcion_id')->nullOnDelete();
            $table->foreignId('confirmado_por')->nullable()->constrained('usuarios', 'usuario_id')->nullOnDelete();
            $table->timestampTz('confirmado_en')->nullable();

            $table->index('liquidacion_id', 'idx_cuotas_liquidacion_id');
            $table->index('estado_pago', 'idx_cuotas_estado_pago');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_cuotas_inscripcion');
        Schema::dropIfExists('tbl_liquidaciones_inscripcion');
        Schema::dropIfExists('tbl_descuentos');
    }
};
