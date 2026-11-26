<?php

namespace Database\Seeders;

use App\Models\Descuento;
use App\Models\TipoAspirante;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DescuentoSeeder extends Seeder
{
    public function run(): void
    {
        $reglas = [
            ['match' => 'Estudiante', 'nombre' => 'Descuento Estudiante Activo Univalle', 'porcentaje' => 20.00],
            ['match' => 'Egresado', 'nombre' => 'Descuento Egresado Graduado Univalle', 'porcentaje' => 15.00],
            ['match' => 'Docente', 'nombre' => 'Descuento Docente y Funcionario Univalle', 'porcentaje' => 25.00],
            ['match' => 'General', 'nombre' => 'Tarifa Plena Comunidad General (Externo)', 'porcentaje' => 0.00],
            ['match' => 'Convenio', 'nombre' => 'Descuento Beneficiario de Convenio Interinstitucional', 'porcentaje' => 10.00],
        ];

        foreach ($reglas as $regla) {
            $tipo = TipoAspirante::where('nombre', 'ilike', '%' . $regla['match'] . '%')->first();
            if ($tipo) {
                Descuento::updateOrCreate(
                    ['tipo_aspirante_id' => $tipo->tipo_aspirante_id],
                    [
                        'nombre' => $regla['nombre'],
                        'porcentaje' => $regla['porcentaje'],
                        'activo' => true,
                    ]
                );
            }
        }

        // Asegurar que todo tipo de aspirante tenga su regla
        $todosTipos = TipoAspirante::all();
        foreach ($todosTipos as $t) {
            Descuento::firstOrCreate(
                ['tipo_aspirante_id' => $t->tipo_aspirante_id],
                [
                    'nombre' => 'Tarifa base ' . $t->nombre,
                    'porcentaje' => 0.00,
                    'activo' => true,
                ]
            );
        }

        if (config('database.default') === 'pgsql') {
            DB::statement("SELECT setval(pg_get_serial_sequence('tbl_descuentos', 'descuento_id'), coalesce(max(descuento_id), 1)) FROM tbl_descuentos;");
        }
    }
}
