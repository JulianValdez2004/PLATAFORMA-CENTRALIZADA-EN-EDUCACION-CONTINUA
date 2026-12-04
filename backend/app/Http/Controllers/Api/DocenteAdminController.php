<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Docente;
use App\Models\EstadoOferta;
use App\Models\OfertaAcademica;
use App\Models\PeriodoAcademico;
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
        Docente::firstOrCreate(
            ['numero_documento' => '0000000000'],
            [
                'nombres_apellidos' => 'Docente Sin Asignar',
                'correo' => 'sinasignar@correounivalle.edu.co',
                'telefono' => '0000000000',
                'valor_hora_base' => 0,
                'area_especialidad' => 'Por definir',
                'estado' => 'activo',
            ]
        );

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
            'numero_documento' => ['required', 'string', 'regex:/^[0-9]+$/', 'max:50', 'unique:tbl_docentes,numero_documento'],
            'nombres_apellidos' => ['required', 'string', 'max:255'],
            'correo' => ['required', 'email', 'max:255', 'unique:tbl_docentes,correo'],
            'telefono' => ['required', 'string', 'regex:/^[0-9]+$/', 'max:50', 'unique:tbl_docentes,telefono'],
            'valor_hora_base' => ['required', 'numeric', 'min:1'],
            'area_especialidad' => ['required', 'string', 'max:255'],
            'estado' => ['required', Rule::in(['activo', 'inactivo'])],
        ], [
            'numero_documento.required' => 'El número de documento es obligatorio.',
            'numero_documento.regex' => 'El número de documento debe contener únicamente dígitos numéricos.',
            'numero_documento.unique' => 'Ya existe un docente registrado con este número de documento.',
            'nombres_apellidos.required' => 'Los nombres y apellidos son obligatorios.',
            'correo.required' => 'El correo institucional es obligatorio.',
            'correo.email' => 'Ingresa un correo electrónico válido.',
            'correo.regex' => 'El correo del docente debe pertenecer al dominio institucional @correounivalle.edu.co.',
            'correo.unique' => 'Ya existe un docente registrado con este correo institucional.',
            'telefono.required' => 'El número de teléfono es obligatorio.',
            'telefono.regex' => 'El teléfono debe contener únicamente dígitos numéricos.',
            'telefono.unique' => 'Ya existe un docente registrado con este número de teléfono.',
            'valor_hora_base.required' => 'La tarifa horaria base es obligatoria.',
            'valor_hora_base.numeric' => 'La tarifa horaria base debe ser un valor numérico.',
            'valor_hora_base.min' => 'La tarifa horaria base debe ser mayor a $0.',
            'area_especialidad.required' => 'El área de especialidad es obligatoria.',
            'estado.required' => 'El estado del docente es obligatorio.',
        ]);

        $validated['correo'] = strtolower(trim($validated['correo']));
        $validated['telefono'] = trim($validated['telefono']);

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
            'numero_documento' => ['required', 'string', 'regex:/^[0-9]+$/', 'max:50', Rule::unique('tbl_docentes', 'numero_documento')->ignore($docente->docente_id, 'docente_id')],
            'nombres_apellidos' => ['required', 'string', 'max:255'],
            'correo' => ['required', 'email', 'max:255', Rule::unique('tbl_docentes', 'correo')->ignore($docente->docente_id, 'docente_id')],
            'telefono' => ['required', 'string', 'regex:/^[0-9]+$/', 'max:50', Rule::unique('tbl_docentes', 'telefono')->ignore($docente->docente_id, 'docente_id')],
            'valor_hora_base' => ['required', 'numeric', 'min:1'],
            'area_especialidad' => ['required', 'string', 'max:255'],
            'estado' => ['required', Rule::in(['activo', 'inactivo'])],
        ], [
            'numero_documento.required' => 'El número de documento es obligatorio.',
            'numero_documento.regex' => 'El número de documento debe contener únicamente dígitos numéricos.',
            'numero_documento.unique' => 'Ya existe otro docente registrado con este número de documento.',
            'nombres_apellidos.required' => 'Los nombres y apellidos son obligatorios.',
            'correo.required' => 'El correo institucional es obligatorio.',
            'correo.email' => 'Ingresa un correo electrónico válido.',
            'correo.regex' => 'El correo del docente debe pertenecer al dominio institucional @correounivalle.edu.co.',
            'correo.unique' => 'Ya existe otro docente registrado con este correo institucional.',
            'telefono.required' => 'El número de teléfono es obligatorio.',
            'telefono.regex' => 'El teléfono debe contener únicamente dígitos numéricos.',
            'telefono.unique' => 'Ya existe otro docente registrado con este número de teléfono.',
            'valor_hora_base.required' => 'La tarifa horaria base es obligatoria.',
            'valor_hora_base.numeric' => 'La tarifa horaria base debe ser un valor numérico.',
            'valor_hora_base.min' => 'La tarifa horaria base debe ser mayor a $0.',
            'area_especialidad.required' => 'El área de especialidad es obligatoria.',
            'estado.required' => 'El estado del docente es obligatorio.',
        ]);

        $validated['correo'] = strtolower(trim($validated['correo']));
        $validated['telefono'] = trim($validated['telefono']);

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

    /**
     * Consolidado de pagos a docentes por periodo académico (solo programas en estado Inscripción Finalizada).
     */
    public function pagosPorPeriodo(Request $request): JsonResponse
    {
        OfertaAcademica::sincronizarEstadosVencidos();

        $periodos = PeriodoAcademico::orderByDesc('anio')
            ->orderByDesc('periodo')
            ->get()
            ->map(fn ($p) => [
                'periodo_academico_id' => $p->periodo_academico_id,
                'codigo' => "{$p->anio}-{$p->periodo}",
                'activo' => (bool) $p->activo,
            ])
            ->values();

        $periodoParam = $request->query('periodo_academico_id');
        if ($periodoParam === null || $periodoParam === '') {
            $actual = $periodos->firstWhere('activo', true) ?? $periodos->first();
            $periodoParam = $actual ? (string) $actual['periodo_academico_id'] : 'Todos';
        }

        $ofertasQuery = OfertaAcademica::with([
            'docentes',
            'categoria:categoria_id,nombre',
            'periodoAcademico:periodo_academico_id,anio,periodo',
        ])->where('estado_oferta_id', EstadoOferta::INSCRIPCION_FINALIZADA);

        if ($periodoParam !== 'Todos') {
            $ofertasQuery->where('periodo_academico_id', (int) $periodoParam);
        }

        $ofertasFinalizadas = $ofertasQuery->get();

        $pagosPorDocente = [];
        $totalGeneralPagado = 0.0;

        foreach ($ofertasFinalizadas as $oferta) {
            $intensidad = (int) ($oferta->intensidad_horaria ?? 40);
            $relPeriodo = $oferta->relationLoaded('periodoAcademico')
                ? $oferta->getRelation('periodoAcademico')
                : null;
            $codigoPeriodo = $relPeriodo
                ? "{$relPeriodo->anio}-{$relPeriodo->periodo}"
                : ($oferta->periodo_academico ?: 'N/A');

            foreach ($oferta->docentes as $doc) {
                $docId = $doc->docente_id;
                $horas = isset($doc->pivot->horas_asignadas) && (int) $doc->pivot->horas_asignadas > 0
                    ? (int) $doc->pivot->horas_asignadas
                    : $intensidad;
                $tarifa = isset($doc->pivot->valor_hora) && (float) $doc->pivot->valor_hora > 0
                    ? (float) $doc->pivot->valor_hora
                    : (float) ($doc->valor_hora_base ?? 0);
                $honorarios = isset($doc->pivot->valor_honorarios) && (float) $doc->pivot->valor_honorarios > 0
                    ? (float) $doc->pivot->valor_honorarios
                    : ($horas * $tarifa);

                if (!isset($pagosPorDocente[$docId])) {
                    $pagosPorDocente[$docId] = [
                        'docente_id' => $docId,
                        'numero_documento' => $doc->numero_documento,
                        'nombres_apellidos' => $doc->nombres_apellidos,
                        'correo' => $doc->correo,
                        'telefono' => $doc->telefono,
                        'area_especialidad' => $doc->area_especialidad,
                        'total_horas' => 0,
                        'total_pagado' => 0.0,
                        'cantidad_programas' => 0,
                        'programas' => [],
                    ];
                }

                $pagosPorDocente[$docId]['total_horas'] += $horas;
                $pagosPorDocente[$docId]['total_pagado'] += $honorarios;
                $pagosPorDocente[$docId]['cantidad_programas']++;
                $pagosPorDocente[$docId]['programas'][] = [
                    'oferta_academica_id' => $oferta->oferta_academica_id,
                    'nombre' => $oferta->nombre,
                    'categoria' => $oferta->categoria?->nombre ?? 'Curso',
                    'modalidad' => $oferta->modalidad,
                    'periodo_academico' => $codigoPeriodo,
                    'area_materia' => $doc->pivot->area_materia ?? 'Docencia',
                    'horas_asignadas' => $horas,
                    'valor_hora' => round($tarifa, 2),
                    'valor_honorarios' => round($honorarios, 2),
                ];

                $totalGeneralPagado += $honorarios;
            }
        }

        $lista = array_values(array_map(function ($item) {
            $item['total_pagado'] = round($item['total_pagado'], 2);
            return $item;
        }, $pagosPorDocente));

        usort($lista, fn ($a, $b) => $b['total_pagado'] <=> $a['total_pagado']);

        if ($request->filled('q')) {
            $q = strtolower(trim((string) $request->query('q')));
            $lista = array_values(array_filter($lista, function ($item) use ($q) {
                return str_contains(strtolower($item['nombres_apellidos'] ?? ''), $q)
                    || str_contains(strtolower($item['correo'] ?? ''), $q)
                    || str_contains(strtolower($item['numero_documento'] ?? ''), $q);
            }));
        }

        return response()->json([
            'status' => 'success',
            'periodos' => $periodos,
            'periodo_seleccionado' => $periodoParam,
            'total_general_pagado' => round($totalGeneralPagado, 2),
            'data' => $lista,
        ]);
    }
}
