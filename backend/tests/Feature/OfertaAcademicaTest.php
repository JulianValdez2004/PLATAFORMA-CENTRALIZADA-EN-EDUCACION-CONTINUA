<?php

namespace Tests\Feature;

use App\Models\Administrador;
use App\Models\CategoriaOferta;
use App\Models\Docente;
use App\Models\EstadoOferta;
use App\Models\OfertaAcademica;
use App\Models\PeriodoAcademico;
use App\Models\Rol;
use App\Models\TipoInscripcion;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OfertaAcademicaTest extends TestCase
{
    use DatabaseTransactions;
    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-02-01');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function autenticarComoAdmin(): Usuario
    {
        $rolAdmin = Rol::where('nombre', 'superadmin')->first();
        if (!$rolAdmin) {
            $rolAdmin = Rol::create(['rol_id' => 1, 'nombre' => 'superadmin']);
        }

        $random = Str::random(6);
        $usuario = Usuario::create([
            'rol_id' => $rolAdmin->rol_id,
            'nombre_usuario' => "admin.{$random}",
            'correo' => "admin.{$random}@correounivalle.edu.co",
            'password_hash' => Hash::make('AdminPass123*'),
            'estado_cuenta' => 'activo',
            'creado_en' => now(),
        ]);

        Administrador::create([
            'usuario_id' => $usuario->usuario_id,
            'nombres' => 'Coordinador',
            'apellidos' => 'Academico',
            'telefono' => '3159998877',
            'cargo' => 'Coordinador Educación Continua',
            'creado_en' => now(),
        ]);

        Sanctum::actingAs($usuario, ['administrador']);

        return $usuario;
    }

    public function test_catalogo_ofertas_retorna_lista_publica(): void
    {
        if (OfertaAcademica::where('estado_oferta_id', EstadoOferta::INSCRIPCION_ABIERTA)
            ->whereDate('fecha_cierre_inscripciones', '>=', now()->toDateString())
            ->count() === 0
        ) {
            OfertaAcademica::create([
                'categoria_id' => CategoriaOferta::value('categoria_id') ?? 1,
                'tipo_inscripcion_id' => TipoInscripcion::value('tipo_inscripcion_id') ?? 1,
                'nombre' => 'Curso Abierto Prueba ' . Str::random(5),
                'descripcion' => 'Descripción de prueba para catálogo público.',
                'modalidad' => 'Virtual',
                'intensidad_horaria' => 24,
                'precio_base' => 250000,
                'recaudacion_minima' => 1000000,
                'periodo_academico_id' => PeriodoAcademico::value('periodo_academico_id') ?? 1,
                'fecha_apertura' => now()->subDays(5)->toDateString(),
                'fecha_cierre_inscripciones' => now()->addDays(20)->toDateString(),
                'fecha_inicio' => now()->addDays(25)->toDateString(),
                'fecha_fin' => now()->addDays(55)->toDateString(),
                'minimo_inscritos' => 4,
                'cupo_maximo' => 25,
                'estado_oferta_id' => EstadoOferta::INSCRIPCION_ABIERTA,
                'creado_en' => now(),
            ]);
        }

        $response = $this->getJson('/api/ofertas');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'total',
                'data' => [
                    '*' => [
                        'oferta_academica_id',
                        'nombre',
                        'descripcion',
                        'modalidad',
                        'area',
                        'intensidad_horaria',
                        'precio_base',
                        'recaudacion_minima',
                        'minimo_inscritos',
                        'periodo_academico',
                        'estado',
                    ]
                ]
            ]);

        $this->assertGreaterThanOrEqual(1, $response->json('total'));
    }

    public function test_catalogo_ofertas_filtra_por_modalidad(): void
    {
        $response = $this->getJson('/api/ofertas?modalidad=Virtual');

        $response->assertStatus(200);
        foreach ($response->json('data') as $oferta) {
            $this->assertEquals('Virtual', $oferta['modalidad']);
        }
    }

    public function test_catalogo_ofertas_filtra_por_tipo_inscripcion_y_area(): void
    {
        $tipo = TipoInscripcion::where('nombre', 'Tecnología')->first();
        $this->assertNotNull($tipo);

        // Filtrar por ID de tipo de inscripción
        $resId = $this->getJson("/api/ofertas?tipo_inscripcion_id={$tipo->tipo_inscripcion_id}");
        $resId->assertStatus(200);
        foreach ($resId->json('data') as $oferta) {
            $this->assertEquals($tipo->tipo_inscripcion_id, $oferta['tipo_inscripcion_id']);
        }

        // Filtrar por nombre de área (retrocompatibilidad)
        $resArea = $this->getJson('/api/ofertas?area=Tecnología');
        $resArea->assertStatus(200);
        foreach ($resArea->json('data') as $oferta) {
            $this->assertEquals('Tecnología', $oferta['area']);
        }
    }

    public function test_calcular_minimo_inscritos_formula_y_viabilidad(): void
    {
        // Caso normal: 5.000.000 / 350.000 = 14.2857 -> ceil = 15
        $response = $this->postJson('/api/ofertas/calcular-minimo', [
            'precio_base' => 350000,
            'recaudacion_minima' => 5000000,
            'cupo_maximo' => 30,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'data' => [
                    'precio_base' => 350000,
                    'recaudacion_minima' => 5000000,
                    'minimo_inscritos' => 15,
                    'supera_cupo' => false,
                    'es_viable' => true,
                ]
            ]);

        // Caso donde minimo inscritos sobrepasa el cupo: 6.000.000 / 200.000 = 30 > cupo de 20
        $responseInviable = $this->postJson('/api/ofertas/calcular-minimo', [
            'precio_base' => 200000,
            'recaudacion_minima' => 6000000,
            'cupo_maximo' => 20,
        ]);

        $responseInviable->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'data' => [
                    'minimo_inscritos' => 30,
                    'supera_cupo' => true,
                    'es_viable' => false,
                ]
            ]);

        // Verificación directa en el modelo
        $this->assertEquals(15, OfertaAcademica::calcularMinimoInscritos(5000000, 350000));
        $this->assertEquals(10, OfertaAcademica::calcularMinimoInscritos(2500000, 250000));
        $this->assertEquals(0, OfertaAcademica::calcularMinimoInscritos(0, 250000));
        $this->assertEquals(0, OfertaAcademica::calcularMinimoInscritos(100000, 0));
    }

    public function test_admin_puede_crear_oferta_con_autocalculo_de_minimo_inscritos(): void
    {
        $this->autenticarComoAdmin();

        $categoria = CategoriaOferta::first();
        $tipo = TipoInscripcion::first();
        $periodo = PeriodoAcademico::first();

        $payload = [
            'categoria_id' => $categoria->categoria_id,
            'tipo_inscripcion_id' => $tipo->tipo_inscripcion_id,
            'nombre' => 'Curso de Inteligencia Artificial Aplicada',
            'descripcion' => 'Aprende machine learning y deep learning práctico con PyTorch.',
            'modalidad' => 'Virtual',
            'intensidad_horaria' => 45,
            'precio_base' => 400000.00,
            'recaudacion_minima' => 4800000.00, // 4.800.000 / 400.000 = 12 inscritos mínimos
            'periodo_academico_id' => $periodo->periodo_academico_id,
            'fecha_apertura' => '2026-03-01',
            'fecha_cierre_inscripciones' => '2026-04-15',
            'fecha_inicio' => '2026-05-01',
            'fecha_fin' => '2026-06-30',
            'cupo_maximo' => 30,
            'imagen_url' => 'https://univalle.edu.co/images/ia-curso.png',
            'url_pago' => 'https://pagos.univalle.edu.co/ia-2026',
        ];

        $response = $this->postJson('/api/admin/ofertas', $payload);

        $response->assertStatus(201)
            ->assertJson([
                'status' => 'success',
                'data' => [
                    'nombre' => 'Curso de Inteligencia Artificial Aplicada',
                    'modalidad' => 'Virtual',
                    'tipo_inscripcion_id' => $tipo->tipo_inscripcion_id,
                    'periodo_academico_id' => $periodo->periodo_academico_id,
                    'minimo_inscritos' => 12,
                    'recaudacion_minima' => '4800000.00',
                    'imagen_url' => 'https://univalle.edu.co/images/ia-curso.png',
                    'estado_oferta_id' => 1,
                ]
            ]);

        $this->assertDatabaseHas('tbl_ofertas_academicas', [
            'nombre' => 'Curso de Inteligencia Artificial Aplicada',
            'minimo_inscritos' => 12,
            'modalidad' => 'Virtual',
        ]);
    }

    public function test_crear_oferta_rechaza_si_minimo_inscritos_supera_cupo_maximo(): void
    {
        $this->autenticarComoAdmin();

        $categoria = CategoriaOferta::first();
        $tipo = TipoInscripcion::first();
        $periodo = PeriodoAcademico::first();

        // 6.000.000 / 200.000 = 30 inscritos mínimos requeridos, pero cupo_maximo es 20
        $payload = [
            'categoria_id' => $categoria->categoria_id,
            'tipo_inscripcion_id' => $tipo->tipo_inscripcion_id,
            'nombre' => 'Curso Inviable por Cupo',
            'modalidad' => 'Virtual',
            'intensidad_horaria' => 20,
            'precio_base' => 200000,
            'recaudacion_minima' => 6000000,
            'periodo_academico_id' => $periodo->periodo_academico_id,
            'fecha_apertura' => '2026-03-01',
            'fecha_cierre_inscripciones' => '2026-04-15',
            'fecha_inicio' => '2026-05-01',
            'fecha_fin' => '2026-06-30',
            'cupo_maximo' => 20,
        ];

        $response = $this->postJson('/api/admin/ofertas', $payload);
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['minimo_inscritos']);
    }

    public function test_crear_oferta_con_docente_valida_honorarios_y_asigna_relacion(): void
    {
        $this->autenticarComoAdmin();

        $categoria = CategoriaOferta::first();
        $tipo = TipoInscripcion::first();
        $periodo = PeriodoAcademico::first();
        $docente = Docente::first();
        $this->assertNotNull($docente);

        // Docente con valor_hora_base (ej: 65.000), 40 horas = $2.600.000 honorarios
        $intensidad = 40;
        $honorariosEsperados = (float) $docente->valor_hora_base * $intensidad;

        // Caso rechazo: recaudacion menor a honorarios
        $payloadRechazo = [
            'categoria_id' => $categoria->categoria_id,
            'tipo_inscripcion_id' => $tipo->tipo_inscripcion_id,
            'docente_id' => $docente->docente_id,
            'nombre' => 'Curso con Honorarios Insuficientes',
            'modalidad' => 'Presencial',
            'intensidad_horaria' => $intensidad,
            'precio_base' => 100000,
            'recaudacion_minima' => $honorariosEsperados - 500000, // Menor que los honorarios
            'periodo_academico_id' => $periodo->periodo_academico_id,
            'fecha_apertura' => '2026-03-01',
            'fecha_cierre_inscripciones' => '2026-04-15',
            'fecha_inicio' => '2026-05-01',
            'fecha_fin' => '2026-06-30',
            'cupo_maximo' => 30,
        ];

        $resRechazo = $this->postJson('/api/admin/ofertas', $payloadRechazo);
        $resRechazo->assertStatus(422)
            ->assertJsonValidationErrors(['recaudacion_minima']);

        // Caso exitoso: recaudacion cubre honorarios
        $payloadExito = [
            'categoria_id' => $categoria->categoria_id,
            'tipo_inscripcion_id' => $tipo->tipo_inscripcion_id,
            'docente_id' => $docente->docente_id,
            'nombre' => 'Curso Exitoso con Docente Asignado',
            'modalidad' => 'Presencial',
            'intensidad_horaria' => $intensidad,
            'precio_base' => 300000,
            'recaudacion_minima' => $honorariosEsperados + 1000000, // Cubre honorarios
            'periodo_academico_id' => $periodo->periodo_academico_id,
            'fecha_apertura' => '2026-03-01',
            'fecha_cierre_inscripciones' => '2026-04-15',
            'fecha_inicio' => '2026-05-01',
            'fecha_fin' => '2026-06-30',
            'cupo_maximo' => 25,
        ];

        $resExito = $this->postJson('/api/admin/ofertas', $payloadExito);
        $resExito->assertStatus(201);

        $ofertaId = $resExito->json('data.oferta_academica_id');
        $this->assertDatabaseHas('tbl_oferta_docentes', [
            'oferta_academica_id' => $ofertaId,
            'docente_id' => $docente->docente_id,
            'valor_honorarios' => $honorariosEsperados,
        ]);
    }

    public function test_crear_oferta_rechaza_modalidad_invalida(): void
    {
        $this->autenticarComoAdmin();

        $categoria = CategoriaOferta::first();
        $tipo = TipoInscripcion::first();
        $periodo = PeriodoAcademico::first();

        $payload = [
            'categoria_id' => $categoria->categoria_id,
            'tipo_inscripcion_id' => $tipo->tipo_inscripcion_id,
            'nombre' => 'Curso Modalidad Inválida',
            'modalidad' => 'Hibrida', // Solo se permite Presencial o Virtual
            'intensidad_horaria' => 20,
            'precio_base' => 200000,
            'recaudacion_minima' => 2000000,
            'periodo_academico_id' => $periodo->periodo_academico_id,
            'fecha_apertura' => '2026-03-01',
            'fecha_cierre_inscripciones' => '2026-04-15',
            'fecha_inicio' => '2026-05-01',
            'fecha_fin' => '2026-06-30',
            'cupo_maximo' => 20,
        ];

        $response = $this->postJson('/api/admin/ofertas', $payload);
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['modalidad']);
    }

    public function test_catalogo_publico_incluye_nuevas_tablas_en_endpoint_catalogos(): void
    {
        $response = $this->getJson('/api/catalogos');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'roles',
                'tipos_aspirantes',
                'tipos_documento',
                'carreras',
                'tipos_inscripcion',
                'periodos_academicos',
                'estados_oferta',
                'categorias_ofertas',
                'docentes' => [
                    '*' => [
                        'docente_id',
                        'nombres_apellidos',
                        'numero_documento',
                        'telefono',
                        'valor_hora_base',
                    ]
                ],
            ]);

        $this->assertGreaterThanOrEqual(5, count($response->json('tipos_inscripcion')));
        $this->assertGreaterThanOrEqual(1, count($response->json('periodos_academicos')));
        $this->assertGreaterThanOrEqual(3, count($response->json('estados_oferta')));
        $this->assertGreaterThanOrEqual(1, count($response->json('docentes')));
    }

    public function test_crear_oferta_con_multiples_docentes_modulares_y_gastos_operativos(): void
    {
        $this->autenticarComoAdmin();

        $categoria = CategoriaOferta::first();
        $tipo = TipoInscripcion::first();
        $periodo = PeriodoAcademico::first();
        $docentes = Docente::take(2)->get();
        $this->assertGreaterThanOrEqual(2, $docentes->count());

        $doc1 = $docentes[0];
        $doc2 = $docentes[1];

        // Curso de 50 horas: Docente 1 dicta 30h a $70.000 ($2.100.000), Docente 2 dicta 20h a $65.000 ($1.300.000)
        // Total Docentes: $3.400.000
        // Gastos: Licencias ($500.000) + Material didáctico ($300.000) = $800.000
        // Costo Operativo Total: $4.200.000
        $payload = [
            'categoria_id' => $categoria->categoria_id,
            'tipo_inscripcion_id' => $tipo->tipo_inscripcion_id,
            'nombre' => 'Diplomado Modular en Inteligencia Artificial y Cloud',
            'modalidad' => 'Virtual',
            'intensidad_horaria' => 50,
            'precio_base' => 500000,
            'recaudacion_minima' => 5000000, // Cubre los $4.200.000 de costos operativos
            'periodo_academico_id' => $periodo->periodo_academico_id,
            'fecha_apertura' => '2026-03-01',
            'fecha_cierre_inscripciones' => '2026-04-15',
            'fecha_inicio' => '2026-05-01',
            'fecha_fin' => '2026-06-30',
            'cupo_maximo' => 30,
            'docentes' => [
                [
                    'docente_id' => $doc1->docente_id,
                    'area_materia' => 'Módulo 1: Fundamentos de Redes Neuronales y Python',
                    'horas_asignadas' => 30,
                    'valor_hora' => 70000,
                ],
                [
                    'docente_id' => $doc2->docente_id,
                    'area_materia' => 'Módulo 2: Despliegue en la Nube y MLOps',
                    'horas_asignadas' => 20,
                    'valor_hora' => 65000,
                ],
            ],
            'gastos' => [
                [
                    'concepto' => 'Licencias de Laboratorio Cloud AWS',
                    'valor' => 500000,
                    'observaciones' => 'Créditos estudiantiles para máquinas virtuales',
                ],
                [
                    'concepto' => 'Material Didáctico y Guías Oficiales',
                    'valor' => 300000,
                    'observaciones' => 'Acceso a repositorio de código y plantillas',
                ],
            ],
        ];

        $response = $this->postJson('/api/admin/ofertas', $payload);
        $response->assertStatus(201);

        $ofertaId = $response->json('data.oferta_academica_id');

        // Verificar docentes en base de datos
        $this->assertDatabaseHas('tbl_oferta_docentes', [
            'oferta_academica_id' => $ofertaId,
            'docente_id' => $doc1->docente_id,
            'area_materia' => 'Módulo 1: Fundamentos de Redes Neuronales y Python',
            'horas_asignadas' => 30,
            'valor_honorarios' => 2100000,
        ]);

        $this->assertDatabaseHas('tbl_oferta_docentes', [
            'oferta_academica_id' => $ofertaId,
            'docente_id' => $doc2->docente_id,
            'area_materia' => 'Módulo 2: Despliegue en la Nube y MLOps',
            'horas_asignadas' => 20,
            'valor_honorarios' => 1300000,
        ]);

        // Verificar gastos en base de datos
        $this->assertDatabaseHas('tbl_oferta_gastos', [
            'oferta_academica_id' => $ofertaId,
            'concepto' => 'Licencias de Laboratorio Cloud AWS',
            'valor' => 500000,
        ]);

        $this->assertDatabaseHas('tbl_oferta_gastos', [
            'oferta_academica_id' => $ofertaId,
            'concepto' => 'Material Didáctico y Guías Oficiales',
            'valor' => 300000,
        ]);

        // Consultar el show y verificar estadísticas financieras
        $showRes = $this->getJson("/api/admin/ofertas/{$ofertaId}");
        $showRes->assertStatus(200)
            ->assertJsonPath('estadisticas.honorarios_docentes', 3400000)
            ->assertJsonPath('estadisticas.total_otros_gastos', 1550000)
            ->assertJsonPath('estadisticas.costo_operativo_total', 4950000)
            ->assertJsonPath('estadisticas.horas_docentes_asignadas', 50);
    }

    public function test_crear_oferta_rechaza_si_horas_de_docentes_superan_intensidad(): void
    {
        $this->autenticarComoAdmin();

        $categoria = CategoriaOferta::first();
        $tipo = TipoInscripcion::first();
        $periodo = PeriodoAcademico::first();
        $docente = Docente::first();

        // Intensidad 40 horas, pero se asignan 60 horas
        $payload = [
            'categoria_id' => $categoria->categoria_id,
            'tipo_inscripcion_id' => $tipo->tipo_inscripcion_id,
            'nombre' => 'Curso con Horas Excedidas',
            'modalidad' => 'Virtual',
            'intensidad_horaria' => 40,
            'precio_base' => 300000,
            'recaudacion_minima' => 6000000,
            'periodo_academico_id' => $periodo->periodo_academico_id,
            'fecha_apertura' => '2026-03-01',
            'fecha_cierre_inscripciones' => '2026-04-15',
            'fecha_inicio' => '2026-05-01',
            'fecha_fin' => '2026-06-30',
            'cupo_maximo' => 20,
            'docentes' => [
                [
                    'docente_id' => $docente->docente_id,
                    'area_materia' => 'Módulo Único',
                    'horas_asignadas' => 60, // 60 > 40
                    'valor_hora' => 60000,
                ],
            ],
        ];

        $response = $this->postJson('/api/admin/ofertas', $payload);
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['intensidad_horaria']);
    }

    public function test_crear_oferta_rechaza_si_recaudacion_minima_no_cubre_docentes_mas_gastos(): void
    {
        $this->autenticarComoAdmin();

        $categoria = CategoriaOferta::first();
        $tipo = TipoInscripcion::first();
        $periodo = PeriodoAcademico::first();
        $docente = Docente::first();

        // 30 horas a $70.000 = $2.100.000 honorarios + $1.000.000 gastos = $3.100.000 costos totales
        // Recaudación mínima solo $2.500.000 (< $3.100.000)
        $payload = [
            'categoria_id' => $categoria->categoria_id,
            'tipo_inscripcion_id' => $tipo->tipo_inscripcion_id,
            'nombre' => 'Curso con Déficit Operativo',
            'modalidad' => 'Virtual',
            'intensidad_horaria' => 30,
            'precio_base' => 300000,
            'recaudacion_minima' => 2500000, // Menor que los $3.100.000
            'periodo_academico_id' => $periodo->periodo_academico_id,
            'fecha_apertura' => '2026-03-01',
            'fecha_cierre_inscripciones' => '2026-04-15',
            'fecha_inicio' => '2026-05-01',
            'fecha_fin' => '2026-06-30',
            'cupo_maximo' => 20,
            'docentes' => [
                [
                    'docente_id' => $docente->docente_id,
                    'area_materia' => 'Módulo Especial',
                    'horas_asignadas' => 30,
                    'valor_hora' => 70000,
                ],
            ],
            'gastos' => [
                [
                    'concepto' => 'Refrigerios y papelería',
                    'valor' => 1000000,
                ],
            ],
        ];

        $response = $this->postJson('/api/admin/ofertas', $payload);
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['recaudacion_minima']);
    }

    public function test_crear_oferta_rechaza_si_horas_de_docentes_estan_incompletas(): void
    {
        $this->autenticarComoAdmin();

        $categoria = CategoriaOferta::first();
        $tipo = TipoInscripcion::first();
        $periodo = PeriodoAcademico::first();
        $docente = Docente::first();

        // Intensidad 50 horas, pero solo se asignan 30 horas a los docentes (faltan 20h)
        $payload = [
            'categoria_id' => $categoria->categoria_id,
            'tipo_inscripcion_id' => $tipo->tipo_inscripcion_id,
            'nombre' => 'Curso con Horas Incompletas',
            'modalidad' => 'Virtual',
            'intensidad_horaria' => 50,
            'precio_base' => 300000,
            'recaudacion_minima' => 6000000,
            'periodo_academico_id' => $periodo->periodo_academico_id,
            'fecha_apertura' => '2026-03-01',
            'fecha_cierre_inscripciones' => '2026-04-15',
            'fecha_inicio' => '2026-05-01',
            'fecha_fin' => '2026-06-30',
            'cupo_maximo' => 20,
            'docentes' => [
                [
                    'docente_id' => $docente->docente_id,
                    'area_materia' => 'Módulo Inicial',
                    'horas_asignadas' => 30, // 30 < 50
                    'valor_hora' => 60000,
                ],
            ],
        ];

        $response = $this->postJson('/api/admin/ofertas', $payload);
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['intensidad_horaria']);
        $this->assertStringContainsString('Distribución incompleta de horas', $response->json('errors.intensidad_horaria.0'));
    }

    public function test_crear_oferta_rechaza_fecha_apertura_menor_a_fecha_actual(): void
    {
        $this->autenticarComoAdmin();

        $categoria = CategoriaOferta::first();
        $tipo = TipoInscripcion::first();
        $periodo = PeriodoAcademico::first();
        $docente = Docente::first();

        // Hoy es 2026-02-01 (fijado en Carbon::setTestNow). Fecha apertura en el pasado: 2026-01-15
        $payload = [
            'categoria_id' => $categoria->categoria_id,
            'tipo_inscripcion_id' => $tipo->tipo_inscripcion_id,
            'nombre' => 'Curso con Apertura Inválida',
            'modalidad' => 'Virtual',
            'intensidad_horaria' => 30,
            'precio_base' => 300000,
            'recaudacion_minima' => 3000000,
            'periodo_academico_id' => $periodo->periodo_academico_id,
            'fecha_apertura' => '2026-01-15', // < 2026-02-01
            'fecha_cierre_inscripciones' => '2026-03-15',
            'fecha_inicio' => '2026-04-01',
            'fecha_fin' => '2026-05-30',
            'cupo_maximo' => 20,
            'docentes' => [
                [
                    'docente_id' => $docente->docente_id,
                    'area_materia' => 'Módulo 1',
                    'horas_asignadas' => 30,
                    'valor_hora' => 60000,
                ],
            ],
        ];

        $response = $this->postJson('/api/admin/ofertas', $payload);
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['fecha_apertura']);
        $this->assertStringContainsString('no puede ser menor a la fecha actual', $response->json('errors.fecha_apertura.0'));
    }

    public function test_crear_oferta_rechaza_cierre_menor_a_apertura(): void
    {
        $this->autenticarComoAdmin();

        $categoria = CategoriaOferta::first();
        $tipo = TipoInscripcion::first();
        $periodo = PeriodoAcademico::first();
        $docente = Docente::first();

        $payload = [
            'categoria_id' => $categoria->categoria_id,
            'tipo_inscripcion_id' => $tipo->tipo_inscripcion_id,
            'nombre' => 'Curso con Cierre Menor a Apertura',
            'modalidad' => 'Virtual',
            'intensidad_horaria' => 30,
            'precio_base' => 300000,
            'recaudacion_minima' => 3000000,
            'periodo_academico_id' => $periodo->periodo_academico_id,
            'fecha_apertura' => '2026-03-20',
            'fecha_cierre_inscripciones' => '2026-03-10', // < fecha_apertura
            'fecha_inicio' => '2026-04-01',
            'fecha_fin' => '2026-05-30',
            'cupo_maximo' => 20,
            'docentes' => [
                [
                    'docente_id' => $docente->docente_id,
                    'area_materia' => 'Módulo 1',
                    'horas_asignadas' => 30,
                    'valor_hora' => 60000,
                ],
            ],
        ];

        $response = $this->postJson('/api/admin/ofertas', $payload);
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['fecha_cierre_inscripciones']);
        $this->assertStringContainsString('no puede ser menor a la fecha de apertura', $response->json('errors.fecha_cierre_inscripciones.0'));
    }

    public function test_crear_oferta_rechaza_inicio_igual_o_anterior_a_cierre_inscripciones(): void
    {
        $this->autenticarComoAdmin();

        $categoria = CategoriaOferta::first();
        $tipo = TipoInscripcion::first();
        $periodo = PeriodoAcademico::first();
        $docente = Docente::first();

        $payload = [
            'categoria_id' => $categoria->categoria_id,
            'tipo_inscripcion_id' => $tipo->tipo_inscripcion_id,
            'nombre' => 'Curso con Inicio Incoherente',
            'modalidad' => 'Virtual',
            'intensidad_horaria' => 30,
            'precio_base' => 300000,
            'recaudacion_minima' => 3000000,
            'periodo_academico_id' => $periodo->periodo_academico_id,
            'fecha_apertura' => '2026-02-15',
            'fecha_cierre_inscripciones' => '2026-03-15',
            'fecha_inicio' => '2026-03-15', // Igual al cierre (debe ser estrictamente posterior)
            'fecha_fin' => '2026-05-30',
            'cupo_maximo' => 20,
            'docentes' => [
                [
                    'docente_id' => $docente->docente_id,
                    'area_materia' => 'Módulo 1',
                    'horas_asignadas' => 30,
                    'valor_hora' => 60000,
                ],
            ],
        ];

        $response = $this->postJson('/api/admin/ofertas', $payload);
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['fecha_inicio']);
        $this->assertStringContainsString('no puede ser igual o anterior a la fecha de cierre', $response->json('errors.fecha_inicio.0'));
    }

    public function test_crear_oferta_rechaza_fin_igual_o_menor_a_inicio(): void
    {
        $this->autenticarComoAdmin();

        $categoria = CategoriaOferta::first();
        $tipo = TipoInscripcion::first();
        $periodo = PeriodoAcademico::first();
        $docente = Docente::first();

        $payload = [
            'categoria_id' => $categoria->categoria_id,
            'tipo_inscripcion_id' => $tipo->tipo_inscripcion_id,
            'nombre' => 'Curso con Fin Incoherente',
            'modalidad' => 'Virtual',
            'intensidad_horaria' => 30,
            'precio_base' => 300000,
            'recaudacion_minima' => 3000000,
            'periodo_academico_id' => $periodo->periodo_academico_id,
            'fecha_apertura' => '2026-02-15',
            'fecha_cierre_inscripciones' => '2026-03-15',
            'fecha_inicio' => '2026-04-01',
            'fecha_fin' => '2026-04-01', // Igual a inicio (debe ser estrictamente posterior)
            'cupo_maximo' => 20,
            'docentes' => [
                [
                    'docente_id' => $docente->docente_id,
                    'area_materia' => 'Módulo 1',
                    'horas_asignadas' => 30,
                    'valor_hora' => 60000,
                ],
            ],
        ];

        $response = $this->postJson('/api/admin/ofertas', $payload);
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['fecha_fin']);
        $this->assertStringContainsString('no puede ser igual o menor a la fecha de inicio', $response->json('errors.fecha_fin.0'));
    }

    public function test_crear_oferta_rechaza_imagen_mayor_a_5mb(): void
    {
        $this->autenticarComoAdmin();

        $categoria = CategoriaOferta::first();
        $tipo = TipoInscripcion::first();
        $periodo = PeriodoAcademico::first();
        $docente = Docente::first();

        Storage::fake('public');

        // Imagen de 6 MB (6144 KB > 5120 KB)
        $archivoPesado = UploadedFile::fake()->image('portada_muy_grande.jpg')->size(6144);

        $payload = [
            'categoria_id' => $categoria->categoria_id,
            'tipo_inscripcion_id' => $tipo->tipo_inscripcion_id,
            'nombre' => 'Curso con Imagen Excedida',
            'modalidad' => 'Virtual',
            'intensidad_horaria' => 30,
            'precio_base' => 300000,
            'recaudacion_minima' => 3000000,
            'periodo_academico_id' => $periodo->periodo_academico_id,
            'fecha_apertura' => '2026-02-15',
            'fecha_cierre_inscripciones' => '2026-03-15',
            'fecha_inicio' => '2026-04-01',
            'fecha_fin' => '2026-05-30',
            'cupo_maximo' => 20,
            'imagen' => $archivoPesado,
            'docentes' => json_encode([
                [
                    'docente_id' => $docente->docente_id,
                    'area_materia' => 'Módulo 1',
                    'horas_asignadas' => 30,
                    'valor_hora' => 60000,
                ],
            ]),
        ];

        $response = $this->post('/api/admin/ofertas', $payload, ['Accept' => 'application/json']);
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['imagen']);
        $this->assertStringContainsString('no puede superar los 5 MB', $response->json('errors.imagen.0'));
    }

    public function test_crear_oferta_con_archivo_imagen_guarda_y_permite_streaming(): void
    {
        $this->autenticarComoAdmin();

        $categoria = CategoriaOferta::first();
        $tipo = TipoInscripcion::first();
        $periodo = PeriodoAcademico::first();
        $docente = Docente::first();

        Storage::fake('public');

        $archivoImagen = UploadedFile::fake()->image('portada_curso.jpg', 800, 600)->size(1200);

        $payload = [
            'categoria_id' => $categoria->categoria_id,
            'tipo_inscripcion_id' => $tipo->tipo_inscripcion_id,
            'nombre' => 'Curso con Portada Oficial Drive',
            'modalidad' => 'Virtual',
            'intensidad_horaria' => 30,
            'precio_base' => 350000,
            'recaudacion_minima' => 3500000,
            'periodo_academico_id' => $periodo->periodo_academico_id,
            'fecha_apertura' => '2026-02-15',
            'fecha_cierre_inscripciones' => '2026-03-15',
            'fecha_inicio' => '2026-04-01',
            'fecha_fin' => '2026-05-30',
            'cupo_maximo' => 25,
            'imagen' => $archivoImagen,
            'docentes' => json_encode([
                [
                    'docente_id' => $docente->docente_id,
                    'area_materia' => 'Módulo 1',
                    'horas_asignadas' => 30,
                    'valor_hora' => 60000,
                ],
            ]),
        ];

        $response = $this->post('/api/admin/ofertas', $payload, ['Accept' => 'application/json']);
        $response->assertStatus(201);

        $ofertaId = $response->json('data.oferta_academica_id');
        $this->assertNotNull($ofertaId);
        $this->assertStringContainsString("/api/ofertas/{$ofertaId}/imagen", $response->json('data.imagen_url'));

        // Probar endpoint de streaming
        $streamResponse = $this->get("/api/ofertas/{$ofertaId}/imagen");
        $this->assertEquals(200, $streamResponse->getStatusCode());
        $this->assertStringContainsString('image/', $streamResponse->headers->get('Content-Type'));
    }
}
