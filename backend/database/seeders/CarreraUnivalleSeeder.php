<?php

namespace Database\Seeders;

use App\Models\CarreraUnivalle;
use Illuminate\Database\Seeder;

class CarreraUnivalleSeeder extends Seeder
{
    public function run(): void
    {
        $carreras = [
            ['codigo' => '3743', 'nombre' => 'Tecnología en Desarrollo de Software'],
            ['codigo' => '3744', 'nombre' => 'Tecnología en Gestión del Talento Humano'],
            ['codigo' => '3745', 'nombre' => 'Tecnología en Dirección de Empresas'],
            ['codigo' => '3841', 'nombre' => 'Administración de Empresas'],
            ['codigo' => '3845', 'nombre' => 'Contaduría Pública'],
            ['codigo' => '3248', 'nombre' => 'Psicología'],
            ['codigo' => '3465', 'nombre' => 'Licenciatura en Educación Física y Deporte'],
            ['codigo' => '3751', 'nombre' => 'Ingeniería Industrial'],
            ['codigo' => '3752', 'nombre' => 'Ingeniería de Sistemas'],
            ['codigo' => '3755', 'nombre' => 'Diseño Gráfico'],
        ];

        foreach ($carreras as $carrera) {
            CarreraUnivalle::updateOrCreate(
                ['codigo' => $carrera['codigo']],
                $carrera
            );
        }
    }
}
