<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PeriodoAcademico;
use App\Models\TipoInscripcion;
use App\Models\CategoriaOferta;
use App\Models\Descuento;
use App\Services\GoogleDriveService;
use App\Services\NotificacionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Throwable;

class ParametrosAcademicosController extends Controller
{
    protected GoogleDriveService $driveService;

    public function __construct(GoogleDriveService $driveService)
    {
        $this->driveService = $driveService;
    }

    // =========================================================================
    // 1. GESTIÓN DE PERIODOS ACADÉMICOS
    // =========================================================================

    /**
     * Listar todos los periodos académicos con su métrica de ofertas.
     */
    public function indexPeriodos(): JsonResponse
    {
        $periodos = PeriodoAcademico::withCount('ofertas')
            ->orderBy('anio', 'desc')
            ->orderBy('periodo', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $periodos,
            'metricas' => [
                'total' => $periodos->count(),
                'activos' => $periodos->where('activo', true)->count(),
                'inactivos' => $periodos->where('activo', false)->count(),
            ]
        ]);
    }

    /**
     * Registrar y habilitar un nuevo periodo académico.
     * Genera automáticamente la subcarpeta correspondiente en Google Drive.
     */
    public function storePeriodo(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'anio' => 'required|integer|min:2020|max:2050',
            'periodo' => 'required|integer|in:1,2',
            'activo' => 'boolean',
            'estado' => 'sometimes|string|in:en_desarrollo,ejecutado,no_ejecutado',
            'fecha_inicio' => 'nullable|date',
            'fecha_fin' => 'nullable|date|after_or_equal:fecha_inicio',
            'observaciones' => 'nullable|string|max:500',
        ], [
            'anio.required' => 'El año académico es obligatorio (ej. 2026).',
            'periodo.required' => 'El periodo lectivo es obligatorio (1 o 2).',
            'fecha_fin.after_or_equal' => 'La fecha de fin debe ser posterior o igual a la fecha de inicio.',
        ]);

        // Verificar unicidad de año y periodo
        $existe = PeriodoAcademico::where('anio', $validated['anio'])
            ->where('periodo', $validated['periodo'])
            ->exists();

        if ($existe) {
            return response()->json([
                'success' => false,
                'message' => "El periodo académico {$validated['anio']}-{$validated['periodo']} ya se encuentra registrado en el sistema.",
            ], 422);
        }

        $estado = $validated['estado'] ?? (($validated['activo'] ?? true) ? 'en_desarrollo' : 'ejecutado');
        $periodo = PeriodoAcademico::create([
            'anio' => $validated['anio'],
            'periodo' => $validated['periodo'],
            'activo' => $estado === 'en_desarrollo',
            'estado' => $estado,
            'fecha_inicio' => $validated['fecha_inicio'] ?? null,
            'fecha_fin' => $validated['fecha_fin'] ?? null,
            'observaciones' => $validated['observaciones'] ?? null,
        ]);

        // Garantizar carpeta en Google Drive y capturar estado
        $driveFolderId = null;
        $driveMensaje = null;
        try {
            $driveFolderId = $this->driveService->obtenerOCrearCarpetaPeriodo($periodo->codigo);
            $driveMensaje = "Subcarpeta jerárquica '{$periodo->codigo}' creada exitosamente en Google Drive.";
        } catch (Throwable $e) {
            $driveMensaje = "Periodo registrado, pero no se pudo sincronizar de inmediato en Drive: " . $e->getMessage();
        }

        try {
            app(NotificacionService::class)->notificarStaff(
                'parametros',
                'periodo_creado',
                'Nuevo periodo académico creado',
                "Se ha registrado y habilitado el periodo académico {$periodo->codigo}.",
                '/admin/parametros'
            );
        } catch (Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Error notificando creación de periodo: ' . $e->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => "Periodo académico {$periodo->codigo} registrado y habilitado exitosamente.",
            'data' => $periodo->fresh()->loadCount('ofertas'),
            'drive' => [
                'folder_id' => $driveFolderId,
                'mensaje' => $driveMensaje,
            ]
        ], 201);
    }

    /**
     * Actualizar datos del periodo académico (fechas, notas, estado).
     */
    public function updatePeriodo(Request $request, int $id): JsonResponse
    {
        $periodo = PeriodoAcademico::findOrFail($id);

        $validated = $request->validate([
            'activo' => 'sometimes|boolean',
            'estado' => 'sometimes|string|in:en_desarrollo,ejecutado,no_ejecutado',
            'fecha_inicio' => 'nullable|date',
            'fecha_fin' => 'nullable|date|after_or_equal:fecha_inicio',
            'observaciones' => 'nullable|string|max:500',
        ]);

        if (isset($validated['estado'])) {
            $validated['activo'] = $validated['estado'] === 'en_desarrollo';
        } elseif (isset($validated['activo'])) {
            $validated['estado'] = $validated['activo'] ? 'en_desarrollo' : 'ejecutado';
        }

        $periodo->update($validated);

        return response()->json([
            'success' => true,
            'message' => "Periodo académico {$periodo->codigo} actualizado correctamente.",
            'data' => $periodo->fresh()->loadCount('ofertas'),
        ]);
    }

    /**
     * Alternar estado Activo / Inactivo del periodo.
     */
    public function toggleEstadoPeriodo(int $id): JsonResponse
    {
        $periodo = PeriodoAcademico::findOrFail($id);
        $periodo->activo = !$periodo->activo;
        $periodo->save();

        $estadoTexto = $periodo->activo ? 'habilitado' : 'inhabilitado';

        return response()->json([
            'success' => true,
            'message' => "El periodo {$periodo->codigo} ha sido {$estadoTexto} para inscripciones y ofertas.",
            'data' => $periodo->fresh()->loadCount('ofertas'),
        ]);
    }

    /**
     * Eliminar periodo académico si no tiene registros asociados en otras tablas.
     */
    public function destroyPeriodo(int $id): JsonResponse
    {
        $periodo = PeriodoAcademico::withCount('ofertas')->findOrFail($id);

        if ($periodo->ofertas_count > 0) {
            return response()->json([
                'success' => false,
                'message' => "No se puede eliminar el periodo {$periodo->codigo} porque tiene {$periodo->ofertas_count} programa(s) académico(s) asociados.",
            ], 422);
        }

        $codigo = $periodo->codigo;
        $periodo->delete();

        return response()->json([
            'success' => true,
            'message' => "Periodo académico {$codigo} eliminado correctamente.",
        ]);
    }

    // =========================================================================
    // 2. GESTIÓN DE CATEGORÍAS Y ÁREAS DE CURSOS (TIPO_INSCRIPCION)
    // =========================================================================

    /**
     * Listar todas las categorías/áreas de filtrado de cursos.
     */
    public function indexAreas(): JsonResponse
    {
        $areas = TipoInscripcion::withCount('ofertas')
            ->orderBy('nombre', 'asc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $areas,
            'metricas' => [
                'total' => $areas->count(),
                'visibles' => $areas->where('activo', true)->count(),
                'ocultas' => $areas->where('activo', false)->count(),
            ]
        ]);
    }

    /**
     * Crear una nueva categoría / área de conocimiento para filtrado.
     */
    public function storeArea(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nombre' => 'required|string|max:100|unique:tbl_tipos_inscripciones,nombre',
            'descripcion' => 'nullable|string|max:300',
            'icono' => 'nullable|string|max:50',
            'color' => 'nullable|string|max:20',
            'activo' => 'boolean',
            'estado' => 'sometimes|string|in:en_desarrollo,ejecutado,no_ejecutado',
        ], [
            'nombre.required' => 'El nombre de la categoría o área es obligatorio.',
            'nombre.unique' => 'Ya existe una categoría o área con este nombre.',
        ]);

        $area = TipoInscripcion::create([
            'nombre' => trim($validated['nombre']),
            'descripcion' => $validated['descripcion'] ?? null,
            'icono' => $validated['icono'] ?? 'folder',
            'color' => $validated['color'] ?? '#C20E1A',
            'activo' => $validated['activo'] ?? true,
        ]);

        return response()->json([
            'success' => true,
            'message' => "Categoría de filtrado '{$area->nombre}' añadida exitosamente.",
            'data' => $area->fresh()->loadCount('ofertas'),
        ], 201);
    }

    /**
     * Actualizar una categoría / área existente.
     */
    public function updateArea(Request $request, int $id): JsonResponse
    {
        $area = TipoInscripcion::findOrFail($id);

        $validated = $request->validate([
            'nombre' => [
                'required',
                'string',
                'max:100',
                Rule::unique('tbl_tipos_inscripciones', 'nombre')->ignore($area->tipo_inscripcion_id, 'tipo_inscripcion_id'),
            ],
            'descripcion' => 'nullable|string|max:300',
            'icono' => 'nullable|string|max:50',
            'color' => 'nullable|string|max:20',
            'activo' => 'sometimes|boolean',
        ], [
            'nombre.required' => 'El nombre del área es obligatorio.',
            'nombre.unique' => 'Ya existe otra categoría o área con este nombre.',
        ]);

        $area->update([
            'nombre' => trim($validated['nombre']),
            'descripcion' => $validated['descripcion'] ?? $area->descripcion,
            'icono' => $validated['icono'] ?? $area->icono,
            'color' => $validated['color'] ?? $area->color,
            'activo' => $validated['activo'] ?? $area->activo,
        ]);

        return response()->json([
            'success' => true,
            'message' => "Categoría de filtrado '{$area->nombre}' actualizada correctamente.",
            'data' => $area->fresh()->loadCount('ofertas'),
        ]);
    }

    /**
     * Alternar visibilidad de la categoría en el catálogo público.
     */
    public function toggleEstadoArea(int $id): JsonResponse
    {
        $area = TipoInscripcion::findOrFail($id);
        $area->activo = !$area->activo;
        $area->save();

        $estadoTexto = $area->activo ? 'visible en el catálogo público' : 'oculta de los filtros';

        return response()->json([
            'success' => true,
            'message' => "El área '{$area->nombre}' ahora está {$estadoTexto}.",
            'data' => $area->fresh()->loadCount('ofertas'),
        ]);
    }

    /**
     * Eliminar categoría si no tiene cursos vinculados.
     */
    public function destroyArea(int $id): JsonResponse
    {
        $area = TipoInscripcion::withCount('ofertas')->findOrFail($id);

        if ($area->ofertas_count > 0) {
            return response()->json([
                'success' => false,
                'message' => "No es posible eliminar '{$area->nombre}' porque tiene {$area->ofertas_count} oferta(s) académica(s) vinculada(s). En su lugar, puedes ocultarla del catálogo.",
            ], 422);
        }

        $nombre = $area->nombre;
        $area->delete();

        return response()->json([
            'success' => true,
            'message' => "Categoría '{$nombre}' eliminada correctamente.",
        ]);
    }

    // =========================================================================
    // 3. CATEGORÍAS DE OFERTAS (CURSOS, DIPLOMADOS, TALLERES)
    // =========================================================================

    public function indexCategoriasOferta(): JsonResponse
    {
        $categorias = CategoriaOferta::withCount('ofertas')->get();
        return response()->json([
            'success' => true,
            'data' => $categorias,
        ]);
    }

    // =========================================================================
    // 4. DESCUENTOS INSTITUCIONALES POR ROL DE ASPIRANTE
    // =========================================================================

    public function indexDescuentos(): JsonResponse
    {
        $descuentos = Descuento::with('tipoAspirante')
            ->whereHas('tipoAspirante', function ($q) {
                $q->where('nombre', 'NOT ILIKE', '%Beneficiario%');
            })
            ->orderBy('tipo_aspirante_id', 'asc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $descuentos,
        ]);
    }

    public function updateDescuento(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'porcentaje' => 'required|numeric|min:0|max:100',
            'activo' => 'boolean',
            'estado' => 'sometimes|string|in:en_desarrollo,ejecutado,no_ejecutado',
            'nombre' => 'nullable|string|max:255',
        ]);

        $descuento = Descuento::with('tipoAspirante')->findOrFail($id);
        $descuento->update([
            'porcentaje' => $validated['porcentaje'],
            'activo' => $validated['activo'] ?? $descuento->activo,
            'nombre' => $validated['nombre'] ?? $descuento->nombre,
        ]);

        return response()->json([
            'success' => true,
            'message' => "Descuento institucional '{$descuento->nombre}' actualizado a {$descuento->porcentaje}%.",
            'data' => $descuento,
        ]);
    }
}
