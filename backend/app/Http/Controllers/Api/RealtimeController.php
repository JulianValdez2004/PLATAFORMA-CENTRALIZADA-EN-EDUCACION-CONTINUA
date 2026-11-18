<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Aspirante;
use App\Models\Inscripcion;
use App\Models\OfertaAcademica;
use App\Models\Usuario;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RealtimeController extends Controller
{
    /**
     * Endpoint ligero de sincronización en tiempo real para el panel de administración.
     * Retorna una firma única (MD5) del estado actual de ofertas, inscripciones y usuarios.
     * Permite a los clientes frontend detectar cambios instantáneos y refrescar métricas.
     */
    public function poll(Request $request): JsonResponse
    {
        $totalOfertas = OfertaAcademica::count();
        $totalInscripciones = Inscripcion::count();
        $totalUsuarios = Usuario::count();
        $totalAspirantes = Aspirante::count();
        $usuariosInhabilitados = Usuario::where('estado_cuenta', '!=', 'activo')->count();

        // Agregados sensibles para detectar cualquier actualización de cupo, precio o estado
        $sumOfertas = OfertaAcademica::sum('cupo_maximo') . '-' . OfertaAcademica::sum('minimo_inscritos') . '-' . OfertaAcademica::sum('recaudacion_minima');
        $sumInscripciones = Inscripcion::max('inscripcion_id') . '-' . Inscripcion::where('estado_inscripcion', 'aceptada')->count();

        // Obtener última fecha de actualización/registro
        $ultimaInscripcion = Inscripcion::max('fecha_inscripcion') ?? 'ninguna';
        $ultimaOferta = OfertaAcademica::max('creado_en') ?? 'ninguna';

        // Generar firma de integridad para detección de cambios en tiempo real
        $signature = md5("{$totalOfertas}-{$totalInscripciones}-{$totalUsuarios}-{$totalAspirantes}-{$usuariosInhabilitados}-{$sumOfertas}-{$sumInscripciones}-{$ultimaInscripcion}-{$ultimaOferta}");

        return response()->json([
            'status' => 'success',
            'timestamp' => now()->toIso8601String(),
            'signature' => $signature,
            'metricas_globales' => [
                'total_ofertas' => $totalOfertas,
                'total_inscripciones' => $totalInscripciones,
                'total_usuarios' => $totalUsuarios,
                'ultima_inscripcion' => $ultimaInscripcion,
            ],
        ]);
    }
}
