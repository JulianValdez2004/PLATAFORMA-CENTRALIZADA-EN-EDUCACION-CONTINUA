<?php

namespace Tests\Feature;

use App\Models\Administrador;
use App\Models\OfertaAcademica;
use App\Models\PeriodoAcademico;
use App\Models\Rol;
use App\Models\TipoInscripcion;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use App\Services\GoogleDriveService;
use Tests\TestCase;

class AdminParametrosAcademicosTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (config('database.default') === 'pgsql') {
            \Illuminate\Support\Facades\DB::statement("SELECT setval(pg_get_serial_sequence('tbl_periodos_academicos', 'periodo_academico_id'), coalesce(max(periodo_academico_id), 1)) FROM tbl_periodos_academicos;");
            \Illuminate\Support\Facades\DB::statement("SELECT setval(pg_get_serial_sequence('tbl_tipos_inscripciones', 'tipo_inscripcion_id'), coalesce(max(tipo_inscripcion_id), 1)) FROM tbl_tipos_inscripciones;");
        }

        // Mock de GoogleDriveService para evitar llamadas externas durante tests
        $mockDrive = \Mockery::mock(GoogleDriveService::class);
        $mockDrive->shouldReceive('obtenerOCrearCarpetaPeriodo')->andReturn('mock_folder_periodo_id');
        $this->app->instance(GoogleDriveService::class, $mockDrive);
    }

    private function crearAdminAutenticado(): Usuario
    {
        $rolAdmin = Rol::firstOrCreate(['rol_id' => 1], ['nombre' => 'superadmin']);

        $random = Str::random(6);
        $usuario = Usuario::create([
            'rol_id' => $rolAdmin->rol_id,
            'nombre_usuario' => "admin.param.{$random}",
            'correo' => "admin.param.{$random}@correounivalle.edu.co",
            'password_hash' => Hash::make('AdminPass123*'),
            'estado_cuenta' => 'activo',
            'creado_en' => now(),
        ]);

        Administrador::create([
            'usuario_id' => $usuario->usuario_id,
            'nombres' => 'Admin',
            'apellidos' => 'Parametros',
            'telefono' => '3151234567',
            'cargo' => 'Coordinador',
            'creado_en' => now(),
        ]);

        Sanctum::actingAs($usuario, ['*']);

        return $usuario;
    }

    public function test_admin_puede_listar_periodos_academicos_con_metricas(): void
    {
        $this->crearAdminAutenticado();

        $response = $this->getJson('/api/admin/parametros/periodos');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    '*' => [
                        'periodo_academico_id',
                        'anio',
                        'periodo',
                        'codigo',
                        'activo',
                        'ofertas_count',
                    ]
                ],
                'metricas' => [
                    'total',
                    'activos',
                    'inactivos',
                ]
            ]);
    }

    public function test_admin_puede_crear_nuevo_periodo_academico(): void
    {
        $this->crearAdminAutenticado();

        $payload = [
            'anio' => 2035,
            'periodo' => 1,
            'activo' => true,
            'fecha_inicio' => '2035-02-01',
            'fecha_fin' => '2035-06-30',
            'observaciones' => 'Periodo de prueba automatizada',
        ];

        $response = $this->postJson('/api/admin/parametros/periodos', $payload);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
            ]);

        $this->assertDatabaseHas('tbl_periodos_academicos', [
            'anio' => 2035,
            'periodo' => 1,
            'activo' => true,
        ]);
    }

    public function test_admin_no_puede_duplicar_periodo_academico(): void
    {
        $this->crearAdminAutenticado();

        // 2026-1 ya existe en las semillas
        $payload = [
            'anio' => 2026,
            'periodo' => 1,
        ];

        $response = $this->postJson('/api/admin/parametros/periodos', $payload);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
            ]);
    }

    public function test_admin_puede_alternar_estado_periodo_academico(): void
    {
        $this->crearAdminAutenticado();

        $periodo = PeriodoAcademico::firstOrCreate(
            ['anio' => 2038, 'periodo' => 2],
            ['activo' => true]
        );

        $response = $this->patchJson("/api/admin/parametros/periodos/{$periodo->periodo_academico_id}/toggle-estado");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        $this->assertDatabaseHas('tbl_periodos_academicos', [
            'periodo_academico_id' => $periodo->periodo_academico_id,
            'activo' => false,
        ]);
    }

    public function test_admin_puede_listar_y_crear_areas_de_filtrado(): void
    {
        $this->crearAdminAutenticado();

        $responseList = $this->getJson('/api/admin/parametros/areas');
        $responseList->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data',
                'metricas',
            ]);

        $random = Str::random(5);
        $payload = [
            'nombre' => "Área Test {$random}",
            'descripcion' => 'Descripción de área de prueba',
            'color' => '#0284C7',
            'activo' => true,
        ];

        $responseCreate = $this->postJson('/api/admin/parametros/areas', $payload);

        $responseCreate->assertStatus(201)
            ->assertJson([
                'success' => true,
            ]);

        $this->assertDatabaseHas('tbl_tipos_inscripciones', [
            'nombre' => "Área Test {$random}",
            'color' => '#0284C7',
        ]);
    }

    public function test_admin_puede_alternar_visibilidad_area_de_filtrado(): void
    {
        $this->crearAdminAutenticado();

        $area = TipoInscripcion::create([
            'nombre' => 'Área Toggle ' . Str::random(5),
            'activo' => true,
        ]);

        $response = $this->patchJson("/api/admin/parametros/areas/{$area->tipo_inscripcion_id}/toggle-estado");

        $response->assertStatus(200);

        $this->assertDatabaseHas('tbl_tipos_inscripciones', [
            'tipo_inscripcion_id' => $area->tipo_inscripcion_id,
            'activo' => false,
        ]);
    }
}
