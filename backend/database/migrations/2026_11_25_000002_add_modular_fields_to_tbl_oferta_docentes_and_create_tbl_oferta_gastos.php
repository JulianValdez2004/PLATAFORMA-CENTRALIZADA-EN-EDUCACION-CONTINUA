<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Modificar tbl_oferta_docentes para soportar asignación modular, horas y tarifas
        Schema::table('tbl_oferta_docentes', function (Blueprint $table) {
            // Eliminar índice único previo si existe para permitir que un mismo docente dicte múltiples módulos
            $table->dropUnique('uk_oferta_docente');

            $table->string('area_materia', 150)->nullable()->after('docente_id');
            $table->integer('horas_asignadas')->default(0)->after('area_materia');
            $table->decimal('valor_hora', 12, 2)->default(0.00)->after('horas_asignadas');
        });

        // 2. Poblar datos retroactivos para ofertas existentes en tbl_oferta_docentes
        $registros = DB::table('tbl_oferta_docentes')
            ->join('tbl_ofertas_academicas', 'tbl_oferta_docentes.oferta_academica_id', '=', 'tbl_ofertas_academicas.oferta_academica_id')
            ->join('tbl_docentes', 'tbl_oferta_docentes.docente_id', '=', 'tbl_docentes.docente_id')
            ->select(
                'tbl_oferta_docentes.oferta_docente_id',
                'tbl_ofertas_academicas.intensidad_horaria',
                'tbl_docentes.valor_hora_base',
                'tbl_oferta_docentes.valor_honorarios'
            )
            ->get();

        foreach ($registros as $reg) {
            $horas = (int) ($reg->intensidad_horaria ?: 0);
            $tarifa = (float) ($reg->valor_hora_base ?: 0);
            $honorarios = (float) ($reg->valor_honorarios ?: ($horas * $tarifa));

            DB::table('tbl_oferta_docentes')
                ->where('oferta_docente_id', $reg->oferta_docente_id)
                ->update([
                    'area_materia' => 'Docencia Principal del Programa',
                    'horas_asignadas' => $horas,
                    'valor_hora' => $tarifa,
                    'valor_honorarios' => $honorarios,
                ]);
        }

        // 3. Crear tabla tbl_oferta_gastos para otros rubros operativos del programa
        Schema::create('tbl_oferta_gastos', function (Blueprint $table) {
            $table->id('gasto_id');
            $table->foreignId('oferta_academica_id')
                ->constrained('tbl_ofertas_academicas', 'oferta_academica_id')
                ->cascadeOnDelete();
            $table->string('concepto', 255);
            $table->decimal('valor', 14, 2)->default(0.00);
            $table->text('observaciones')->nullable();
            $table->timestamps();

            $table->index('oferta_academica_id', 'idx_oferta_gastos_oferta_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // 1. Eliminar tabla tbl_oferta_gastos
        Schema::dropIfExists('tbl_oferta_gastos');

        // 2. Revertir campos en tbl_oferta_docentes
        Schema::table('tbl_oferta_docentes', function (Blueprint $table) {
            $table->dropColumn(['area_materia', 'horas_asignadas', 'valor_hora']);
            $table->unique(['oferta_academica_id', 'docente_id'], 'uk_oferta_docente');
        });
    }
};
