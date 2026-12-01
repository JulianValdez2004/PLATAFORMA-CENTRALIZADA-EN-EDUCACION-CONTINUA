<?php

namespace Database\Seeders;

use App\Models\CategoriaOferta;
use Illuminate\Database\Seeder;

class CategoriaOfertaSeeder extends Seeder
{
    public function run(): void
    {
        $categorias = [
            ['nombre' => 'Cursos', 'descripcion' => 'Cursos de actualización y competencias específicas'],
            ['nombre' => 'Diplomados', 'descripcion' => 'Diplomados de profundización y cualificación profesional'],
            ['nombre' => 'Talleres', 'descripcion' => 'Talleres prácticos aplicados'],
            ['nombre' => 'Preicfes', 'descripcion' => 'Programas de preparación para pruebas Saber 11 (ICFES)'],
        ];

        foreach ($categorias as $cat) {
            CategoriaOferta::firstOrCreate(
                ['nombre' => $cat['nombre']],
                ['descripcion' => $cat['descripcion']]
            );
        }
    }
}
