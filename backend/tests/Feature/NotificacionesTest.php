<?php

namespace Tests\Feature;

use App\Models\Monitor;
use App\Models\OfertaAcademica;
use App\Models\Usuario;
use App\Services\NotificacionService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class NotificacionesTest extends TestCase
{
    use DatabaseTransactions;

    public function test_aspirante_recibe_y_marca_notificaciones_como_leidas(): void
    {
        $loginRes = $this->postJson('/api/auth/login', [
            'login' => 'aspirante.demo',
            'password' => 'Aspirante2026*',
            'rol' => 'aspirante',
        ]);
        $loginRes->assertStatus(200);
        $token = $loginRes->json('access_token');
        $usuarioId = $loginRes->json('usuario.usuario_id');

        /** @var NotificacionService $service */
        $service = app(NotificacionService::class);
        $notif = $service->notificarAspirante(
            $usuarioId,
            'inscripcion_aprobada',
            'Inscripción aprobada',
            'Tu inscripción al programa Diplomado Test ha sido aprobada con éxito.',
            '/mis-inscripciones'
        );

        $res = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/notificaciones');

        $res->assertStatus(200);
        $this->assertGreaterThanOrEqual(1, $res->json('no_leidas'));
        $items = collect($res->json('data'));
        $found = $items->firstWhere('id', $notif->notificacion_id);
        $this->assertNotNull($found);
        $this->assertFalse($found['leida']);
        $this->assertEquals('/mis-inscripciones', $found['ruta_destino']);

        $this->withHeader('Authorization', "Bearer {$token}")
            ->patchJson("/api/notificaciones/{$notif->notificacion_id}/leer")
            ->assertStatus(200);

        $res2 = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/notificaciones');
        $found2 = collect($res2->json('data'))->firstWhere('id', $notif->notificacion_id);
        $this->assertTrue($found2['leida']);
    }

    public function test_admin_y_monitor_filtran_notificaciones_segun_permisos(): void
    {
        /** @var NotificacionService $service */
        $service = app(NotificacionService::class);
        $service->sincronizarAlertasOfertas();
        $service->notificarStaff(
            'parametros',
            'periodo_creado',
            'Nuevo periodo académico creado',
            'Se ha registrado el periodo académico 2027-1.',
            '/admin/parametros'
        );
        $service->notificarStaff(
            'programas',
            'programa_creado',
            'Nuevo programa académico creado',
            'Se ha creado el programa Test.',
            '/admin/programas/1'
        );

        // 1. Admin debe ver ambas notificaciones + conteo de pendientes
        $adminLogin = $this->postJson('/api/auth/login', [
            'login' => 'admin.palmira',
            'password' => 'AdminUnivalle2026*',
            'rol' => 'administrador',
        ]);
        $adminToken = $adminLogin->json('access_token');

        $adminRes = $this->withHeader('Authorization', "Bearer {$adminToken}")
            ->getJson('/api/notificaciones');
        $adminRes->assertStatus(200);
        $adminTipos = collect($adminRes->json('data'))->pluck('tipo')->all();
        $this->assertContains('periodo_creado', $adminTipos);
        $this->assertContains('programa_creado', $adminTipos);
        $this->assertIsInt($adminRes->json('inscripciones_pendientes'));

        // 2. Monitor con permiso ['programas'] (sin 'parametros' ni 'inscripciones') NO debe ver periodo_creado
        $monitorUser = Usuario::where('nombre_usuario', 'monitor.palmira')->first();
        $monitorUser->monitor->permisos = ['programas'];
        $monitorUser->monitor->save();

        $monLogin = $this->postJson('/api/auth/login', [
            'login' => 'monitor.palmira',
            'password' => 'MonitorUnivalle2026*',
            'rol' => 'monitor',
        ]);
        $monToken = $monLogin->json('access_token');

        $this->app['auth']->forgetGuards();
        $monRes = $this->withHeader('Authorization', "Bearer {$monToken}")
            ->getJson('/api/notificaciones');
        $monRes->assertStatus(200);
        $monTipos = collect($monRes->json('data'))->pluck('tipo')->all();
        $this->assertContains('programa_creado', $monTipos);
        $this->assertNotContains('periodo_creado', $monTipos);
        $this->assertEquals(0, $monRes->json('inscripciones_pendientes'));
    }
}
