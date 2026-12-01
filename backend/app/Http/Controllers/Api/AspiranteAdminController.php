<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Aspirante;
use App\Models\CarreraUnivalle;
use App\Models\IntentoAcceso;
use App\Models\TipoAspirante;
use App\Models\TipoDocumentoIdentidad;
use App\Models\Usuario;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpFoundation\Response;

class AspiranteAdminController extends Controller
{
    /**
     * Directorio de aspirantes con métricas globales y filtros avanzados.
     */
    public function index(Request $request): JsonResponse
    {
        // 1. Métricas Globales (Totales en todo el sistema sin filtros)
        $totalAspirantes = Aspirante::count();

        // Contar por tipo de aspirante
        $estudiantesCount = Aspirante::whereHas('tipoAspirante', function ($q) {
            $q->where('nombre', 'ILIKE', '%estudiante%');
        })->count();

        $egresadosCount = Aspirante::whereHas('tipoAspirante', function ($q) {
            $q->where('nombre', 'ILIKE', '%egresado%');
        })->count();

        $externosCount = Aspirante::whereHas('tipoAspirante', function ($q) {
            $q->where('nombre', 'NOT ILIKE', '%estudiante%')
              ->where('nombre', 'NOT ILIKE', '%egresado%');
        })->count();

        // Inhabilitados: usuarios con estado de cuenta diferente a 'activo' (ej: 'bloqueado', 'inactivo')
        $inhabilitadosCount = Aspirante::whereHas('usuario', function ($q) {
            $q->where('estado_cuenta', '!=', 'activo');
        })->count();

        $metricas = [
            'total' => $totalAspirantes,
            'estudiantes' => $estudiantesCount,
            'egresados' => $egresadosCount,
            'externos' => $externosCount,
            'inhabilitados' => $inhabilitadosCount,
        ];

        // 2. Consulta filtrable de aspirantes
        $query = Aspirante::with([
            'usuario',
            'tipoAspirante',
            'tipoDocumento',
            'informacionUnivalle.carrera',
            'informacionLaboral',
            'informacionEscolar',
            'acudientes',
            'inscripciones.oferta',
        ]);

        // Filtro por búsqueda de texto (nombre, apellido, documento, correo)
        $busqueda = trim((string) $request->query('q', ''));
        if ($busqueda !== '') {
            $query->where(function ($q) use ($busqueda) {
                $term = "%{$busqueda}%";
                $q->where('nombres', 'ILIKE', $term)
                  ->orWhere('apellidos', 'ILIKE', $term)
                  ->orWhere('numero_documento', 'ILIKE', $term)
                  ->orWhereHas('usuario', function ($qu) use ($term) {
                      $qu->where('correo', 'ILIKE', $term)
                         ->orWhere('nombre_usuario', 'ILIKE', $term);
                  });
            });
        }

        // Filtro por Tipo de Aspirante (ID específico o categoría)
        $tipoFiltro = $request->query('tipo_aspirante_id');
        if ($tipoFiltro && $tipoFiltro !== 'todos') {
            if (is_numeric($tipoFiltro)) {
                $query->where('tipo_aspirante_id', (int) $tipoFiltro);
            } elseif ($tipoFiltro === 'estudiantes') {
                $query->whereHas('tipoAspirante', fn($q) => $q->where('nombre', 'ILIKE', '%estudiante%'));
            } elseif ($tipoFiltro === 'egresados') {
                $query->whereHas('tipoAspirante', fn($q) => $q->where('nombre', 'ILIKE', '%egresado%'));
            } elseif ($tipoFiltro === 'externos') {
                $query->whereHas('tipoAspirante', fn($q) => $q->where('nombre', 'NOT ILIKE', '%estudiante%')->where('nombre', 'NOT ILIKE', '%egresado%'));
            }
        }

        // Filtro por Ciudad
        $ciudadFiltro = trim((string) $request->query('ciudad', ''));
        if ($ciudadFiltro !== '' && $ciudadFiltro !== 'todos') {
            $query->where('ciudad', 'ILIKE', $ciudadFiltro);
        }

        // Filtro por Carrera Univalle
        $carreraFiltro = $request->query('carrera_id');
        if ($carreraFiltro && $carreraFiltro !== 'todos') {
            if ($carreraFiltro === 'ninguna') {
                $query->doesntHave('informacionUnivalle');
            } else {
                $query->whereHas('informacionUnivalle', function ($q) use ($carreraFiltro) {
                    $q->where('carrera_id', (int) $carreraFiltro);
                });
            }
        }

        // Filtro por Estado de Cuenta (activo, inhabilitado/bloqueado)
        $estadoFiltro = trim((string) $request->query('estado', ''));
        if ($estadoFiltro === 'activo') {
            $query->whereHas('usuario', fn($q) => $q->where('estado_cuenta', 'activo'));
        } elseif ($estadoFiltro === 'inhabilitado' || $estadoFiltro === 'bloqueado') {
            $query->whereHas('usuario', fn($q) => $q->where('estado_cuenta', '!=', 'activo'));
        }

        $aspirantes = $query->orderBy('aspirante_id', 'desc')->get();

        // 3. Mapeo estructurado para la interfaz institucional
        $data = $aspirantes->map(function ($asp) {
            $tipoNombre = strtolower($asp->tipoAspirante->nombre ?? '');
            if (str_contains($tipoNombre, 'estudiante')) {
                $categoriaTipo = 'estudiantes';
            } elseif (str_contains($tipoNombre, 'egresado')) {
                $categoriaTipo = 'egresados';
            } else {
                $categoriaTipo = 'externos';
            }

            $carreraNombre = $asp->informacionUnivalle->carrera->nombre ?? null;
            $carreraCodigo = $asp->informacionUnivalle->carrera->codigo ?? null;

            // Formato de inscripciones para el perfil
            $inscripciones = $asp->inscripciones->map(function ($ins) {
                return [
                    'inscripcion_id' => $ins->inscripcion_id,
                    'oferta_id' => $ins->oferta_id,
                    'curso_nombre' => $ins->oferta->nombre ?? 'Curso de Educación Continua',
                    'estado_inscripcion' => $ins->estado_inscripcion ?? 'pendiente',
                    'fecha_inscripcion' => $ins->fecha_inscripcion ? (is_string($ins->fecha_inscripcion) ? substr($ins->fecha_inscripcion, 0, 10) : $ins->fecha_inscripcion->format('Y-m-d')) : null,
                ];
            })->values();

            $primeraInscripcion = $inscripciones->first();

            return [
                'aspirante_id' => $asp->aspirante_id,
                'usuario_id' => $asp->usuario_id,
                'tipo_documento_id' => $asp->tipo_documento_id,
                'tipo_documento' => $asp->tipoDocumento->nombre ?? 'Cédula de Ciudadanía',
                'tipo_documento_abbr' => $asp->tipoDocumento->abreviatura ?? 'CC',
                'numero_documento' => $asp->numero_documento,
                'nombres' => $asp->nombres,
                'apellidos' => $asp->apellidos,
                'nombres_apellidos' => trim("{$asp->nombres} {$asp->apellidos}"),
                'correo' => $asp->usuario->correo ?? null,
                'nombre_usuario' => $asp->usuario->nombre_usuario ?? null,
                'estado_cuenta' => $asp->usuario->estado_cuenta ?? 'activo',
                'ciudad' => $asp->ciudad ?? 'Palmira',
                'genero' => $asp->genero ?? 'No especificado',
                'fecha_nacimiento' => $asp->fecha_nacimiento ? (is_string($asp->fecha_nacimiento) ? substr($asp->fecha_nacimiento, 0, 10) : $asp->fecha_nacimiento->format('Y-m-d')) : null,
                'tipo_aspirante_id' => $asp->tipo_aspirante_id,
                'tipo_aspirante' => $asp->tipoAspirante->nombre ?? 'Aspirante',
                'categoria_tipo' => $categoriaTipo,
                'carrera' => $carreraNombre,
                'carrera_id' => $asp->informacionUnivalle->carrera_id ?? null,
                'carrera_codigo' => $carreraCodigo,
                'informacion_univalle' => $asp->informacionUnivalle ? [
                    'carrera_id' => $asp->informacionUnivalle->carrera_id,
                    'carrera' => $carreraNombre,
                    'codigo' => $carreraCodigo,
                ] : null,
                'informacion_laboral' => $asp->informacionLaboral ? [
                    'tiene_empleo' => !empty($asp->informacionLaboral->empresa),
                    'empresa' => $asp->informacionLaboral->empresa,
                    'profesion' => $asp->informacionLaboral->cargo ?? null,
                    'cargo' => $asp->informacionLaboral->cargo,
                    'telefono' => $asp->informacionLaboral->telefono,
                    'correo_institucional' => $asp->informacionLaboral->correo_institucional,
                ] : null,
                'informacion_escolar' => $asp->informacionEscolar ? [
                    'colegio' => $asp->informacionEscolar->colegio_graduacion,
                    'grado' => $asp->informacionEscolar->anio_graduacion,
                    'colegio_graduacion' => $asp->informacionEscolar->colegio_graduacion,
                    'anio_graduacion' => $asp->informacionEscolar->anio_graduacion,
                ] : null,
                'acudientes' => $asp->acudientes->map(function ($ac) {
                    return [
                        'acudiente_id' => $ac->acudiente_id,
                        'nombres_apellidos' => $ac->nombres_apellidos,
                        'numero_documento' => $ac->numero_documento,
                        'telefono' => $ac->telefono,
                        'correo' => $ac->correo,
                    ];
                })->values(),
                'acudiente' => $asp->acudientes->first() ? [
                    'nombres_apellidos' => $asp->acudientes->first()->nombres_apellidos,
                    'telefono' => $asp->acudientes->first()->telefono,
                    'correo' => $asp->acudientes->first()->correo,
                ] : null,
                'total_inscripciones' => $inscripciones->count(),
                'inscripciones' => $inscripciones,
                'fecha_inscripcion' => $primeraInscripcion['fecha_inscripcion'] ?? null,
                'estado_inscripcion' => $primeraInscripcion['estado_inscripcion'] ?? 'Sin inscripciones',
                'telefono' => $asp->informacionLaboral->telefono ?? ($asp->acudientes->first()->telefono ?? null),
                'creado_en' => $asp->usuario->creado_en ?? null,
            ];
        });

        // 4. Catálogos para los selects de filtro
        $ciudadesExistentes = Aspirante::whereNotNull('ciudad')
            ->select('ciudad')
            ->distinct()
            ->orderBy('ciudad')
            ->pluck('ciudad');

        $tiposAspirantes = TipoAspirante::select('tipo_aspirante_id', 'nombre')->get();
        $carrerasUnivalle = CarreraUnivalle::select('carrera_id', 'codigo', 'nombre')
            ->orderBy('nombre')
            ->get();

        $tiposDocumento = TipoDocumentoIdentidad::select('tipo_documento_id', 'nombre')->orderBy('tipo_documento_id')->get();

        return response()->json([
            'status' => 'success',
            'metricas' => $metricas,
            'total_filtrados' => $data->count(),
            'catalogos_filtros' => [
                'tipos' => $tiposAspirantes,
                'tipos_documento' => $tiposDocumento,
                'ciudades' => $ciudadesExistentes,
                'carreras' => $carrerasUnivalle,
            ],
            'data' => $data,
        ]);
    }

