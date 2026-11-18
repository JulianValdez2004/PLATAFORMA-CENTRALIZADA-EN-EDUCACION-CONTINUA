<?php

namespace Tests\Feature;

use App\Models\Administrador;
use App\Models\Docente;
use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminDocentesTest extends TestCase
{
    use DatabaseTransactions;

    private function crearAdminAutenticado(): Usuario
    {
        $rolAdmin = Rol::firstOrCreate(['rol_id' => 1], ['nombre' => 'superadmin']);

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
            'nombres' => 'Admin',
            'apellidos' => 'Prueba',
            'telefono' => '3151234567',
            'cargo' => 'Coordinador',
            'creado_en' => now(),
        ]);

        Sanctum::actingAs($usuario, ['administrador']);

        return $usuario;
    }

    public function test_admin_puede_listar_docentes_con_metricas(): void
    {
        $this->crearAdminAutenticado();

        $response = $this->getJson('/api/admin/docentes');

        $response->assertOk()
            ->assertJsonStructure([
                'status',
                'data' => [
                    '*' => [
                        'docente_id',
                        'numero_documento',
                        'nombres_apellidos',
                        'correo',
                        'telefono',
                        'valor_hora_base',
                        'estado',
                        'ofertas_count',
                    ],
                ],
                'metricas' => [
                    'total',
                    'activos',
                    'inhabilitados',
                    'promedio_hora',
                    'con_ofertas',
                ],
            ]);
    }

    public function test_admin_puede_crear_nuevo_docente(): void
    {
        $this->crearAdminAutenticado();

        $docNum = 'DOC_' . Str::random(8);
        $payload = [
            'numero_documento' => $docNum,
            'nombres_apellidos' => 'Profesor de Prueba Univalle',
            'correo' => "docente.{$docNum}@correounivalle.edu.co",
            'telefono' => '3209876543',
            'valor_hora_base' => 68000.00,
            'area_especialidad' => 'Inteligencia Artificial y Datos',
            'estado' => 'activo',
        ];

        $response = $this->postJson('/api/admin/docentes', $payload);

        $response->assertStatus(201)
            ->assertJson([
                'status' => 'success',
                'data' => [
                    'numero_documento' => $docNum,
                    'nombres_apellidos' => 'Profesor de Prueba Univalle',
                    'estado' => 'activo',
                ],
            ]);

        $this->assertDatabaseHas('tbl_docentes', [
            'numero_documento' => $docNum,
            'nombres_apellidos' => 'Profesor de Prueba Univalle',
        ]);
    }

    public function test_admin_puede_editar_docente_existente(): void
    {
        $this->crearAdminAutenticado();

        $docNum = 'DOC_' . Str::random(8);
        $docente = Docente::create([
            'numero_documento' => $docNum,
            'nombres_apellidos' => 'Docente Inicial',
            'correo' => 'inicial@correounivalle.edu.co',
            'telefono' => '3111111111',
            'valor_hora_base' => 50000.00,
            'area_especialidad' => 'Fundamentos',
            'estado' => 'activo',
        ]);

        $updatePayload = [
            'numero_documento' => $docNum,
            'nombres_apellidos' => 'Docente Actualizado Nombre',
            'correo' => 'actualizado@correounivalle.edu.co',
            'telefono' => '3222222222',
            'valor_hora_base' => 75000.00,
            'area_especialidad' => 'Arquitectura de Software',
            'estado' => 'activo',
        ];

        $response = $this->putJson("/api/admin/docentes/{$docente->docente_id}", $updatePayload);

        $response->assertOk()
            ->assertJson([
                'status' => 'success',
                'data' => [
                    'nombres_apellidos' => 'Docente Actualizado Nombre',
                ],
            ]);

        $this->assertDatabaseHas('tbl_docentes', [
            'docente_id' => $docente->docente_id,
            'nombres_apellidos' => 'Docente Actualizado Nombre',
        ]);
    }

    public function test_admin_puede_inhabilitar_y_habilitar_docente(): void
    {
        $this->crearAdminAutenticado();

        $docNum = 'DOC_' . Str::random(8);
        $docente = Docente::create([
            'numero_documento' => $docNum,
            'nombres_apellidos' => 'Docente Para Inhabilitar',
            'correo' => 'toggle@correounivalle.edu.co',
            'telefono' => '3123456789',
            'valor_hora_base' => 60000.00,
            'estado' => 'activo',
        ]);

        // Inhabilitar
        $responseInhabilitar = $this->patchJson("/api/admin/docentes/{$docente->docente_id}/toggle-estado");
        $responseInhabilitar->assertOk()
            ->assertJson([
                'status' => 'success',
                'nuevo_estado' => 'inactivo',
            ]);

        $this->assertDatabaseHas('tbl_docentes', [
            'docente_id' => $docente->docente_id,
            'estado' => 'inactivo',
        ]);

        // Habilitar nuevamente
        $responseHabilitar = $this->patchJson("/api/admin/docentes/{$docente->docente_id}/toggle-estado");
        $responseHabilitar->assertOk()
            ->assertJson([
                'status' => 'success',
                'nuevo_estado' => 'activo',
            ]);

        $this->assertDatabaseHas('tbl_docentes', [
            'docente_id' => $docente->docente_id,
            'estado' => 'activo',
        ]);
    }

    public function test_admin_puede_obtener_metricas_resumen_con_recaudo_y_pago_docentes(): void
    {
        $this->crearAdminAutenticado();

        $response = $this->getJson('/api/admin/resumen/metricas?periodo=2026-1');

        $response->assertOk()
            ->assertJsonStructure([
                'status',
                'periodo',
                'metricas' => [
                    'cursos_activos',
                    'total_aspirantes',
                    'recaudo_periodo',
                    'pago_docentes',
                    'inscripciones_aprobadas',
                    'total_cupos',
                    'cupos_disponibles',
                ],
                'cursos',
            ]);
    }
}
