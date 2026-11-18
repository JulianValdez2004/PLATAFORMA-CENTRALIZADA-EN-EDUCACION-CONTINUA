<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Inscripcion;
use App\Models\OfertaAcademica;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ResumenAdminController extends Controller
{
    /**
     * Métricas consolidadas del Resumen Institucional para el panel administrativo.
     */
    public function metricas(Request $request): JsonResponse
    {
        $periodo = $request->input('periodo', '2026-1');

        // Consultar ofertas con sus relaciones
        $ofertasQuery = OfertaAcademica::with([
            'categoria:categoria_id,nombre',
            'periodoAcademico:periodo_academico_id,anio,periodo',
            'estadoOferta:estado_oferta_id,nombre',
            'docentes:tbl_docentes.docente_id,nombres_apellidos,valor_hora_base',
            'inscripciones.liquidacion',
        ]);

        if (!empty($periodo) && $periodo !== 'Todos') {
            $partes = explode('-', $periodo);
            if (count($partes) === 2) {
                $anio = (int) $partes[0];
                $per = (int) $partes[1];
                $ofertasQuery->whereHas('periodoAcademico', function ($sub) use ($anio, $per) {
                    $sub->where('anio', $anio)->where('periodo', $per);
                });
            }
        }

        $ofertas = $ofertasQuery->get();

        // 1. Programas aceptados (excluye ofertas canceladas: estado_oferta_id = 3)
        $ofertasAceptadas = $ofertas->filter(function ($o) {
            $estadoId = (int) ($o->estado_oferta_id ?? 1);
            $nombreEstado = strtolower($o->estadoOferta?->nombre ?? $o->estado ?? '');
            return $estadoId !== 3 && !str_contains($nombreEstado, 'cancel');
        });

        $cursosActivos = $ofertasAceptadas->count();

        // 2. Aspirantes inscritos en el periodo
        $totalAspirantesInscritos = 0;
        $totalCuposHabilitados = 0;

        // 3. Recaudo por periodo: suma de inscripciones pagadas/aprobadas en programas aceptados, sin devoluciones
        $recaudoPeriodo = 0.0;
        $inscripcionesAprobadasCount = 0;

        $estadosAprobados = ['aceptada', 'aprobada', 'pagada', 'confirmada'];
        $estadosExcluidos = ['devolucion', 'en_devolucion', 'cancelada', 'rechazada'];

        foreach ($ofertasAceptadas as $oferta) {
            $precioBase = (float) $oferta->precio_base;
            $cupos = (int) $oferta->cupo_maximo;
            $totalCuposHabilitados += $cupos;

            $inscripciones = $oferta->inscripciones ?? collect();
            $totalAspirantesInscritos += $inscripciones->count();

            foreach ($inscripciones as $ins) {
                $estadoIns = strtolower(trim($ins->estado_inscripcion ?? ''));

                // Verificar que la inscripción esté aprobada/pagada y no en devolución
                if (in_array($estadoIns, $estadosExcluidos, true)) {
                    continue;
                }

                if (in_array($estadoIns, $estadosAprobados, true) || empty($estadoIns)) {
                    $monto = null;
                    if ($ins->liquidacion && isset($ins->liquidacion->total_a_pagar)) {
                        $monto = (float) $ins->liquidacion->total_a_pagar;
                    }

                    if ($monto === null || $monto <= 0) {
                        $monto = $precioBase;
                    }

                    $recaudoPeriodo += $monto;
                    $inscripcionesAprobadasCount++;
                }
            }
        }

        // 4. Pago a docentes: honorarios en programas aceptados
        $pagoDocentes = 0.0;
        foreach ($ofertasAceptadas as $oferta) {
            $intensidad = (int) ($oferta->intensidad_horaria ?? 40);
            foreach ($oferta->docentes as $doc) {
                $honorarios = (float) ($doc->pivot->valor_honorarios ?? 0);
                if ($honorarios <= 0) {
                    $tarifa = (float) ($doc->valor_hora_base ?? 60000);
                    $honorarios = $tarifa * $intensidad;
                }
                $pagoDocentes += $honorarios;
            }
        }

        // Mapeo detallado para la tabla de cursos
        $cursosTabla = $ofertasAceptadas->map(function ($o) use ($estadosExcluidos, $estadosAprobados) {
            $cupo = (int) $o->cupo_maximo;
            $insTotal = ($o->inscripciones ?? collect())->count();
            $insAprob = ($o->inscripciones ?? collect())->filter(function ($i) use ($estadosExcluidos, $estadosAprobados) {
                $st = strtolower(trim($i->estado_inscripcion ?? ''));
                return !in_array($st, $estadosExcluidos, true) && (in_array($st, $estadosAprobados, true) || empty($st));
            })->count();

            $pct = $cupo > 0 ? round(($insTotal / $cupo) * 100) : 0;

            return [
                'id' => $o->oferta_academica_id,
                'codigo' => 'CUR-' . str_pad($o->oferta_academica_id, 3, '0', STR_PAD_LEFT),
                'nombre' => $o->nombre,
                'modalidad' => $o->modalidad,
                'cupos' => $cupo,
                'inscritos' => $insTotal,
                'pagos' => $insAprob,
                'porcentaje' => $pct,
                'estadoClase' => $pct >= 50 ? 'activo' : 'proximo',
                'estadoTexto' => $pct >= 50 ? 'En curso' : 'Por iniciar',
            ];
        })->values();

        return response()->json([
            'status' => 'success',
            'periodo' => $periodo,
            'metricas' => [
                'cursos_activos' => $cursosActivos,
                'total_aspirantes' => $totalAspirantesInscritos,
                'recaudo_periodo' => round($recaudoPeriodo, 2),
                'pago_docentes' => round($pagoDocentes, 2),
                'inscripciones_aprobadas' => $inscripcionesAprobadasCount,
                'total_cupos' => $totalCuposHabilitados,
                'cupos_disponibles' => max(0, $totalCuposHabilitados - $totalAspirantesInscritos),
            ],
            'cursos' => $cursosTabla,
        ]);
    }
}
