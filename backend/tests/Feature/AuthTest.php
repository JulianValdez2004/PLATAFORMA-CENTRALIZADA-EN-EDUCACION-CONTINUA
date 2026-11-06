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
                    'correo',
                    'rol',
                    'perfil_activo',
                ],
            ]);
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
}
