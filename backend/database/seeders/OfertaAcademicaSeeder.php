<?php

namespace Database\Seeders;

use App\Models\CategoriaOferta;
use App\Models\OfertaAcademica;
use Illuminate\Database\Seeder;

class OfertaAcademicaSeeder extends Seeder
{
    public function run(): void
    {
        $catCurso = CategoriaOferta::firstOrCreate(
            ['categoria_id' => 1],
            ['nombre' => 'Cursos', 'descripcion' => 'Cursos de actualización y competencias específicas']
        );

        $catDiplomado = CategoriaOferta::firstOrCreate(
            ['categoria_id' => 2],
            ['nombre' => 'Diplomados', 'descripcion' => 'Diplomados de profundización y cualificación profesional']
        );

        $catTaller = CategoriaOferta::firstOrCreate(
            ['categoria_id' => 3],
            ['nombre' => 'Talleres', 'descripcion' => 'Talleres prácticos aplicados']
        );

        $ofertas = [
            [
                'categoria_id' => $catCurso->categoria_id,
                'nombre' => 'Fundamentos de programación',
                'descripcion' => 'Aprende las bases de la lógica computacional, estructuras de datos y resolución de problemas con Python.',
                'modalidad' => 'Virtual',
                'area' => 'Tecnología',
                'intensidad_horaria' => 40,
                'precio_base' => 350000.00,
                'periodo_academico' => '2026-1',
                'fecha_apertura' => '2026-02-01',
                'fecha_cierre_inscripciones' => '2026-04-30',
                'fecha_inicio' => '2026-05-10',
                'fecha_fin' => '2026-06-20',
                'minimo_inscritos' => 15,
                'cupo_maximo' => 35,
                'estado' => 'activo',
            ],
            [
                'categoria_id' => $catCurso->categoria_id,
                'nombre' => 'Gestión de proyectos',
                'descripcion' => 'Dirección y gestión de proyectos bajo estándares PMI y marcos de agilidad como Scrum aplicados a la región.',
                'modalidad' => 'Presencial',
                'area' => 'Negocios',
                'intensidad_horaria' => 32,
                'precio_base' => 420000.00,
                'periodo_academico' => '2026-1',
                'fecha_apertura' => '2026-02-01',
                'fecha_cierre_inscripciones' => '2026-04-28',
                'fecha_inicio' => '2026-05-08',
                'fecha_fin' => '2026-06-15',
                'minimo_inscritos' => 12,
                'cupo_maximo' => 30,
                'estado' => 'activo',
            ],
            [
                'categoria_id' => $catCurso->categoria_id,
                'nombre' => 'Diseño de experiencias UX',
                'descripcion' => 'Diseño centrado en el usuario, investigación de audiencias, prototipado interactivo en Figma y pruebas de usabilidad.',
                'modalidad' => 'Virtual',
                'area' => 'Diseño',
                'intensidad_horaria' => 36,
                'precio_base' => 380000.00,
                'periodo_academico' => '2026-1',
                'fecha_apertura' => '2026-02-01',
                'fecha_cierre_inscripciones' => '2026-05-02',
                'fecha_inicio' => '2026-05-15',
                'fecha_fin' => '2026-06-25',
                'minimo_inscritos' => 15,
                'cupo_maximo' => 40,
                'estado' => 'activo',
            ],
            [
                'categoria_id' => $catCurso->categoria_id,
                'nombre' => 'Marketing digital',
                'descripcion' => 'Estrategias de posicionamiento digital, SEO/SEM, gestión de campañas en Meta/Google y análisis de métricas ROI.',
                'modalidad' => 'Presencial',
                'area' => 'Negocios',
                'intensidad_horaria' => 28,
                'precio_base' => 310000.00,
                'periodo_academico' => '2026-1',
                'fecha_apertura' => '2026-02-01',
                'fecha_cierre_inscripciones' => '2026-04-25',
                'fecha_inicio' => '2026-05-05',
                'fecha_fin' => '2026-06-10',
                'minimo_inscritos' => 12,
                'cupo_maximo' => 25,
                'estado' => 'activo',
            ],
            [
                'categoria_id' => $catCurso->categoria_id,
                'nombre' => 'Análisis de datos',
                'descripcion' => 'Transformación de datos, modelado relacional y construcción de tableros de control con SQL y Power BI.',
                'modalidad' => 'Virtual',
                'area' => 'Tecnología',
                'intensidad_horaria' => 48,
                'precio_base' => 460000.00,
                'periodo_academico' => '2026-1',
                'fecha_apertura' => '2026-02-01',
                'fecha_cierre_inscripciones' => '2026-05-05',
                'fecha_inicio' => '2026-05-20',
                'fecha_fin' => '2026-07-01',
                'minimo_inscritos' => 15,
                'cupo_maximo' => 35,
                'estado' => 'activo',
            ],
            [
                'categoria_id' => $catCurso->categoria_id,
                'nombre' => 'Comunicación efectiva',
                'descripcion' => 'Desarrollo de habilidades de expresión oral, negociación, persuasión, redacción ejecutiva y oratoria moderna.',
                'modalidad' => 'Presencial',
                'area' => 'Salud',
                'intensidad_horaria' => 24,
                'precio_base' => 250000.00,
                'periodo_academico' => '2026-1',
                'fecha_apertura' => '2026-02-01',
                'fecha_cierre_inscripciones' => '2026-04-20',
                'fecha_inicio' => '2026-05-02',
                'fecha_fin' => '2026-05-30',
                'minimo_inscritos' => 10,
                'cupo_maximo' => 25,
                'estado' => 'activo',
            ],
        ];

        foreach ($ofertas as $oferta) {
            OfertaAcademica::updateOrCreate(
                ['nombre' => $oferta['nombre'], 'periodo_academico' => $oferta['periodo_academico']],
                $oferta
            );
        }
    }
}
