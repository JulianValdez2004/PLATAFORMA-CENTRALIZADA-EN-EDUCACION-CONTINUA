<?php

namespace Database\Seeders;

use App\Models\CategoriaOferta;
use App\Models\Docente;
use App\Models\EstadoOferta;
use App\Models\OfertaAcademica;
use App\Models\PeriodoAcademico;
use App\Models\TipoInscripcion;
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

        // Tipos de inscripción (áreas de conocimiento)
        $tipoTecnologia = TipoInscripcion::firstOrCreate(['nombre' => 'Tecnología']);
        $tipoNegocios   = TipoInscripcion::firstOrCreate(['nombre' => 'Negocios']);
        $tipoDiseno     = TipoInscripcion::firstOrCreate(['nombre' => 'Diseño']);
        $tipoSalud      = TipoInscripcion::firstOrCreate(['nombre' => 'Salud']);

        // Periodo académico 2026-1
        $periodo2026_1 = PeriodoAcademico::firstOrCreate(
            ['anio' => 2026, 'periodo' => 1]
        );

        // Estado Inscripción Abierta
        $estadoAbierta = EstadoOferta::firstOrCreate(
            ['nombre' => 'Inscripción Abierta'],
            ['descripcion' => 'El programa académico se encuentra abierto y disponible para inscripción de aspirantes.']
        );

        // Asegurar docentes base
        $docente1 = Docente::firstOrCreate(['numero_documento' => '1112223331'], [
            'nombres_apellidos' => 'Carlos Alberto Rodríguez Vélez',
            'telefono' => '3157891234',
            'valor_hora_base' => 65000.00,
        ]);
        $docente2 = Docente::firstOrCreate(['numero_documento' => '1112223332'], [
            'nombres_apellidos' => 'María Fernanda Gómez Castillo',
            'telefono' => '3168902345',
            'valor_hora_base' => 70000.00,
        ]);
        $docente3 = Docente::firstOrCreate(['numero_documento' => '1112223333'], [
            'nombres_apellidos' => 'Andrés Felipe Morales Ortiz',
            'telefono' => '3179013456',
            'valor_hora_base' => 60000.00,
        ]);
        $docente4 = Docente::firstOrCreate(['numero_documento' => '1112223334'], [
            'nombres_apellidos' => 'Diana Patricia Valencia Ríos',
            'telefono' => '3180124567',
            'valor_hora_base' => 75000.00,
        ]);
        $docente5 = Docente::firstOrCreate(['numero_documento' => '1112223335'], [
            'nombres_apellidos' => 'Juan David Herrera Muñoz',
            'telefono' => '3191235678',
            'valor_hora_base' => 55000.00,
        ]);

        $ofertas = [
            [
                'categoria_id' => $catCurso->categoria_id,
                'tipo_inscripcion_id' => $tipoTecnologia->tipo_inscripcion_id,
                'periodo_academico_id' => $periodo2026_1->periodo_academico_id,
                'estado_oferta_id' => $estadoAbierta->estado_oferta_id,
                'nombre' => 'Fundamentos de programación',
                'descripcion' => 'Aprende las bases de la lógica computacional, estructuras de datos y resolución de problemas con Python.',
                'modalidad' => 'Virtual',
                'intensidad_horaria' => 40,
                'precio_base' => 350000.00,
                'recaudacion_minima' => 5250000.00, // 15 inscritos * 350.000
                'fecha_apertura' => '2026-02-01',
                'fecha_cierre_inscripciones' => '2026-04-30',
                'fecha_inicio' => '2026-05-10',
                'fecha_fin' => '2026-06-20',
                'minimo_inscritos' => 15,
                'cupo_maximo' => 35,
                'docente_id' => $docente1->docente_id,
            ],
            [
                'categoria_id' => $catCurso->categoria_id,
                'tipo_inscripcion_id' => $tipoNegocios->tipo_inscripcion_id,
                'periodo_academico_id' => $periodo2026_1->periodo_academico_id,
                'estado_oferta_id' => $estadoAbierta->estado_oferta_id,
                'nombre' => 'Gestión de proyectos',
                'descripcion' => 'Dirección y gestión de proyectos bajo estándares PMI y marcos de agilidad como Scrum aplicados a la región.',
                'modalidad' => 'Presencial',
                'intensidad_horaria' => 32,
                'precio_base' => 420000.00,
                'recaudacion_minima' => 5040000.00, // 12 inscritos * 420.000
                'fecha_apertura' => '2026-02-01',
                'fecha_cierre_inscripciones' => '2026-04-28',
                'fecha_inicio' => '2026-05-08',
                'fecha_fin' => '2026-06-15',
                'minimo_inscritos' => 12,
                'cupo_maximo' => 30,
                'docente_id' => $docente2->docente_id,
            ],
            [
                'categoria_id' => $catCurso->categoria_id,
                'tipo_inscripcion_id' => $tipoDiseno->tipo_inscripcion_id,
                'periodo_academico_id' => $periodo2026_1->periodo_academico_id,
                'estado_oferta_id' => $estadoAbierta->estado_oferta_id,
                'nombre' => 'Diseño de experiencias UX',
                'descripcion' => 'Diseño centrado en el usuario, investigación de audiencias, prototipado interactivo en Figma y pruebas de usabilidad.',
                'modalidad' => 'Virtual',
                'intensidad_horaria' => 36,
                'precio_base' => 380000.00,
                'recaudacion_minima' => 5700000.00, // 15 inscritos * 380.000
                'fecha_apertura' => '2026-02-01',
                'fecha_cierre_inscripciones' => '2026-05-02',
                'fecha_inicio' => '2026-05-15',
                'fecha_fin' => '2026-06-25',
                'minimo_inscritos' => 15,
                'cupo_maximo' => 40,
                'docente_id' => $docente3->docente_id,
            ],
            [
                'categoria_id' => $catCurso->categoria_id,
                'tipo_inscripcion_id' => $tipoNegocios->tipo_inscripcion_id,
                'periodo_academico_id' => $periodo2026_1->periodo_academico_id,
                'estado_oferta_id' => $estadoAbierta->estado_oferta_id,
                'nombre' => 'Marketing digital',
                'descripcion' => 'Estrategias de posicionamiento digital, SEO/SEM, gestión de campañas en Meta/Google y análisis de métricas ROI.',
                'modalidad' => 'Presencial',
                'intensidad_horaria' => 28,
                'precio_base' => 310000.00,
                'recaudacion_minima' => 3720000.00, // 12 inscritos * 310.000
                'fecha_apertura' => '2026-02-01',
                'fecha_cierre_inscripciones' => '2026-04-25',
                'fecha_inicio' => '2026-05-05',
                'fecha_fin' => '2026-06-10',
                'minimo_inscritos' => 12,
                'cupo_maximo' => 25,
                'docente_id' => $docente4->docente_id,
            ],
            [
                'categoria_id' => $catCurso->categoria_id,
                'tipo_inscripcion_id' => $tipoTecnologia->tipo_inscripcion_id,
                'periodo_academico_id' => $periodo2026_1->periodo_academico_id,
                'estado_oferta_id' => $estadoAbierta->estado_oferta_id,
                'nombre' => 'Análisis de datos',
                'descripcion' => 'Transformación de datos, modelado relacional y construcción de tableros de control con SQL y Power BI.',
                'modalidad' => 'Virtual',
                'intensidad_horaria' => 48,
                'precio_base' => 460000.00,
                'recaudacion_minima' => 6900000.00, // 15 inscritos * 460.000
                'fecha_apertura' => '2026-02-01',
                'fecha_cierre_inscripciones' => '2026-05-05',
                'fecha_inicio' => '2026-05-20',
                'fecha_fin' => '2026-07-01',
                'minimo_inscritos' => 15,
                'cupo_maximo' => 35,
                'docente_id' => $docente5->docente_id,
            ],
            [
                'categoria_id' => $catCurso->categoria_id,
                'tipo_inscripcion_id' => $tipoSalud->tipo_inscripcion_id,
                'periodo_academico_id' => $periodo2026_1->periodo_academico_id,
                'estado_oferta_id' => $estadoAbierta->estado_oferta_id,
                'nombre' => 'Comunicación efectiva',
                'descripcion' => 'Desarrollo de habilidades de expresión oral, negociación, persuasión, redacción ejecutiva y oratoria moderna.',
                'modalidad' => 'Presencial',
                'intensidad_horaria' => 24,
                'precio_base' => 250000.00,
                'recaudacion_minima' => 2500000.00, // 10 inscritos * 250.000
                'fecha_apertura' => '2026-02-01',
                'fecha_cierre_inscripciones' => '2026-04-20',
                'fecha_inicio' => '2026-05-02',
                'fecha_fin' => '2026-05-30',
                'minimo_inscritos' => 10,
                'cupo_maximo' => 25,
                'docente_id' => $docente1->docente_id,
            ],
        ];

        foreach ($ofertas as $ofertaData) {
            $docenteId = $ofertaData['docente_id'] ?? null;
            unset($ofertaData['docente_id']);

            $oferta = OfertaAcademica::updateOrCreate(
                [
                    'nombre' => $ofertaData['nombre'],
                    'periodo_academico_id' => $ofertaData['periodo_academico_id']
                ],
                $ofertaData
            );

            if ($docenteId) {
                $docente = Docente::find($docenteId);
                $honorarios = $docente ? ((float) $docente->valor_hora_base * (int) $oferta->intensidad_horaria) : 0;
                $oferta->docentes()->syncWithoutDetaching([
                    $docenteId => ['valor_honorarios' => $honorarios],
                ]);
            }
        }
    }
}
