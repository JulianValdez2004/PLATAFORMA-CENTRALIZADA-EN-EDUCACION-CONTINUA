<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tbl_docentes', function (Blueprint $table) {
            $table->decimal('valor_hora_base', 12, 2)->default(0.00)->after('telefono');
        });

        // Sembrar docentes iniciales si la tabla está vacía o actualizar sus tarifas horarias
        $docentesExistentes = DB::table('tbl_docentes')->count();

        if ($docentesExistentes === 0) {
            DB::table('tbl_docentes')->insert([
                [
                    'docente_id' => 1,
                    'numero_documento' => '1112223331',
                    'nombres_apellidos' => 'Carlos Alberto Rodríguez Vélez',
                    'telefono' => '3157891234',
                    'valor_hora_base' => 65000.00,
                ],
                [
                    'docente_id' => 2,
                    'numero_documento' => '1112223332',
                    'nombres_apellidos' => 'María Fernanda Gómez Castillo',
                    'telefono' => '3168902345',
                    'valor_hora_base' => 70000.00,
                ],
                [
                    'docente_id' => 3,
                    'numero_documento' => '1112223333',
                    'nombres_apellidos' => 'Andrés Felipe Morales Ortiz',
                    'telefono' => '3179013456',
                    'valor_hora_base' => 60000.00,
                ],
                [
                    'docente_id' => 4,
                    'numero_documento' => '1112223334',
                    'nombres_apellidos' => 'Diana Patricia Valencia Ríos',
                    'telefono' => '3180124567',
                    'valor_hora_base' => 75000.00,
                ],
                [
                    'docente_id' => 5,
                    'numero_documento' => '1112223335',
                    'nombres_apellidos' => 'Juan David Herrera Muñoz',
                    'telefono' => '3191235678',
                    'valor_hora_base' => 55000.00,
                ],
            ]);
        } else {
            // Actualizar registros existentes con valores de tarifa horaria base
            DB::table('tbl_docentes')->where('docente_id', 1)->update(['valor_hora_base' => 65000.00]);
            DB::table('tbl_docentes')->where('docente_id', 2)->update(['valor_hora_base' => 70000.00]);
            DB::table('tbl_docentes')->where('docente_id', '>', 2)->update(['valor_hora_base' => 60000.00]);
        }
    }

    public function down(): void
    {
        Schema::table('tbl_docentes', function (Blueprint $table) {
            $table->dropColumn('valor_hora_base');
        });
    }
};