    /**
     * Muestra el detalle completo de un aspirante.
     */
    public function show(int $id): JsonResponse
    {
        $asp = Aspirante::with([
            'usuario',
            'tipoAspirante',
            'tipoDocumento',
            'informacionUnivalle.carrera',
            'informacionLaboral',
            'informacionEscolar',
            'acudientes',
            'inscripciones.oferta',
        ])->find($id);

        if (!$asp) {
            return response()->json([
                'status' => 'error',
                'message' => 'Aspirante no encontrado',
            ], Response::HTTP_NOT_FOUND);
        }

        $tipoNombre = strtolower($asp->tipoAspirante->nombre ?? '');
        if (str_contains($tipoNombre, 'estudiante')) {
            $categoriaTipo = 'estudiantes';
        } elseif (str_contains($tipoNombre, 'egresado')) {
            $categoriaTipo = 'egresados';
        } else {
            $categoriaTipo = 'externos';
        }

        $carreraNombre = $asp->informacionUnivalle->carrera->nombre ?? null;
        $carreraCodigo = $asp->informacionUnivalle->carrera->codigo ?? null;

        $inscripciones = $asp->inscripciones->map(function ($ins) {
            return [
                'inscripcion_id' => $ins->inscripcion_id,
                'oferta_id' => $ins->oferta_id,
                'curso_nombre' => $ins->oferta->nombre ?? 'Curso de Educación Continua',
                'estado_inscripcion' => $ins->estado_inscripcion ?? 'pendiente',
                'fecha_inscripcion' => $ins->fecha_inscripcion ? (is_string($ins->fecha_inscripcion) ? substr($ins->fecha_inscripcion, 0, 10) : $ins->fecha_inscripcion->format('Y-m-d')) : null,
            ];
        })->values();

        $primeraInscripcion = $inscripciones->first();

        return response()->json([
            'status' => 'success',
            'data' => [
                'aspirante_id' => $asp->aspirante_id,
                'usuario_id' => $asp->usuario_id,
                'tipo_documento_id' => $asp->tipo_documento_id,
                'tipo_documento' => $asp->tipoDocumento->nombre ?? 'Cédula de Ciudadanía',
                'tipo_documento_abbr' => $asp->tipoDocumento->abreviatura ?? 'CC',
                'numero_documento' => $asp->numero_documento,
                'nombres' => $asp->nombres,
                'apellidos' => $asp->apellidos,
                'nombres_apellidos' => trim("{$asp->nombres} {$asp->apellidos}"),
                'correo' => $asp->usuario->correo ?? null,
                'nombre_usuario' => $asp->usuario->nombre_usuario ?? null,
                'estado_cuenta' => $asp->usuario->estado_cuenta ?? 'activo',
                'ciudad' => $asp->ciudad ?? 'Palmira',
                'genero' => $asp->genero ?? 'No especificado',
                'fecha_nacimiento' => $asp->fecha_nacimiento ? (is_string($asp->fecha_nacimiento) ? substr($asp->fecha_nacimiento, 0, 10) : $asp->fecha_nacimiento->format('Y-m-d')) : null,
                'tipo_aspirante_id' => $asp->tipo_aspirante_id,
                'tipo_aspirante' => $asp->tipoAspirante->nombre ?? 'Aspirante',
                'categoria_tipo' => $categoriaTipo,
                'carrera' => $carreraNombre,
                'carrera_id' => $asp->informacionUnivalle->carrera_id ?? null,
                'carrera_codigo' => $carreraCodigo,
                'informacion_univalle' => $asp->informacionUnivalle ? [
                    'carrera_id' => $asp->informacionUnivalle->carrera_id,
                    'carrera' => $carreraNombre,
                    'codigo' => $carreraCodigo,
                ] : null,
                'informacion_laboral' => $asp->informacionLaboral ? [
                    'tiene_empleo' => !empty($asp->informacionLaboral->empresa),
                    'empresa' => $asp->informacionLaboral->empresa,
                    'profesion' => $asp->informacionLaboral->cargo ?? null,
                    'cargo' => $asp->informacionLaboral->cargo,
                    'telefono' => $asp->informacionLaboral->telefono,
                    'correo_institucional' => $asp->informacionLaboral->correo_institucional,
                ] : null,
                'informacion_escolar' => $asp->informacionEscolar ? [
                    'colegio' => $asp->informacionEscolar->colegio_graduacion,
                    'grado' => $asp->informacionEscolar->anio_graduacion,
                    'colegio_graduacion' => $asp->informacionEscolar->colegio_graduacion,
                    'anio_graduacion' => $asp->informacionEscolar->anio_graduacion,
                ] : null,
                'acudientes' => $asp->acudientes->map(function ($ac) {
                    return [
                        'acudiente_id' => $ac->acudiente_id,
                        'nombres_apellidos' => $ac->nombres_apellidos,
                        'numero_documento' => $ac->numero_documento,
                        'telefono' => $ac->telefono,
                        'correo' => $ac->correo,
                    ];
                })->values(),
                'acudiente' => $asp->acudientes->first() ? [
                    'nombres_apellidos' => $asp->acudientes->first()->nombres_apellidos,
                    'telefono' => $asp->acudientes->first()->telefono,
                    'correo' => $asp->acudientes->first()->correo,
                ] : null,
                'total_inscripciones' => $inscripciones->count(),
                'inscripciones' => $inscripciones,
                'fecha_inscripcion' => $primeraInscripcion['fecha_inscripcion'] ?? null,
                'estado_inscripcion' => $primeraInscripcion['estado_inscripcion'] ?? 'Sin inscripciones',
                'telefono' => $asp->informacionLaboral->telefono ?? ($asp->acudientes->first()->telefono ?? null),
                'creado_en' => $asp->usuario->creado_en ?? null,
            ],
        ]);
    }

