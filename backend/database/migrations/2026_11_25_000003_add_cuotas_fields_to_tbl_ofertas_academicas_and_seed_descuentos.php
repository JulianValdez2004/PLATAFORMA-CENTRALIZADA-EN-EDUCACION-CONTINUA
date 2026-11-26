<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tbl_ofertas_academicas', function (Blueprint $table) {
            $table->boolean('permite_cuotas')->default(false)->after('precio_base');
            $table->smallInteger('max_cuotas')->default(1)->after('permite_cuotas');
        });

        // Asegurar que existan los descuentos institucionales base de Univalle
        $descuentosBase = [
            [
                'tipo_aspirante_id' => 1, // Estudiante Activo Univalle
                'nombre' => 'Descuento Estudiante Activo Univalle',
                'porcentaje' => 20.00,
                'activo' => true,
            ],
            [
                'tipo_aspirante_id' => 2, // Egresado Univalle
                'nombre' => 'Descuento Egresado Graduado Univalle',
                'porcentaje' => 15.00,
                'activo' => true,
            ],
            [
                'tipo_aspirante_id' => 3, // Docente / Funcionario Univalle
                'nombre' => 'Descuento Docente y Funcionario Univalle',
                'porcentaje' => 25.00,
                'activo' => true,
            ],
            [
                'tipo_aspirante_id' => 4, // Comunidad General (Externo)
                'nombre' => 'Tarifa Plena Comunidad General (Externo)',
                'porcentaje' => 0.00,
                'activo' => true,
            ],
            [
                'tipo_aspirante_id' => 5, // Beneficiario de Convenio
                'nombre' => 'Descuento Beneficiario de Convenio Interinstitucional',
                'porcentaje' => 10.00,
                'activo' => true,
            ],
        ];

        foreach ($descuentosBase as $desc) {
            $existeTipo = DB::table('tbl_tipos_aspirantes')->where('tipo_aspirante_id', $desc['tipo_aspirante_id'])->exists();
            if ($existeTipo) {
                $existeDesc = DB::table('tbl_descuentos')->where('tipo_aspirante_id', $desc['tipo_aspirante_id'])->first();
                if (!$existeDesc) {
                    DB::table('tbl_descuentos')->insert($desc);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::table('tbl_ofertas_academicas', function (Blueprint $table) {
            $table->dropColumn(['max_cuotas', 'permite_cuotas']);
        });
    }
};
