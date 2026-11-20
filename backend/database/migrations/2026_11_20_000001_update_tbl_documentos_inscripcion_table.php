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
        Schema::table('tbl_documentos_inscripcion', function (Blueprint $table) {
            // Eliminar índice asociado a es_actual
            $table->dropIndex('idx_docs_actual');

            // Eliminar llave foránea revisado_por
            $table->dropForeign(['revisado_por']);

            // Eliminar columnas no utilizadas
            $table->dropColumn([
                'version',
                'es_actual',
                'cargado_en',
                'revisado_por',
                'revisado_en',
            ]);

            // Agregar columna para observación individual de documento
            $table->text('observacion')->nullable()->after('estado');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tbl_documentos_inscripcion', function (Blueprint $table) {
            $table->dropColumn('observacion');

            $table->integer('version')->default(1);
            $table->boolean('es_actual')->default(true);
            $table->timestampTz('cargado_en')->useCurrent();
            $table->foreignId('revisado_por')->nullable()->constrained('usuarios', 'usuario_id')->nullOnDelete();
            $table->timestampTz('revisado_en')->nullable();

            $table->index(['inscripcion_id', 'es_actual'], 'idx_docs_actual');
        });
    }
};
