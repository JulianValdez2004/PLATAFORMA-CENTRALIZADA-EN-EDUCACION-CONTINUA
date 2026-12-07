<?php

namespace App\Services;

use App\Models\Inscripcion;
use App\Models\NotificacionLectura;
use App\Models\NotificacionSistema;
use App\Models\OfertaAcademica;
use App\Models\Usuario;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class NotificacionService
{
    /**
     * Registra una notificación dirigida a un aspirante específico.
     */
    public function notificarAspirante(
        int $usuarioId,
        string $tipo,
        string $titulo,
        string $mensaje,
        string $rutaDestino = '/mis-inscripciones'
    ): NotificacionSistema {
        return NotificacionSistema::create([
            'usuario_id' => $usuarioId,
            'rol_destino' => 'aspirante',
            'modulo_permiso' => null,
            'tipo' => $tipo,
            'titulo' => $titulo,
            'mensaje' => $mensaje,
            'ruta_destino' => $rutaDestino,
            'leida' => false,
            'creado_en' => now(),
        ]);
    }

    /**
     * Registra una notificación para el personal (admin y monitores con el permiso del módulo).
     */
    public function notificarStaff(
        string $moduloPermiso,
        string $tipo,
        string $titulo,
        string $mensaje,
        string $rutaDestino,
        ?string $claveUnica = null
    ): NotificacionSistema {
        if ($claveUnica) {
            return NotificacionSistema::firstOrCreate(
                ['clave_unica' => $claveUnica],
                [
                    'usuario_id' => null,
                    'rol_destino' => 'staff',
                    'modulo_permiso' => $moduloPermiso,
                    'tipo' => $tipo,
                    'titulo' => $titulo,
                    'mensaje' => $mensaje,
                    'ruta_destino' => $rutaDestino,
                    'leida' => false,
                    'creado_en' => now(),
                ]
            );
        }

        return NotificacionSistema::create([
            'usuario_id' => null,
            'rol_destino' => 'staff',
            'modulo_permiso' => $moduloPermiso,
            'tipo' => $tipo,
            'titulo' => $titulo,
            'mensaje' => $mensaje,
            'ruta_destino' => $rutaDestino,
            'leida' => false,
            'creado_en' => now(),
        ]);
    }

    /**
     * Evalúa ofertas próximas a cerrar (<= 5 días) o ya cerradas para generar alertas idempotentes.
     */
    public function sincronizarAlertasOfertas(): void
    {
        $hoy = Carbon::today();
        $limiteProximo = Carbon::today()->addDays(5);

        $ofertas = OfertaAcademica::with('estadoOferta')->get();

        foreach ($ofertas as $oferta) {
            if (!$oferta->fecha_cierre_inscripciones) {
                continue;
            }

            $estadoNombre = strtolower((string) ($oferta->estadoOferta?->nombre ?? ''));
            if (str_contains($estadoNombre, 'cancel')) {
                continue;
            }

            $cierre = Carbon::parse($oferta->fecha_cierre_inscripciones)->startOfDay();
            $ruta = "/admin/programas/{$oferta->oferta_academica_id}";

            // 1. Programa ya cerró inscripciones (fecha pasada o estado explícito "cerrada")
            if ($cierre->lt($hoy) || str_contains($estadoNombre, 'cerrad')) {
                $this->notificarStaff(
                    'programas',
                    'programa_cerrado',
                    'Cierre de inscripciones',
                    "El programa \"{$oferta->nombre}\" ha cerrado su periodo de inscripciones ({$cierre->format('d/m/Y')}).",
                    $ruta,
                    "oferta_cerrada_{$oferta->oferta_academica_id}_{$cierre->format('Ymd')}"
                );
                continue;
            }

            // 2. Programa a punto de cerrar inscripciones (entre hoy y 5 días)
            if ($cierre->gte($hoy) && $cierre->lte($limiteProximo)) {
                $diasRestantes = $hoy->diffInDays($cierre);
                $textoDias = $diasRestantes === 0
                    ? 'hoy'
                    : ($diasRestantes === 1 ? 'en 1 día' : "en {$diasRestantes} días");

                $this->notificarStaff(
                    'programas',
                    'programa_por_cerrar',
                    'Inscripciones próximas a cerrar',
                    "El programa \"{$oferta->nombre}\" cierra inscripciones {$textoDias} ({$cierre->format('d/m/Y')}).",
                    $ruta,
                    "oferta_por_cerrar_{$oferta->oferta_academica_id}_{$cierre->format('Ymd')}"
                );
            }
        }
    }

    /**
     * Obtiene las notificaciones visibles para un usuario según su rol y permisos.
     */
    public function obtenerParaUsuario(Usuario $usuario): array
    {
        $usuario->loadMissing(['rol', 'monitor']);
        $rolNombre = strtolower((string) ($usuario->rol?->nombre ?? ''));
        $perfilActivo = strtolower((string) ($usuario->perfil_activo ?? $rolNombre));

        $esAdmin = in_array($rolNombre, ['superadmin', 'coordinador_educacion_continua', 'analista_financiero'], true)
            || $perfilActivo === 'administrador';
        $esMonitor = in_array($rolNombre, ['monitor', 'revisor_documental'], true)
            || $perfilActivo === 'monitor';

        if ($esAdmin || $esMonitor) {
            $this->sincronizarAlertasOfertas();

            $permisosMonitor = [];
            if ($esMonitor && !$esAdmin) {
                $perms = $usuario->monitor?->permisos;
                $permisosMonitor = (is_array($perms) && count($perms) > 0)
                    ? $perms
                    : ['resumen', 'inscripciones', 'aspirantes'];
            }

            $query = NotificacionSistema::where('rol_destino', 'staff')
                ->orderBy('creado_en', 'desc')
                ->orderBy('notificacion_id', 'desc')
                ->limit(30);

            if ($esMonitor && !$esAdmin) {
                $query->whereIn('modulo_permiso', $permisosMonitor);
            }

            $items = $query->get();
            $leidasIds = NotificacionLectura::where('usuario_id', $usuario->usuario_id)
                ->whereIn('notificacion_id', $items->pluck('notificacion_id'))
                ->pluck('notificacion_id')
                ->all();

            $lista = $items->map(function (NotificacionSistema $n) use ($leidasIds) {
                return [
                    'id' => $n->notificacion_id,
                    'tipo' => $n->tipo,
                    'modulo_permiso' => $n->modulo_permiso,
                    'titulo' => $n->titulo,
                    'mensaje' => $n->mensaje,
                    'ruta_destino' => $n->ruta_destino,
                    'leida' => in_array($n->notificacion_id, $leidasIds, true),
                    'creado_en' => $n->creado_en?->toIso8601String(),
                    'tiempo' => $n->creado_en ? $n->creado_en->diffForHumans() : 'Reciente',
                ];
            })->values()->all();

            // Contador dinámico de inscripciones pendientes de revisar
            $puedeVerInscripciones = $esAdmin || in_array('inscripciones', $permisosMonitor, true);
            $inscripcionesPendientes = $puedeVerInscripciones
                ? Inscripcion::whereIn(DB::raw('LOWER(estado_inscripcion)'), ['en_espera', 'pendiente', 'en_revision'])->count()
                : 0;

            if ($puedeVerInscripciones && $inscripcionesPendientes > 0) {
                array_unshift($lista, [
                    'id' => 'pendientes_revision',
                    'tipo' => 'inscripciones_pendientes',
                    'modulo_permiso' => 'inscripciones',
                    'titulo' => 'Inscripciones pendientes de revisión',
                    'mensaje' => $inscripcionesPendientes === 1
                        ? 'Hay 1 inscripción pendiente por revisar.'
                        : "Hay {$inscripcionesPendientes} inscripciones pendientes por revisar.",
                    'ruta_destino' => '/admin/inscripciones',
                    'leida' => false,
                    'creado_en' => now()->toIso8601String(),
                    'tiempo' => 'Actual',
                    'es_resumen' => true,
                ]);
            }

            $noLeidas = collect($lista)->where('leida', false)->count();

            return [
                'data' => $lista,
                'no_leidas' => $noLeidas,
                'inscripciones_pendientes' => $inscripcionesPendientes,
            ];
        }

        // Aspirante
        $items = NotificacionSistema::where('usuario_id', $usuario->usuario_id)
            ->orderBy('creado_en', 'desc')
            ->limit(30)
            ->get();

        $lista = $items->map(function (NotificacionSistema $n) {
            return [
                'id' => $n->notificacion_id,
                'tipo' => $n->tipo,
                'modulo_permiso' => null,
                'titulo' => $n->titulo,
                'mensaje' => $n->mensaje,
                'ruta_destino' => $n->ruta_destino,
                'leida' => (bool) $n->leida,
                'creado_en' => $n->creado_en?->toIso8601String(),
                'tiempo' => $n->creado_en ? $n->creado_en->diffForHumans() : 'Reciente',
            ];
        })->values()->all();

        return [
            'data' => $lista,
            'no_leidas' => collect($lista)->where('leida', false)->count(),
            'inscripciones_pendientes' => 0,
        ];
    }

    /**
     * Marca una notificación como leída para el usuario actual.
     */
    public function marcarComoLeida(Usuario $usuario, int $notificacionId): void
    {
        $notif = NotificacionSistema::find($notificacionId);
        if (!$notif) {
            return;
        }

        if ($notif->usuario_id !== null) {
            if ((int) $notif->usuario_id === (int) $usuario->usuario_id && !$notif->leida) {
                $notif->leida = true;
                $notif->save();
            }
            return;
        }

        NotificacionLectura::firstOrCreate(
            [
                'notificacion_id' => $notif->notificacion_id,
                'usuario_id' => $usuario->usuario_id,
            ],
            ['leida_en' => now()]
        );
    }

    /**
     * Marca todas las notificaciones del usuario como leídas.
     */
    public function marcarTodasLeidas(Usuario $usuario): void
    {
        NotificacionSistema::where('usuario_id', $usuario->usuario_id)
            ->where('leida', false)
            ->update(['leida' => true]);

        $usuario->loadMissing(['rol', 'monitor']);
        $rolNombre = strtolower((string) ($usuario->rol?->nombre ?? ''));
        $esStaff = in_array($rolNombre, [
            'superadmin',
            'coordinador_educacion_continua',
            'analista_financiero',
            'monitor',
            'revisor_documental',
        ], true);

        if ($esStaff) {
            $ids = NotificacionSistema::where('rol_destino', 'staff')->pluck('notificacion_id');
            foreach ($ids as $id) {
                NotificacionLectura::firstOrCreate(
                    ['notificacion_id' => $id, 'usuario_id' => $usuario->usuario_id],
                    ['leida_en' => now()]
                );
            }
        }
    }
}
