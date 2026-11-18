<?php

namespace Tests\Feature;

use App\Models\Administrador;
use App\Models\Aspirante;
use App\Models\CarreraUnivalle;
use App\Models\InformacionAspiranteUnivalle;
use App\Models\InformacionLaboral;
use App\Models\Rol;
use App\Models\TipoAspirante;
use App\Models\TipoDocumentoIdentidad;
use App\Models\Usuario;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminAspirantesTest extends TestCase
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

    private function crearAspirante(
        string $nombre,
        string $apellido,
        string $ciudad = 'Palmira',
        int $tipoAspiranteId = 1,
        string $estadoCuenta = 'activo',
        ?int $carreraId = null
    ): Aspirante {
        $rolAspirante = Rol::firstOrCreate(['rol_id' => 6], ['nombre' => 'aspirante']);
        $tipoDoc = TipoDocumentoIdentidad::firstOrCreate(['tipo_documento_id' => 1], ['nombre' => 'Cédula de Ciudadanía (CC)']);

        $random = Str::random(6);
        $usuario = Usuario::create([
            'rol_id' => $rolAspirante->rol_id,
            'nombre_usuario' => "asp.{$random}",
            'correo' => "asp.{$random}@univalle.edu.co",
            'password_hash' => Hash::make('AspirantePass123*'),
            'estado_cuenta' => $estadoCuenta,
            'creado_en' => now(),
        ]);

        $aspirante = Aspirante::create([
            'usuario_id' => $usuario->usuario_id,
            'tipo_aspirante_id' => $tipoAspiranteId,
            'tipo_documento_id' => $tipoDoc->tipo_documento_id,
            'numero_documento' => (string) rand(100000000, 999999999),
            'nombres' => $nombre,
            'apellidos' => $apellido,
            'fecha_nacimiento' => '2000-05-15',
            'ciudad' => $ciudad,
            'genero' => 'Masculino',
        ]);

        if ($carreraId) {
            InformacionAspiranteUnivalle::create([
                'aspirante_id' => $aspirante->aspirante_id,
                'carrera_id' => $carreraId,
            ]);
        }

        return $aspirante;
    }

    public function test_listar_aspirantes_requiere_autenticacion(): void
    {
        $response = $this->getJson('/api/admin/aspirantes');
        $response->assertStatus(401);
    }

    public function test_admin_puede_listar_aspirantes_con_metricas_completas(): void
    {
        $this->crearAdminAutenticado();

        $carrera = CarreraUnivalle::firstOrCreate(
            ['codigo' => '3743'],
            ['nombre' => 'Tecnología en Sistemas de Información']
        );

        $this->crearAspirante('Carlos', 'Paredes', 'Palmira', 1, 'activo', $carrera->carrera_id);
        $this->crearAspirante('Maria', 'Gomez', 'Cali', 2, 'activo');
        $this->crearAspirante('Andres', 'Ruiz', 'Buga', 4, 'bloqueado');

        $response = $this->getJson('/api/admin/aspirantes');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'metricas' => [
                    'total',
                    'estudiantes',
                    'egresados',
                    'externos',
                    'inhabilitados',
                ],
                'total_filtrados',
                'catalogos_filtros' => [
                    'tipos',
                    'ciudades',
                    'carreras',
                ],
                'data' => [
                    '*' => [
                        'aspirante_id',
                        'usuario_id',
                        'numero_documento',
                        'nombres',
                        'apellidos',
                        'nombres_apellidos',
                        'correo',
                        'estado_cuenta',
                        'ciudad',
                        'tipo_aspirante',
                        'categoria_tipo',
                    ],
                ],
            ]);

        $metricas = $response->json('metricas');
        $this->assertGreaterThanOrEqual(3, $metricas['total']);
        $this->assertGreaterThanOrEqual(1, $metricas['estudiantes']);
        $this->assertGreaterThanOrEqual(1, $metricas['egresados']);
        $this->assertGreaterThanOrEqual(1, $metricas['externos']);
        $this->assertGreaterThanOrEqual(1, $metricas['inhabilitados']);
    }

    public function test_filtrar_aspirantes_por_tipo(): void
    {
        $this->crearAdminAutenticado();

        $responseEstudiantes = $this->getJson('/api/admin/aspirantes?tipo_aspirante_id=estudiantes');
        $responseEstudiantes->assertStatus(200);

        foreach ($responseEstudiantes->json('data') as $asp) {
            $this->assertEquals('estudiantes', $asp['categoria_tipo']);
        }
    }

    public function test_filtrar_aspirantes_por_ciudad(): void
    {
        $this->crearAdminAutenticado();

        $ciudadUnica = 'Cartago';
        $this->crearAspirante('Felipe', 'Hernandez', $ciudadUnica, 1);

        $response = $this->getJson('/api/admin/aspirantes?ciudad=Cartago');
        $response->assertStatus(200);

        $datos = $response->json('data');
        $this->assertNotEmpty($datos);
        foreach ($datos as $asp) {
            $this->assertEquals('Cartago', $asp['ciudad']);
        }
    }

    public function test_filtrar_aspirantes_por_carrera(): void
    {
        $this->crearAdminAutenticado();

        $carrera = CarreraUnivalle::firstOrCreate(
            ['codigo' => '3841'],
            ['nombre' => 'Administración de Empresas Palmira']
        );

        $this->crearAspirante('Daniela', 'Ospina', 'Palmira', 1, 'activo', $carrera->carrera_id);

        $response = $this->getJson('/api/admin/aspirantes?carrera_id=' . $carrera->carrera_id);
        $response->assertStatus(200);

        $datos = $response->json('data');
        $this->assertNotEmpty($datos);
        foreach ($datos as $asp) {
            $this->assertEquals($carrera->carrera_id, $asp['carrera_id']);
        }
    }

    public function test_filtrar_aspirantes_por_busqueda(): void
    {
        $this->crearAdminAutenticado();

        $nombreUnico = 'Zulma_' . Str::random(10);
        $this->crearAspirante($nombreUnico, 'Lopez', 'Palmira', 1);

        $response = $this->getJson('/api/admin/aspirantes?q=' . $nombreUnico);
        $response->assertStatus(200);

        $datos = $response->json('data');
        $this->assertCount(1, $datos);
        $this->assertEquals($nombreUnico, $datos[0]['nombres']);
    }

    public function test_ver_detalle_aspirante(): void
    {
        $this->crearAdminAutenticado();

        $asp = $this->crearAspirante('Diana', 'Beltran', 'Palmira', 1);

        $response = $this->getJson('/api/admin/aspirantes/' . $asp->aspirante_id);
        $response->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.aspirante_id', $asp->aspirante_id)
            ->assertJsonPath('data.nombres', 'Diana');
    }

    public function test_toggle_estado_cuenta_aspirante(): void
    {
        $this->crearAdminAutenticado();

        $asp = $this->crearAspirante('Julian', 'Inhabilitable', 'Palmira', 1, 'activo');

        // Toggle a bloqueado / inhabilitado
        $responseBloquear = $this->patchJson("/api/admin/aspirantes/{$asp->aspirante_id}/toggle-estado");
        $responseBloquear->assertStatus(200)
            ->assertJsonPath('nuevo_estado', 'bloqueado');

        $this->assertEquals('bloqueado', $asp->usuario->fresh()->estado_cuenta);

        // Toggle de regreso a activo
        $responseActivar = $this->patchJson("/api/admin/aspirantes/{$asp->aspirante_id}/toggle-estado");
        $responseActivar->assertStatus(200)
            ->assertJsonPath('nuevo_estado', 'activo');

        $this->assertEquals('activo', $asp->usuario->fresh()->estado_cuenta);
    }
}
