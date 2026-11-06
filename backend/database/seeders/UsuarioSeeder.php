<?php

namespace Database\Seeders;

use App\Models\Usuario;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UsuarioSeeder extends Seeder
{
    public function run(): void
    {
        $usuarios = [
            [
                'usuario_id' => 1,
                'rol_id' => 1, // superadmin
                'nombre_usuario' => 'admin.palmira',
                'correo' => 'admin.palmira@correounivalle.edu.co',
                'password_hash' => Hash::make('AdminUnivalle2026*'),
                'estado_cuenta' => 'activo',
                'creado_en' => now(),
            ],
            [
                'usuario_id' => 2,
                'rol_id' => 7, // monitor
                'nombre_usuario' => 'monitor.palmira',
                'correo' => 'monitor.palmira@correounivalle.edu.co',
                'password_hash' => Hash::make('MonitorUnivalle2026*'),
                'estado_cuenta' => 'activo',
                'creado_en' => now(),
            ],
            [
                'usuario_id' => 3,
                'rol_id' => 6, // aspirante
                'nombre_usuario' => 'aspirante.demo',
                'correo' => 'aspirante.demo@gmail.com',
                'password_hash' => Hash::make('Aspirante2026*'),
                'estado_cuenta' => 'activo',
                'creado_en' => now(),
            ],
        ];

        foreach ($usuarios as $u) {
            Usuario::updateOrCreate(
                ['usuario_id' => $u['usuario_id']],
                $u
            );
        }

        \DB::statement("SELECT setval(pg_get_serial_sequence('usuarios', 'usuario_id'), coalesce(max(usuario_id), 1)) FROM usuarios;");
    }
}
