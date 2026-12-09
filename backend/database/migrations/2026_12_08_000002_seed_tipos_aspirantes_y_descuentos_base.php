<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $tipos = [
            ['tipo_aspirante_id' => 1, 'nombre' => 'Estudiante Activo Univalle'],
            ['tipo_aspirante_id' => 2, 'nombre' => 'Egresado Univalle'],
            ['tipo_aspirante_id' => 4, 'nombre' => 'Comunidad General (Externo)'],
        ];

        DB::table('tbl_tipos_aspirantes')->upsert($tipos, ['tipo_aspirante_id'], ['nombre']);
        DB::statement("SELECT setval(pg_get_serial_sequence('tbl_tipos_aspirantes', 'tipo_aspirante_id'), coalesce(max(tipo_aspirante_id), 1)) FROM tbl_tipos_aspirantes;");

        $descuentos = [
            [
                'tipo_aspirante_id' => 1,
                'nombre' => 'Descuento Estudiante Activo Univalle',
                'porcentaje' => 15.00,
                'activo' => true,
            ],
            [
                'tipo_aspirante_id' => 2,
                'nombre' => 'Descuento Egresado Graduado Univalle',
                'porcentaje' => 15.00,
                'activo' => true,
            ],
            [
                'tipo_aspirante_id' => 4,
                'nombre' => 'Tarifa Plena Comunidad General (Externo)',
                'porcentaje' => 0.00,
                'activo' => true,
            ],
        ];

        foreach ($descuentos as $desc) {
            $existe = DB::table('tbl_descuentos')
                ->where('tipo_aspirante_id', $desc['tipo_aspirante_id'])
                ->exists();

            if (!$existe) {
                DB::table('tbl_descuentos')->insert($desc);
            }
        }
    }

    public function down(): void
    {
        // No eliminar registros en rollback para preservar integridad referencial
    }
};
