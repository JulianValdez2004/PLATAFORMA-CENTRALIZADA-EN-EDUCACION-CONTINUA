<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tbl_docentes', function (Blueprint $table) {
            $table->decimal('valor_hora_base', 12, 2)->default(0.00)->after('telefono');
        });

        // Actualizar tarifas únicamente si ya existen docentes reales
        if (DB::table('tbl_docentes')->count() > 0) {
            DB::table('tbl_docentes')->where('docente_id', 1)->update(['valor_hora_base' => 65000.00]);
            DB::table('tbl_docentes')->where('docente_id', 2)->update(['valor_hora_base' => 70000.00]);
            DB::table('tbl_docentes')->where('docente_id', '>', 2)->update(['valor_hora_base' => 60000.00]);
        }
    }

    public function down(): void
    {
        Schema::table('tbl_docentes', function (Blueprint $table) {
            $table->dropColumn('valor_hora_base');
        });
    }
};
