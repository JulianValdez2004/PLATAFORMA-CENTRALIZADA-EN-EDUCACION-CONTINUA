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
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OfertaAcademicaTest extends TestCase
{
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

        $this->assertGreaterThanOrEqual(7, count($response->json('tipos_inscripcion')));
        $this->assertGreaterThanOrEqual(6, count($response->json('periodos_academicos')));
        $this->assertGreaterThanOrEqual(3, count($response->json('estados_oferta')));
        $this->assertGreaterThanOrEqual(1, count($response->json('docentes')));
    }
}
