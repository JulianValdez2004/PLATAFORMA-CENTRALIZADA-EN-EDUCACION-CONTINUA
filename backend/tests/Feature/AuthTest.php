<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    public function test_login_exitoso_administrador(): void
    {
        $response = $this->postJson('/api/auth/login', [
            'login' => 'admin.palmira',
            'password' => 'AdminUnivalle2026*',
            'rol' => 'administrador',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'mensaje',
                'access_token',
                'token_type',
                'usuario' => [
                    'usuario_id',
                    'nombre_usuario',
                    'nombres_apellidos',
                    'correo',
                    'rol',
                    'perfil_activo',
                    'administrador',
                ],
            ]);

        $this->assertEquals('Andrea Martínez', $response->json('usuario.nombres_apellidos'));
        $this->assertEquals('Coordinadora de Educación Continua', $response->json('usuario.administrador.cargo'));
    }

    public function test_login_exitoso_monitor_carga_perfil_monitor(): void
    {
        $response = $this->postJson('/api/auth/login', [
            'login' => 'monitor.palmira',
            'password' => 'MonitorUnivalle2026*',
            'rol' => 'monitor',
        ]);

        $response->assertStatus(200);
        $this->assertEquals('Carlos Andrés Reyes López', $response->json('usuario.nombres_apellidos'));
        $this->assertTrue($response->json('usuario.monitor.es_estudiante'));
        $this->assertEquals('202324501', $response->json('usuario.monitor.codigo_estudiante'));
        $this->assertEquals(6, $response->json('usuario.monitor.semestre_actual'));
    }

    public function test_login_falla_con_password_incorrecto(): void
    {
        $response = $this->postJson('/api/auth/login', [
            'login' => 'admin.palmira',
            'password' => 'clave_invalida',
            'rol' => 'administrador',
        ]);

        $response->assertStatus(401)
            ->assertJson([
                'error' => 'Credenciales inválidas. Verifica tu usuario/correo y contraseña.',
            ]);
    }

    public function test_login_rechaza_rol_no_autorizado(): void
    {
        // El aspirante intenta entrar como administrador
        $response = $this->postJson('/api/auth/login', [
            'login' => 'aspirante.demo',
            'password' => 'Aspirante2026*',
            'rol' => 'administrador',
        ]);

        $response->assertStatus(403);
    }

    public function test_logout_revoca_token_y_previene_reutilizacion(): void
    {
        // 1. Iniciar sesión
        $loginRes = $this->postJson('/api/auth/login', [
            'login' => 'aspirante.demo',
            'password' => 'Aspirante2026*',
            'rol' => 'aspirante',
        ]);

        $loginRes->assertStatus(200);
        $token = $loginRes->json('access_token');

        // 2. Verificar que el token es válido en /me
        $meRes = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/auth/me');
        $meRes->assertStatus(200);

        // 3. Ejecutar Logout
        $logoutRes = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/auth/logout');
        $logoutRes->assertStatus(200)
            ->assertJson(['mensaje' => 'Sesión cerrada correctamente.']);

        // Reiniciar guard de autenticación en la instancia de test para simular una nueva petición HTTP entrante
        $this->app['auth']->forgetGuards();

        // 4. Intentar reutilizar el token revocado: debe fallar con 401 Unauthorized
        $retryRes = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/auth/me');
        $retryRes->assertStatus(401);
    }
}
