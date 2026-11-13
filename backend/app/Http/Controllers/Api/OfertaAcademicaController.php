<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\OfertaAcademica;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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
     * Calcula dinámicamente los inscritos mínimos requeridos para la recaudación mínima.
     * Fórmula: ceil(recaudacion_minima / precio_base)
     */
    public function calcularMinimo(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'precio_base' => 'required|numeric|min:0',
            'recaudacion_minima' => 'required|numeric|min:0',
        ]);

        $precioBase = (float) $validated['precio_base'];
        $recaudacionMinima = (float) $validated['recaudacion_minima'];

        $minimoInscritos = OfertaAcademica::calcularMinimoInscritos($recaudacionMinima, $precioBase);

        return response()->json([
            'status' => 'success',
            'data' => [
                'precio_base' => $precioBase,
                'recaudacion_minima' => $recaudacionMinima,
                'minimo_inscritos' => $minimoInscritos,
                'recaudacion_proyectada' => $minimoInscritos * $precioBase,
                'es_viable' => $minimoInscritos > 0 || ($recaudacionMinima == 0 && $precioBase == 0),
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

        // Si minimo_inscritos no fue provisto o es nulo, autocompletar con base en recaudación mínima
        if (!isset($validated['minimo_inscritos']) || $validated['minimo_inscritos'] === null) {
            $validated['minimo_inscritos'] = OfertaAcademica::calcularMinimoInscritos(
                (float) $validated['recaudacion_minima'],
                (float) $validated['precio_base']
            );
        }

        // Estado por defecto: Inscripción Abierta (1)
        if (empty($validated['estado_oferta_id'])) {
            $validated['estado_oferta_id'] = 1;
        }

        $validated['creado_en'] = now();

        $oferta = OfertaAcademica::create($validated);
        $oferta->load(['categoria', 'tipoInscripcion', 'periodoAcademico', 'estadoOferta']);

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
        $oferta->load(['categoria', 'tipoInscripcion', 'periodoAcademico', 'estadoOferta']);

        return response()->json([
            'status' => 'success',
            'message' => 'Oferta académica actualizada exitosamente.',
            'data' => $oferta,
        ]);
    }
}
