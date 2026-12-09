<?php

namespace Database\Seeders;

use App\Models\Acudiente;
use App\Models\Aspirante;
use App\Models\CarreraUnivalle;
use App\Models\CategoriaOferta;
use App\Models\CuotaInscripcion;
use App\Models\Descuento;
use App\Models\Docente;
use App\Models\DocumentoInscripcion;
use App\Models\EstadoOferta;
use App\Models\InformacionAspiranteUnivalle;
use App\Models\InformacionEscolar;
use App\Models\InformacionLaboral;
use App\Models\Inscripcion;
use App\Models\InscripcionEmpresa;
use App\Models\LiquidacionInscripcion;
use App\Models\Monitor;
use App\Models\OfertaAcademica;
use App\Models\OfertaGasto;
use App\Models\PeriodoAcademico;
use App\Models\RevisionInscripcion;
use App\Models\TipoAspirante;
use App\Models\TipoDocumentoIdentidad;
use App\Models\TipoInscripcion;
use App\Models\Usuario;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        // 0. Asegurar catálogos base sin alterar migraciones
        $this->call([
            RolSeeder::class,
            TipoDocumentoIdentidadSeeder::class,
            CategoriaOfertaSeeder::class,
        ]);

        DB::transaction(function () {
            $adminUserId = Usuario::whereHas('rol', fn ($q) => $q->where('nombre', 'superadmin'))
                ->value('usuario_id') ?? 1;

            // =========================================================================
            // 1. PERIODOS ACADÉMICOS (2026-1 y 2026-2)
            // =========================================================================
            $periodo2026_1 = PeriodoAcademico::updateOrCreate(
                ['anio' => 2026, 'periodo' => 1],
                [
                    'activo' => false,
                    'estado' => 'finalizado',
                    'fecha_inicio' => '2026-01-19',
                    'fecha_fin' => '2026-06-26',
                    'observaciones' => 'Primer periodo académico 2026 - Educación Continua Sede Palmira',
                ]
            );

            $periodo2026_2 = PeriodoAcademico::updateOrCreate(
                ['anio' => 2026, 'periodo' => 2],
                [
                    'activo' => true,
                    'estado' => 'activo',
                    'fecha_inicio' => '2026-08-03',
                    'fecha_fin' => '2027-03-31',
                    'observaciones' => 'Segundo periodo académico 2026 - Educación Continua Sede Palmira',
                ]
            );

            // =========================================================================
            // 2. 10 DOCENTES CON VALORES DE HORA DIFERENTES
            // =========================================================================
            $docentesData = [
                ['doc' => '1112224001', 'nombre' => 'Carlos Alberto Rodríguez Vélez', 'correo' => 'carlos.rodriguez@correounivalle.edu.co', 'tel' => '3157891201', 'valor' => 48000.00, 'area' => 'Ingeniería de Software y Desarrollo Web'],
                ['doc' => '1112224002', 'nombre' => 'María Fernanda Gómez Castillo', 'correo' => 'maria.gomez@correounivalle.edu.co', 'tel' => '3168902302', 'valor' => 52000.00, 'area' => 'Analítica de Datos y Business Intelligence'],
                ['doc' => '1112224003', 'nombre' => 'Diana Patricia Valencia Ríos', 'correo' => 'diana.valencia@correounivalle.edu.co', 'tel' => '3179013403', 'valor' => 55000.00, 'area' => 'Urgencias Médicas y Soporte Vital'],
                ['doc' => '1112224004', 'nombre' => 'Juan David Herrera Muñoz', 'correo' => 'juan.herrera@correounivalle.edu.co', 'tel' => '3180124504', 'valor' => 58000.00, 'area' => 'Competencias Matemáticas y Saber 11'],
                ['doc' => '1112224005', 'nombre' => 'Sofía Alejandra Quintero Paz', 'correo' => 'sofia.quintero@correounivalle.edu.co', 'tel' => '3191235605', 'valor' => 62000.00, 'area' => 'Diseño de Experiencia de Usuario UX/UI'],
                ['doc' => '1112224006', 'nombre' => 'Andrés Felipe Morales Ortiz', 'correo' => 'andres.morales@correounivalle.edu.co', 'tel' => '3145678906', 'valor' => 65000.00, 'area' => 'Gestión Ambiental y Producción Limpia'],
                ['doc' => '1112224007', 'nombre' => 'Ricardo José Martínez León', 'correo' => 'ricardo.martinez@correounivalle.edu.co', 'tel' => '3156789007', 'valor' => 70000.00, 'area' => 'Inteligencia Artificial y Automatización'],
                ['doc' => '1112224008', 'nombre' => 'Laura Cristina Ramírez Castro', 'correo' => 'laura.ramirez@correounivalle.edu.co', 'tel' => '3167890108', 'valor' => 74000.00, 'area' => 'Gerencia de Proyectos PMI y Agilismo'],
                ['doc' => '1112224009', 'nombre' => 'Héctor Fabio Castaño Mejía', 'correo' => 'hector.castano@correounivalle.edu.co', 'tel' => '3178901209', 'valor' => 78000.00, 'area' => 'Comunicación Estratégica, Oratoria y Liderazgo'],
                ['doc' => '1112224010', 'nombre' => 'Natalia Andrea Ospina Torres', 'correo' => 'natalia.ospina@correounivalle.edu.co', 'tel' => '3189012310', 'valor' => 85000.00, 'area' => 'Seguridad y Salud en el Trabajo / Modelado BIM'],
            ];

            $docentes = [];
            foreach ($docentesData as $d) {
                $docentes[] = Docente::updateOrCreate(
                    ['numero_documento' => $d['doc']],
                    [
                        'nombres_apellidos' => $d['nombre'],
                        'telefono' => $d['tel'],
                        'valor_hora_base' => $d['valor'],
                        'correo' => $d['correo'],
                        'estado' => 'activo',
                        'area_especialidad' => $d['area'],
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );
            }

            // =========================================================================
            // 3. 2 USUARIOS TIPO MONITOR CON PERMISOS DISTINTOS
            // =========================================================================
            $rolMonitorId = DB::table('tbl_roles')->where('nombre', 'monitor')->value('rol_id');
            $carreras = CarreraUnivalle::orderBy('carrera_id')->get();
            $carreraSistemas = $carreras->first(fn ($c) => str_contains(strtolower($c->nombre), 'sistemas')) ?? $carreras->first();
            $carreraAdmin = $carreras->first(fn ($c) => str_contains(strtolower($c->nombre), 'administraci')) ?? $carreras->last();

            $monitor1User = Usuario::updateOrCreate(
                ['correo' => 'monitor.demo@correounivalle.edu.co'],
                [
                    'rol_id' => $rolMonitorId,
                    'password_hash' => Hash::make('MonitorDemo2026*'),
                    'estado_cuenta' => 'activo',
                    'creado_en' => now(),
                ]
            );
            Monitor::updateOrCreate(
                ['usuario_id' => $monitor1User->usuario_id],
                [
                    'nombres' => 'Laura Sofía',
                    'apellidos' => 'Mendoza Paredes',
                    'es_estudiante' => true,
                    'codigo_estudiante' => '202341015',
                    'carrera_id' => $carreraSistemas?->carrera_id,
                    'carrera' => $carreraSistemas?->nombre ?? 'Tecnología en Sistemas de Información',
                    'numero_telefono' => '3164521890',
                    'semestre_actual' => 7,
                    'permisos' => ['resumen', 'programas', 'inscripciones', 'aspirantes', 'docentes'],
                    'creado_en' => now(),
                ]
            );

            $monitor2User = Usuario::updateOrCreate(
                ['correo' => 'monitor.apoyo@correounivalle.edu.co'],
                [
                    'rol_id' => $rolMonitorId,
                    'password_hash' => Hash::make('MonitorApoyo2026*'),
                    'estado_cuenta' => 'activo',
                    'creado_en' => now(),
                ]
            );
            Monitor::updateOrCreate(
                ['usuario_id' => $monitor2User->usuario_id],
                [
                    'nombres' => 'Mateo Alejandro',
                    'apellidos' => 'Rivas Caicedo',
                    'es_estudiante' => true,
                    'codigo_estudiante' => '202418042',
                    'carrera_id' => $carreraAdmin?->carrera_id,
                    'carrera' => $carreraAdmin?->nombre ?? 'Administración de Empresas',
                    'numero_telefono' => '3178234510',
                    'semestre_actual' => 5,
                    'permisos' => ['resumen', 'inscripciones', 'aspirantes'],
                    'creado_en' => now(),
                ]
            );

            // =========================================================================
            // 4. 60 ASPIRANTES COMPLETOS (SIN ATRIBUTOS VACÍOS)
            // =========================================================================
            $rolAspiranteId = DB::table('tbl_roles')->where('nombre', 'aspirante')->value('rol_id');
            $tipoEst = TipoAspirante::where('nombre', 'ilike', '%Estudiante%')->first();
            $tipoEgr = TipoAspirante::where('nombre', 'ilike', '%Egresado%')->first();
            $tipoExt = TipoAspirante::where('nombre', 'ilike', '%General%')->first()
                ?? TipoAspirante::where('nombre', 'ilike', '%Externo%')->first();

            $docCC = TipoDocumentoIdentidad::find(1) ?? TipoDocumentoIdentidad::first();
            $docTI = TipoDocumentoIdentidad::find(2) ?? $docCC;
            $docCE = TipoDocumentoIdentidad::find(3) ?? $docCC;

            $ciudades = ['Palmira', 'Cali', 'Guadalajara de Buga', 'Yumbo', 'Jamundí', 'Tuluá', 'Candelaria', 'Pradera'];
            $empresas = [
                'Ingenio Manuelita S.A.', 'Alcaldía Municipal de Palmira', 'Hospital Raúl Orejuela Bueno',
                'Comfandi Valle del Cauca', 'Carvajal Tecnología y Servicios', 'Colombina S.A.',
                'Universidad del Valle - Sede Palmira', 'Sucroal S.A.', 'Zona Franca Palmaseca',
                'Clínica Palma Real', 'Independiente / Consultor', 'Banco de Occidente'
            ];
            $profesiones = [
                'Desarrollador de Software', 'Analista Administrativo', 'Auxiliar de Enfermería',
                'Diseñador Gráfico', 'Ingeniero Industrial', 'Contador Público',
                'Estudiante Universitario', 'Coordinador Logístico', 'Docente de Secundaria',
                'Asistente de Talento Humano', 'Técnico en Sistemas', 'Especialista en Mercadeo'
            ];
            $colegios = [
                'I.E. Cárdenas Centro', 'Colegio Champagnat Palmira', 'I.E. Sagrada Familia',
                'Colegio Liceo Montelibano', 'I.E. Santa Teresita', 'Colegio San José'
            ];
            $nombresF = ['Valentina', 'Mariana', 'Camila', 'Sofía', 'Isabela', 'Juliana', 'Daniela', 'Gabriela', 'Manuela', 'Paula Andrea', 'Carolina', 'Natalia', 'Lucía', 'Ana María', 'Sara'];
            $nombresM = ['Sebastián', 'Mateo', 'Nicolás', 'Alejandro', 'Andrés Felipe', 'Diego Fernando', 'Santiago', 'Esteban', 'David', 'Cristian', 'Juan Pablo', 'Tomás', 'Samuel', 'Kevin', 'Julián'];
            $apellidosList = ['Gómez Restrepo', 'Hernández Ruiz', 'Pérez Morales', 'Cardona Silva', 'Vargas Ortiz', 'Torres Castro', 'Ramos Salazar', 'Molina Castaño', 'Quintero Reyes', 'Montoya Díaz', 'Suárez Gil', 'López Mendoza', 'Giraldo Vega', 'Acosta Peña', 'Pardo Caicedo', 'Navarro Bueno', 'Cabrera Solano', 'Ospina Bravo', 'Guerrero Parra', 'Mejía Hurtado'];

            $aspirantes = [];
            $passwordAspHash = Hash::make('AspiranteDemo2026*');

            // Aspirante #1: DEMO ESTUDIANTE ACTIVO UNIVALLE
            $demoUser = Usuario::updateOrCreate(
                ['correo' => 'estudiante.demo@correounivalle.edu.co'],
                [
                    'rol_id' => $rolAspiranteId,
                    'password_hash' => Hash::make('EstudianteDemo2026*'),
                    'estado_cuenta' => 'activo',
                    'creado_en' => now(),
                ]
            );
            $demoAspirante = Aspirante::updateOrCreate(
                ['usuario_id' => $demoUser->usuario_id],
                [
                    'tipo_aspirante_id' => $tipoEst->tipo_aspirante_id,
                    'tipo_documento_id' => $docCC->tipo_documento_id,
                    'numero_documento' => '1113690001',
                    'nombres' => 'Sebastián',
                    'apellidos' => 'Salazar Muñoz',
                    'fecha_nacimiento' => '2004-05-14',
                    'ciudad' => 'Palmira',
                    'telefono' => '3154829100',
                    'direccion' => 'Carrera 28 # 34-15, Barrio La Emilia, Palmira',
                    'genero' => 'Masculino',
                ]
            );
            InformacionAspiranteUnivalle::updateOrCreate(
                ['aspirante_id' => $demoAspirante->aspirante_id],
                ['carrera_id' => $carreraSistemas->carrera_id]
            );
            InformacionEscolar::updateOrCreate(
                ['aspirante_id' => $demoAspirante->aspirante_id],
                ['colegio' => 'Universidad del Valle - Sede Palmira', 'grado' => 'Pregrado - Semestre 7']
            );
            InformacionLaboral::updateOrCreate(
                ['aspirante_id' => $demoAspirante->aspirante_id],
                ['empresa' => 'Universidad del Valle (Monitoría Académica)', 'profesion' => 'Estudiante de Ingeniería / Desarrollador Junior']
            );
            $aspirantes[] = $demoAspirante;

            // Aspirantes #2..#60 (59 adicionales -> 60 total)
            for ($i = 2; $i <= 60; $i++) {
                // 10 menores de edad (indices 2..11), 50 mayores (1 y 12..60)
                $esMenor = ($i >= 2 && $i <= 11);

                // Tipos: 20 estudiantes activos (1 + 19), 15 egresados, 25 externos (incluye los 10 menores)
                if ($esMenor) {
                    $tipoId = $tipoExt->tipo_aspirante_id;
                } elseif ($i <= 30) {
                    $tipoId = $tipoEst->tipo_aspirante_id;
                } elseif ($i <= 45) {
                    $tipoId = $tipoEgr->tipo_aspirante_id;
                } else {
                    $tipoId = $tipoExt->tipo_aspirante_id;
                }

                // Género variado: Femenino, Masculino, Otro
                if ($i % 15 === 0) {
                    $genero = 'Otro';
                    $nombre = $nombresM[$i % count($nombresM)];
                } elseif ($i % 2 === 0) {
                    $genero = 'Femenino';
                    $nombre = $nombresF[$i % count($nombresF)];
                } else {
                    $genero = 'Masculino';
                    $nombre = $nombresM[$i % count($nombresM)];
                }
                $apellido = $apellidosList[$i % count($apellidosList)];
                $edad = $esMenor ? (15 + ($i % 3)) : (19 + (($i * 3) % 32));
                $fechaNac = Carbon::now()->subYears($edad)->subDays($i * 7)->format('Y-m-d');
                $docTipoId = $esMenor ? $docTI->tipo_documento_id : (($i % 20 === 0) ? $docCE->tipo_documento_id : $docCC->tipo_documento_id);
                $numDoc = (string) (1144050000 + $i);
                $correo = "aspirante.demo{$i}@correounivalle.edu.co";

                $u = Usuario::updateOrCreate(
                    ['correo' => $correo],
                    [
                        'rol_id' => $rolAspiranteId,
                        'password_hash' => $passwordAspHash,
                        'estado_cuenta' => 'activo',
                        'creado_en' => now(),
                    ]
                );

                $asp = Aspirante::updateOrCreate(
                    ['usuario_id' => $u->usuario_id],
                    [
                        'tipo_aspirante_id' => $tipoId,
                        'tipo_documento_id' => $docTipoId,
                        'numero_documento' => $numDoc,
                        'nombres' => $nombre,
                        'apellidos' => $apellido,
                        'fecha_nacimiento' => $fechaNac,
                        'ciudad' => $ciudades[$i % count($ciudades)],
                        'telefono' => '31' . str_pad((string) (50000000 + $i * 12345), 8, '0', STR_PAD_LEFT),
                        'direccion' => 'Calle ' . (10 + ($i % 40)) . ' # ' . (12 + ($i % 30)) . '-' . (10 + $i) . ', ' . $ciudades[$i % count($ciudades)],
                        'genero' => $genero,
                    ]
                );

                // Información laboral obligatoria para todos (sin atributos vacíos)
                InformacionLaboral::updateOrCreate(
                    ['aspirante_id' => $asp->aspirante_id],
                    [
                        'empresa' => $esMenor ? 'No aplica (Estudiante de Bachillerato)' : $empresas[$i % count($empresas)],
                        'profesion' => $esMenor ? 'Estudiante de Educación Media' : $profesiones[$i % count($profesiones)],
                    ]
                );

                // Información escolar para todos
                InformacionEscolar::updateOrCreate(
                    ['aspirante_id' => $asp->aspirante_id],
                    [
                        'colegio' => $esMenor ? $colegios[$i % count($colegios)] : 'Universidad / Institución de Educación Superior',
                        'grado' => $esMenor ? ('Grado ' . (10 + ($i % 2)) . '°') : 'Bachiller / Profesional',
                    ]
                );

                // Información Univalle para Estudiantes Activos y Egresados
                if (in_array($tipoId, [$tipoEst->tipo_aspirante_id, $tipoEgr->tipo_aspirante_id], true)) {
                    $carrera = $carreras[$i % $carreras->count()];
                    InformacionAspiranteUnivalle::updateOrCreate(
                        ['aspirante_id' => $asp->aspirante_id],
                        ['carrera_id' => $carrera->carrera_id]
                    );
                }

                // Acudiente para menores de edad
                if ($esMenor) {
                    Acudiente::updateOrCreate(
                        ['aspirante_id' => $asp->aspirante_id],
                        [
                            'numero_documento' => (string) (31900000 + $i * 111),
                            'nombres' => 'Marta Lucía',
                            'apellidos' => explode(' ', $apellido)[0] . ' de ' . (explode(' ', $apellido)[1] ?? 'Restrepo'),
                            'correo' => "acudiente.demo{$i}@gmail.com",
                            'telefono' => '310' . str_pad((string) (4000000 + $i * 543), 7, '0', STR_PAD_LEFT),
                        ]
                    );
                }

                $aspirantes[] = $asp;
            }

            // =========================================================================
            // 5. 12 PROGRAMAS DE EDUCACIÓN CONTINUA (6 en 2026-1, 6 en 2026-2)
            // =========================================================================
            $cats = CategoriaOferta::all()->keyBy('nombre');
            $areas = TipoInscripcion::all()->keyBy('nombre');
            $estados = EstadoOferta::all()->keyBy('nombre');

            $estadoAbierta = $estados['Inscripción Abierta']->estado_oferta_id ?? 1;
            $estadoFinalizada = $estados['Inscripción Finalizada']->estado_oferta_id ?? 2;
            $estadoCancelada = $estados['Cancelada']->estado_oferta_id ?? 3;

            $programasConfig = [
                // --- PERIODO 2026-1 (4 Finalizadas, 2 Canceladas) ---
                [
                    'img' => 'curso_1.jpg',
                    'periodo_id' => $periodo2026_1->periodo_academico_id,
                    'estado_id' => $estadoFinalizada,
                    'categoria' => 'Diplomados',
                    'area' => 'Tecnología',
                    'nombre' => 'Desarrollo Web Full Stack con Laravel y Vue.js',
                    'descripcion' => 'Diplomado práctico orientado a la construcción de plataformas web empresariales usando PHP 8, Laravel, APIs REST, PostgreSQL y Vue 3.',
                    'modalidad' => 'Virtual',
                    'horas' => 120,
                    'precio' => 650000.00,
                    'permite_cuotas' => true,
                    'max_cuotas' => 3,
                    'recaudacion_minima' => 3900000.00, // min 6 inscritos
                    'cupo_maximo' => 35,
                    'fecha_apertura' => '2026-01-19',
                    'fecha_cierre' => '2026-02-20',
                    'fecha_inicio' => '2026-02-28',
                    'fecha_fin' => '2026-06-15',
                    'docente_idx' => 0,
                    'supera_minimo' => true,
                ],
                [
                    'img' => 'curso_2.jpg',
                    'periodo_id' => $periodo2026_1->periodo_academico_id,
                    'estado_id' => $estadoFinalizada,
                    'categoria' => 'Cursos',
                    'area' => 'Negocios',
                    'nombre' => 'Analítica de Datos y Power BI para la Toma de Decisiones',
                    'descripcion' => 'Aprende modelado dimensional, DAX avanzado y visualización ejecutiva de indicadores clave con Microsoft Power BI.',
                    'modalidad' => 'Híbrida',
                    'horas' => 48,
                    'precio' => 420000.00,
                    'permite_cuotas' => true,
                    'max_cuotas' => 2,
                    'recaudacion_minima' => 2520000.00, // min 6
                    'cupo_maximo' => 30,
                    'fecha_apertura' => '2026-01-22',
                    'fecha_cierre' => '2026-03-01',
                    'fecha_inicio' => '2026-03-07',
                    'fecha_fin' => '2026-05-09',
                    'docente_idx' => 1,
                    'supera_minimo' => true,
                ],
                [
                    'img' => 'curso_3.jpg',
                    'periodo_id' => $periodo2026_1->periodo_academico_id,
                    'estado_id' => $estadoFinalizada,
                    'categoria' => 'Talleres',
                    'area' => 'Salud',
                    'nombre' => 'Primeros Auxilios Avanzados y Soporte Vital Básico',
                    'descripcion' => 'Taller presencial teórico-práctico sobre atención inicial de emergencias, RCP, control de hemorragias y manejo de trauma.',
                    'modalidad' => 'Presencial',
                    'horas' => 24,
                    'precio' => 280000.00,
                    'permite_cuotas' => false,
                    'max_cuotas' => 1,
                    'recaudacion_minima' => 2800000.00, // min 10 (se dejará por debajo del mínimo)
                    'cupo_maximo' => 25,
                    'fecha_apertura' => '2026-02-01',
                    'fecha_cierre' => '2026-03-15',
                    'fecha_inicio' => '2026-03-21',
                    'fecha_fin' => '2026-04-25',
                    'docente_idx' => 2,
                    'supera_minimo' => false,
                ],
                [
                    'img' => 'curso_4.jpg',
                    'periodo_id' => $periodo2026_1->periodo_academico_id,
                    'estado_id' => $estadoFinalizada,
                    'categoria' => 'Preicfes',
                    'area' => 'Educación',
                    'nombre' => 'Preicfes Intensivo Saber 11 - Cohorte I',
                    'descripcion' => 'Preparación integral en Lectura Crítica, Matemáticas, Sociales, Ciencias Naturales e Inglés con simulacros tipo ICFES.',
                    'modalidad' => 'Presencial',
                    'horas' => 80,
                    'precio' => 380000.00,
                    'permite_cuotas' => true,
                    'max_cuotas' => 2,
                    'recaudacion_minima' => 3040000.00, // min 8
                    'cupo_maximo' => 40,
                    'fecha_apertura' => '2026-01-20',
                    'fecha_cierre' => '2026-02-25',
                    'fecha_inicio' => '2026-03-02',
                    'fecha_fin' => '2026-06-20',
                    'docente_idx' => 3,
                    'supera_minimo' => true,
                ],
                [
                    'img' => 'curso_5.jpg',
                    'periodo_id' => $periodo2026_1->periodo_academico_id,
                    'estado_id' => $estadoCancelada,
                    'categoria' => 'Cursos',
                    'area' => 'Diseño',
                    'nombre' => 'Diseño de Interfaces UX/UI con Figma',
                    'descripcion' => 'Fundamentos de arquitectura de información, prototipado interactivo, sistemas de diseño y pruebas de usabilidad.',
                    'modalidad' => 'Virtual',
                    'horas' => 40,
                    'precio' => 360000.00,
                    'permite_cuotas' => true,
                    'max_cuotas' => 2,
                    'recaudacion_minima' => 3600000.00, // min 10 (cancelado, NO supera mínimo)
                    'cupo_maximo' => 30,
                    'fecha_apertura' => '2026-02-10',
                    'fecha_cierre' => '2026-03-20',
                    'fecha_inicio' => '2026-03-28',
                    'fecha_fin' => '2026-05-30',
                    'docente_idx' => 4,
                    'supera_minimo' => false,
                ],
                [
                    'img' => 'curso_6.jpg',
                    'periodo_id' => $periodo2026_1->periodo_academico_id,
                    'estado_id' => $estadoCancelada,
                    'categoria' => 'Talleres',
                    'area' => 'Ingeniería',
                    'nombre' => 'Gestión Ambiental y Sostenibilidad Industrial',
                    'descripcion' => 'Estrategias de economía circular, huella de carbono, tratamiento de vertimientos y normativa ambiental vigente.',
                    'modalidad' => 'Presencial',
                    'horas' => 32,
                    'precio' => 340000.00,
                    'permite_cuotas' => false,
                    'max_cuotas' => 1,
                    'recaudacion_minima' => 3400000.00, // min 10 (cancelado, NO supera mínimo)
                    'cupo_maximo' => 25,
                    'fecha_apertura' => '2026-02-15',
                    'fecha_cierre' => '2026-03-25',
                    'fecha_inicio' => '2026-04-04',
                    'fecha_fin' => '2026-05-16',
                    'docente_idx' => 5,
                    'supera_minimo' => false,
                ],

                // --- PERIODO 2026-2 (4 Abiertas, 1 Finalizada, 1 Cancelada) ---
                [
                    'img' => 'curso_7.jpg',
                    'periodo_id' => $periodo2026_2->periodo_academico_id,
                    'estado_id' => $estadoAbierta,
                    'categoria' => 'Cursos',
                    'area' => 'Tecnología',
                    'nombre' => 'Inteligencia Artificial Generativa y Automatización Empresarial',
                    'descripcion' => 'Domina ingeniería de prompts, agentes inteligentes, flujos de automatización y aplicación práctica de IA en procesos corporativos.',
                    'modalidad' => 'Virtual',
                    'horas' => 50,
                    'precio' => 480000.00,
                    'permite_cuotas' => true,
                    'max_cuotas' => 2,
                    'recaudacion_minima' => 4800000.00, // min 10 (supera con individuales + empresa 10 empleados)
                    'cupo_maximo' => 45,
                    'fecha_apertura' => '2026-10-15',
                    'fecha_cierre' => '2027-01-30',
                    'fecha_inicio' => '2027-02-06',
                    'fecha_fin' => '2027-03-27',
                    'docente_idx' => 6,
                    'supera_minimo' => true,
                ],
                [
                    'img' => 'curso_8.jpg',
                    'periodo_id' => $periodo2026_2->periodo_academico_id,
                    'estado_id' => $estadoAbierta,
                    'categoria' => 'Diplomados',
                    'area' => 'Negocios',
                    'nombre' => 'Gerencia Estratégica de Proyectos (Enfoque PMI)',
                    'descripcion' => 'Formación integral en planificación, gestión de riesgos, presupuestos, liderazgo de equipos y metodologías híbridas bajo guía PMBOK.',
                    'modalidad' => 'Híbrida',
                    'horas' => 100,
                    'precio' => 750000.00,
                    'permite_cuotas' => true,
                    'max_cuotas' => 3,
                    'recaudacion_minima' => 4500000.00, // min 6 (supera)
                    'cupo_maximo' => 35,
                    'fecha_apertura' => '2026-10-20',
                    'fecha_cierre' => '2027-02-10',
                    'fecha_inicio' => '2027-02-17',
                    'fecha_fin' => '2027-05-19',
                    'docente_idx' => 7,
                    'supera_minimo' => true,
                ],
                [
                    'img' => 'curso_9.jpg',
                    'periodo_id' => $periodo2026_2->periodo_academico_id,
                    'estado_id' => $estadoAbierta,
                    'categoria' => 'Preicfes',
                    'area' => 'Educación',
                    'nombre' => 'Preicfes Integral Saber 11 - Cohorte II',
                    'descripcion' => 'Entrenamiento académico focalizado en competencias evaluadas por el ICFES, con acompañamiento docente y análisis de resultados.',
                    'modalidad' => 'Presencial',
                    'horas' => 80,
                    'precio' => 400000.00,
                    'permite_cuotas' => true,
                    'max_cuotas' => 2,
                    'recaudacion_minima' => 4800000.00, // min 12 (en proceso, por debajo del mínimo)
                    'cupo_maximo' => 40,
                    'fecha_apertura' => '2026-11-01',
                    'fecha_cierre' => '2027-02-15',
                    'fecha_inicio' => '2027-02-22',
                    'fecha_fin' => '2027-05-30',
                    'docente_idx' => 3,
                    'supera_minimo' => false,
                ],
                [
                    'img' => 'curso_10.jpg',
                    'periodo_id' => $periodo2026_2->periodo_academico_id,
                    'estado_id' => $estadoAbierta,
                    'categoria' => 'Talleres',
                    'area' => 'Humanidades',
                    'nombre' => 'Comunicación Asertiva, Oratoria y Liderazgo Organizacional',
                    'descripcion' => 'Taller vivencial para fortalecer habilidades de expresión oral, manejo de audiencias, negociación y liderazgo colaborativo.',
                    'modalidad' => 'Presencial',
                    'horas' => 30,
                    'precio' => 320000.00,
                    'permite_cuotas' => false,
                    'max_cuotas' => 1,
                    'recaudacion_minima' => 3200000.00, // min 10 (en proceso, por debajo del mínimo)
                    'cupo_maximo' => 28,
                    'fecha_apertura' => '2026-11-05',
                    'fecha_cierre' => '2027-02-20',
                    'fecha_inicio' => '2027-02-27',
                    'fecha_fin' => '2027-04-10',
                    'docente_idx' => 8,
                    'supera_minimo' => false,
                ],
                [
                    'img' => 'curso_11.jpg',
                    'periodo_id' => $periodo2026_2->periodo_academico_id,
                    'estado_id' => $estadoFinalizada,
                    'categoria' => 'Cursos',
                    'area' => 'Salud',
                    'nombre' => 'Seguridad y Salud en el Trabajo (SG-SST) Actualización Normativa',
                    'descripcion' => 'Actualización en matriz de peligros GTC 45, investigación de incidentes laborales, planes de emergencia y auditoría del SG-SST.',
                    'modalidad' => 'Híbrida',
                    'horas' => 50,
                    'precio' => 450000.00,
                    'permite_cuotas' => true,
                    'max_cuotas' => 2,
                    'recaudacion_minima' => 3150000.00, // min 7 (supera)
                    'cupo_maximo' => 30,
                    'fecha_apertura' => '2026-08-10',
                    'fecha_cierre' => '2026-11-15',
                    'fecha_inicio' => '2026-11-21',
                    'fecha_fin' => '2027-01-30',
                    'docente_idx' => 9,
                    'supera_minimo' => true,
                ],
                [
                    'img' => 'curso_12.jpg',
                    'periodo_id' => $periodo2026_2->periodo_academico_id,
                    'estado_id' => $estadoCancelada,
                    'categoria' => 'Diplomados',
                    'area' => 'Ingeniería',
                    'nombre' => 'AutoCAD 2D/3D y Modelado BIM para Ingeniería Civil',
                    'descripcion' => 'Modelado arquitectónico y estructural bajo metodología BIM con Autodesk Revit y planos técnicos en AutoCAD.',
                    'modalidad' => 'Virtual',
                    'horas' => 96,
                    'precio' => 590000.00,
                    'permite_cuotas' => true,
                    'max_cuotas' => 3,
                    'recaudacion_minima' => 5900000.00, // min 10 (cancelado, NO supera mínimo)
                    'cupo_maximo' => 30,
                    'fecha_apertura' => '2026-09-01',
                    'fecha_cierre' => '2026-11-10',
                    'fecha_inicio' => '2026-11-18',
                    'fecha_fin' => '2027-02-28',
                    'docente_idx' => 9,
                    'supera_minimo' => false,
                ],
            ];

            $ofertas = [];
            OfertaAcademica::withoutEvents(function () use ($programasConfig, $cats, $areas, $docentes, &$ofertas) {
                foreach ($programasConfig as $idx => $cfg) {
                    $minInscritos = OfertaAcademica::calcularMinimoInscritos($cfg['recaudacion_minima'], $cfg['precio']);
                    $slug = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $cfg['nombre']));

                    $oferta = OfertaAcademica::updateOrCreate(
                        ['nombre' => $cfg['nombre'], 'periodo_academico_id' => $cfg['periodo_id']],
                        [
                            'categoria_id' => $cats[$cfg['categoria']]->categoria_id,
                            'tipo_inscripcion_id' => $areas[$cfg['area']]->tipo_inscripcion_id,
                            'estado_oferta_id' => $cfg['estado_id'],
                            'descripcion' => $cfg['descripcion'],
                            'modalidad' => $cfg['modalidad'],
                            'intensidad_horaria' => $cfg['horas'],
                            'precio_base' => $cfg['precio'],
                            'permite_cuotas' => $cfg['permite_cuotas'],
                            'max_cuotas' => $cfg['max_cuotas'],
                            'recaudacion_minima' => $cfg['recaudacion_minima'],
                            'minimo_inscritos' => $minInscritos,
                            'cupo_maximo' => $cfg['cupo_maximo'],
                            'fecha_apertura' => $cfg['fecha_apertura'],
                            'fecha_cierre_inscripciones' => $cfg['fecha_cierre'],
                            'fecha_inicio' => $cfg['fecha_inicio'],
                            'fecha_fin' => $cfg['fecha_fin'],
                            'url_pago' => 'https://pagos.univalle.edu.co/educacion-continua/' . trim($slug, '-'),
                            'imagen_url' => null,
                            'creado_en' => now(),
                        ]
                    );

                    // Copiar imagen curso_{i}.jpg -> oferta_{id}.jpg en storage/app/public/ofertas/imagenes/
                    $srcRel = "ofertas/imagenes/{$cfg['img']}";
                    $destRel = "ofertas/imagenes/oferta_{$oferta->oferta_academica_id}.jpg";
                    if (Storage::disk('public')->exists($srcRel)) {
                        Storage::disk('public')->copy($srcRel, $destRel);
                    }
                    $oferta->imagen_url = "http://localhost:8000/api/ofertas/{$oferta->oferta_academica_id}/imagen";
                    $oferta->save();

                    // Asignar docente principal en tbl_oferta_docentes
                    $doc = $docentes[$cfg['docente_idx']];
                    $valorHora = (float) $doc->valor_hora_base;
                    $honorarios = round($cfg['horas'] * $valorHora, 2);
                    DB::table('tbl_oferta_docentes')->updateOrInsert(
                        [
                            'oferta_academica_id' => $oferta->oferta_academica_id,
                            'docente_id' => $doc->docente_id,
                        ],
                        [
                            'area_materia' => $cfg['area'] . ' - Módulo Principal',
                            'horas_asignadas' => $cfg['horas'],
                            'valor_hora' => $valorHora,
                            'valor_honorarios' => $honorarios,
                        ]
                    );

                    // Gastos operativos en tbl_oferta_gastos
                    $gastosSeed = [
                        ['concepto' => 'Material didáctico y licencias digitales', 'valor' => 350000.00, 'obs' => 'Guías digitales y recursos de aula'],
                        ['concepto' => 'Logística y certificación académica', 'valor' => 220000.00, 'obs' => 'Emisión de certificados y apoyo logístico'],
                    ];
                    foreach ($gastosSeed as $g) {
                        OfertaGasto::updateOrCreate(
                            ['oferta_academica_id' => $oferta->oferta_academica_id, 'concepto' => $g['concepto']],
                            ['valor' => $g['valor'], 'observaciones' => $g['obs'], 'created_at' => now(), 'updated_at' => now()]
                        );
                    }

                    $ofertas[$idx] = $oferta;
                }
            });

            // =========================================================================
            // 6. ARCHIVO SOPORTE DEMO + INSCRIPCIONES (DEMO + MASIVAS)
            // =========================================================================
            Storage::disk('repositorio')->put('demo/soporte_demo.pdf', "%PDF-1.4\n% Documento soporte de prueba para demo local\n");

            $descuentos = Descuento::all()->keyBy('tipo_aspirante_id');

            // Helper para crear inscripción completa sin atributos vacíos
            $crearInscripcion = function (
                Aspirante $asp,
                OfertaAcademica $of,
                string $estadoIns,
                string $modalidadPago = 'contado',
                int $numCuotas = 1,
                int $cuotasPagadas = 1,
                ?string $obsDevolucion = null,
                ?string $docEstado = 'aprobado',
                ?string $docObs = 'Documento verificado correctamente.'
            ) use ($descuentos, $adminUserId) {
                $desc = $descuentos->get($asp->tipo_aspirante_id);
                $valorBase = (float) $of->precio_base;
                $pct = $desc ? (float) $desc->porcentaje : 0.0;
                $valorDesc = round($valorBase * ($pct / 100), 2);
                $totalPagar = round($valorBase - $valorDesc, 2);

                $esCancelada = ($estadoIns === 'cancelada');
                $esAprobada = ($estadoIns === 'aprobada');

                $ins = Inscripcion::updateOrCreate(
                    [
                        'aspirante_id' => $asp->aspirante_id,
                        'oferta_academica_id' => $of->oferta_academica_id,
                    ],
                    [
                        'estado_inscripcion' => $estadoIns,
                        'fecha_inscripcion' => now()->subDays(rand(3, 25)),
                        'aceptado_por' => $esAprobada ? $adminUserId : null,
                        'aceptado_en' => $esAprobada ? now()->subDays(rand(1, 2)) : null,
                        'monto_devolucion' => $esCancelada ? $totalPagar : 0.00,
                        'estado_devolucion' => $esCancelada ? 'pendiente' : null,
                        'devolucion_observacion' => $esCancelada ? ($obsDevolucion ?? 'Programa cancelado por no alcanzar recaudación mínima.') : null,
                        'devolucion_completada_en' => null,
                        'devolucion_completada_por' => null,
                    ]
                );

                // Documentos de inscripción
                $docId = DocumentoInscripcion::updateOrCreate(
                    ['inscripcion_id' => $ins->inscripcion_id, 'tipo_soporte' => 'documento_identidad'],
                    [
                        'ruta_relativa' => 'demo/soporte_demo.pdf',
                        'estado' => $docEstado === 'rechazado' ? 'aprobado' : $docEstado,
                        'observacion' => 'Documento de identidad legible.',
                    ]
                );
                DocumentoInscripcion::updateOrCreate(
                    ['inscripcion_id' => $ins->inscripcion_id, 'tipo_soporte' => 'comprobante_pago'],
                    [
                        'ruta_relativa' => 'demo/soporte_demo.pdf',
                        'estado' => $esAprobada ? 'aprobado' : ($estadoIns === 'pendiente' ? 'cargado' : 'aprobado'),
                        'observacion' => $esAprobada ? 'Comprobante validado.' : 'Pendiente de validación.',
                    ]
                );
                if ($docEstado === 'rechazado') {
                    DocumentoInscripcion::updateOrCreate(
                        ['inscripcion_id' => $ins->inscripcion_id, 'tipo_soporte' => 'certificado_estudiante'],
                        [
                            'ruta_relativa' => 'demo/soporte_demo.pdf',
                            'estado' => 'rechazado',
                            'observacion' => $docObs,
                        ]
                    );
                }

                // Liquidación
                $liq = LiquidacionInscripcion::updateOrCreate(
                    ['inscripcion_id' => $ins->inscripcion_id],
                    [
                        'descuento_id' => $desc?->descuento_id,
                        'valor_base' => $valorBase,
                        'porcentaje_aplicado' => $pct,
                        'valor_descuento' => $valorDesc,
                        'total_a_pagar' => $totalPagar,
                        'modalidad_pago' => $modalidadPago,
                        'creado_en' => now()->subDays(5),
                    ]
                );

                // Cuotas
                CuotaInscripcion::where('liquidacion_id', $liq->liquidacion_id)->delete();
                $valorCuota = round($totalPagar / $numCuotas, 2);
                $acumulado = 0.0;
                for ($c = 1; $c <= $numCuotas; $c++) {
                    $montoC = ($c === $numCuotas) ? round($totalPagar - $acumulado, 2) : $valorCuota;
                    $acumulado += $montoC;

                    if ($c <= $cuotasPagadas) {
                        $estadoPago = ($estadoIns === 'pendiente') ? 'en_revision' : 'pagada';
                    } else {
                        $estadoPago = 'pendiente';
                    }

                    CuotaInscripcion::create([
                        'liquidacion_id' => $liq->liquidacion_id,
                        'numero_cuota' => $c,
                        'valor_esperado' => $montoC,
                        'valor_reportado' => ($estadoPago !== 'pendiente') ? $montoC : null,
                        'valor_confirmado' => ($estadoPago === 'pagada') ? $montoC : null,
                        'estado_pago' => $estadoPago,
                        'fecha_vencimiento' => Carbon::now()->addDays(($c - 1) * 30)->format('Y-m-d'),
                        'comprobante_documento_id' => ($estadoPago !== 'pendiente') ? $docId->documento_inscripcion_id : null,
                        'confirmado_por' => ($estadoPago === 'pagada') ? $adminUserId : null,
                        'confirmado_en' => ($estadoPago === 'pagada') ? now()->subDays(1) : null,
                    ]);
                }

                // Revisión (si aprobada o devuelta)
                if (in_array($estadoIns, ['aprobada', 'devuelta'], true)) {
                    RevisionInscripcion::updateOrCreate(
                        ['inscripcion_id' => $ins->inscripcion_id, 'estado_resultante' => $estadoIns],
                        [
                            'usuario_revisor_id' => $adminUserId,
                            'observacion_general' => $estadoIns === 'devuelta'
                                ? ($obsDevolucion ?? 'Por favor corregir los documentos señalados.')
                                : 'Documentación y pago verificados satisfactoriamente.',
                            'fecha_revision' => now()->subDays(1),
                        ]
                    );
                }

                return $ins;
            };

            // 6A. 5 INSCRIPCIONES DEL ASPIRANTE DEMO (estudiante.demo@correounivalle.edu.co)
            // 1) Aprobada (curso 7 - 2026-2 Abierta)
            $crearInscripcion($demoAspirante, $ofertas[6], 'aprobada', 'contado', 1, 1);
            // 2) Aprobada con cuotas pendientes por pagar (curso 8 - 2026-2 Abierta, 3 cuotas: 1 pagada, 2 pendientes)
            $crearInscripcion($demoAspirante, $ofertas[7], 'aprobada', 'cuotas', 3, 1);
            // 3) En espera / pendiente (curso 9 - 2026-2 Abierta)
            $crearInscripcion($demoAspirante, $ofertas[8], 'pendiente', 'contado', 1, 1, null, 'cargado', 'En espera de revisión.');
            // 4) Devuelta con observaciones (curso 10 - 2026-2 Abierta)
            $crearInscripcion(
                $demoAspirante,
                $ofertas[9],
                'devuelta',
                'contado',
                1,
                1,
                'Se requiere actualizar el certificado de estudiante activo del periodo 2026-2 y verificar legibilidad.',
                'rechazado',
                'El certificado adjunto corresponde a un periodo anterior; por favor adjuntar el certificado vigente 2026-2.'
            );
            // 5) Cancelada (curso 12 - 2026-2 Cancelada)
            $crearInscripcion(
                $demoAspirante,
                $ofertas[11],
                'cancelada',
                'contado',
                1,
                1,
                'Programa cancelado por no alcanzar el punto de equilibrio en el periodo 2026-2. Devolución programada.'
            );

            // 6B. INSCRIPCIONES ADICIONALES PARA CUBRIR TODOS LOS CURSOS SEGÚN RECAUDO MÍNIMO
            // Cursos que DEBEN SUPERAR el mínimo: 0, 1, 3, 6, 7, 10
            // Cursos que NO DEBEN SUPERAR el mínimo: 2 (Finalizada bajo mínimo), 4 (Cancelada), 5 (Cancelada), 8 (Abierta bajo mínimo), 9 (Abierta bajo mínimo), 11 (Cancelada)
            $distribucion = [
                0 => ['count' => 10, 'estado' => 'aprobada', 'offset' => 1],   // 2026-1 Finalizada (supera)
                1 => ['count' => 9,  'estado' => 'aprobada', 'offset' => 11],  // 2026-1 Finalizada (supera)
                2 => ['count' => 4,  'estado' => 'aprobada', 'offset' => 20],  // 2026-1 Finalizada (NO supera)
                3 => ['count' => 11, 'estado' => 'aprobada', 'offset' => 2],   // 2026-1 Preicfes Finalizada (supera, incluye menores)
                4 => ['count' => 3,  'estado' => 'cancelada', 'offset' => 30], // 2026-1 Cancelada (NO supera)
                5 => ['count' => 2,  'estado' => 'cancelada', 'offset' => 35], // 2026-1 Cancelada (NO supera)
                6 => ['count' => 6,  'estado' => 'aprobada', 'offset' => 40],  // 2026-2 Abierta (supera junto con empresa)
                7 => ['count' => 8,  'estado' => 'aprobada', 'offset' => 46],  // 2026-2 Abierta (supera)
                8 => ['count' => 5,  'estado' => 'aprobada', 'offset' => 3],   // 2026-2 Preicfes Abierta (NO supera aún, incluye menores)
                9 => ['count' => 4,  'estado' => 'aprobada', 'offset' => 50],  // 2026-2 Taller Abierta (NO supera aún)
                10 => ['count' => 9, 'estado' => 'aprobada', 'offset' => 15],  // 2026-2 Finalizada (supera)
                11 => ['count' => 2, 'estado' => 'cancelada', 'offset' => 55], // 2026-2 Cancelada (NO supera)
            ];

            foreach ($distribucion as $ofIdx => $cfg) {
                $oferta = $ofertas[$ofIdx];
                for ($k = 0; $k < $cfg['count']; $k++) {
                    $aspIdx = ($cfg['offset'] + $k) % count($aspirantes);
                    // Evitar pisar las 5 inscripciones ya creadas del demoAspirante (idx 0)
                    if ($aspIdx === 0) {
                        $aspIdx = 1 + ($k % 10);
                    }
                    $asp = $aspirantes[$aspIdx];
                    $modPago = ($oferta->permite_cuotas && ($k % 3 === 0) && $cfg['estado'] === 'aprobada') ? 'cuotas' : 'contado';
                    $nCuotas = ($modPago === 'cuotas') ? 2 : 1;
                    $pagadas = ($modPago === 'cuotas' && $ofIdx >= 6) ? 1 : $nCuotas;
                    $crearInscripcion($asp, $oferta, $cfg['estado'], $modPago, $nCuotas, $pagadas);
                }
            }

            // =========================================================================
            // 7. INSCRIPCIÓN POR EMPRESA DE 10 EMPLEADOS + EXCEL (.xlsx)
            // =========================================================================
            $ofertaEmpresa = $ofertas[6]; // Inteligencia Artificial Generativa (Abierta 2026-2)
            $excelRelPath = "empresas/{$ofertaEmpresa->oferta_academica_id}/empleados_agrovalle_10.xlsx";
            $excelFullPath = Storage::disk('repositorio')->path($excelRelPath);
            if (!is_dir(dirname($excelFullPath))) {
                mkdir(dirname($excelFullPath), 0775, true);
            }

            $spreadsheet = new Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setTitle('Empleados Inscritos');

            $headers = ['No.', 'Tipo Documento', 'Número Documento', 'Nombres', 'Apellidos', 'Correo Corporativo', 'Teléfono', 'Cargo', 'Área', 'Ciudad', 'Género'];
            $sheet->fromArray($headers, null, 'A1');
            $sheet->getStyle('A1:K1')->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'C20E1A']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ]);

            $empleados = [
                [1, 'CC', '1113640101', 'Carolina', 'Becerra Lozano', 'carolina.becerra@agrovalle.com.co', '3152104401', 'Coordinadora de Calidad', 'Calidad', 'Palmira', 'Femenino'],
                [2, 'CC', '1113640102', 'Jorge Iván', 'Muñoz Velasco', 'jorge.munoz@agrovalle.com.co', '3152104402', 'Analista de Procesos', 'Operaciones', 'Palmira', 'Masculino'],
                [3, 'CC', '1113640103', 'Natalia', 'Cifuentes Prada', 'natalia.cifuentes@agrovalle.com.co', '3152104403', 'Jefe de Logística', 'Cadena de Suministro', 'Cali', 'Femenino'],
                [4, 'CC', '1113640104', 'Mauricio', 'Salcedo Rengifo', 'mauricio.salcedo@agrovalle.com.co', '3152104404', 'Ingeniero de Planta', 'Producción', 'Palmira', 'Masculino'],
                [5, 'CC', '1113640105', 'Paola Andrea', 'Toro Guzmán', 'paola.toro@agrovalle.com.co', '3152104405', 'Especialista SST', 'Talento Humano', 'Yumbo', 'Femenino'],
                [6, 'CC', '1113640106', 'Felipe', 'Arango Cortés', 'felipe.arango@agrovalle.com.co', '3152104406', 'Desarrollador TI', 'Tecnología', 'Cali', 'Masculino'],
                [7, 'CC', '1113640107', 'Lina Marcela', 'Zapata Bedoya', 'lina.zapata@agrovalle.com.co', '3152104407', 'Analista Financiera', 'Finanzas', 'Palmira', 'Femenino'],
                [8, 'CC', '1113640108', 'Oscar Eduardo', 'Holguín Mesa', 'oscar.holguin@agrovalle.com.co', '3152104408', 'Supervisor de Mantenimiento', 'Mantenimiento', 'Guadalajara de Buga', 'Masculino'],
                [9, 'CC', '1113640109', 'Vanessa', 'Patiño Domínguez', 'vanessa.patino@agrovalle.com.co', '3152104409', 'Líder de Mercadeo', 'Comercial', 'Cali', 'Femenino'],
                [10, 'CC', '1113640110', 'Julián Andrés', 'Castañeda Arias', 'julian.castaneda@agrovalle.com.co', '3152104410', 'Analista de Datos', 'Tecnología', 'Palmira', 'Masculino'],
            ];

            $sheet->fromArray($empleados, null, 'A2');
            foreach (range('A', 'K') as $col) {
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }

            $writer = new Xlsx($spreadsheet);
            $writer->save($excelFullPath);

            InscripcionEmpresa::updateOrCreate(
                [
                    'oferta_academica_id' => $ofertaEmpresa->oferta_academica_id,
                    'nit' => '900458712-3',
                ],
                [
                    'nombre_empresa' => 'Industrias Agroalimentarias del Valle S.A.S.',
                    'departamento' => 'Valle del Cauca',
                    'ciudad' => 'Palmira',
                    'direccion' => 'Zona Franca Palmaseca, Bodega 14',
                    'nombre_contacto' => 'Patricia Elena Montoya',
                    'correo_contacto' => 'talento.humano@agrovalle.com.co',
                    'telefono_contacto' => '3157412580',
                    'cantidad_inscritos' => 10,
                    'monto_total' => 4500000.00,
                    'archivo_ruta' => $excelRelPath,
                    'archivo_nombre' => 'empleados_agrovalle_10.xlsx',
                    'observaciones' => 'Convenio corporativo de capacitación para equipo de transformación digital (10 colaboradores).',
                    'registrado_por' => $adminUserId,
                    'creado_en' => now(),
                ]
            );
        });
    }
}
