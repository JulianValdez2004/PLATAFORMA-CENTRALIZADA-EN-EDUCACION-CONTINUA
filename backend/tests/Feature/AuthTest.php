<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use DatabaseTransactions;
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
                'error' => 'Usuario o contraseña incorrectos.',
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

    public function test_expiracion_inactividad_aspirante_30_minutos(): void
    {
        $loginRes = $this->postJson('/api/auth/login', [
            'login' => 'aspirante.demo',
            'password' => 'Aspirante2026*',
            'rol' => 'aspirante',
        ]);

        $loginRes->assertStatus(200);
        $this->assertEquals(30, $loginRes->json('inactividad_minutos'));
        $token = $loginRes->json('access_token');
        $pat = \Laravel\Sanctum\PersonalAccessToken::findToken($token);

        // Con 29 minutos de inactividad, la sesión sigue activa
        $pat->forceFill(['last_used_at' => now()->subMinutes(29), 'created_at' => now()->subMinutes(29)])->save();
        $this->app['auth']->forgetGuards();
        $this->withHeader('Authorization', "Bearer {$token}")->getJson('/api/auth/me')->assertStatus(200);

        // Con 31 minutos de inactividad, la sesión expira y devuelve 401
        $pat->refresh();
        $pat->forceFill(['last_used_at' => now()->subMinutes(31)])->save();
        $this->app['auth']->forgetGuards();
        $this->withHeader('Authorization', "Bearer {$token}")->getJson('/api/auth/me')->assertStatus(401);
    }

    public function test_expiracion_inactividad_admin_y_monitor_4_horas(): void
    {
        // Administrador: 240 minutos (4 horas)
        $adminLogin = $this->postJson('/api/auth/login', [
            'login' => 'admin.palmira',
            'password' => 'AdminUnivalle2026*',
            'rol' => 'administrador',
        ]);
        $adminLogin->assertStatus(200);
        $this->assertEquals(240, $adminLogin->json('inactividad_minutos'));
        $adminToken = $adminLogin->json('access_token');
        $adminPat = \Laravel\Sanctum\PersonalAccessToken::findToken($adminToken);

        // Con 230 minutos (< 4h), sigue activa
        $adminPat->forceFill(['last_used_at' => now()->subMinutes(230), 'created_at' => now()->subMinutes(230)])->save();
        $this->app['auth']->forgetGuards();
        $this->withHeader('Authorization', "Bearer {$adminToken}")->getJson('/api/auth/me')->assertStatus(200);

        // Con 241 minutos (>= 4h), expira
        $adminPat->refresh();
        $adminPat->forceFill(['last_used_at' => now()->subMinutes(241)])->save();
        $this->app['auth']->forgetGuards();
        $this->withHeader('Authorization', "Bearer {$adminToken}")->getJson('/api/auth/me')->assertStatus(401);

        // Monitor: también 240 minutos (4 horas)
        $monLogin = $this->postJson('/api/auth/login', [
            'login' => 'monitor.palmira',
            'password' => 'MonitorUnivalle2026*',
            'rol' => 'monitor',
        ]);
        $monLogin->assertStatus(200);
        $this->assertEquals(240, $monLogin->json('inactividad_minutos'));
        $monToken = $monLogin->json('access_token');
        $monPat = \Laravel\Sanctum\PersonalAccessToken::findToken($monToken);

        $monPat->forceFill(['last_used_at' => now()->subMinutes(230), 'created_at' => now()->subMinutes(230)])->save();
        $this->app['auth']->forgetGuards();
        $this->withHeader('Authorization', "Bearer {$monToken}")->getJson('/api/auth/me')->assertStatus(200);

        $monPat->refresh();
        $monPat->forceFill(['last_used_at' => now()->subMinutes(241)])->save();
        $this->app['auth']->forgetGuards();
        $this->withHeader('Authorization', "Bearer {$monToken}")->getJson('/api/auth/me')->assertStatus(401);
    }

    public function test_aspirante_actualiza_contacto_correo_y_password_sin_modificar_identidad(): void
    {
        $userDemo = \App\Models\Usuario::where('nombre_usuario', 'aspirante.demo')->first();
        if ($userDemo && !$userDemo->aspirante) {
            \App\Models\Aspirante::create([
                'usuario_id' => $userDemo->usuario_id,
                'tipo_aspirante_id' => \App\Models\TipoAspirante::first()?->tipo_aspirante_id ?? 1,
                'tipo_documento_id' => \App\Models\TipoDocumentoIdentidad::first()?->tipo_documento_id ?? 1,
                'numero_documento' => '1144000999',
                'nombres' => 'Aspirante',
                'apellidos' => 'Demo',
                'fecha_nacimiento' => '1995-05-10',
                'ciudad' => 'Palmira',
                'genero' => 'Otro',
            ]);
        }

        $loginRes = $this->postJson('/api/auth/login', [
            'login' => 'aspirante.demo',
            'password' => 'Aspirante2026*',
            'rol' => 'aspirante',
        ]);
        $loginRes->assertStatus(200);
        $token = $loginRes->json('access_token');
        $aspiranteOriginal = $loginRes->json('usuario.aspirante');
        $this->assertNotNull($aspiranteOriginal);

        // Intentar actualizar contacto + correo + enviar campos sustanciales prohibidos (nombres, numero_documento)
        $updateRes = $this->withHeader('Authorization', "Bearer {$token}")
            ->putJson('/api/auth/perfil', [
                'correo' => 'aspirante.nuevo@univalle.edu.co',
                'telefono' => '3159998877',
                'ciudad' => 'Cali',
                'direccion' => 'Calle 5 # 10-20',
                'nombres' => 'Nombre Alterado',
                'apellidos' => 'Apellido Alterado',
                'numero_documento' => '999999999',
            ]);

        $updateRes->assertStatus(200);
        $this->assertEquals('aspirante.nuevo@univalle.edu.co', $updateRes->json('usuario.correo'));
        $this->assertEquals('3159998877', $updateRes->json('usuario.aspirante.telefono'));
        $this->assertEquals('Cali', $updateRes->json('usuario.aspirante.ciudad'));
        $this->assertEquals('Calle 5 # 10-20', $updateRes->json('usuario.aspirante.direccion'));

        // Verificar que nombre y número de documento NO se modificaron
        $this->assertEquals($aspiranteOriginal['nombres'], $updateRes->json('usuario.aspirante.nombres'));
        $this->assertEquals($aspiranteOriginal['apellidos'], $updateRes->json('usuario.aspirante.apellidos'));
        $this->assertEquals($aspiranteOriginal['numero_documento'], $updateRes->json('usuario.aspirante.numero_documento'));

        // Probar cambio de contraseña con contraseña actual incorrecta
        $badPassRes = $this->withHeader('Authorization', "Bearer {$token}")
            ->putJson('/api/auth/perfil', [
                'password_actual' => 'Incorrecta123*',
                'password_nuevo' => 'NuevaClave2026*',
            ]);
        $badPassRes->assertStatus(422);

        // Probar cambio de contraseña válido
        $okPassRes = $this->withHeader('Authorization', "Bearer {$token}")
            ->putJson('/api/auth/perfil', [
                'password_actual' => 'Aspirante2026*',
                'password_nuevo' => 'NuevaClave2026*',
            ]);
        $okPassRes->assertStatus(200);

        // Confirmar que puede iniciar sesión con la nueva contraseña
        $this->postJson('/api/auth/login', [
            'login' => 'aspirante.nuevo@univalle.edu.co',
            'password' => 'NuevaClave2026*',
            'rol' => 'aspirante',
        ])->assertStatus(200);
    }

    public function test_bloqueo_escalonado_5_10_15_intentos_fallidos(): void
    {
        $rolAspirante = \App\Models\Rol::where('nombre', 'aspirante')->first()->rol_id;
        $random = \Illuminate\Support\Str::random(6);
        $correo = "escalera.{$random}@test.com";

        $usuario = \App\Models\Usuario::create([
            'rol_id' => $rolAspirante,
            'nombre_usuario' => "test.esc.{$random}",
            'correo' => $correo,
            'password_hash' => \Illuminate\Support\Facades\Hash::make('PassValida2026*'),
            'estado_cuenta' => 'activo',
            'creado_en' => now(),
        ]);

        // 1. Intentos 1 a 4: 401 Unauthorized genérico
        for ($i = 1; $i <= 4; $i++) {
            $res = $this->postJson('/api/auth/login', [
                'login' => $correo,
                'password' => 'clave_erronea',
                'rol' => 'aspirante',
            ]);
            $res->assertStatus(401)
                ->assertJson(['error' => 'Usuario o contraseña incorrectos.']);
        }
        $seguridad = \App\Models\IntentoAcceso::where('identificador', strtolower($correo))->first();
        $this->assertNotNull($seguridad);
        $this->assertEquals(4, $seguridad->intentos_fallidos);
        $this->assertNull($seguridad->bloqueado_hasta);
        $this->assertNotNull($seguridad->ultimo_intento);

        // 2. Intento 5: Bloqueo temporal de 30 s (pruebas dev)
        $res5 = $this->postJson('/api/auth/login', [
            'login' => $correo,
            'password' => 'clave_erronea',
            'rol' => 'aspirante',
        ]);
        $res5->assertStatus(429);
        $this->assertEquals(30, $res5->json('retry_after'));
        $seguridad->refresh();
        $this->assertEquals(5, $seguridad->intentos_fallidos);
        $this->assertNotNull($seguridad->bloqueado_hasta);

        // 3. Intento durante bloqueo (incluso con contraseña correcta): 429
        $resBloq = $this->postJson('/api/auth/login', [
            'login' => $correo,
            'password' => 'PassValida2026*',
            'rol' => 'aspirante',
        ]);
        $resBloq->assertStatus(429);

        // 4. Pasan los 30 segundos (expiró bloqueado_hasta): el contador NO se reinicia (sigue en 5)
        $seguridad->bloqueado_hasta = now()->subSecond();
        $seguridad->save();

        // 5. Intentos 6 a 9: siguen acumulando
        for ($i = 6; $i <= 9; $i++) {
            $this->postJson('/api/auth/login', [
                'login' => $correo,
                'password' => 'clave_erronea',
                'rol' => 'aspirante',
            ])->assertStatus(401);
        }
        $seguridad->refresh();
        $this->assertEquals(9, $seguridad->intentos_fallidos);

        // 6. Intento 10: Bloqueo temporal de 30 s (pruebas dev)
        $res10 = $this->postJson('/api/auth/login', [
            'login' => $correo,
            'password' => 'clave_erronea',
            'rol' => 'aspirante',
        ]);
        $res10->assertStatus(429);
        $this->assertEquals(30, $res10->json('retry_after'));
        $seguridad->refresh();
        $this->assertEquals(10, $seguridad->intentos_fallidos);

        // 7. Pasan los 10 minutos (expiró bloqueado_hasta): el contador sigue en 10
        $seguridad->bloqueado_hasta = now()->subSecond();
        $seguridad->save();

        // 8. Intentos 11 a 14: siguen acumulando
        for ($i = 11; $i <= 14; $i++) {
            $this->postJson('/api/auth/login', [
                'login' => $correo,
                'password' => 'clave_erronea',
                'rol' => 'aspirante',
            ])->assertStatus(401);
        }
        $seguridad->refresh();
        $this->assertEquals(14, $seguridad->intentos_fallidos);

        // 9. Intento 15: Bloqueo definitivo de la cuenta (HTTP 403 y estado 'bloqueado' en usuarios)
        $res15 = $this->postJson('/api/auth/login', [
            'login' => $correo,
            'password' => 'clave_erronea',
            'rol' => 'aspirante',
        ]);
        $res15->assertStatus(403)
            ->assertJson([
                'bloqueado_definitivo' => true,
                'requiere_modal_desbloqueo' => true,
            ]);
        $seguridad->refresh();
        $usuario->refresh();
        $this->assertEquals(15, $seguridad->intentos_fallidos);
        $this->assertEquals('bloqueado', $usuario->estado_cuenta);

        // 10. Intentos posteriores tras el 15avo: rechazados inmediatamente como cuenta bloqueada
        $resPost15 = $this->postJson('/api/auth/login', [
            'login' => $correo,
            'password' => 'PassValida2026*',
            'rol' => 'aspirante',
        ]);
        $resPost15->assertStatus(403)
            ->assertJson([
                'bloqueado_definitivo' => true,
                'requiere_modal_desbloqueo' => true,
            ]);
    }

    public function test_login_exitoso_limpia_intentos_y_bloqueo(): void
    {
        $rolAspirante = \App\Models\Rol::where('nombre', 'aspirante')->first()->rol_id;
        $random = \Illuminate\Support\Str::random(6);
        $correo = "clearlimit.{$random}@test.com";

        $usuario = \App\Models\Usuario::create([
            'rol_id' => $rolAspirante,
            'nombre_usuario' => "test.clear.{$random}",
            'correo' => $correo,
            'password_hash' => \Illuminate\Support\Facades\Hash::make('PassValida2026*'),
            'estado_cuenta' => 'activo',
            'creado_en' => now(),
        ]);

        // Falla 3 veces
        for ($i = 1; $i <= 3; $i++) {
            $this->postJson('/api/auth/login', [
                'login' => $correo,
                'password' => 'clave_erronea',
                'rol' => 'aspirante',
            ])->assertStatus(401);
        }
        $seguridad = \App\Models\IntentoAcceso::where('identificador', strtolower($correo))->first();
        $this->assertNotNull($seguridad);
        $this->assertEquals(3, $seguridad->intentos_fallidos);

        // Login exitoso: reinicia intentos_fallidos a 0 y limpia bloqueado_hasta
        $resOk = $this->postJson('/api/auth/login', [
            'login' => $correo,
            'password' => 'PassValida2026*',
            'rol' => 'aspirante',
        ]);
        $resOk->assertStatus(200);

        $seguridad->refresh();
        $this->assertEquals(0, $seguridad->intentos_fallidos);
        $this->assertNull($seguridad->bloqueado_hasta);
    }
}
