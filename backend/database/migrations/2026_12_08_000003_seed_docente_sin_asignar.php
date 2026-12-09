<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $existe = DB::table('tbl_docentes')
            ->where('numero_documento', '0000000000')
            ->exists();

        if (!$existe) {
            DB::table('tbl_docentes')->insert([
                'numero_documento' => '0000000000',
                'nombres_apellidos' => 'Docente Sin Asignar',
                'correo' => 'sinasignar@correounivalle.edu.co',
                'telefono' => '0000000000',
                'valor_hora_base' => 0,
                'area_especialidad' => 'Por definir',
                'estado' => 'activo',
            ]);
        }
    }

    public function down(): void
    {
        // No eliminar en rollback si está asociado a ofertas
    }
};
