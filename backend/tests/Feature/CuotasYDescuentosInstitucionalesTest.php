<?php

namespace Tests\Feature;

use App\Models\Administrador;
use App\Models\Aspirante;
use App\Models\CuotaInscripcion;
use App\Models\Descuento;
use App\Models\Docente;
use App\Models\Inscripcion;
use App\Models\LiquidacionInscripcion;
use App\Models\OfertaAcademica;
use App\Models\PeriodoAcademico;
use App\Models\Rol;
use App\Models\TipoAspirante;
use App\Models\TipoDocumentoIdentidad;
use App\Models\TipoInscripcion;
use App\Models\Usuario;
use App\Services\GoogleDriveService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CuotasYDescuentosInstitucionalesTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (config('database.default') === 'pgsql') {
            \Illuminate\Support\Facades\DB::statement("SELECT setval(pg_get_serial_sequence('tbl_ofertas_academicas', 'oferta_academica_id'), coalesce(max(oferta_academica_id), 1)) FROM tbl_ofertas_academicas;");
            \Illuminate\Support\Facades\DB::statement("SELECT setval(pg_get_serial_sequence('tbl_inscripciones', 'inscripcion_id'), coalesce(max(inscripcion_id), 1)) FROM tbl_inscripciones;");
            \Illuminate\Support\Facades\DB::statement("SELECT setval(pg_get_serial_sequence('tbl_liquidaciones_inscripcion', 'liquidacion_id'), coalesce(max(liquidacion_id), 1)) FROM tbl_liquidaciones_inscripcion;");
            \Illuminate\Support\Facades\DB::statement("SELECT setval(pg_get_serial_sequence('tbl_cuotas_inscripcion', 'cuota_id'), coalesce(max(cuota_id), 1)) FROM tbl_cuotas_inscripcion;");
        }

        // Mock de GoogleDriveService para evitar llamadas a la API real durante pruebas
        $mockDrive = \Mockery::mock(GoogleDriveService::class);
        $mockDrive->shouldReceive('obtenerOCrearCarpetaPeriodo')->andReturn('mock_folder_periodo_id');
        $mockDrive->shouldReceive('obtenerOCrearCarpetaOferta')->andReturn('mock_folder_oferta_id');
        $mockDrive->shouldReceive('obtenerOCrearCarpetaSubmodulo')->andReturn('mock_folder_sub_id');
        $mockDrive->shouldReceive('obtenerOCrearCarpetaAspirante')->andReturn('mock_folder_aspirante_id');
        $mockDrive->shouldReceive('uploadFile')->andReturn(['id' => 'mock_drive_file_id_' . uniqid()]);
        $mockDrive->shouldReceive('deleteFile')->andReturn(true);
        $this->app->instance(GoogleDriveService::class, $mockDrive);
    }

    private function crearAdminAutenticado(): Usuario
    {
        $rolAdmin = Rol::firstOrCreate(['nombre' => 'superadmin']);
        $random = Str::random(6);

        $usuario = Usuario::create([
            'rol_id' => $rolAdmin->rol_id,
            'nombre_usuario' => "admin.cuotas.{$random}",
            'correo' => "admin.cuotas.{$random}@correounivalle.edu.co",
            'password_hash' => Hash::make('AdminPass123*'),
            'estado_cuenta' => 'activo',
            'creado_en' => now(),
        ]);

        Administrador::create([
            'usuario_id' => $usuario->usuario_id,
            'nombres' => 'Admin',
            'apellidos' => 'Financiero',
            'telefono' => '3151234567',
            'cargo' => 'Coordinador',
            'creado_en' => now(),
        ]);

        Sanctum::actingAs($usuario, ['*']);
        return $usuario;
    }

    private function crearAspiranteEstudianteAutenticado(): array
    {
        $rolAspirante = Rol::firstOrCreate(['nombre' => 'aspirante']);
        $tipoDoc = TipoDocumentoIdentidad::firstOrCreate(['tipo_documento_id' => 1], ['nombre' => 'Cédula de Ciudadanía']);
        $tipoEstudiante = TipoAspirante::firstOrCreate(['tipo_aspirante_id' => 1], ['nombre' => 'Estudiante Activo Univalle']);

        // Asegurar descuento para estudiante activo (20%)
        Descuento::firstOrCreate(
            ['tipo_aspirante_id' => $tipoEstudiante->tipo_aspirante_id],
            [
                'nombre' => 'Descuento Estudiante Activo Univalle',
                'porcentaje' => 20.00,
                'activo' => true,
            ]
        );

        $random = Str::random(6);
        $usuario = Usuario::create([
            'rol_id' => $rolAspirante->rol_id,
            'nombre_usuario' => "estudiante.{$random}",
            'correo' => "estudiante.{$random}@correounivalle.edu.co",
            'password_hash' => Hash::make('AspirantePass123*'),
            'estado_cuenta' => 'activo',
            'creado_en' => now(),
        ]);

        $aspirante = Aspirante::create([
            'usuario_id' => $usuario->usuario_id,
            'tipo_aspirante_id' => $tipoEstudiante->tipo_aspirante_id,
            'tipo_documento_id' => $tipoDoc->tipo_documento_id,
            'numero_documento' => '1118' . rand(100000, 999999),
            'nombres' => 'Carlos Alberto',
            'apellidos' => 'Mejía Gómez',
            'fecha_nacimiento' => '2001-05-15',
            'ciudad' => 'Palmira',
            'genero' => 'Masculino',
            'telefono' => '3159998877',
        ]);

        Sanctum::actingAs($usuario, ['*']);
        return ['usuario' => $usuario, 'aspirante' => $aspirante];
    }

    public function test_admin_puede_crear_oferta_con_pagos_a_cuotas(): void
    {
        $this->crearAdminAutenticado();

        $docente = Docente::firstOrCreate(
            ['numero_documento' => '1118999888'],
            [
                'nombres_apellidos' => 'Prof. Experto Finanzas',
                'telefono' => '3151112233',
                'valor_hora_base' => 60000,
                'activo' => true,
            ]
        );

        $periodo = PeriodoAcademico::firstOrCreate(
            ['anio' => 2026, 'periodo' => 1],
            ['activo' => true]
        );

        $tipoIns = TipoInscripcion::firstOrCreate(['nombre' => 'Finanzas']);

        $payload = [
            'categoria_id' => 1,
            'tipo_inscripcion_id' => $tipoIns->tipo_inscripcion_id,
            'nombre' => 'Diplomado en Gestión Financiera y Riesgos',
            'descripcion' => 'Programa modular con opción de pago en cuotas',
            'modalidad' => 'Virtual',
            'intensidad_horaria' => 40,
            'precio_base' => 600000,
            'permite_cuotas' => true,
            'max_cuotas' => 3,
            'recaudacion_minima' => 2400000,
            'periodo_academico_id' => $periodo->periodo_academico_id,
            'fecha_apertura' => now()->toDateString(),
            'fecha_cierre_inscripciones' => now()->addDays(20)->toDateString(),
            'fecha_inicio' => now()->addDays(30)->toDateString(),
            'fecha_fin' => now()->addDays(70)->toDateString(),
            'cupo_maximo' => 25,
            'estado_oferta_id' => 1,
            'docentes' => [
                [
                    'docente_id' => $docente->docente_id,
                    'area_materia' => 'Módulo General',
                    'horas_asignadas' => 40,
                    'valor_hora' => 60000,
                ]
            ],
        ];

        $response = $this->postJson('/api/admin/ofertas', $payload);

        $response->assertStatus(201)
            ->assertJsonPath('data.permite_cuotas', true)
            ->assertJsonPath('data.max_cuotas', 3);

        $this->assertDatabaseHas('tbl_ofertas_academicas', [
            'nombre' => 'Diplomado en Gestión Financiera y Riesgos',
            'permite_cuotas' => true,
            'max_cuotas' => 3,
        ]);
    }

    public function test_inscripcion_con_descuento_institucional_crea_snapshot_y_plan_de_cuotas(): void
    {
        $aspiranteData = $this->crearAspiranteEstudianteAutenticado();
        Descuento::where('tipo_aspirante_id', $aspiranteData['aspirante']->tipo_aspirante_id)
            ->update(['porcentaje' => 20.00, 'activo' => true]);

        $periodo = PeriodoAcademico::firstOrCreate(['anio' => 2026, 'periodo' => 1], ['activo' => true]);
        $tipoIns = TipoInscripcion::firstOrCreate(['nombre' => 'Tecnología']);

        $oferta = OfertaAcademica::create([
            'categoria_id' => 1,
            'tipo_inscripcion_id' => $tipoIns->tipo_inscripcion_id,
            'nombre' => 'Curso de Arquitectura de Microservicios',
            'descripcion' => 'Desarrollo en la nube',
            'modalidad' => 'Virtual',
            'intensidad_horaria' => 50,
            'precio_base' => 500000.00,
            'permite_cuotas' => true,
            'max_cuotas' => 2,
            'recaudacion_minima' => 2500000.00,
            'periodo_academico_id' => $periodo->periodo_academico_id,
            'fecha_apertura' => now()->toDateString(),
            'fecha_cierre_inscripciones' => now()->addDays(15)->toDateString(),
            'fecha_inicio' => now()->addDays(20)->toDateString(),
            'fecha_fin' => now()->addDays(60)->toDateString(),
            'cupo_maximo' => 30,
            'minimo_inscritos' => 5,
            'estado_oferta_id' => 1,
        ]);

        $fileDoc = UploadedFile::fake()->create('documento_identidad.pdf', 500, 'application/pdf');
        $fileFicha = UploadedFile::fake()->create('ficha_inscripcion.pdf', 500, 'application/pdf');
        $filePago = UploadedFile::fake()->create('comprobante_cuota1.pdf', 500, 'application/pdf');

        $payload = [
            'oferta_academica_id' => $oferta->oferta_academica_id,
            'es_menor_edad' => '0',
            'modalidad_pago' => 'cuotas',
            'numero_cuotas' => 2,
            'documento_identidad' => $fileDoc,
            'ficha_inscripcion' => $fileFicha,
            'comprobante_pago' => $filePago,
        ];

        $response = $this->postJson('/api/inscripciones', $payload);

        $response->assertStatus(201)
            ->assertJsonPath('status', 'success');

        $inscripcionId = $response->json('data.inscripcion_id');

        // Validar Snapshot Financiero Inmutable
        // Precio base: 500.000, Descuento 20%: 100.000, Total a pagar: 400.000
        $this->assertDatabaseHas('tbl_liquidaciones_inscripcion', [
            'inscripcion_id' => $inscripcionId,
            'valor_base' => '500000.00',
            'porcentaje_aplicado' => '20.00',
            'valor_descuento' => '100000.00',
            'total_a_pagar' => '400000.00',
            'modalidad_pago' => 'cuotas',
        ]);

        // Validar que se crearon 2 cuotas de $200.000 cada una
        $cuotas = CuotaInscripcion::whereHas('liquidacion', function ($q) use ($inscripcionId) {
            $q->where('inscripcion_id', $inscripcionId);
        })->orderBy('numero_cuota', 'asc')->get();

        $this->assertCount(2, $cuotas);

        // Cuota 1: En revisión y con comprobante
        $this->assertEquals(1, $cuotas[0]->numero_cuota);
        $this->assertEquals('200000.00', $cuotas[0]->valor_esperado);
        $this->assertEquals('en_revision', $cuotas[0]->estado_pago);
        $this->assertNotNull($cuotas[0]->comprobante_documento_id);

        // Cuota 2: Pendiente para pago posterior
        $this->assertEquals(2, $cuotas[1]->numero_cuota);
        $this->assertEquals('200000.00', $cuotas[1]->valor_esperado);
        $this->assertEquals('pendiente', $cuotas[1]->estado_pago);
        $this->assertNull($cuotas[1]->comprobante_documento_id);
    }

    public function test_flujo_completo_cuotas_aprobacion_y_pago_subsecuente(): void
    {
        $aspiranteData = $this->crearAspiranteEstudianteAutenticado();

        $periodo = PeriodoAcademico::firstOrCreate(['anio' => 2026, 'periodo' => 1], ['activo' => true]);
        $tipoIns = TipoInscripcion::firstOrCreate(['nombre' => 'Tecnología']);

        $oferta = OfertaAcademica::create([
            'categoria_id' => 1,
            'tipo_inscripcion_id' => $tipoIns->tipo_inscripcion_id,
            'nombre' => 'Diplomado en Inteligencia Artificial Aplicada',
            'descripcion' => 'Machine Learning y Deep Learning',
            'modalidad' => 'Virtual',
            'intensidad_horaria' => 60,
            'precio_base' => 600000.00,
            'permite_cuotas' => true,
            'max_cuotas' => 2,
            'recaudacion_minima' => 2400000.00,
            'periodo_academico_id' => $periodo->periodo_academico_id,
            'fecha_apertura' => now()->toDateString(),
            'fecha_cierre_inscripciones' => now()->addDays(15)->toDateString(),
            'fecha_inicio' => now()->addDays(20)->toDateString(),
            'fecha_fin' => now()->addDays(60)->toDateString(),
            'cupo_maximo' => 30,
            'minimo_inscritos' => 4,
            'estado_oferta_id' => 1,
        ]);

        $fileDoc = UploadedFile::fake()->create('doc_identidad.pdf', 400, 'application/pdf');
        $fileFicha = UploadedFile::fake()->create('ficha.pdf', 400, 'application/pdf');
        $filePago = UploadedFile::fake()->create('pago_c1.pdf', 400, 'application/pdf');

        $resIns = $this->postJson('/api/inscripciones', [
            'oferta_academica_id' => $oferta->oferta_academica_id,
            'modalidad_pago' => 'cuotas',
            'numero_cuotas' => 2,
            'documento_identidad' => $fileDoc,
            'ficha_inscripcion' => $fileFicha,
            'comprobante_pago' => $filePago,
        ]);

        $resIns->assertStatus(201);
        $insId = $resIns->json('data.inscripcion_id');

        // 1. Admin revisa comprobante de Cuota 1 y digita el valor consignado real
        $this->crearAdminAutenticado();

        $inscripcion = Inscripcion::with(['documentos', 'liquidacion.cuotas'])->findOrFail($insId);
        $docsPayload = $inscripcion->documentos->map(fn($d) => [
            'documento_inscripcion_id' => $d->documento_inscripcion_id,
            'estado' => 'valido',
        ])->toArray();

        // 600.000 - 20% = 480.000 / 2 = 240.000 por cuota
        $resAprobar = $this->patchJson("/api/admin/inscripciones/{$insId}/cambiar-estado", [
            'nuevo_estado' => 'aprobada',
            'valor_confirmado' => 240000.00,
            'documentos' => $docsPayload,
        ]);

        $resAprobar->assertStatus(200);

        // Cuota 1 debe haber quedado pagada con valor confirmado
        $cuota1 = CuotaInscripcion::whereHas('liquidacion', fn($q) => $q->where('inscripcion_id', $insId))
            ->where('numero_cuota', 1)
            ->first();

        $this->assertEquals('pagada', $cuota1->estado_pago);
        $this->assertEquals('240000.00', $cuota1->valor_confirmado);

        // 2. Aspirante entra a Mis Inscripciones y sube comprobante para Cuota 2
        Sanctum::actingAs($aspiranteData['usuario'], ['*']);

        $cuota2 = CuotaInscripcion::whereHas('liquidacion', fn($q) => $q->where('inscripcion_id', $insId))
            ->where('numero_cuota', 2)
            ->first();

        $fileCuota2 = UploadedFile::fake()->create('pago_cuota_2.pdf', 400, 'application/pdf');

        $resSubirCuota2 = $this->postJson("/api/mis-inscripciones/{$insId}/cuotas/{$cuota2->cuota_id}/subir-comprobante", [
            'comprobante' => $fileCuota2,
        ]);

        $resSubirCuota2->assertStatus(200);

        // Cuota 2 debe haber pasado a 'en_revision'
        $cuota2->refresh();
        $this->assertEquals('en_revision', $cuota2->estado_pago);
        $this->assertNotNull($cuota2->comprobante_documento_id);

        // 3. Admin valida el comprobante de Cuota 2 y confirma el pago
        $this->crearAdminAutenticado();

        $resConfirmarCuota2 = $this->postJson("/api/admin/inscripciones/{$insId}/cuotas/{$cuota2->cuota_id}/confirmar-pago", [
            'accion' => 'aprobar',
            'valor_confirmado' => 240000.00,
        ]);

        $resConfirmarCuota2->assertStatus(200);

        $cuota2->refresh();
        $this->assertEquals('pagada', $cuota2->estado_pago);
        $this->assertEquals('240000.00', $cuota2->valor_confirmado);
    }

    public function test_admin_puede_actualizar_descuento_institucional(): void
    {
        $this->crearAdminAutenticado();

        $descuento = Descuento::firstOrCreate(
            ['tipo_aspirante_id' => 2],
            [
                'nombre' => 'Descuento Egresado Univalle',
                'porcentaje' => 15.00,
                'activo' => true,
            ]
        );

        $res = $this->putJson("/api/admin/parametros/descuentos/{$descuento->descuento_id}", [
            'porcentaje' => 18.50,
            'nombre' => 'Descuento Egresado Graduado Univalle',
            'activo' => true,
        ]);

        $res->assertStatus(200)
            ->assertJsonPath('data.porcentaje', '18.50');

        $this->assertDatabaseHas('tbl_descuentos', [
            'descuento_id' => $descuento->descuento_id,
            'porcentaje' => '18.50',
        ]);
    }
}
