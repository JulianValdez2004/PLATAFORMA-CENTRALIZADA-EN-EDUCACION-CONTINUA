<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tbl_aspirantes', function (Blueprint $table) {
            if (!Schema::hasColumn('tbl_aspirantes', 'telefono')) {
                $table->string('telefono', 20)->nullable()->after('ciudad');
            }
            if (!Schema::hasColumn('tbl_aspirantes', 'direccion')) {
                $table->string('direccion', 180)->nullable()->after('telefono');
            }
        });
    }

    public function down(): void
    {
        Schema::table('tbl_aspirantes', function (Blueprint $table) {
            $cols = [];
            if (Schema::hasColumn('tbl_aspirantes', 'telefono')) {
                $cols[] = 'telefono';
            }
            if (Schema::hasColumn('tbl_aspirantes', 'direccion')) {
                $cols[] = 'direccion';
            }
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
