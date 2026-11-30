<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $exists = DB::table('tbl_categorias_ofertas')
            ->whereRaw('LOWER(nombre) = ?', ['preicfes'])
            ->exists();

        if (!$exists) {
            DB::table('tbl_categorias_ofertas')->insert([
                'nombre' => 'Preicfes',
                'descripcion' => 'Programas de preparación para pruebas Saber 11 (ICFES)',
            ]);
        }
    }

    public function down(): void
    {
        DB::table('tbl_categorias_ofertas')
            ->whereRaw('LOWER(nombre) = ?', ['preicfes'])
            ->delete();
    }
};
