<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('tbl_configuracion_soporte', 'url_politica_datos')) {
            Schema::table('tbl_configuracion_soporte', function (Blueprint $table) {
                $table->string('url_politica_datos', 500)
                    ->default('https://www.univalle.edu.co/politica-de-tratamiento-de-la-informacion-personal');
            });

            DB::table('tbl_configuracion_soporte')
                ->whereNull('url_politica_datos')
                ->update([
                    'url_politica_datos' => 'https://www.univalle.edu.co/politica-de-tratamiento-de-la-informacion-personal',
                ]);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('tbl_configuracion_soporte', 'url_politica_datos')) {
            Schema::table('tbl_configuracion_soporte', function (Blueprint $table) {
                $table->dropColumn('url_politica_datos');
            });
        }
    }
};
