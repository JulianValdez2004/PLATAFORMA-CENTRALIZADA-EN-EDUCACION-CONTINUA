<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\EstadoOferta;
use App\Models\Inscripcion;
use App\Models\OfertaAcademica;
use App\Models\PeriodoAcademico;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class ResumenAdminController extends Controller
{
    /**
     * Métricas consolidadas del Resumen Institucional para el panel administrativo.
     */
    public function metricas(Request $request): JsonResponse
    {
        OfertaAcademica::sincronizarEstadosVencidos();

        $periodosDb = PeriodoAcademico::orderByDesc('anio')
            ->orderByDesc('periodo')
            ->get()
            ->map(fn ($p) => [
                'id' => $p->periodo_academico_id,
                'codigo' => "{$p->anio}-{$p->periodo}",
                'estado' => $p->estado ?? 'activo',
            ])
            ->values();

        $periodo = $request->input('periodo');
        if (empty($periodo)) {
            $periodo = $periodosDb->first()['codigo'] ?? '2026-1';
        }

        // Consultar ofertas con sus relaciones
        $relations = [
            'categoria:categoria_id,nombre',
            'periodoAcademico:periodo_academico_id,anio,periodo',
            'estadoOferta:estado_oferta_id,nombre',
            'docentes:tbl_docentes.docente_id,nombres_apellidos,valor_hora_base',
            'gastos',
            'inscripciones.liquidacion.cuotas',
            'inscripciones.aspirante.tipoAspirante',
        ];
        if (Schema::hasTable('tbl_inscripciones_empresas')) {
            $relations[] = 'inscripcionesEmpresas';
        }
        $ofertasQuery = OfertaAcademica::with($relations);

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

        // 1. Programas aceptados (excluye canceladas) y programas finalizados (para KPIs financieros)
        $ofertasAceptadas = $ofertas->filter(function ($o) {
            $estadoId = (int) ($o->estado_oferta_id ?? 1);
            $nombreEstado = strtolower($o->estadoOferta?->nombre ?? $o->estado ?? '');
            return $estadoId !== EstadoOferta::CANCELADA && !str_contains($nombreEstado, 'cancel');
        });

        $ofertasFinalizadas = $ofertas->filter(function ($o) {
            return (int) ($o->estado_oferta_id ?? 1) === EstadoOferta::INSCRIPCION_FINALIZADA;
        });

        $cursosActivos = $ofertasAceptadas->count();

        // 2. Aspirantes inscritos y cupos en el periodo
        $totalAspirantesInscritos = 0;
        $totalCuposHabilitados = 0;

        foreach ($ofertasAceptadas as $oferta) {
            $totalCuposHabilitados += (int) $oferta->cupo_maximo;
            $empresasInsCount = (int) ($oferta->inscripcionesEmpresas?->sum('cantidad_inscritos') ?? 0);
            $totalAspirantesInscritos += ($oferta->inscripciones ?? collect())->count() + $empresasInsCount;
        }

        // 3. Recaudo validado, pago a docentes y costos adicionales + 5% imprevistos (SOLO cursos en estado Inscripción Finalizada)
        $recaudoPeriodo = 0.0;
        $dineroDevuelto = 0.0;
        $inscripcionesAprobadasCount = 0;
        $pagoDocentes = 0.0;
        $costosAdicionales = 0.0;

        $estadosAprobados = ['aceptada', 'aprobada', 'pagada', 'confirmada'];
        $estadosDevolucion = ['devolucion', 'en_devolucion'];
        $estadosExcluidos = ['devolucion', 'en_devolucion', 'cancelada', 'rechazada'];

        foreach ($ofertasFinalizadas as $oferta) {
            $precioBase = (float) $oferta->precio_base;
            $inscripciones = $oferta->inscripciones ?? collect();

            foreach ($inscripciones as $ins) {
                $estadoIns = strtolower(trim($ins->estado_inscripcion ?? ''));

                if (in_array($estadoIns, $estadosDevolucion, true)) {
                    $montoDev = (float) ($ins->monto_devolucion ?? 0);
                    if ($montoDev <= 0) {
                        $montoDev = ($ins->liquidacion && isset($ins->liquidacion->total_a_pagar))
                            ? (float) $ins->liquidacion->total_a_pagar
                            : $precioBase;
                    }
                    $dineroDevuelto += $montoDev;
                    continue;
                }

                if (in_array($estadoIns, ['rechazada', 'cancelada'], true) && (float) ($ins->monto_devolucion ?? 0) > 0) {
                    $dineroDevuelto += (float) $ins->monto_devolucion;
                    continue;
                }

                if (in_array($estadoIns, $estadosExcluidos, true)) {
                    continue;
                }

                // Sumar únicamente montos verificados (cuotas pagadas con valor_confirmado) de inscripciones aprobadas
                if (in_array($estadoIns, $estadosAprobados, true)) {
                    $montoVerificado = 0.0;
                    if ($ins->liquidacion && $ins->liquidacion->cuotas) {
                        $montoVerificado = (float) $ins->liquidacion->cuotas
                            ->where('estado_pago', 'pagada')
                            ->whereNotNull('valor_confirmado')
                            ->sum('valor_confirmado');
                    }
                    $recaudoPeriodo += $montoVerificado;
                    $inscripcionesAprobadasCount++;
                }
            }

            // Sumar inscripciones globales de empresas en programas finalizados
            $empresasRecaudoFin = (float) ($oferta->inscripcionesEmpresas?->sum('monto_total') ?? 0);
            $empresasCantFin = (int) ($oferta->inscripcionesEmpresas?->sum('cantidad_inscritos') ?? 0);
            $recaudoPeriodo += $empresasRecaudoFin;
            $inscripcionesAprobadasCount += $empresasCantFin;

            // Pago a docentes en programas finalizados
            $intensidad = (int) ($oferta->intensidad_horaria ?? 40);
            foreach ($oferta->docentes as $doc) {
                $honorarios = (float) ($doc->pivot->valor_honorarios ?? 0);
                if ($honorarios <= 0) {
                    $tarifa = (float) ($doc->valor_hora_base ?? 60000);
                    $honorarios = $tarifa * $intensidad;
                }
                $pagoDocentes += $honorarios;
            }

            // Costos adicionales + 5% imprevistos en programas finalizados
            $gastosAdicOferta = (float) ($oferta->gastos ? $oferta->gastos->sum('valor') : 0);
            $imprevistosOferta = round(((int) $oferta->cupo_maximo * $precioBase) * 0.05, 2);
            $costosAdicionales += ($gastosAdicOferta + $imprevistosOferta);
        }

        // 5. Datos para Gráficos del Periodo (1: Recaudación vs Costo/Meta, 3: Evolución Temporal, 4: Tipo de Aspirante y Descuentos, 5: Ciudades)
        $recaudacionCursos = [];
        $evolucionMensualMap = [];
        $distTipos = ['estudiantes' => 0, 'egresados' => 0, 'externos' => 0];
        $distCiudadesMap = [];
        $totalCiudadesPeriodo = 0;
        $totalDescuentosPeriodo = 0.0;
        $totalIngresosConfirmados = 0.0;
        $totalGastosAdicionalesPeriodo = 0.0;
        $totalImprevistosPeriodo = 0.0;

        $mesesNombres = [
            1 => 'Ene', 2 => 'Feb', 3 => 'Mar', 4 => 'Abr',
            5 => 'May', 6 => 'Jun', 7 => 'Jul', 8 => 'Ago',
            9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dic',
        ];

        foreach ($ofertasAceptadas as $o) {
            $intensidad = (int) ($o->intensidad_horaria ?? 40);
            $honorariosCurso = 0.0;
            foreach ($o->docentes as $doc) {
                $hon = (float) ($doc->pivot->valor_honorarios ?? 0);
                if ($hon <= 0) {
                    $tarifa = (float) ($doc->valor_hora_base ?? 60000);
                    $hon = $tarifa * $intensidad;
                }
                $honorariosCurso += $hon;
            }
            $gastosAdic = (float) ($o->gastos ? $o->gastos->sum('valor') : 0);
            $imprevistosCurso = round(((int) $o->cupo_maximo * (float) $o->precio_base) * 0.05, 2);
            $costoOperativoCurso = round($honorariosCurso + $gastosAdic + $imprevistosCurso, 2);
            $totalGastosAdicionalesPeriodo += $gastosAdic;
            $totalImprevistosPeriodo += $imprevistosCurso;

            $recaudoConfirmadoCurso = 0.0;

            foreach (($o->inscripciones ?? collect()) as $ins) {
                $st = strtolower(trim($ins->estado_inscripcion ?? ''));
                if (in_array($st, $estadosExcluidos, true)) {
                    continue;
                }

                // Tipo de aspirante (Gráfico 4)
                $tipoNom = strtolower($ins->aspirante?->tipoAspirante?->nombre ?? '');
                if (str_contains($tipoNom, 'estudiante')) {
                    $distTipos['estudiantes']++;
                } elseif (str_contains($tipoNom, 'egresado')) {
                    $distTipos['egresados']++;
                } else {
                    $distTipos['externos']++;
                }

                // Ciudad de residencia (Gráfico de Ciudades)
                $ciudadAsp = trim((string) ($ins->aspirante?->ciudad ?: $ins->aspirante?->ciudad_residencia ?: 'No especificada'));
                if ($ciudadAsp === '') {
                    $ciudadAsp = 'No especificada';
                }
                $distCiudadesMap[$ciudadAsp] = ($distCiudadesMap[$ciudadAsp] ?? 0) + 1;
                $totalCiudadesPeriodo++;

                if ($ins->liquidacion && isset($ins->liquidacion->valor_descuento)) {
                    $totalDescuentosPeriodo += (float) $ins->liquidacion->valor_descuento;
                }

                // Monto confirmado en cuotas pagadas
                $montoInsConfirmado = 0.0;
                if (in_array($st, $estadosAprobados, true) && $ins->liquidacion && $ins->liquidacion->cuotas) {
                    $montoInsConfirmado = (float) $ins->liquidacion->cuotas
                        ->where('estado_pago', 'pagada')
                        ->whereNotNull('valor_confirmado')
                        ->sum('valor_confirmado');
                }
                $recaudoConfirmadoCurso += $montoInsConfirmado;
                $totalIngresosConfirmados += $montoInsConfirmado;

                // Evolución mensual (Gráfico 3)
                $fechaRaw = $ins->fecha_inscripcion;
                if ($fechaRaw) {
                    $carbonFecha = \Carbon\Carbon::parse($fechaRaw);
                    $ym = $carbonFecha->format('Y-m');
                    if (!isset($evolucionMensualMap[$ym])) {
                        $evolucionMensualMap[$ym] = [
                            'mes' => $ym,
                            'etiqueta' => ($mesesNombres[(int) $carbonFecha->format('n')] ?? $carbonFecha->format('M')) . ' ' . $carbonFecha->format('Y'),
                            'inscripciones' => 0,
                            'recaudo' => 0.0,
                        ];
                    }
                    $evolucionMensualMap[$ym]['inscripciones']++;
                    $evolucionMensualMap[$ym]['recaudo'] += $montoInsConfirmado;
                }
            }

            $recaudoConfirmadoCurso += (float) ($o->inscripcionesEmpresas?->sum('monto_total') ?? 0);

            foreach (($o->inscripcionesEmpresas ?? collect()) as $emp) {
                $ciudadEmp = trim((string) ($emp->ciudad ?: 'No especificada'));
                $cantEmp = (int) ($emp->cantidad_inscritos ?? 0);
                if ($cantEmp > 0) {
                    $distCiudadesMap[$ciudadEmp] = ($distCiudadesMap[$ciudadEmp] ?? 0) + $cantEmp;
                    $totalCiudadesPeriodo += $cantEmp;
                }
            }

            $recaudacionCursos[] = [
                'id' => $o->oferta_academica_id,
                'nombre' => $o->nombre,
                'recaudo_confirmado' => round($recaudoConfirmadoCurso, 2),
                'costo_operativo' => $costoOperativoCurso,
                'meta_minima' => round((float) $o->recaudacion_minima, 2),
            ];
        }

        ksort($evolucionMensualMap);
        $evolucionMensual = array_values(array_map(function ($item) {
            $item['recaudo'] = round($item['recaudo'], 2);
            return $item;
        }, $evolucionMensualMap));

        arsort($distCiudadesMap);
        $ciudadesResumen = [];
        foreach ($distCiudadesMap as $nombreCiudad => $cant) {
            $ciudadesResumen[] = [
                'ciudad' => $nombreCiudad,
                'cantidad' => $cant,
                'porcentaje' => $totalCiudadesPeriodo > 0 ? round(($cant / $totalCiudadesPeriodo) * 100, 1) : 0,
            ];
        }

        // Mapeo detallado para la tabla de cursos
        $cursosTabla = $ofertasAceptadas->map(function ($o) use ($estadosExcluidos, $estadosAprobados) {
            $cupo = (int) $o->cupo_maximo;
            $empCant = (int) ($o->inscripcionesEmpresas?->sum('cantidad_inscritos') ?? 0);
            $insTotal = ($o->inscripciones ?? collect())->count() + $empCant;
            $insAprob = ($o->inscripciones ?? collect())->filter(function ($i) use ($estadosExcluidos, $estadosAprobados) {
                $st = strtolower(trim($i->estado_inscripcion ?? ''));
                return !in_array($st, $estadosExcluidos, true) && (in_array($st, $estadosAprobados, true) || empty($st));
            })->count() + $empCant;

            $pct = $cupo > 0 ? round(($insTotal / $cupo) * 100) : 0;

            $estadoId = (int) ($o->estado_oferta_id ?? 1);
            if ($estadoId === 3) {
                $estadoClase = 'cancelado';
                $estadoTexto = $o->estadoOferta?->nombre ?? 'Cancelada';
            } elseif ($estadoId === 2 || !$o->estaInscripcionAbierta()) {
                $estadoClase = 'finalizado';
                $estadoTexto = 'Inscripción Finalizada';
            } else {
                $estadoClase = 'activo';
                $estadoTexto = $o->estadoOferta?->nombre ?? 'Inscripción Abierta';
            }

            return [
                'id' => $o->oferta_academica_id,
                'codigo' => 'CUR-' . str_pad($o->oferta_academica_id, 3, '0', STR_PAD_LEFT),
                'nombre' => $o->nombre,
                'modalidad' => $o->modalidad,
                'cupos' => $cupo,
                'inscritos' => $insTotal,
                'pagos' => $insAprob,
                'porcentaje' => $pct,
                'estado_oferta_id' => $estadoId,
                'estadoClase' => $estadoClase,
                'estadoTexto' => $estadoTexto,
            ];
        })->values();

        return response()->json([
            'status' => 'success',
            'periodo' => $periodo,
            'periodos' => $periodosDb,
            'metricas' => [
                'cursos_activos' => $cursosActivos,
                'total_aspirantes' => $totalAspirantesInscritos,
                'recaudo_periodo' => round($recaudoPeriodo, 2),
                'pago_docentes' => round($pagoDocentes, 2),
                'costos_adicionales' => round($costosAdicionales, 2),
                'dinero_devuelto' => round($dineroDevuelto, 2),
                'inscripciones_aprobadas' => $inscripcionesAprobadasCount,
                'total_cupos' => $totalCuposHabilitados,
                'cupos_disponibles' => max(0, $totalCuposHabilitados - $totalAspirantesInscritos),
            ],
            'cursos' => $cursosTabla,
            'graficos' => [
                'recaudacion_cursos' => $recaudacionCursos,
                'ciudades' => $ciudadesResumen,
                'distribucion_aspirantes' => [
                    'estudiantes' => $distTipos['estudiantes'],
                    'egresados' => $distTipos['egresados'],
                    'externos' => $distTipos['externos'],
                    'total' => $distTipos['estudiantes'] + $distTipos['egresados'] + $distTipos['externos'],
                    'total_descuentos' => round($totalDescuentosPeriodo, 2),
                ],
            ],
        ]);
    }
}
