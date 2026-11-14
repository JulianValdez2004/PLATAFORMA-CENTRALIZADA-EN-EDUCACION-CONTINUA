<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Docente;
use App\Models\OfertaAcademica;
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
        ]);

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

        if ($request->filled('categoria_id') && $request->categoria_id !== 'Todas') {
            $query->where('categoria_id', $request->categoria_id);
        }

        if ($request->filled('periodo_academico_id') && $request->periodo_academico_id !== 'Todas') {
            $query->where('periodo_academico_id', $request->periodo_academico_id);
        }

        $ofertas = $query->orderBy('oferta_academica_id', 'asc')->get();

        return response()->json([
            'status' => 'success',
            'total' => $ofertas->count(),
            'data' => $ofertas,
        ]);
    }

    /**
     * Detalle específico de una oferta académica.
     */
    public function show(int $id): JsonResponse
    {
        $oferta = OfertaAcademica::with([
            'categoria',
            'tipoInscripcion',
            'periodoAcademico',
            'estadoOferta',
            'docentes',
        ])->find($id);

        if (!$oferta) {
            return response()->json(['error' => 'Oferta académica no encontrada'], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => $oferta,
        ]);
    }

    /**
     * Calcula dinámicamente los inscritos mínimos y viabilidad financiera del programa.
     * Toma en cuenta la recaudación mínima, el precio base, el cupo máximo y los honorarios del docente.
     */
    public function calcularMinimo(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'precio_base' => 'required|numeric|min:0',
            'recaudacion_minima' => 'required|numeric|min:0',
            'cupo_maximo' => 'nullable|integer|min:1',
            'docente_id' => 'nullable|exists:tbl_docentes,docente_id',
            'intensidad_horaria' => 'nullable|integer|min:1',
        ]);

        $precioBase = (float) $validated['precio_base'];
        $recaudacionMinima = (float) $validated['recaudacion_minima'];
        $cupoMaximo = isset($validated['cupo_maximo']) ? (int) $validated['cupo_maximo'] : null;

        $minimoInscritos = OfertaAcademica::calcularMinimoInscritos($recaudacionMinima, $precioBase);

        // Cálculo de honorarios de docente si aplica
        $costoDocente = 0.00;
        $docenteInfo = null;
        if (!empty($validated['docente_id']) && !empty($validated['intensidad_horaria'])) {
            $docente = Docente::find($validated['docente_id']);
            if ($docente) {
                $costoDocente = (float) $docente->valor_hora_base * (int) $validated['intensidad_horaria'];
                $docenteInfo = [
                    'docente_id' => $docente->docente_id,
                    'nombres_apellidos' => $docente->nombres_apellidos,
                    'valor_hora_base' => (float) $docente->valor_hora_base,
                    'costo_total_honorarios' => $costoDocente,
                ];
            }
        }

        $superaCupo = ($cupoMaximo !== null) ? ($minimoInscritos > $cupoMaximo) : false;
        $cubreDocente = ($costoDocente > 0) ? ($recaudacionMinima >= $costoDocente) : true;
        $esViable = !$superaCupo && $cubreDocente && ($minimoInscritos > 0 || ($recaudacionMinima == 0 && $precioBase == 0));

        $alerta = null;
        if ($superaCupo) {
            $alerta = "Inviable: El número mínimo de inscritos requeridos ({$minimoInscritos}) sobrepasa el cupo máximo ({$cupoMaximo}). Aumenta el precio base o amplía el cupo.";
        } elseif (!$cubreDocente) {
            $alerta = "Alerta Financiera: La recaudación mínima no cubre el costo de honorarios del docente ($" . number_format($costoDocente, 0, ',', '.') . ").";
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
                'costo_docente' => $costoDocente,
                'docente' => $docenteInfo,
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

        // Validación de honorarios del docente si se especificó
        $docente = null;
        $costoHonorarios = 0.00;
        if (!empty($validated['docente_id'])) {
            $docente = Docente::find($validated['docente_id']);
            if ($docente) {
                $costoHonorarios = (float) $docente->valor_hora_base * (int) $validated['intensidad_horaria'];
                if ((float) $validated['recaudacion_minima'] < $costoHonorarios) {
                    throw ValidationException::withMessages([
                        'recaudacion_minima' => [
                            "La recaudación mínima ($" . number_format($validated['recaudacion_minima'], 0, ',', '.') . ") no puede ser menor al costo total de honorarios del docente ($" . number_format($costoHonorarios, 0, ',', '.') . ").",
                        ],
                    ]);
                }
            }
        }

        // Estado por defecto: Inscripción Abierta (1)
        if (empty($validated['estado_oferta_id'])) {
            $validated['estado_oferta_id'] = 1;
        }

        $validated['creado_en'] = now();

        $docenteId = $validated['docente_id'] ?? null;
        unset($validated['docente_id']);

        $oferta = OfertaAcademica::create($validated);

        if ($docente && $docenteId) {
            $oferta->docentes()->attach($docenteId, [
                'valor_honorarios' => $costoHonorarios,
            ]);
        }

        $oferta->load(['categoria', 'tipoInscripcion', 'periodoAcademico', 'estadoOferta', 'docentes']);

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

        if (array_key_exists('recaudacion_minima', $validated) && !array_key_exists('minimo_inscritos', $validated)) {
            $precioBase = (float) ($validated['precio_base'] ?? $oferta->precio_base);
            $validated['minimo_inscritos'] = OfertaAcademica::calcularMinimoInscritos(
                (float) $validated['recaudacion_minima'],
                $precioBase
            );
        }

        $oferta->update($validated);
        $oferta->load(['categoria', 'tipoInscripcion', 'periodoAcademico', 'estadoOferta', 'docentes']);

        return response()->json([
            'status' => 'success',
            'message' => 'Oferta académica actualizada exitosamente.',
            'data' => $oferta,
        ]);
    }
}
