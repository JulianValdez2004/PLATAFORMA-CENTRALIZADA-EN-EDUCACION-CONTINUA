<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RolSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            'superadmin',
            'coordinador_educacion_continua',
            'analista_financiero',
            'revisor_documental',
            'docente',
            'aspirante',
            'monitor',
        ];

        foreach ($roles as $nombre) {
            DB::table('tbl_roles')->updateOrInsert(
                ['nombre' => $nombre],
                ['nombre' => $nombre]
            );
        }

        DB::statement("SELECT setval(pg_get_serial_sequence('tbl_roles', 'rol_id'), coalesce(max(rol_id), 1)) FROM tbl_roles;");
    }
}
