<?php

namespace Tests\Feature;

use App\Models\Administrador;
use App\Models\Monitor;
use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminUsuariosTest extends TestCase
{
    use DatabaseTransactions;
    private function crearAdminAutenticado(): Usuario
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
            'nombres' => 'Super',
            'apellidos' => 'Administrador',
            'telefono' => '3151234567',
            'cargo' => 'Jefe de Sistemas',
            'creado_en' => now(),
        ]);

        Sanctum::actingAs($usuario, ['administrador']);

        return $usuario;
    }

    public function test_listar_usuarios_requiere_autenticacion(): void
    {
        $response = $this->getJson('/api/admin/usuarios');
        $response->assertStatus(401);
    }

    public function test_admin_puede_listar_usuarios_y_excluye_aspirantes(): void
    {
        $this->crearAdminAutenticado();

        $response = $this->getJson('/api/admin/usuarios');
        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'usuario_id',
                        'correo',
                        'rol',
                        'nombres',
                        'apellidos',
                        'nombre_completo',
                        'telefono',
                        'cargo',
                        'es_estudiante',
                    ]
                ],
                'metricas' => [
                    'total',
                    'administradores',
                    'monitores',
                    'monitores_estudiantes',
                ]
            ]);

        // Verificar que ningún usuario retornado sea aspirante
        $data = $response->json('data');
        foreach ($data as $item) {
            $this->assertNotEquals('aspirante', $item['rol']);
        }
    }

    public function test_crear_administrador_exitoso(): void
    {
        $this->crearAdminAutenticado();
        $random = strtolower(Str::random(5));

        $payload = [
            'rol' => 'administrador',
            'nombres' => 'Gonzalo',
            'apellidos' => 'Ramírez Ospina',
            'correo' => "gonzalo.{$random}@correounivalle.edu.co",
            'telefono' => '3189998877',
            'password' => 'Secreta2026*',
            'cargo' => 'Coordinador Académico',
        ];

        $response = $this->postJson('/api/admin/usuarios', $payload);

        $response->assertStatus(201)
            ->assertJsonPath('usuario.rol', 'administrador')
            ->assertJsonPath('usuario.nombres', 'Gonzalo')
            ->assertJsonPath('usuario.cargo', 'Coordinador Académico');

        $this->assertDatabaseHas('usuarios', [
            'correo' => "gonzalo.{$random}@correounivalle.edu.co",
        ]);

        $this->assertDatabaseHas('tbl_administradores', [
            'nombres' => 'Gonzalo',
            'cargo' => 'Coordinador Académico',
        ]);
    }

    public function test_crear_monitor_estudiante_exitoso(): void
    {
        $this->crearAdminAutenticado();
        $random = strtolower(Str::random(5));
        $codigoEstudiante = '202' . rand(100000, 999999);

        $payload = [
            'rol' => 'monitor',
            'nombres' => 'Valentina',
            'apellidos' => 'Ríos Mendoza',
            'correo' => "valentina.{$random}@correounivalle.edu.co",
            'telefono' => '3101112233',
            'password' => 'Monitor2026*',
            'es_estudiante' => true,
            'carrera' => 'Tecnología en Desarrollo de Software',
            'codigo_estudiante' => $codigoEstudiante,
            'semestre_actual' => 5,
        ];

        $response = $this->postJson('/api/admin/usuarios', $payload);

        $response->assertStatus(201)
            ->assertJsonPath('usuario.rol', 'monitor')
            ->assertJsonPath('usuario.es_estudiante', true)
            ->assertJsonPath('usuario.codigo_estudiante', $codigoEstudiante)
            ->assertJsonPath('usuario.semestre_actual', 5);

        $this->assertDatabaseHas('tbl_monitores', [
            'nombres' => 'Valentina',
            'codigo_estudiante' => $codigoEstudiante,
        ]);
    }

    public function test_rechaza_datos_no_numericos_en_telefono_o_codigo(): void
    {
        $this->crearAdminAutenticado();
        $random = Str::random(5);

        $payload = [
            'rol' => 'monitor',
            'nombres' => 'Pedro',
            'apellidos' => 'Pérez',
            'correo' => "pedro.{$random}@correounivalle.edu.co",
            'telefono' => '310-ABCD-123', // INVÁLIDO
            'password' => 'Monitor2026*',
            'es_estudiante' => true,
            'carrera' => 'Ingeniería',
            'codigo_estudiante' => 'COD-9988', // INVÁLIDO
            'semestre_actual' => 3,
        ];

        $response = $this->postJson('/api/admin/usuarios', $payload);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['telefono', 'codigo_estudiante']);
    }

    public function test_actualizar_usuario_existente(): void
    {
        $this->crearAdminAutenticado();
        $random = strtolower(Str::random(5));

        // 1. Crear monitor inicial
        $createRes = $this->postJson('/api/admin/usuarios', [
            'rol' => 'monitor',
            'nombres' => 'Original',
            'apellidos' => 'Apellido',
            'correo' => "edit.{$random}@correounivalle.edu.co",
            'telefono' => '3110001122',
            'password' => 'Monitor2026*',
            'es_estudiante' => false,
        ]);
        $createRes->assertStatus(201);
        $userId = $createRes->json('usuario.usuario_id');

        // 2. Actualizar datos (convertir a estudiante con nueva info)
        $nuevoCodigo = '202' . rand(100000, 999999);
        $updateRes = $this->putJson("/api/admin/usuarios/{$userId}", [
            'nombres' => 'Actualizado',
            'apellidos' => 'Modificado',
            'correo' => "edit.{$random}@correounivalle.edu.co",
            'telefono' => '3129998877',
            'es_estudiante' => true,
            'carrera' => 'Tecnología en Desarrollo de Software',
            'codigo_estudiante' => $nuevoCodigo,
            'semestre_actual' => 4,
        ]);

        $updateRes->assertStatus(200)
            ->assertJsonPath('usuario.nombres', 'Actualizado')
            ->assertJsonPath('usuario.apellidos', 'Modificado')
            ->assertJsonPath('usuario.es_estudiante', true);

        $this->assertDatabaseHas('tbl_monitores', [
            'usuario_id' => $userId,
            'nombres' => 'Actualizado',
            'codigo_estudiante' => $nuevoCodigo,
        ]);
    }

    public function test_bloquear_y_desbloquear_usuario_toggle_estado(): void
    {
        $admin = $this->crearAdminAutenticado();
        $random = strtolower(Str::random(5));

        // 1. Crear usuario a bloquear
        $createRes = $this->postJson('/api/admin/usuarios', [
            'rol' => 'monitor',
            'nombres' => 'Usuario',
            'apellidos' => 'Bloqueable',
            'correo' => "block.{$random}@correounivalle.edu.co",
            'telefono' => '3119990011',
            'password' => 'Pass2026*',
            'es_estudiante' => false,
        ]);
        $createRes->assertStatus(201);
        $userId = $createRes->json('usuario.usuario_id');

        // 2. Intentar bloquear la propia cuenta admin activa -> debe ser 403
        $selfBlock = $this->patchJson("/api/admin/usuarios/{$admin->usuario_id}/toggle-estado");
        $selfBlock->assertStatus(403);

        // 3. Bloquear al monitor -> debe pasar a inactivo
        $blockRes = $this->patchJson("/api/admin/usuarios/{$userId}/toggle-estado");
        $blockRes->assertStatus(200)
            ->assertJsonPath('estado_cuenta', 'inactivo');

        $this->assertDatabaseHas('usuarios', [
            'usuario_id' => $userId,
            'estado_cuenta' => 'inactivo',
        ]);

        // 4. Desbloquear al monitor -> debe pasar a activo
        $unblockRes = $this->patchJson("/api/admin/usuarios/{$userId}/toggle-estado");
        $unblockRes->assertStatus(200)
            ->assertJsonPath('estado_cuenta', 'activo');

        $this->assertDatabaseHas('usuarios', [
            'usuario_id' => $userId,
            'estado_cuenta' => 'activo',
        ]);
    }
}
