<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Docente;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DocenteAdminController extends Controller
{
    /**
     * Listado administrativo de docentes con métricas consolidadas y filtros.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Docente::query()->withCount('ofertas');

        // Búsqueda general
        if ($request->filled('q')) {
            $term = '%' . trim($request->input('q')) . '%';
            $query->where(function ($q) use ($term) {
                $q->where('nombres_apellidos', 'ILIKE', $term)
                  ->orWhere('numero_documento', 'ILIKE', $term)
                  ->orWhere('correo', 'ILIKE', $term)
                  ->orWhere('area_especialidad', 'ILIKE', $term);
            });
        }

        // Filtro por estado
        if ($request->filled('estado') && $request->input('estado') !== 'todos') {
            $query->where('estado', $request->input('estado'));
        }

        $docentes = $query->orderBy('docente_id', 'desc')->get();

        // Métricas para los cards del módulo
        $totalDocentes = Docente::count();
        $docentesActivos = Docente::where('estado', 'activo')->count();
        $docentesInhabilitados = Docente::where('estado', 'inactivo')->count();
        $promedioHora = round((float) Docente::avg('valor_hora_base'), 2);
        $docentesConOfertas = Docente::has('ofertas')->count();

        return response()->json([
            'status' => 'success',
            'data' => $docentes,
            'metricas' => [
                'total' => $totalDocentes,
                'activos' => $docentesActivos,
                'inhabilitados' => $docentesInhabilitados,
                'promedio_hora' => $promedioHora,
                'con_ofertas' => $docentesConOfertas,
            ],
        ]);
    }

    /**
     * Detalle de un docente con sus ofertas asignadas.
     */
    public function show(int $id): JsonResponse
    {
        $docente = Docente::with(['ofertas.categoria', 'ofertas.estadoOferta'])->find($id);

        if (!$docente) {
            return response()->json(['error' => 'Docente no encontrado'], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => $docente,
        ]);
    }

    /**
     * Crear un nuevo docente en la plataforma.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'numero_documento' => ['required', 'string', 'max:50', 'unique:tbl_docentes,numero_documento'],
            'nombres_apellidos' => ['required', 'string', 'max:255'],
            'correo' => ['nullable', 'email', 'max:255'],
            'telefono' => ['nullable', 'string', 'max:50'],
            'valor_hora_base' => ['required', 'numeric', 'min:0'],
            'area_especialidad' => ['nullable', 'string', 'max:255'],
            'estado' => ['nullable', Rule::in(['activo', 'inactivo'])],
        ], [
            'numero_documento.required' => 'El número de documento es obligatorio.',
            'numero_documento.unique' => 'Ya existe un docente registrado con este número de documento.',
            'nombres_apellidos.required' => 'Los nombres y apellidos son obligatorios.',
            'valor_hora_base.required' => 'La tarifa horaria base es obligatoria.',
            'valor_hora_base.min' => 'La tarifa horaria no puede ser negativa.',
        ]);

        if (empty($validated['estado'])) {
            $validated['estado'] = 'activo';
        }

        $docente = Docente::create($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Docente registrado exitosamente en el sistema.',
            'data' => $docente,
        ], 201);
    }

    /**
     * Actualizar los datos de un docente existente.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $docente = Docente::find($id);

        if (!$docente) {
            return response()->json(['error' => 'Docente no encontrado'], 404);
        }

        $validated = $request->validate([
            'numero_documento' => ['required', 'string', 'max:50', Rule::unique('tbl_docentes', 'numero_documento')->ignore($docente->docente_id, 'docente_id')],
            'nombres_apellidos' => ['required', 'string', 'max:255'],
            'correo' => ['nullable', 'email', 'max:255'],
            'telefono' => ['nullable', 'string', 'max:50'],
            'valor_hora_base' => ['required', 'numeric', 'min:0'],
            'area_especialidad' => ['nullable', 'string', 'max:255'],
            'estado' => ['nullable', Rule::in(['activo', 'inactivo'])],
        ], [
            'numero_documento.required' => 'El número de documento es obligatorio.',
            'numero_documento.unique' => 'Ya existe otro docente registrado con este número de documento.',
            'nombres_apellidos.required' => 'Los nombres y apellidos son obligatorios.',
            'valor_hora_base.required' => 'La tarifa horaria base es obligatoria.',
            'valor_hora_base.min' => 'La tarifa horaria no puede ser negativa.',
        ]);

        $docente->update($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Información del docente actualizada exitosamente.',
            'data' => $docente,
        ]);
    }

    /**
     * Alternar estado del docente (inhabilitar / habilitar).
     */
    public function toggleEstado(int $id): JsonResponse
    {
        $docente = Docente::find($id);

        if (!$docente) {
            return response()->json(['error' => 'Docente no encontrado'], 404);
        }

        $nuevoEstado = $docente->estado === 'activo' ? 'inactivo' : 'activo';
        $docente->estado = $nuevoEstado;
        $docente->save();

        $accion = $nuevoEstado === 'activo' ? 'habilitado' : 'inhabilitado';

        return response()->json([
            'status' => 'success',
            'message' => "El docente ha sido {$accion} correctamente.",
            'nuevo_estado' => $nuevoEstado,
            'data' => $docente,
        ]);
    }
}
