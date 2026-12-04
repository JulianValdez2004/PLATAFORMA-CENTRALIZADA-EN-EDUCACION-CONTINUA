<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('tbl_periodos_academicos', 'estado')) {
            Schema::table('tbl_periodos_academicos', function (Blueprint $table) {
                $table->string('estado', 30)->default('en_desarrollo')->after('activo');
            });

            DB::table('tbl_periodos_academicos')
                ->where('activo', true)
                ->update(['estado' => 'en_desarrollo']);

            DB::table('tbl_periodos_academicos')
                ->where('activo', false)
                ->update(['estado' => 'ejecutado']);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('tbl_periodos_academicos', 'estado')) {
            Schema::table('tbl_periodos_academicos', function (Blueprint $table) {
                $table->dropColumn('estado');
            });
        }
    }
};
