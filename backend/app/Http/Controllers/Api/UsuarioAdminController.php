<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Administrador;
use App\Models\CarreraUnivalle;
use App\Models\IntentoAcceso;
use App\Models\Monitor;
use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class UsuarioAdminController extends Controller
{
    /**
     * Lista el directorio de usuarios administradores y monitores (excluye aspirantes).
     */
    public function index(Request $request): JsonResponse
    {
        $adminRoles = ['superadmin', 'coordinador_educacion_continua', 'analista_financiero'];
        $monitorRoles = ['monitor', 'revisor_documental', 'docente'];

        // Consulta base: usuarios con perfil admin o monitor (nunca aspirantes)
        $query = Usuario::with(['rol', 'administrador', 'monitor'])
            ->whereHas('rol', function ($q) {
                $q->where('nombre', '!=', 'aspirante');
            });

        // Filtro por tipo de rol
        $filtroRol = strtolower(trim((string) $request->query('rol', '')));
        if ($filtroRol === 'administrador') {
            $query->whereHas('rol', fn($q) => $q->whereIn('nombre', $adminRoles));
        } elseif ($filtroRol === 'monitor') {
            $query->whereHas('rol', fn($q) => $q->whereIn('nombre', $monitorRoles));
        }

        // Filtro de búsqueda por texto
        $busqueda = trim((string) $request->query('q', ''));
        if ($busqueda !== '') {
            $query->where(function ($q) use ($busqueda) {
                $term = "%{$busqueda}%";
                $q->where('correo', 'ILIKE', $term)
                  ->orWhereHas('administrador', function ($qa) use ($term) {
                      $qa->where('nombres', 'ILIKE', $term)
                         ->orWhere('apellidos', 'ILIKE', $term)
                         ->orWhere('cargo', 'ILIKE', $term);
                  })
                  ->orWhereHas('monitor', function ($qm) use ($term) {
                      $qm->where('nombres', 'ILIKE', $term)
                         ->orWhere('apellidos', 'ILIKE', $term)
                         ->orWhere('codigo_estudiante', 'ILIKE', $term)
                         ->orWhere('carrera', 'ILIKE', $term);
                  });
            });
        }

        $usuarios = $query->orderBy('usuario_id', 'desc')->get();

        // Mapeo unificado para la interfaz
        $data = $usuarios->map(function ($u) use ($adminRoles) {
            $rolNombre = strtolower($u->rol->nombre ?? '');
            $esAdmin = in_array($rolNombre, $adminRoles);

            $nombres = '';
            $apellidos = '';
            $telefono = '';
            $cargo = null;
            $esEstudiante = false;
            $codigoEstudiante = null;
            $carrera = null;
            $semestreActual = null;
            $permisos = null;

            if ($esAdmin && $u->administrador) {
                $nombres = $u->administrador->nombres;
                $apellidos = $u->administrador->apellidos;
                $telefono = $u->administrador->telefono;
                $cargo = $u->administrador->cargo;
            } elseif ($u->monitor) {
                $nombres = $u->monitor->nombres;
                $apellidos = $u->monitor->apellidos;
                $telefono = $u->monitor->numero_telefono;
                $esEstudiante = (bool) $u->monitor->es_estudiante;
                $codigoEstudiante = $u->monitor->codigo_estudiante;
                $carrera = $u->monitor->carrera;
                $semestreActual = $u->monitor->semestre_actual;
                $permisos = $u->monitor->permisos ?? ['resumen', 'inscripciones', 'aspirantes'];
            }

            return [
                'usuario_id' => $u->usuario_id,
                'correo' => $u->correo,
                'rol' => $esAdmin ? 'administrador' : 'monitor',
                'rol_sistema' => $u->rol->nombre ?? '',
                'estado_cuenta' => $u->estado_cuenta,
                'nombres' => $nombres,
                'apellidos' => $apellidos,
                'nombre_completo' => trim("{$nombres} {$apellidos}"),
                'telefono' => $telefono,
                'cargo' => $cargo,
                'es_estudiante' => $esEstudiante,
                'codigo_estudiante' => $codigoEstudiante,
                'carrera' => $carrera,
                'semestre_actual' => $semestreActual,
                'permisos' => $permisos,
                'creado_en' => $u->creado_en,
            ];
        });

        // Contadores globales para métricas y tabs
        $todosPersonal = Usuario::whereHas('rol', fn($q) => $q->where('nombre', '!=', 'aspirante'))->with(['rol', 'monitor'])->get();
        $totalGeneral = $todosPersonal->count();
        $totalAdmins = $todosPersonal->filter(fn($u) => in_array(strtolower($u->rol->nombre ?? ''), $adminRoles))->count();
        $totalMonitores = $todosPersonal->filter(fn($u) => in_array(strtolower($u->rol->nombre ?? ''), $monitorRoles))->count();
        $totalEstudiantes = $todosPersonal->filter(fn($u) => $u->monitor && $u->monitor->es_estudiante)->count();

        return response()->json([
            'data' => $data,
            'metricas' => [
                'total' => $totalGeneral,
                'administradores' => $totalAdmins,
                'monitores' => $totalMonitores,
                'monitores_estudiantes' => $totalEstudiantes,
            ],
        ]);
    }

    /**
     * Registra un nuevo usuario institucional (Administrador o Monitor).
     */
    public function store(Request $request): JsonResponse
    {
        // 1. Reglas de validación con restricción estricta de dígitos numéricos
        $validated = $request->validate([
            'rol' => 'required|string|in:administrador,monitor',
            'nombres' => 'required|string|max:100',
            'apellidos' => 'required|string|max:100',
            'correo' => 'required|email|max:150|unique:usuarios,correo',
            'telefono' => 'required|regex:/^[0-9]+$/|max:30',
            'password' => ['required', 'string', 'min:8', 'regex:/^(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9]).{8,}$/'],

            // Específico Administrador
            'cargo' => 'required_if:rol,administrador|nullable|string|max:150',

            // Específico Monitor
            'es_estudiante' => 'required_if:rol,monitor|nullable|boolean',
            'carrera_id' => 'nullable|integer|exists:tbl_carreras_univalle,carrera_id',
            'carrera' => 'nullable|string|max:150',
            'codigo_estudiante' => [
                'nullable',
                'required_if:es_estudiante,true',
                'regex:/^[0-9]+$/',
                'max:30',
            ],
            'semestre_actual' => 'nullable|required_if:es_estudiante,true|integer|min:1|max:10',
            'permisos' => 'nullable|array',
            'permisos.*' => 'string|in:resumen,programas,inscripciones,aspirantes,docentes,devoluciones',
        ], [
            'rol.required' => 'Debes seleccionar un rol para el usuario.',
            'rol.in' => 'El rol seleccionado no es válido.',
            'nombres.required' => 'Los nombres son obligatorios.',
            'apellidos.required' => 'Los apellidos son obligatorios.',
            'correo.required' => 'El correo electrónico es obligatorio.',
            'correo.email' => 'Ingresa un correo electrónico con formato válido.',
            'correo.unique' => 'Este correo electrónico ya está registrado en el sistema.',
            'telefono.required' => 'El número de teléfono es obligatorio.',
            'telefono.regex' => 'El teléfono debe contener únicamente dígitos numéricos.',
            'password.required' => 'La contraseña es obligatoria.',
            'password.min' => 'La contraseña debe tener al menos 8 caracteres, una mayúscula, un número y un carácter especial.',
            'password.regex' => 'La contraseña debe incluir al menos una letra mayúscula, un número y un carácter especial (ej. @, #, *, $, !).',
            'cargo.required_if' => 'El cargo institucional es obligatorio para el rol Administrador.',
            'codigo_estudiante.required_if' => 'El código de estudiante es obligatorio si el monitor es estudiante activo.',
            'codigo_estudiante.regex' => 'El código de estudiante debe contener solo números.',
            'semestre_actual.required_if' => 'El semestre actual es obligatorio si el monitor es estudiante activo.',
        ]);

        $tipoRol = strtolower($validated['rol']);

        if ($tipoRol === 'monitor') {
            $correoLower = strtolower(trim($validated['correo']));
            if (!str_ends_with($correoLower, '@correounivalle.edu.co')) {
                return response()->json([
                    'error' => 'El correo del monitor debe pertenecer al dominio institucional @correounivalle.edu.co.',
                ], Response::HTTP_UNPROCESSABLE_ENTITY);
            }

            if ($request->boolean('es_estudiante') && !empty($validated['codigo_estudiante'])) {
                $codigoLimpio = trim($validated['codigo_estudiante']);
                if (Monitor::where('codigo_estudiante', $codigoLimpio)->exists()) {
                    return response()->json([
                        'error' => 'El código de estudiante ingresado ya se encuentra registrado en otro monitor.',
                    ], Response::HTTP_UNPROCESSABLE_ENTITY);
                }
            }
        }

        // 2. Transacción atómica
        return DB::transaction(function () use ($validated, $tipoRol) {
            // Resolver rol en tbl_roles
            $rolModel = match ($tipoRol) {
                'administrador' => Rol::where('nombre', 'superadmin')->orWhere('nombre', 'coordinador_educacion_continua')->first(),
                'monitor' => Rol::where('nombre', 'monitor')->first(),
            };

            if (!$rolModel) {
                return response()->json([
                    'error' => "El rol [{$tipoRol}] no está configurado en el sistema.",
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }

            // Crear Usuario principal
            $usuario = Usuario::create([
                'rol_id' => $rolModel->rol_id,
                'correo' => strtolower(trim($validated['correo'])),
                'password_hash' => Hash::make($validated['password']),
                'estado_cuenta' => 'activo',
                'creado_en' => now(),
            ]);

            // Crear registro en tabla específica
            if ($tipoRol === 'administrador') {
                $admin = Administrador::create([
                    'usuario_id' => $usuario->usuario_id,
                    'nombres' => trim($validated['nombres']),
                    'apellidos' => trim($validated['apellidos']),
                    'telefono' => trim($validated['telefono']),
                    'cargo' => trim($validated['cargo'] ?? 'Administrador del Sistema'),
                    'creado_en' => now(),
                ]);

                $respuestaData = [
                    'usuario_id' => $usuario->usuario_id,
                    'correo' => $usuario->correo,
                    'rol' => 'administrador',
                    'estado_cuenta' => $usuario->estado_cuenta,
                    'nombres' => $admin->nombres,
                    'apellidos' => $admin->apellidos,
                    'nombre_completo' => "{$admin->nombres} {$admin->apellidos}",
                    'telefono' => $admin->telefono,
                    'cargo' => $admin->cargo,
                    'es_estudiante' => false,
                    'creado_en' => $admin->creado_en,
                ];
            } else {
                $esEstudiante = filter_var($validated['es_estudiante'] ?? false, FILTER_VALIDATE_BOOLEAN);

                $nombreCarrera = $validated['carrera'] ?? null;
                if (!empty($validated['carrera_id']) && empty($nombreCarrera)) {
                    $carreraObj = CarreraUnivalle::find($validated['carrera_id']);
                    $nombreCarrera = $carreraObj?->nombre;
                }

                $permisos = $this->sanitizarPermisosMonitor($validated['permisos'] ?? null);

                $monitor = Monitor::create([
                    'usuario_id' => $usuario->usuario_id,
                    'nombres' => trim($validated['nombres']),
                    'apellidos' => trim($validated['apellidos']),
                    'es_estudiante' => $esEstudiante,
                    'codigo_estudiante' => $esEstudiante ? trim($validated['codigo_estudiante'] ?? '') : null,
                    'carrera_id' => $esEstudiante ? ($validated['carrera_id'] ?? null) : null,
                    'carrera' => $esEstudiante ? $nombreCarrera : null,
                    'numero_telefono' => trim($validated['telefono']),
                    'semestre_actual' => $esEstudiante ? (int) ($validated['semestre_actual'] ?? 1) : null,
                    'permisos' => $permisos,
                    'creado_en' => now(),
                ]);

                $respuestaData = [
                    'usuario_id' => $usuario->usuario_id,
                    'correo' => $usuario->correo,
                    'rol' => 'monitor',
                    'estado_cuenta' => $usuario->estado_cuenta,
                    'nombres' => $monitor->nombres,
                    'apellidos' => $monitor->apellidos,
                    'nombre_completo' => "{$monitor->nombres} {$monitor->apellidos}",
                    'telefono' => $monitor->numero_telefono,
                    'es_estudiante' => $monitor->es_estudiante,
                    'codigo_estudiante' => $monitor->codigo_estudiante,
                    'carrera' => $monitor->carrera,
                    'semestre_actual' => $monitor->semestre_actual,
                    'permisos' => $monitor->permisos,
                    'creado_en' => $monitor->creado_en,
                ];
            }

            return response()->json([
                'mensaje' => 'Usuario registrado exitosamente en el sistema.',
                'usuario' => $respuestaData,
            ], Response::HTTP_CREATED);
        });
    }

    /**
     * Actualiza la información de un usuario institucional existente (Administrador o Monitor).
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $usuario = Usuario::with(['rol', 'administrador', 'monitor'])
            ->whereHas('rol', fn($q) => $q->where('nombre', '!=', 'aspirante'))
            ->find($id);

        if (!$usuario) {
            return response()->json([
                'error' => 'Usuario no encontrado o no pertenece al personal administrativo/operativo.',
            ], Response::HTTP_NOT_FOUND);
        }

        $adminRoles = ['superadmin', 'coordinador_educacion_continua', 'analista_financiero'];
        $rolNombre = strtolower($usuario->rol->nombre ?? '');
        $esAdmin = in_array($rolNombre, $adminRoles);

        $validated = $request->validate([
            'nombres' => 'required|string|max:100',
            'apellidos' => 'required|string|max:100',
            'correo' => "required|email|max:150|unique:usuarios,correo,{$usuario->usuario_id},usuario_id",
            'telefono' => 'required|regex:/^[0-9]+$/|max:30',
            'password' => ['nullable', 'string', 'min:8', 'regex:/^(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9]).{8,}$/'],

            // Específico Administrador
            'cargo' => $esAdmin ? 'required|string|max:150' : 'nullable|string',

            // Específico Monitor
            'es_estudiante' => !$esAdmin ? 'required|boolean' : 'nullable|boolean',
            'carrera_id' => 'nullable|integer|exists:tbl_carreras_univalle,carrera_id',
            'carrera' => 'nullable|string|max:150',
            'codigo_estudiante' => [
                'nullable',
                !$esAdmin && $request->boolean('es_estudiante') ? 'required' : 'nullable',
                'regex:/^[0-9]+$/',
                'max:30',
            ],
            'semestre_actual' => !$esAdmin && $request->boolean('es_estudiante')
                ? 'required|integer|min:1|max:10'
                : 'nullable|integer',
            'permisos' => 'nullable|array',
            'permisos.*' => 'string|in:resumen,programas,inscripciones,aspirantes,docentes,devoluciones',
        ], [
            'rol.required' => 'Debes seleccionar un rol para el usuario.',
            'rol.in' => 'El rol seleccionado no es válido.',
            'nombres.required' => 'Los nombres son obligatorios.',
            'apellidos.required' => 'Los apellidos son obligatorios.',
            'correo.required' => 'El correo electrónico es obligatorio.',
            'correo.email' => 'Ingresa un correo electrónico con formato válido.',
            'correo.unique' => 'Este correo electrónico ya está registrado en el sistema.',
            'telefono.required' => 'El número de teléfono es obligatorio.',
            'telefono.regex' => 'El teléfono debe contener únicamente dígitos numéricos.',
            'password.required' => 'La contraseña es obligatoria.',
            'password.min' => 'La contraseña debe tener al menos 8 caracteres, una mayúscula, un número y un carácter especial.',
            'password.regex' => 'La contraseña debe incluir al menos una letra mayúscula, un número y un carácter especial (ej. @, #, *, $, !).',
            'cargo.required_if' => 'El cargo institucional es obligatorio para el rol Administrador.',
            'codigo_estudiante.required_if' => 'El código de estudiante es obligatorio si el monitor es estudiante activo.',
            'codigo_estudiante.regex' => 'El código de estudiante debe contener solo números.',
            'semestre_actual.required_if' => 'El semestre actual es obligatorio si el monitor es estudiante activo.',
        ]);

        if (!$esAdmin) {
            $correoLower = strtolower(trim($validated['correo']));
            if (!str_ends_with($correoLower, '@correounivalle.edu.co')) {
                return response()->json([
                    'error' => 'El correo del monitor debe pertenecer al dominio institucional @correounivalle.edu.co.',
                ], Response::HTTP_UNPROCESSABLE_ENTITY);
            }

            if ($request->boolean('es_estudiante') && !empty($validated['codigo_estudiante'])) {
                $codigoLimpio = trim($validated['codigo_estudiante']);
                if (Monitor::where('codigo_estudiante', $codigoLimpio)
                    ->where('usuario_id', '!=', $usuario->usuario_id)
                    ->exists()
                ) {
                    return response()->json([
                        'error' => 'El código de estudiante ingresado ya se encuentra registrado en otro monitor.',
                    ], Response::HTTP_UNPROCESSABLE_ENTITY);
                }
            }
        }

        return DB::transaction(function () use ($usuario, $validated, $esAdmin) {
            // Actualizar cuenta de usuario base
            $usuario->correo = strtolower(trim($validated['correo']));
            if (!empty($validated['password'])) {
                $usuario->password_hash = Hash::make($validated['password']);
            }
            $usuario->save();
            IntentoAcceso::sincronizarUsuario($usuario, !empty($validated['password']));

            if ($esAdmin && $usuario->administrador) {
                $usuario->administrador->update([
                    'nombres' => trim($validated['nombres']),
                    'apellidos' => trim($validated['apellidos']),
                    'telefono' => trim($validated['telefono']),
                    'cargo' => trim($validated['cargo']),
                ]);
            } elseif (!$esAdmin && $usuario->monitor) {
                $esEstudiante = filter_var($validated['es_estudiante'] ?? false, FILTER_VALIDATE_BOOLEAN);

                $nombreCarrera = $validated['carrera'] ?? null;
                if (!empty($validated['carrera_id']) && empty($nombreCarrera)) {
                    $carreraObj = CarreraUnivalle::find($validated['carrera_id']);
                    $nombreCarrera = $carreraObj?->nombre;
                }

                $datosMonitor = [
                    'nombres' => trim($validated['nombres']),
                    'apellidos' => trim($validated['apellidos']),
                    'es_estudiante' => $esEstudiante,
                    'codigo_estudiante' => $esEstudiante ? trim($validated['codigo_estudiante'] ?? '') : null,
                    'carrera_id' => $esEstudiante ? ($validated['carrera_id'] ?? null) : null,
                    'carrera' => $esEstudiante ? $nombreCarrera : null,
                    'numero_telefono' => trim($validated['telefono']),
                    'semestre_actual' => $esEstudiante ? (int) ($validated['semestre_actual'] ?? 1) : null,
                ];

                if (isset($validated['permisos'])) {
                    $datosMonitor['permisos'] = $this->sanitizarPermisosMonitor($validated['permisos']);
                }

                $usuario->monitor->update($datosMonitor);
            }

            return response()->json([
                'mensaje' => 'Datos de usuario actualizados exitosamente.',
                'usuario' => [
                    'usuario_id' => $usuario->usuario_id,
                    'correo' => $usuario->correo,
                    'rol' => $esAdmin ? 'administrador' : 'monitor',
                    'estado_cuenta' => $usuario->estado_cuenta,
                    'nombres' => trim($validated['nombres']),
                    'apellidos' => trim($validated['apellidos']),
                    'nombre_completo' => trim("{$validated['nombres']} {$validated['apellidos']}"),
                    'telefono' => trim($validated['telefono']),
                    'cargo' => $esAdmin ? trim($validated['cargo']) : null,
                    'es_estudiante' => !$esAdmin ? filter_var($validated['es_estudiante'] ?? false, FILTER_VALIDATE_BOOLEAN) : false,
                    'permisos' => !$esAdmin ? $usuario->monitor->permisos : null,
                ],
            ]);
        });
    }

    /**
     * Alterna el estado de una cuenta (Activo / Inactivo - Bloqueado).
     */
    public function toggleEstado(Request $request, int $id): JsonResponse
    {
        $usuario = Usuario::with('rol')
            ->whereHas('rol', fn($q) => $q->where('nombre', '!=', 'aspirante'))
            ->find($id);

        if (!$usuario) {
            return response()->json([
                'error' => 'Usuario no encontrado.',
            ], Response::HTTP_NOT_FOUND);
        }

        // Protección institucional: no bloquear la propia cuenta de administrador en uso
        if ($request->user() && $request->user()->usuario_id === $usuario->usuario_id) {
            return response()->json([
                'error' => 'No puedes bloquear o inactivar tu propia cuenta activa de administrador.',
            ], Response::HTTP_FORBIDDEN);
        }

        $estadoActual = strtolower($usuario->estado_cuenta);
        $nuevoEstado = $estadoActual === 'activo' ? 'inactivo' : 'activo';

        $usuario->estado_cuenta = $nuevoEstado;
        $usuario->save();

        if ($nuevoEstado === 'activo') {
            IntentoAcceso::sincronizarUsuario($usuario, true);
        }

        // Si se bloquea / inactiva, se revocan todas sus sesiones activas de inmediato
        if ($nuevoEstado === 'inactivo') {
            $usuario->tokens()->delete();
        }

        $mensaje = $nuevoEstado === 'activo'
            ? "El usuario {$usuario->correo} ha sido activado exitosamente."
            : "El usuario {$usuario->correo} ha sido bloqueado/inactivado y sus sesiones fueron revocadas.";

        return response()->json([
            'mensaje' => $mensaje,
            'usuario_id' => $usuario->usuario_id,
            'estado_cuenta' => $nuevoEstado,
        ]);
    }

    /**
     * Sanitiza y asegura que un monitor solo reciba permisos válidos y no exclusivos de administrador.
     */
    private function sanitizarPermisosMonitor(?array $permisos): array
    {
        $permitidos = ['resumen', 'programas', 'inscripciones', 'aspirantes', 'docentes'];
        if (empty($permisos)) {
            return ['resumen', 'inscripciones', 'aspirantes'];
        }
        $filtrados = array_values(array_intersect($permitidos, $permisos));
        return !empty($filtrados) ? $filtrados : ['resumen', 'inscripciones', 'aspirantes'];
    }
}
