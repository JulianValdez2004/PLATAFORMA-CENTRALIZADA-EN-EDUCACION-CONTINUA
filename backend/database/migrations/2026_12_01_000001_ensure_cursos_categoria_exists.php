<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $exists = DB::table('tbl_categorias_ofertas')
            ->whereRaw('LOWER(nombre) = ?', ['cursos'])
            ->exists();

        if (!$exists) {
            DB::table('tbl_categorias_ofertas')->insert([
                'nombre' => 'Cursos',
                'descripcion' => 'Cursos de actualización y competencias específicas',
            ]);
        }
    }

    public function down(): void
    {
        // No eliminar categoría base si tiene ofertas asociadas
    }
};
