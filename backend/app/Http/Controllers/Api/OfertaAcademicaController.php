<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Docente;
use App\Models\OfertaAcademica;
use App\Models\OfertaGasto;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class OfertaAcademicaController extends Controller
{
    /**
     * Listado público de la oferta académica disponible para aspirantes.
     */
    public function index(Request $request): JsonResponse
    {
        $query = OfertaAcademica::with([
            'categoria:categoria_id,nombre',
            'tipoInscripcion:tipo_inscripcion_id,nombre',
            'periodoAcademico:periodo_academico_id,anio,periodo',
            'estadoOferta:estado_oferta_id,nombre',
            'docentes:tbl_docentes.docente_id,nombres_apellidos,valor_hora_base',
            'gastos',
        ])->withCount(['inscripciones as inscritos_confirmados']);

        // Filtrar por ofertas con inscripción abierta por defecto, a menos que se indique incluir_todas
        if ($request->boolean('incluir_todas')) {
            if ($request->filled('estado_oferta_id')) {
                $query->where('estado_oferta_id', $request->estado_oferta_id);
            }
        } else {
            $query->where('estado_oferta_id', 1);
        }

        if ($request->filled('modalidad') && $request->modalidad !== 'Todas') {
            $query->where('modalidad', $request->modalidad);
        }

        if ($request->filled('tipo_inscripcion_id') && $request->tipo_inscripcion_id !== 'Todas') {
            $query->where('tipo_inscripcion_id', $request->tipo_inscripcion_id);
        } elseif ($request->filled('area') && $request->area !== 'Todas') {
            $query->whereHas('tipoInscripcion', function ($q) use ($request) {
                $q->where('nombre', $request->area);
            });
        }

        if ($request->filled('periodo_academico_id') && $request->periodo_academico_id !== 'Todas') {
            $query->where('periodo_academico_id', $request->periodo_academico_id);
        }

        if ($request->filled('q')) {
            $busqueda = '%' . strtolower(trim($request->q)) . '%';
            $query->where(function ($q) use ($busqueda) {
                $q->whereRaw('LOWER(nombre) LIKE ?', [$busqueda])
                    ->orWhereRaw('LOWER(descripcion) LIKE ?', [$busqueda]);
            });
        }

        $ofertas = $query->orderBy('creado_en', 'desc')->get();

        return response()->json([
            'status' => 'success',
            'total' => $ofertas->count(),
            'data' => $ofertas,
        ]);
    }

    /**
     * Detalle específico de una oferta académica con estadísticas y distribución para gráficos.
     */
    public function show(int $id): JsonResponse
    {
        $oferta = OfertaAcademica::with([
            'categoria:categoria_id,nombre',
            'tipoInscripcion:tipo_inscripcion_id,nombre',
            'periodoAcademico:periodo_academico_id,anio,periodo',
            'estadoOferta:estado_oferta_id,nombre',
            'docentes:tbl_docentes.docente_id,nombres_apellidos,valor_hora_base,correo',
            'gastos',
            'inscripciones.aspirante.tipoAspirante',
            'inscripciones.aspirante.tipoDocumento',
            'inscripciones.aspirante.usuario',
            'inscripciones.aspirante.acudientes',
            'inscripciones.aspirante.informacionLaboral',
            'inscripciones.aspirante.informacionEscolar',
            'inscripciones.aspirante.informacionUnivalle.carrera',
        ])->find($id);

        if (!$oferta) {
            return response()->json(['error' => 'Oferta académica no encontrada'], 404);
        }

        // Métricas de Inscritos
        $totalInscritos = $oferta->inscripciones->count();
        $cupoMaximo = (int) $oferta->cupo_maximo;
        $minimoInscritos = (int) $oferta->minimo_inscritos;

        // Métricas de Recaudación Monetaria
        $precioBase = (float) $oferta->precio_base;
        $recaudacionMinima = (float) $oferta->recaudacion_minima;
        $totalRecaudado = $totalInscritos * $precioBase;

        // Distribución Geográfica por Ciudades
        $distribucionCiudades = [];
        $totalCiudadesRegistradas = 0;

        foreach ($oferta->inscripciones as $inscripcion) {
            $ciudad = $inscripcion->aspirante?->ciudad_residencia ?: 'No especificada';
            if (!isset($distribucionCiudades[$ciudad])) {
                $distribucionCiudades[$ciudad] = 0;
            }
            $distribucionCiudades[$ciudad]++;
            $totalCiudadesRegistradas++;
        }

        // Formatear distribución de ciudades con porcentajes
        $ciudadesData = [];
        foreach ($distribucionCiudades as $nombreCiudad => $cantidad) {
            $porcentaje = $totalCiudadesRegistradas > 0 ? round(($cantidad / $totalCiudadesRegistradas) * 100, 1) : 0;
            $ciudadesData[] = [
                'ciudad' => $nombreCiudad,
                'cantidad' => $cantidad,
                'porcentaje' => $porcentaje,
            ];
        }

        // Distribución por Tipos de Aspirante
        $distribucionTipos = [];
        $totalAspirantesRegistrados = 0;

        foreach ($oferta->inscripciones as $inscripcion) {
            $tipoNombre = $inscripcion->aspirante?->tipoAspirante?->nombre ?: 'Sin clasificar';
            if (!isset($distribucionTipos[$tipoNombre])) {
                $distribucionTipos[$tipoNombre] = 0;
            }
            $distribucionTipos[$tipoNombre]++;
            $totalAspirantesRegistrados++;
        }

        $tiposData = [];
        foreach ($distribucionTipos as $tipoNombre => $cantidad) {
            $porcentaje = $totalAspirantesRegistrados > 0 ? round(($cantidad / $totalAspirantesRegistrados) * 100, 1) : 0;
            $tiposData[] = [
                'tipo' => $tipoNombre,
                'cantidad' => $cantidad,
                'porcentaje' => $porcentaje,
            ];
        }

        // Lista detallada de aspirantes para visualización en acordeones
        $aspirantesListado = [];
        foreach ($oferta->inscripciones as $ins) {
            $asp = $ins->aspirante;
            if ($asp) {
                $laboral = $asp->informacionLaboral;
                $univalle = $asp->informacionUnivalle;
                $escolar = $asp->informacionEscolar;
                $acudiente = $asp->acudientes->first();

                $aspirantesListado[] = [
                    'inscripcion_id' => $ins->inscripcion_id,
                    'fecha_inscripcion' => $ins->fecha_inscripcion,
                    'estado' => $ins->estado,
                    'aspirante_id' => $asp->aspirante_id,
                    'nombres_apellidos' => trim($asp->nombres . ' ' . $asp->apellidos),
                    'tipo_documento' => $asp->tipoDocumento?->codigo ?: 'CC',
                    'numero_documento' => $asp->numero_documento,
                    'correo' => $asp->usuario?->correo ?: 'Sin correo registrado',
                    'telefono' => $asp->telefono_principal,
                    'direccion' => $asp->direccion_residencia,
                    'barrio' => $asp->barrio,
                    'ciudad' => $asp->ciudad_residencia,
                    'tipo_aspirante' => $asp->tipoAspirante?->nombre ?: 'General',
                    'informacion_laboral' => $laboral ? [
                        'tiene_empleo' => true,
                        'empresa' => $laboral->empresa,
                        'profesion' => $laboral->profesion,
                    ] : [
                        'tiene_empleo' => false,
                        'empresa' => null,
                        'profesion' => null,
                    ],
                    'informacion_univalle' => $univalle ? [
                        'carrera' => $univalle->carrera?->nombre,
                        'codigo_carrera' => $univalle->carrera?->codigo,
                    ] : null,
                    'informacion_escolar' => $escolar ? [
                        'colegio' => $escolar->colegio,
                        'grado' => $escolar->grado,
                    ] : null,
                    'acudiente' => $acudiente ? [
                        'nombres_apellidos' => trim($acudiente->nombres . ' ' . $acudiente->apellidos),
                        'numero_documento' => $acudiente->numero_documento,
                        'telefono' => $acudiente->telefono,
                        'correo' => $acudiente->correo,
                    ] : null,
                ];
            }
        }

        // Cálculo de Costos: Docentes y Otros Gastos Operativos
        $honorariosDocentes = 0.00;
        $horasDocentesTotal = 0;
        foreach ($oferta->docentes as $doc) {
            $horasDoc = isset($doc->pivot->horas_asignadas) ? (int) $doc->pivot->horas_asignadas : (int) $oferta->intensidad_horaria;
            $tarifaDoc = isset($doc->pivot->valor_hora) && (float) $doc->pivot->valor_hora > 0 ? (float) $doc->pivot->valor_hora : (float) $doc->valor_hora_base;
            $honorariosDoc = isset($doc->pivot->valor_honorarios) && (float) $doc->pivot->valor_honorarios > 0 ? (float) $doc->pivot->valor_honorarios : ($horasDoc * $tarifaDoc);

            $honorariosDocentes += $honorariosDoc;
            $horasDocentesTotal += $horasDoc;
        }

        $totalOtrosGastos = (float) $oferta->gastos->sum('valor');
        $costoOperativoTotal = $honorariosDocentes + $totalOtrosGastos;
        $margenActual = $totalRecaudado - $costoOperativoTotal;
        $margenProyectado = $recaudacionMinima - $costoOperativoTotal;
        $viabilidadAlcanzada = ($totalRecaudado >= $recaudacionMinima) && ($totalRecaudado >= $costoOperativoTotal) && ($totalInscritos >= $minimoInscritos);

        return response()->json([
            'status' => 'success',
            'data' => $oferta,
            'estadisticas' => [
                // 1. Gráfico de Cantidad de Inscritos
                'total_inscritos' => $totalInscritos,
                'cupo_maximo' => $cupoMaximo,
                'minimo_inscritos' => $minimoInscritos,
                'cupos_disponibles' => max(0, $cupoMaximo - $totalInscritos),
                'faltantes_minimo' => max(0, $minimoInscritos - $totalInscritos),
                'porcentaje_minimo' => $minimoInscritos > 0 ? round(($totalInscritos / $minimoInscritos) * 100, 1) : 0,
                'porcentaje_cupo' => $cupoMaximo > 0 ? round(($totalInscritos / $cupoMaximo) * 100, 1) : 0,

                // 2. Gráfico de Recaudación Monetaria
                'precio_base' => $precioBase,
                'recaudado_actual' => $totalRecaudado,
                'recaudacion_minima' => $recaudacionMinima,
                'recaudacion_potencial_maxima' => $cupoMaximo * $precioBase,
                'faltante_recaudacion_minima' => max(0, $recaudacionMinima - $totalRecaudado),
                'porcentaje_recaudacion_minima' => $recaudacionMinima > 0 ? round(($totalRecaudado / $recaudacionMinima) * 100, 1) : 0,

                // 3. Parámetros de Viabilidad, Costos y Margen Operacional
                'honorarios_docentes' => $honorariosDocentes,
                'horas_docentes_asignadas' => $horasDocentesTotal,
                'intensidad_horaria' => (int) $oferta->intensidad_horaria,
                'total_otros_gastos' => $totalOtrosGastos,
                'costo_operativo_total' => $costoOperativoTotal,
                'margen_actual' => $margenActual,
                'margen_proyectado' => $margenProyectado,
                'porcentaje_costo_cubierto' => $costoOperativoTotal > 0 ? round(($totalRecaudado / $costoOperativoTotal) * 100, 1) : 100,
                'viabilidad_alcanzada' => $viabilidadAlcanzada,

                // 4. Gráfico de Ciudades
                'ciudades' => $ciudadesData,

                // 5. Gráfico de Tipos de Aspirante (Estudiantes, Egresados, Externos)
                'tipos_aspirante' => $tiposData,

                // Detalle de participantes
                'aspirantes' => $aspirantesListado,
            ],
        ]);
    }

    /**
     * Procesa y valida la lista de docentes y gastos para verificar viabilidad y coherencia de horas.
     */
    private function resolverCostosYDocentes(array $validated, int $intensidadHoraria): array
    {
        $docentesParsed = [];
        $costoDocentes = 0.00;
        $horasDocentesTotal = 0;

        if (!empty($validated['docentes']) && is_array($validated['docentes'])) {
            foreach ($validated['docentes'] as $docItem) {
                $docId = (int) $docItem['docente_id'];
                $docenteModel = Docente::find($docId);
                if (!$docenteModel) {
                    continue;
                }
                $horas = isset($docItem['horas_asignadas']) ? (int) $docItem['horas_asignadas'] : 0;
                $tarifa = isset($docItem['valor_hora']) && $docItem['valor_hora'] !== null && $docItem['valor_hora'] !== ''
                    ? (float) $docItem['valor_hora']
                    : (float) $docenteModel->valor_hora_base;
                $honorarios = $horas * $tarifa;

                $horasDocentesTotal += $horas;
                $costoDocentes += $honorarios;

                $docentesParsed[] = [
                    'docente_id' => $docId,
                    'area_materia' => !empty($docItem['area_materia']) ? trim($docItem['area_materia']) : 'Docencia Modular',
                    'horas_asignadas' => $horas,
                    'valor_hora' => $tarifa,
                    'valor_honorarios' => $honorarios,
                    'nombres_apellidos' => $docenteModel->nombres_apellidos,
                ];
            }
        } elseif (!empty($validated['docente_id'])) {
            // Retrocompatibilidad con docente_id único
            $docId = (int) $validated['docente_id'];
            $docenteModel = Docente::find($docId);
            if ($docenteModel) {
                $horas = $intensidadHoraria;
                $tarifa = (float) $docenteModel->valor_hora_base;
                $honorarios = $horas * $tarifa;
                $horasDocentesTotal = $horas;
                $costoDocentes = $honorarios;

                $docentesParsed[] = [
                    'docente_id' => $docId,
                    'area_materia' => 'Docencia Principal',
                    'horas_asignadas' => $horas,
                    'valor_hora' => $tarifa,
                    'valor_honorarios' => $honorarios,
                    'nombres_apellidos' => $docenteModel->nombres_apellidos,
                ];
            }
        }

        // Gastos operativos adicionales
        $gastosParsed = [];
        $totalGastos = 0.00;
        if (!empty($validated['gastos']) && is_array($validated['gastos'])) {
            foreach ($validated['gastos'] as $gastoItem) {
                if (empty($gastoItem['concepto'])) continue;
                $val = isset($gastoItem['valor']) ? (float) $gastoItem['valor'] : 0.00;
                $totalGastos += $val;
                $gastosParsed[] = [
                    'concepto' => trim($gastoItem['concepto']),
                    'valor' => $val,
                    'observaciones' => !empty($gastoItem['observaciones']) ? trim($gastoItem['observaciones']) : null,
                ];
            }
        }

        $costoOperativoTotal = $costoDocentes + $totalGastos;

        return [
            'docentes' => $docentesParsed,
            'costo_docentes' => $costoDocentes,
            'horas_docentes_total' => $horasDocentesTotal,
            'gastos' => $gastosParsed,
            'total_gastos' => $totalGastos,
            'costo_operativo_total' => $costoOperativoTotal,
        ];
    }

    /**
     * Calcula dinámicamente los inscritos mínimos y viabilidad financiera del programa.
     * Toma en cuenta la recaudación mínima, el precio base, el cupo máximo, honorarios de docentes y otros gastos.
     */
    public function calcularMinimo(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'precio_base' => 'required|numeric|min:0',
            'recaudacion_minima' => 'required|numeric|min:0',
            'cupo_maximo' => 'nullable|integer|min:1',
            'intensidad_horaria' => 'nullable|integer|min:1',
            'docente_id' => 'nullable|exists:tbl_docentes,docente_id',
            'docentes' => 'nullable|array',
            'docentes.*.docente_id' => 'required_with:docentes|exists:tbl_docentes,docente_id',
            'docentes.*.area_materia' => 'nullable|string|max:150',
            'docentes.*.horas_asignadas' => 'nullable|numeric|min:0',
            'docentes.*.valor_hora' => 'nullable|numeric|min:0',
            'gastos' => 'nullable|array',
            'gastos.*.concepto' => 'required_with:gastos|string|max:255',
            'gastos.*.valor' => 'required_with:gastos|numeric|min:0',
        ]);

        $precioBase = (float) $validated['precio_base'];
        $recaudacionMinima = (float) $validated['recaudacion_minima'];
        $cupoMaximo = isset($validated['cupo_maximo']) ? (int) $validated['cupo_maximo'] : null;
        $intensidadHoraria = (int) ($validated['intensidad_horaria'] ?? 0);

        $minimoInscritos = OfertaAcademica::calcularMinimoInscritos($recaudacionMinima, $precioBase);

        // Desglose de costos (docentes + otros gastos)
        $analisis = $this->resolverCostosYDocentes($validated, $intensidadHoraria);
        $costoDocentes = $analisis['costo_docentes'];
        $totalGastos = $analisis['total_gastos'];
        $costoOperativoTotal = $analisis['costo_operativo_total'];
        $horasDocentesTotal = $analisis['horas_docentes_total'];

        $superaCupo = ($cupoMaximo !== null) ? ($minimoInscritos > $cupoMaximo) : false;
        $cubreCostos = ($costoOperativoTotal > 0) ? ($recaudacionMinima >= $costoOperativoTotal) : true;
        $horasValidas = ($intensidadHoraria > 0) ? ($horasDocentesTotal <= $intensidadHoraria) : true;
        $esViable = !$superaCupo && $cubreCostos && ($minimoInscritos > 0 || ($recaudacionMinima == 0 && $precioBase == 0));

        $alerta = null;
        if ($superaCupo) {
            $alerta = "Inviable: El número mínimo de inscritos requeridos ({$minimoInscritos}) sobrepasa el cupo máximo ({$cupoMaximo}). Aumenta el precio base o amplía el cupo.";
        } elseif (!$horasValidas) {
            $alerta = "Inconsistencia de Horas: La suma de horas de los docentes ({$horasDocentesTotal} h) supera la intensidad del curso ({$intensidadHoraria} h).";
        } elseif (!$cubreCostos) {
            $alerta = "Alerta Financiera: La recaudación mínima no cubre el costo operativo total ($" . number_format($costoOperativoTotal, 0, ',', '.') . " = Docentes: $" . number_format($costoDocentes, 0, ',', '.') . " + Gastos: $" . number_format($totalGastos, 0, ',', '.') . ").";
        }

        return response()->json([
            'status' => 'success',
            'data' => [
                'precio_base' => $precioBase,
                'recaudacion_minima' => $recaudacionMinima,
                'minimo_inscritos' => $minimoInscritos,
                'recaudacion_proyectada' => $minimoInscritos * $precioBase,
                'cupo_maximo' => $cupoMaximo,
                'supera_cupo' => $superaCupo,
                'costo_docente' => $costoDocentes,
                'costo_docentes' => $costoDocentes,
                'costo_gastos' => $totalGastos,
                'costo_operativo_total' => $costoOperativoTotal,
                'horas_docentes_total' => $horasDocentesTotal,
                'intensidad_horaria' => $intensidadHoraria,
                'docentes' => $analisis['docentes'],
                'gastos' => $analisis['gastos'],
                'es_viable' => $esViable,
                'alerta' => $alerta,
            ],
        ]);
    }

    /**
     * Registra una nueva oferta académica en el sistema.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'categoria_id' => 'required|exists:tbl_categorias_ofertas,categoria_id',
            'tipo_inscripcion_id' => 'required|exists:tbl_tipos_inscripciones,tipo_inscripcion_id',
            'docente_id' => 'nullable|exists:tbl_docentes,docente_id',
            'docentes' => 'nullable|array',
            'docentes.*.docente_id' => 'required_with:docentes|exists:tbl_docentes,docente_id',
            'docentes.*.area_materia' => 'nullable|string|max:150',
            'docentes.*.horas_asignadas' => 'nullable|numeric|min:0',
            'docentes.*.valor_hora' => 'nullable|numeric|min:0',
            'gastos' => 'nullable|array',
            'gastos.*.concepto' => 'required_with:gastos|string|max:255',
            'gastos.*.valor' => 'required_with:gastos|numeric|min:0',
            'gastos.*.observaciones' => 'nullable|string',
            'nombre' => 'required|string|max:255',
            'descripcion' => 'nullable|string',
            'modalidad' => 'required|in:Presencial,Virtual',
            'intensidad_horaria' => 'required|integer|min:1',
            'precio_base' => 'required|numeric|min:0',
            'recaudacion_minima' => 'required|numeric|min:0',
            'periodo_academico_id' => 'required|exists:tbl_periodos_academicos,periodo_academico_id',
            'fecha_apertura' => 'required|date',
            'fecha_cierre_inscripciones' => 'required|date|after_or_equal:fecha_apertura',
            'fecha_inicio' => 'required|date|after_or_equal:fecha_cierre_inscripciones',
            'fecha_fin' => 'required|date|after_or_equal:fecha_inicio',
            'minimo_inscritos' => 'nullable|integer|min:0',
            'cupo_maximo' => 'required|integer|min:1',
            'estado_oferta_id' => 'nullable|exists:tbl_estados_ofertas,estado_oferta_id',
            'url_pago' => 'nullable|string|max:500',
            'imagen_url' => 'nullable|string|max:1000',
        ]);

        // Autocompletar minimo_inscritos con base en la fórmula de viabilidad
        if (!isset($validated['minimo_inscritos']) || $validated['minimo_inscritos'] === null) {
            $validated['minimo_inscritos'] = OfertaAcademica::calcularMinimoInscritos(
                (float) $validated['recaudacion_minima'],
                (float) $validated['precio_base']
            );
        }

        // Validación de viabilidad: el mínimo de inscritos no puede superar el cupo del curso
        if ($validated['minimo_inscritos'] > $validated['cupo_maximo']) {
            throw ValidationException::withMessages([
                'minimo_inscritos' => [
                    "El mínimo de inscritos calculado ({$validated['minimo_inscritos']}) supera el cupo máximo del curso ({$validated['cupo_maximo']}). El programa es financieramente inviable con estos parámetros.",
                ],
            ]);
        }

        $intensidad = (int) $validated['intensidad_horaria'];
        $analisisCostos = $this->resolverCostosYDocentes($validated, $intensidad);

        // Validación estricta: las horas de los docentes deben sumar exactamente la intensidad horaria del programa
        if (!empty($analisisCostos['docentes'])) {
            if ($analisisCostos['horas_docentes_total'] !== $intensidad) {
                if ($analisisCostos['horas_docentes_total'] < $intensidad) {
                    $faltan = $intensidad - $analisisCostos['horas_docentes_total'];
                    throw ValidationException::withMessages([
                        'intensidad_horaria' => [
                            "Distribución incompleta de horas: Debe distribuir las {$intensidad} horas completas del programa entre los docentes asignados. Faltan {$faltan} horas por asignar.",
                        ],
                    ]);
                } else {
                    $exceso = $analisisCostos['horas_docentes_total'] - $intensidad;
                    throw ValidationException::withMessages([
                        'intensidad_horaria' => [
                            "La suma de horas asignadas a los docentes ({$analisisCostos['horas_docentes_total']} h) excede la intensidad horaria total del curso ({$intensidad} h) por {$exceso} horas.",
                        ],
                    ]);
                }
            }
        }

        // Validación de viabilidad financiera: recaudación mínima debe cubrir costos operativos
        $costoOperativoTotal = $analisisCostos['costo_operativo_total'];
        if ((float) $validated['recaudacion_minima'] < $costoOperativoTotal) {
            throw ValidationException::withMessages([
                'recaudacion_minima' => [
                    "La recaudación mínima ($" . number_format($validated['recaudacion_minima'], 0, ',', '.') . ") no puede ser menor al costo operativo total del programa ($" . number_format($costoOperativoTotal, 0, ',', '.') . " = Docentes: $" . number_format($analisisCostos['costo_docentes'], 0, ',', '.') . " + Otros Gastos: $" . number_format($analisisCostos['total_gastos'], 0, ',', '.') . ").",
                ],
            ]);
        }

        // Estado por defecto: Inscripción Abierta (1)
        if (empty($validated['estado_oferta_id'])) {
            $validated['estado_oferta_id'] = 1;
        }

        $validated['creado_en'] = now();

        // Extraer docentes y gastos para guardado relacional
        $docentesToSync = $analisisCostos['docentes'];
        $gastosToCreate = $analisisCostos['gastos'];
        unset($validated['docente_id'], $validated['docentes'], $validated['gastos']);

        $oferta = OfertaAcademica::create($validated);

        // Asignar docentes en tabla intermedia tbl_oferta_docentes
        foreach ($docentesToSync as $doc) {
            $oferta->docentes()->attach($doc['docente_id'], [
                'area_materia' => $doc['area_materia'],
                'horas_asignadas' => $doc['horas_asignadas'],
                'valor_hora' => $doc['valor_hora'],
                'valor_honorarios' => $doc['valor_honorarios'],
            ]);
        }

        // Registrar otros gastos operativos en tbl_oferta_gastos
        foreach ($gastosToCreate as $gasto) {
            $oferta->gastos()->create([
                'concepto' => $gasto['concepto'],
                'valor' => $gasto['valor'],
                'observaciones' => $gasto['observaciones'],
            ]);
        }

        $oferta->load(['categoria', 'tipoInscripcion', 'periodoAcademico', 'estadoOferta', 'docentes', 'gastos']);

        return response()->json([
            'status' => 'success',
            'message' => 'Oferta académica creada exitosamente.',
            'data' => $oferta,
        ], 201);
    }

    /**
     * Actualiza una oferta académica existente.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $oferta = OfertaAcademica::find($id);

        if (!$oferta) {
            return response()->json(['error' => 'Oferta académica no encontrada'], 404);
        }

        $validated = $request->validate([
            'categoria_id' => 'sometimes|required|exists:tbl_categorias_ofertas,categoria_id',
            'tipo_inscripcion_id' => 'sometimes|required|exists:tbl_tipos_inscripciones,tipo_inscripcion_id',
            'docente_id' => 'nullable|exists:tbl_docentes,docente_id',
            'docentes' => 'nullable|array',
            'docentes.*.docente_id' => 'required_with:docentes|exists:tbl_docentes,docente_id',
            'docentes.*.area_materia' => 'nullable|string|max:150',
            'docentes.*.horas_asignadas' => 'nullable|numeric|min:0',
            'docentes.*.valor_hora' => 'nullable|numeric|min:0',
            'gastos' => 'nullable|array',
            'gastos.*.concepto' => 'required_with:gastos|string|max:255',
            'gastos.*.valor' => 'required_with:gastos|numeric|min:0',
            'gastos.*.observaciones' => 'nullable|string',
            'nombre' => 'sometimes|required|string|max:255',
            'descripcion' => 'nullable|string',
            'modalidad' => 'sometimes|required|in:Presencial,Virtual',
            'intensidad_horaria' => 'sometimes|required|integer|min:1',
            'precio_base' => 'sometimes|required|numeric|min:0',
            'recaudacion_minima' => 'sometimes|required|numeric|min:0',
            'periodo_academico_id' => 'sometimes|required|exists:tbl_periodos_academicos,periodo_academico_id',
            'fecha_apertura' => 'sometimes|required|date',
            'fecha_cierre_inscripciones' => 'sometimes|required|date',
            'fecha_inicio' => 'sometimes|required|date',
            'fecha_fin' => 'sometimes|required|date',
            'minimo_inscritos' => 'nullable|integer|min:0',
            'cupo_maximo' => 'sometimes|required|integer|min:1',
            'estado_oferta_id' => 'sometimes|required|exists:tbl_estados_ofertas,estado_oferta_id',
            'url_pago' => 'nullable|string|max:500',
            'imagen_url' => 'nullable|string|max:1000',
        ]);

        $intensidad = (int) ($validated['intensidad_horaria'] ?? $oferta->intensidad_horaria);
        $recaudacionMinima = array_key_exists('recaudacion_minima', $validated)
            ? (float) $validated['recaudacion_minima']
            : (float) $oferta->recaudacion_minima;

        // Si se enviaron docentes o gastos para actualización
        $actualizarDocentes = array_key_exists('docentes', $validated) || array_key_exists('docente_id', $validated);
        $actualizarGastos = array_key_exists('gastos', $validated);

        if ($actualizarDocentes || $actualizarGastos) {
            $analisisCostos = $this->resolverCostosYDocentes($validated, $intensidad);

            if (!empty($analisisCostos['docentes'])) {
                if ($analisisCostos['horas_docentes_total'] !== $intensidad) {
                    if ($analisisCostos['horas_docentes_total'] < $intensidad) {
                        $faltan = $intensidad - $analisisCostos['horas_docentes_total'];
                        throw ValidationException::withMessages([
                            'intensidad_horaria' => [
                                "Distribución incompleta de horas: Debe distribuir las {$intensidad} horas completas del programa entre los docentes asignados. Faltan {$faltan} horas por asignar.",
                            ],
                        ]);
                    } else {
                        $exceso = $analisisCostos['horas_docentes_total'] - $intensidad;
                        throw ValidationException::withMessages([
                            'intensidad_horaria' => [
                                "La suma de horas asignadas a los docentes ({$analisisCostos['horas_docentes_total']} h) excede la intensidad horaria del curso ({$intensidad} h) por {$exceso} horas.",
                            ],
                        ]);
                    }
                }
            }

            if ($recaudacionMinima < $analisisCostos['costo_operativo_total']) {
                throw ValidationException::withMessages([
                    'recaudacion_minima' => [
                        "La recaudación mínima ($" . number_format($recaudacionMinima, 0, ',', '.') . ") no puede ser menor al costo operativo total del programa ($" . number_format($analisisCostos['costo_operativo_total'], 0, ',', '.') . ").",
                    ],
                ]);
            }

            if ($actualizarDocentes) {
                $oferta->docentes()->detach();
                foreach ($analisisCostos['docentes'] as $doc) {
                    $oferta->docentes()->attach($doc['docente_id'], [
                        'area_materia' => $doc['area_materia'],
                        'horas_asignadas' => $doc['horas_asignadas'],
                        'valor_hora' => $doc['valor_hora'],
                        'valor_honorarios' => $doc['valor_honorarios'],
                    ]);
                }
            }

            if ($actualizarGastos) {
                $oferta->gastos()->delete();
                foreach ($analisisCostos['gastos'] as $gasto) {
                    $oferta->gastos()->create([
                        'concepto' => $gasto['concepto'],
                        'valor' => $gasto['valor'],
                        'observaciones' => $gasto['observaciones'],
                    ]);
                }
            }
        }

        if (array_key_exists('recaudacion_minima', $validated) && !array_key_exists('minimo_inscritos', $validated)) {
            $precioBase = (float) ($validated['precio_base'] ?? $oferta->precio_base);
            $validated['minimo_inscritos'] = OfertaAcademica::calcularMinimoInscritos(
                $recaudacionMinima,
                $precioBase
            );
        }

        unset($validated['docente_id'], $validated['docentes'], $validated['gastos']);
        $oferta->update($validated);
        $oferta->load(['categoria', 'tipoInscripcion', 'periodoAcademico', 'estadoOferta', 'docentes', 'gastos']);

        return response()->json([
            'status' => 'success',
            'message' => 'Oferta académica actualizada exitosamente.',
            'data' => $oferta,
        ]);
    }
}