    /**
     * Alterna el estado de la cuenta del aspirante (activo <-> inhabilitado/bloqueado).
     */
    public function toggleEstado(int $id): JsonResponse
    {
        $asp = Aspirante::with('usuario')->find($id);

        if (!$asp || !$asp->usuario) {
            return response()->json([
                'status' => 'error',
                'message' => 'Aspirante o usuario asociado no encontrado',
            ], Response::HTTP_NOT_FOUND);
        }

        $usuario = $asp->usuario;
        $estadoActual = $usuario->estado_cuenta;
        $nuevoEstado = ($estadoActual === 'activo') ? 'bloqueado' : 'activo';

        $usuario->estado_cuenta = $nuevoEstado;
        $usuario->save();

        if ($nuevoEstado === 'activo') {
            IntentoAcceso::sincronizarUsuario($usuario, true);
        }

        return response()->json([
            'status' => 'success',
            'message' => $nuevoEstado === 'activo'
                ? "Cuenta del aspirante {$asp->nombres} {$asp->apellidos} habilitada correctamente."
                : "Cuenta del aspirante {$asp->nombres} {$asp->apellidos} inhabilitada correctamente.",
            'nuevo_estado' => $nuevoEstado,
            'aspirante_id' => $asp->aspirante_id,
        ]);
    }

