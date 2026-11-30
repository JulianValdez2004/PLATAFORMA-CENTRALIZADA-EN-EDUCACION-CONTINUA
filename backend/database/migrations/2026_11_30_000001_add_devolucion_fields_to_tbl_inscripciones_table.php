<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tbl_inscripciones', function (Blueprint $table) {
            if (!Schema::hasColumn('tbl_inscripciones', 'monto_devolucion')) {
                $table->decimal('monto_devolucion', 12, 2)->default(0)->after('estado_inscripcion');
            }
            if (!Schema::hasColumn('tbl_inscripciones', 'estado_devolucion')) {
                $table->string('estado_devolucion', 30)->nullable()->after('monto_devolucion');
            }
            if (!Schema::hasColumn('tbl_inscripciones', 'devolucion_observacion')) {
                $table->text('devolucion_observacion')->nullable()->after('estado_devolucion');
            }
            if (!Schema::hasColumn('tbl_inscripciones', 'devolucion_completada_en')) {
                $table->timestamp('devolucion_completada_en')->nullable()->after('devolucion_observacion');
            }
            if (!Schema::hasColumn('tbl_inscripciones', 'devolucion_completada_por')) {
                $table->unsignedBigInteger('devolucion_completada_por')->nullable()->after('devolucion_completada_en');
            }
        });
    }

    public function down(): void
    {
        Schema::table('tbl_inscripciones', function (Blueprint $table) {
            $cols = [
                'monto_devolucion',
                'estado_devolucion',
                'devolucion_observacion',
                'devolucion_completada_en',
                'devolucion_completada_por',
            ];
            foreach ($cols as $col) {
                if (Schema::hasColumn('tbl_inscripciones', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
