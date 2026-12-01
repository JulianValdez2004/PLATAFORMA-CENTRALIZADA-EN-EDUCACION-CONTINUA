<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

return new class extends Migration
{
    public function up(): void
    {
        $rolId = DB::table('tbl_roles')->where('nombre', 'superadmin')->value('rol_id');
        if (!$rolId) {
            $rolId = DB::table('tbl_roles')->insertGetId([
                'nombre' => 'superadmin',
            ], 'rol_id');
        }

        $correo = 'valdes.julian@correounivalle.edu.co';
        $ahora = now();

        $usuarioId = DB::table('usuarios')->where('correo', $correo)->value('usuario_id');
        if (!$usuarioId) {
            $usuarioId = DB::table('usuarios')->insertGetId([
                'rol_id' => $rolId,
                'correo' => $correo,
                'password_hash' => Hash::make('Super4dminoficinaextension2026-2'),
                'estado_cuenta' => 'activo',
                'creado_en' => $ahora,
            ], 'usuario_id');
        }

        $existeAdmin = DB::table('tbl_administradores')->where('usuario_id', $usuarioId)->exists();
        if (!$existeAdmin) {
            DB::table('tbl_administradores')->insert([
                'usuario_id' => $usuarioId,
                'nombres' => 'SPRINTADEV',
                'apellidos' => 'UNIVALLE SECCIONAL PALMIRA',
                'telefono' => '+57 312 827 5313',
                'cargo' => 'SUPERADMINISTRADOR',
                'creado_en' => $ahora,
            ]);
        }
    }

    public function down(): void
    {
        $usuarioId = DB::table('usuarios')->where('correo', 'valdes.julian@correounivalle.edu.co')->value('usuario_id');
        if ($usuarioId) {
            DB::table('tbl_administradores')->where('usuario_id', $usuarioId)->delete();
            DB::table('usuarios')->where('usuario_id', $usuarioId)->delete();
        }
    }
};
