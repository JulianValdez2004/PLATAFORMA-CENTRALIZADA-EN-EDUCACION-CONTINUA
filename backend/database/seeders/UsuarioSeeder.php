<?php

namespace Database\Seeders;

use App\Models\Usuario;
use App\Models\Administrador;
use App\Models\Monitor;
use App\Models\CarreraUnivalle;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class UsuarioSeeder extends Seeder
{
    public function run(): void
    {
        $rolSuperadmin = DB::table('tbl_roles')->where('nombre', 'superadmin')->value('rol_id') ?? 1;
        $rolMonitor = DB::table('tbl_roles')->where('nombre', 'monitor')->value('rol_id') ?? 7;
        $rolAspirante = DB::table('tbl_roles')->where('nombre', 'aspirante')->value('rol_id') ?? 6;

        $usuarios = [
            [
                'rol_id' => $rolSuperadmin,
                'nombre_usuario' => 'admin.palmira',
                'correo' => 'admin.palmira@correounivalle.edu.co',
                'password_hash' => Hash::make('AdminUnivalle2026*'),
                'estado_cuenta' => 'activo',
                'creado_en' => now(),
            ],
            [
                'rol_id' => $rolMonitor,
                'nombre_usuario' => 'monitor.palmira',
                'correo' => 'monitor.palmira@correounivalle.edu.co',
                'password_hash' => Hash::make('MonitorUnivalle2026*'),
                'estado_cuenta' => 'activo',
                'creado_en' => now(),
            ],
            [
                'rol_id' => $rolAspirante,
                'nombre_usuario' => 'aspirante.demo',
                'correo' => 'aspirante.demo@gmail.com',
                'password_hash' => Hash::make('Aspirante2026*'),
                'estado_cuenta' => 'activo',
                'creado_en' => now(),
            ],
        ];

        $adminUserId = null;
        $monitorUserId = null;

        foreach ($usuarios as $u) {
            $user = Usuario::updateOrCreate(
                ['correo' => $u['correo']],
                $u
            );
            if ($u['nombre_usuario'] === 'admin.palmira') {
                $adminUserId = $user->usuario_id;
            } elseif ($u['nombre_usuario'] === 'monitor.palmira') {
                $monitorUserId = $user->usuario_id;
            }
        }

        DB::statement("SELECT setval(pg_get_serial_sequence('usuarios', 'usuario_id'), coalesce(max(usuario_id), 1)) FROM usuarios;");

        // 2. Sembrar datos de Administrador
        if ($adminUserId) {
            Administrador::updateOrCreate(
                ['usuario_id' => $adminUserId],
                [
                    'nombres' => 'Andrea',
                    'apellidos' => 'Martínez',
                    'telefono' => '3157770001',
                    'cargo' => 'Coordinadora de Educación Continua',
                ]
            );
        }

        // 3. Sembrar datos de Monitor
        if ($monitorUserId) {
            $carrera = CarreraUnivalle::first();
            Monitor::updateOrCreate(
                ['usuario_id' => $monitorUserId],
                [
                    'nombres' => 'Carlos Andrés',
                    'apellidos' => 'Reyes López',
                    'es_estudiante' => true,
                    'codigo_estudiante' => '202324501',
                    'carrera_id' => $carrera?->carrera_id,
                    'carrera' => $carrera?->nombre ?? 'Tecnología en Sistemas de Información',
                    'numero_telefono' => '3186660002',
                    'semestre_actual' => 6,
                    'permisos' => ['resumen', 'programas', 'inscripciones', 'aspirantes', 'docentes'],
                ]
            );
        }
    }
}
