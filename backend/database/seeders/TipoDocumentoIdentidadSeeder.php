<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TipoDocumentoIdentidadSeeder extends Seeder
{
    public function run(): void
    {
        $documentos = [
            ['tipo_documento_id' => 1, 'nombre' => 'Cédula de Ciudadanía (CC)'],
            ['tipo_documento_id' => 2, 'nombre' => 'Tarjeta de Identidad (TI)'],
            ['tipo_documento_id' => 3, 'nombre' => 'Cédula de Extranjería (CE)'],
            ['tipo_documento_id' => 4, 'nombre' => 'Pasaporte (PA)'],
            ['tipo_documento_id' => 5, 'nombre' => 'Permiso Especial de Permanencia (PEP)'],
            ['tipo_documento_id' => 6, 'nombre' => 'Permiso por Protección Temporal (PPT)'],
        ];

        DB::table('tbl_tipos_documento_identidad')->upsert($documentos, ['tipo_documento_id'], ['nombre']);
        DB::statement("SELECT setval(pg_get_serial_sequence('tbl_tipos_documento_identidad', 'tipo_documento_id'), coalesce(max(tipo_documento_id), 1)) FROM tbl_tipos_documento_identidad;");
    }
}
