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
            $table->string('correo')->nullable()->after('nombres_apellidos');
            $table->string('estado', 50)->default('activo')->after('valor_hora_base');
            $table->string('area_especialidad')->nullable()->after('estado');
            $table->timestamps();
        });

        // Poblar datos complementarios para docentes existentes
        $docentes = [
            1 => ['correo' => 'carlos.rodriguez@correounivalle.edu.co', 'area' => 'Ingeniería de Software y Algoritmos', 'estado' => 'activo'],
            2 => ['correo' => 'maria.gomez.castillo@correounivalle.edu.co', 'area' => 'Gestión de Proyectos y Negocios', 'estado' => 'activo'],
            3 => ['correo' => 'andres.morales.ortiz@correounivalle.edu.co', 'area' => 'Diseño UI/UX y Multimedia', 'estado' => 'activo'],
            4 => ['correo' => 'diana.valencia.rios@correounivalle.edu.co', 'area' => 'Marketing Digital y Analítica', 'estado' => 'activo'],
            5 => ['correo' => 'juan.herrera.munoz@correounivalle.edu.co', 'area' => 'Comunicaciones y Liderazgo', 'estado' => 'activo'],
        ];

        foreach ($docentes as $id => $data) {
            DB::table('tbl_docentes')->where('docente_id', $id)->update([
                'correo' => $data['correo'],
                'area_especialidad' => $data['area'],
                'estado' => $data['estado'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Sincronizar secuencia en PostgreSQL
        try {
            DB::statement("SELECT setval(pg_get_serial_sequence('tbl_docentes', 'docente_id'), COALESCE((SELECT MAX(docente_id) FROM tbl_docentes), 1))");
        } catch (\Throwable $e) {
            // Ignorar si no aplica
        }
    }

    public function down(): void
    {
        Schema::table('tbl_docentes', function (Blueprint $table) {
            $table->dropColumn(['correo', 'estado', 'area_especialidad', 'created_at', 'updated_at']);
        });
    }
};
