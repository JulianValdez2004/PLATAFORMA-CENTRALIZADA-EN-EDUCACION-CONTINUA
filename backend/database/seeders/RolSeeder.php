<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RolSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['rol_id' => 1, 'nombre' => 'superadmin'],
            ['rol_id' => 2, 'nombre' => 'coordinador_educacion_continua'],
            ['rol_id' => 3, 'nombre' => 'analista_financiero'],
            ['rol_id' => 4, 'nombre' => 'revisor_documental'],
            ['rol_id' => 5, 'nombre' => 'docente'],
            ['rol_id' => 6, 'nombre' => 'aspirante'],
            ['rol_id' => 7, 'nombre' => 'monitor'],
        ];

        DB::table('tbl_roles')->upsert($roles, ['rol_id'], ['nombre']);
        DB::statement("SELECT setval(pg_get_serial_sequence('tbl_roles', 'rol_id'), coalesce(max(rol_id), 1)) FROM tbl_roles;");
    }
}