    /**
     * Actualiza los datos sustanciales del aspirante y opcionalmente su contraseña desde Administración.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $asp = Aspirante::with('usuario')->find($id);
        if (!$asp || !$asp->usuario) {
            return response()->json([
                'status' => 'error',
                'message' => 'Aspirante o usuario asociado no encontrado.',
            ], Response::HTTP_NOT_FOUND);
        }

        $usuario = $asp->usuario;

        $validated = $request->validate([
            'nombres' => 'required|string|max:120',
            'apellidos' => 'required|string|max:120',
            'tipo_documento_id' => 'required|integer|exists:tbl_tipos_documento_identidad,tipo_documento_id',
            'numero_documento' => "required|string|max:30|unique:tbl_aspirantes,numero_documento,{$asp->aspirante_id},aspirante_id",
            'correo' => "required|email|max:150|unique:usuarios,correo,{$usuario->usuario_id},usuario_id",
            'tipo_aspirante_id' => 'required|integer|exists:tbl_tipos_aspirante,tipo_aspirante_id',
            'ciudad' => 'nullable|string|max:100',
            'telefono' => 'nullable|string|max:30',
            'direccion' => 'nullable|string|max:200',
            'fecha_nacimiento' => 'nullable|date',
            'nueva_contrasena' => 'nullable|string|min:8',
        ]);

        DB::transaction(function () use ($asp, $usuario, $validated) {
            $asp->nombres = trim($validated['nombres']);
            $asp->apellidos = trim($validated['apellidos']);
            $asp->tipo_documento_id = (int) $validated['tipo_documento_id'];
            $asp->numero_documento = trim($validated['numero_documento']);
            $asp->tipo_aspirante_id = (int) $validated['tipo_aspirante_id'];
            $asp->ciudad = isset($validated['ciudad']) ? trim($validated['ciudad']) : $asp->ciudad;
            $asp->telefono = isset($validated['telefono']) ? trim($validated['telefono']) : $asp->telefono;
            $asp->direccion = isset($validated['direccion']) ? trim($validated['direccion']) : $asp->direccion;
            if (!empty($validated['fecha_nacimiento'])) {
                $asp->fecha_nacimiento = $validated['fecha_nacimiento'];
            }
            $asp->save();

            $usuario->correo = strtolower(trim($validated['correo']));
            if (!empty($validated['nueva_contrasena'])) {
                $usuario->password_hash = Hash::make($validated['nueva_contrasena']);
            }
            $usuario->save();
            IntentoAcceso::sincronizarUsuario($usuario, !empty($validated['nueva_contrasena']));
        });

        return response()->json([
            'status' => 'success',
            'message' => "Datos del aspirante {$asp->nombres} {$asp->apellidos} actualizados correctamente.",
            'aspirante_id' => $asp->aspirante_id,
        ]);
    }
}
