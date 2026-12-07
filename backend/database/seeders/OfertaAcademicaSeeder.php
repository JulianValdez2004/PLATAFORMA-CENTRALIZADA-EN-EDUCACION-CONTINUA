<?php

namespace Database\Seeders;

use App\Models\CategoriaOferta;
use App\Models\Docente;
use App\Models\EstadoOferta;
use App\Models\OfertaAcademica;
use App\Models\OfertaGasto;
use App\Models\PeriodoAcademico;
use App\Models\TipoInscripcion;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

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

        $catPreicfes = CategoriaOferta::firstOrCreate(
            ['nombre' => 'Preicfes'],
            ['descripcion' => 'Programas de preparación para pruebas Saber 11 (ICFES)']
        );

        // Tipos de inscripción (áreas de conocimiento)
        $tipoTecnologia = TipoInscripcion::firstOrCreate(['nombre' => 'Tecnología']);
        $tipoNegocios   = TipoInscripcion::firstOrCreate(['nombre' => 'Negocios']);
        $tipoDiseno     = TipoInscripcion::firstOrCreate(['nombre' => 'Diseño']);
        $tipoSalud      = TipoInscripcion::firstOrCreate(['nombre' => 'Salud']);

        // Periodos académicos 2026
        $periodo2026_1 = PeriodoAcademico::updateOrCreate(
            ['anio' => 2026, 'periodo' => 1],
            [
                'activo' => false,
                'estado' => 'finalizado',
                'fecha_inicio' => '2026-01-15',
                'fecha_fin' => '2026-06-30',
                'observaciones' => 'Primer periodo académico 2026 - Educación Continua Sede Palmira',
            ]
        );

        $periodo2026_2 = PeriodoAcademico::updateOrCreate(
            ['anio' => 2026, 'periodo' => 2],
            [
                'activo' => true,
                'estado' => 'activo',
                'fecha_inicio' => '2026-08-01',
                'fecha_fin' => '2027-03-31',
                'observaciones' => 'Segundo periodo académico 2026 - Educación Continua Sede Palmira',
            ]
        );

        // Estado Inscripción Abierta
        $estadoAbierta = EstadoOferta::firstOrCreate(
            ['nombre' => 'Inscripción Abierta'],
            ['descripcion' => 'El programa académico se encuentra abierto y disponible para inscripción de aspirantes.']
        );

        // Asegurar docentes base con información completa
        $docente1 = Docente::updateOrCreate(['numero_documento' => '1112223331'], [
            'nombres_apellidos' => 'Carlos Alberto Rodríguez Vélez',
            'correo' => 'carlos.rodriguez@correounivalle.edu.co',
            'telefono' => '3157891234',
            'valor_hora_base' => 65000.00,
            'estado' => 'activo',
            'area_especialidad' => 'Ingeniería de Software y Analítica de Datos',
        ]);
        $docente2 = Docente::updateOrCreate(['numero_documento' => '1112223332'], [
            'nombres_apellidos' => 'María Fernanda Gómez Castillo',
            'correo' => 'maria.gomez@correounivalle.edu.co',
            'telefono' => '3168902345',
            'valor_hora_base' => 70000.00,
            'estado' => 'activo',
            'area_especialidad' => 'Gestión de Proyectos PMI y Arquitectura Empresarial',
        ]);
        $docente3 = Docente::updateOrCreate(['numero_documento' => '1112223333'], [
            'nombres_apellidos' => 'Andrés Felipe Morales Ortiz',
            'correo' => 'andres.morales@correounivalle.edu.co',
            'telefono' => '3179013456',
            'valor_hora_base' => 60000.00,
            'estado' => 'activo',
            'area_especialidad' => 'Diseño de Experiencias UX/UI y Metodologías Ágiles',
        ]);
        $docente4 = Docente::updateOrCreate(['numero_documento' => '1112223334'], [
            'nombres_apellidos' => 'Diana Patricia Valencia Ríos',
            'correo' => 'diana.valencia@correounivalle.edu.co',
            'telefono' => '3180124567',
            'valor_hora_base' => 75000.00,
            'estado' => 'activo',
            'area_especialidad' => 'Marketing Digital, SEO/SEM y Estrategia Comercial',
        ]);
        $docente5 = Docente::updateOrCreate(['numero_documento' => '1112223335'], [
            'nombres_apellidos' => 'Juan David Herrera Muñoz',
            'correo' => 'juan.herrera@correounivalle.edu.co',
            'telefono' => '3191235678',
            'valor_hora_base' => 55000.00,
            'estado' => 'activo',
            'area_especialidad' => 'Bases de Datos Relacionales, SQL y Business Intelligence',
        ]);
        $docente6 = Docente::updateOrCreate(['numero_documento' => '1112223336'], [
            'nombres_apellidos' => 'Laura Sofía Ramírez Castro',
            'correo' => 'laura.ramirez@correounivalle.edu.co',
            'telefono' => '3145678901',
            'valor_hora_base' => 68000.00,
            'estado' => 'activo',
            'area_especialidad' => 'Comunicación Estratégica, Oratoria y Liderazgo',
        ]);

        $ofertasConfig = [
            [
                'oferta' => [
                    'categoria_id' => $catCurso->categoria_id,
                    'tipo_inscripcion_id' => $tipoTecnologia->tipo_inscripcion_id,
                    'periodo_academico_id' => $periodo2026_2->periodo_academico_id,
                    'estado_oferta_id' => $estadoAbierta->estado_oferta_id,
                    'nombre' => 'Fundamentos de programación',
                    'descripcion' => 'Aprende las bases de la lógica computacional, estructuras de datos y resolución de problemas con Python.',
                    'modalidad' => 'Virtual',
                    'intensidad_horaria' => 40,
                    'precio_base' => 350000.00,
                    'permite_cuotas' => true,
                    'max_cuotas' => 2,
                    'recaudacion_minima' => 5250000.00,
                    'fecha_apertura' => '2026-11-01',
                    'fecha_cierre_inscripciones' => '2027-02-15',
                    'fecha_inicio' => '2027-02-22',
                    'fecha_fin' => '2027-04-05',
                    'minimo_inscritos' => 15,
                    'cupo_maximo' => 35,
                    'url_pago' => 'https://pagos.univalle.edu.co/educacion-continua/fundamentos-programacion',
                    'imagen_url' => 'https://images.unsplash.com/photo-1515879218367-8466d910aaa4?auto=format&fit=crop&w=800&q=80',
                ],
                'docentes' => [
                    [
                        'docente_id' => $docente1->docente_id,
                        'area_materia' => 'Módulo 1: Lógica y Algoritmos Básicos en Python',
                        'horas_asignadas' => 20,
                        'valor_hora' => 65000.00,
                        'valor_honorarios' => 1300000.00,
                    ],
                    [
                        'docente_id' => $docente2->docente_id,
                        'area_materia' => 'Módulo 2: Estructuras de Datos y Programación Orientada a Objetos',
                        'horas_asignadas' => 20,
                        'valor_hora' => 70000.00,
                        'valor_honorarios' => 1400000.00,
                    ],
                ],
                'gastos' => [
                    ['concepto' => 'Licencias de plataformas educativas y laboratorios en la nube', 'valor' => 350000.00, 'observaciones' => 'Servicios GitHub Classroom y servidores virtuales'],
                    ['concepto' => 'Soporte audiovisual institucional y conectividad', 'valor' => 180000.00, 'observaciones' => 'Licencias de streaming Zoom Pro'],
                ],
            ],
            [
                'oferta' => [
                    'categoria_id' => $catDiplomado->categoria_id,
                    'tipo_inscripcion_id' => $tipoNegocios->tipo_inscripcion_id,
                    'periodo_academico_id' => $periodo2026_2->periodo_academico_id,
                    'estado_oferta_id' => $estadoAbierta->estado_oferta_id,
                    'nombre' => 'Gestión de proyectos',
                    'descripcion' => 'Dirección y gestión de proyectos bajo estándares PMI y marcos de agilidad como Scrum aplicados a la región.',
                    'modalidad' => 'Presencial',
                    'intensidad_horaria' => 48,
                    'precio_base' => 420000.00,
                    'permite_cuotas' => true,
                    'max_cuotas' => 3,
                    'recaudacion_minima' => 5040000.00,
                    'fecha_apertura' => '2026-11-01',
                    'fecha_cierre_inscripciones' => '2027-02-20',
                    'fecha_inicio' => '2027-03-01',
                    'fecha_fin' => '2027-04-15',
                    'minimo_inscritos' => 12,
                    'cupo_maximo' => 30,
                    'url_pago' => 'https://pagos.univalle.edu.co/educacion-continua/gestion-proyectos',
                    'imagen_url' => 'https://images.unsplash.com/photo-1552664730-d307ca884978?auto=format&fit=crop&w=800&q=80',
                ],
                'docentes' => [
                    [
                        'docente_id' => $docente2->docente_id,
                        'area_materia' => 'Módulo 1: Fundamentos PMI y Gestión de Alcance',
                        'horas_asignadas' => 24,
                        'valor_hora' => 70000.00,
                        'valor_honorarios' => 1680000.00,
                    ],
                    [
                        'docente_id' => $docente3->docente_id,
                        'area_materia' => 'Módulo 2: Metodologías Ágiles (Scrum, Kanban) y Simulación',
                        'horas_asignadas' => 24,
                        'valor_hora' => 60000.00,
                        'valor_honorarios' => 1440000.00,
                    ],
                ],
                'gastos' => [
                    ['concepto' => 'Material didáctico impreso y carpetas institucionales', 'valor' => 280000.00, 'observaciones' => 'Guías PMBOK 7ma edición adaptadas'],
                    ['concepto' => 'Refrigerios para sesiones presenciales de fin de semana', 'valor' => 420000.00, 'observaciones' => '8 sesiones presenciales de 4 horas'],
                ],
            ],
            [
                'oferta' => [
                    'categoria_id' => $catCurso->categoria_id,
                    'tipo_inscripcion_id' => $tipoDiseno->tipo_inscripcion_id,
                    'periodo_academico_id' => $periodo2026_2->periodo_academico_id,
                    'estado_oferta_id' => $estadoAbierta->estado_oferta_id,
                    'nombre' => 'Diseño de experiencias UX',
                    'descripcion' => 'Diseño centrado en el usuario, investigación de audiencias, prototipado interactivo en Figma y pruebas de usabilidad.',
                    'modalidad' => 'Virtual',
                    'intensidad_horaria' => 36,
                    'precio_base' => 380000.00,
                    'permite_cuotas' => true,
                    'max_cuotas' => 2,
                    'recaudacion_minima' => 5700000.00,
                    'fecha_apertura' => '2026-11-01',
                    'fecha_cierre_inscripciones' => '2027-02-22',
                    'fecha_inicio' => '2027-03-03',
                    'fecha_fin' => '2027-04-18',
                    'minimo_inscritos' => 15,
                    'cupo_maximo' => 40,
                    'url_pago' => 'https://pagos.univalle.edu.co/educacion-continua/diseno-experiencias-ux',
                    'imagen_url' => 'https://images.unsplash.com/photo-1586717791821-3f44a563fa4c?auto=format&fit=crop&w=800&q=80',
                ],
                'docentes' => [
                    [
                        'docente_id' => $docente3->docente_id,
                        'area_materia' => 'Docencia Principal: UX Research y UI Design en Figma',
                        'horas_asignadas' => 36,
                        'valor_hora' => 60000.00,
                        'valor_honorarios' => 2160000.00,
                    ],
                ],
                'gastos' => [
                    ['concepto' => 'Licencias educativas Figma Organization', 'valor' => 300000.00, 'observaciones' => 'Cuentas para estudiantes durante el curso'],
                ],
            ],
            [
                'oferta' => [
                    'categoria_id' => $catCurso->categoria_id,
                    'tipo_inscripcion_id' => $tipoNegocios->tipo_inscripcion_id,
                    'periodo_academico_id' => $periodo2026_2->periodo_academico_id,
                    'estado_oferta_id' => $estadoAbierta->estado_oferta_id,
                    'nombre' => 'Marketing digital',
                    'descripcion' => 'Estrategias de posicionamiento digital, SEO/SEM, gestión de campañas en Meta/Google y análisis de métricas ROI.',
                    'modalidad' => 'Presencial',
                    'intensidad_horaria' => 28,
                    'precio_base' => 310000.00,
                    'permite_cuotas' => false,
                    'max_cuotas' => 1,
                    'recaudacion_minima' => 3720000.00,
                    'fecha_apertura' => '2026-11-01',
                    'fecha_cierre_inscripciones' => '2027-02-18',
                    'fecha_inicio' => '2027-02-25',
                    'fecha_fin' => '2027-04-02',
                    'minimo_inscritos' => 12,
                    'cupo_maximo' => 25,
                    'url_pago' => 'https://pagos.univalle.edu.co/educacion-continua/marketing-digital',
                    'imagen_url' => 'https://images.unsplash.com/photo-1460925895917-afdab827c52f?auto=format&fit=crop&w=800&q=80',
                ],
                'docentes' => [
                    [
                        'docente_id' => $docente4->docente_id,
                        'area_materia' => 'Docencia Principal: Estrategia y Pauta Digital',
                        'horas_asignadas' => 28,
                        'valor_hora' => 75000.00,
                        'valor_honorarios' => 2100000.00,
                    ],
                ],
                'gastos' => [
                    ['concepto' => 'Presupuesto de pauta experimental de estudiantes', 'valor' => 250000.00, 'observaciones' => 'Fondos para pruebas reales en Meta Ads'],
                    ['concepto' => 'Refrigerios institucionales de cierre', 'valor' => 150000.00, 'observaciones' => 'Sesión final de presentación'],
                ],
            ],
            [
                'oferta' => [
                    'categoria_id' => $catDiplomado->categoria_id,
                    'tipo_inscripcion_id' => $tipoTecnologia->tipo_inscripcion_id,
                    'periodo_academico_id' => $periodo2026_2->periodo_academico_id,
                    'estado_oferta_id' => $estadoAbierta->estado_oferta_id,
                    'nombre' => 'Análisis de datos',
                    'descripcion' => 'Transformación de datos, modelado relacional y construcción de tableros de control con SQL y Power BI.',
                    'modalidad' => 'Virtual',
                    'intensidad_horaria' => 48,
                    'precio_base' => 460000.00,
                    'permite_cuotas' => true,
                    'max_cuotas' => 3,
                    'recaudacion_minima' => 6900000.00,
                    'fecha_apertura' => '2026-11-01',
                    'fecha_cierre_inscripciones' => '2027-02-25',
                    'fecha_inicio' => '2027-03-08',
                    'fecha_fin' => '2027-04-25',
                    'minimo_inscritos' => 15,
                    'cupo_maximo' => 35,
                    'url_pago' => 'https://pagos.univalle.edu.co/educacion-continua/analisis-datos',
                    'imagen_url' => 'https://images.unsplash.com/photo-1551288049-bebda4e38f71?auto=format&fit=crop&w=800&q=80',
                ],
                'docentes' => [
                    [
                        'docente_id' => $docente5->docente_id,
                        'area_materia' => 'Módulo 1: Bases de Datos Relacionales y Consultas SQL Avanzadas',
                        'horas_asignadas' => 24,
                        'valor_hora' => 55000.00,
                        'valor_honorarios' => 1320000.00,
                    ],
                    [
                        'docente_id' => $docente1->docente_id,
                        'area_materia' => 'Módulo 2: Modelado DAX y Dashboards en Power BI Service',
                        'horas_asignadas' => 24,
                        'valor_hora' => 65000.00,
                        'valor_honorarios' => 1560000.00,
                    ],
                ],
                'gastos' => [
                    ['concepto' => 'Licenciamiento Microsoft Power BI Pro y bases de datos Azure', 'valor' => 480000.00, 'observaciones' => 'Ambientes de simulación'],
                ],
            ],
            [
                'oferta' => [
                    'categoria_id' => $catTaller->categoria_id,
                    'tipo_inscripcion_id' => $tipoSalud->tipo_inscripcion_id,
                    'periodo_academico_id' => $periodo2026_2->periodo_academico_id,
                    'estado_oferta_id' => $estadoAbierta->estado_oferta_id,
                    'nombre' => 'Comunicación efectiva',
                    'descripcion' => 'Desarrollo de habilidades de expresión oral, negociación, persuasión, redacción ejecutiva y oratoria moderna.',
                    'modalidad' => 'Presencial',
                    'intensidad_horaria' => 24,
                    'precio_base' => 250000.00,
                    'permite_cuotas' => false,
                    'max_cuotas' => 1,
                    'recaudacion_minima' => 2500000.00,
                    'fecha_apertura' => '2026-11-01',
                    'fecha_cierre_inscripciones' => '2027-02-12',
                    'fecha_inicio' => '2027-02-20',
                    'fecha_fin' => '2027-03-20',
                    'minimo_inscritos' => 10,
                    'cupo_maximo' => 25,
                    'url_pago' => 'https://pagos.univalle.edu.co/educacion-continua/comunicacion-efectiva',
                    'imagen_url' => 'https://images.unsplash.com/photo-1475721027785-f74eccf877e2?auto=format&fit=crop&w=800&q=80',
                ],
                'docentes' => [
                    [
                        'docente_id' => $docente6->docente_id,
                        'area_materia' => 'Docencia Principal: Oratoria, Media Training y Negociación',
                        'horas_asignadas' => 24,
                        'valor_hora' => 68000.00,
                        'valor_honorarios' => 1632000.00,
                    ],
                ],
                'gastos' => [
                    ['concepto' => 'Material de práctica, micrófonos de solapa y grabaciones', 'valor' => 200000.00, 'observaciones' => 'Evaluaciones de desempeño grabadas en video'],
                ],
            ],
        ];

        foreach ($ofertasConfig as $cfg) {
            $ofertaData = $cfg['oferta'];
            $oferta = OfertaAcademica::updateOrCreate(
                [
                    'nombre' => $ofertaData['nombre'],
                    'periodo_academico_id' => $ofertaData['periodo_academico_id'],
                ],
                $ofertaData
            );

            // Sincronizar docentes modulares
            DB::table('tbl_oferta_docentes')->where('oferta_academica_id', $oferta->oferta_academica_id)->delete();
            foreach ($cfg['docentes'] as $doc) {
                DB::table('tbl_oferta_docentes')->insert([
                    'oferta_academica_id' => $oferta->oferta_academica_id,
                    'docente_id' => $doc['docente_id'],
                    'area_materia' => $doc['area_materia'],
                    'horas_asignadas' => $doc['horas_asignadas'],
                    'valor_hora' => $doc['valor_hora'],
                    'valor_honorarios' => $doc['valor_honorarios'],
                ]);
            }

            // Sincronizar gastos operativos
            OfertaGasto::where('oferta_academica_id', $oferta->oferta_academica_id)->delete();
            foreach ($cfg['gastos'] as $gasto) {
                OfertaGasto::create([
                    'oferta_academica_id' => $oferta->oferta_academica_id,
                    'concepto' => $gasto['concepto'],
                    'valor' => $gasto['valor'],
                    'observaciones' => $gasto['observaciones'],
                ]);
            }
        }
    }
}
