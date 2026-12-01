<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TipoAspiranteSeeder extends Seeder
{
    public function run(): void
    {
        $tipos = [
            ['tipo_aspirante_id' => 1, 'nombre' => 'Estudiante Activo Univalle'],
            ['tipo_aspirante_id' => 2, 'nombre' => 'Egresado Univalle'],
            ['tipo_aspirante_id' => 4, 'nombre' => 'Comunidad General (Externo)'],
        ];

        DB::table('tbl_tipos_aspirantes')->whereNotIn('tipo_aspirante_id', [1, 2, 4])->delete();
        DB::table('tbl_tipos_aspirantes')->upsert($tipos, ['tipo_aspirante_id'], ['nombre']);
        DB::statement("SELECT setval(pg_get_serial_sequence('tbl_tipos_aspirantes', 'tipo_aspirante_id'), coalesce(max(tipo_aspirante_id), 1)) FROM tbl_tipos_aspirantes;");
    }
}
