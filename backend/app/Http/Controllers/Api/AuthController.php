<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\IntentoAcceso;
use App\Models\Usuario;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class AuthController extends Controller
{
    /**
     * Autenticación real de credenciales y emisión de token Bearer con Sanctum.
     */
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'login' => 'required|string|max:150', // Correo institucional
            'password' => 'required|string',
            'rol' => 'required|string|in:administrador,monitor,aspirante',
        ]);

        $loginInput = trim($validated['login']);
        $identificador = strtolower($loginInput);

        // 1. Buscar usuario por correo (insensible a mayúsculas/minúsculas)
        $usuario = Usuario::with('rol')
            ->whereRaw('LOWER(correo) = ?', [$identificador])
            ->first();

        // 2. Obtener o inicializar un único registro en tbl_intentos_acceso (priorizando usuario_id si existe)
        $seguridad = null;
        if ($usuario) {
            $seguridad = IntentoAcceso::where('usuario_id', $usuario->usuario_id)->first();
            if (!$seguridad) {
                $identificadorCanonico = strtolower($usuario->correo ?: $identificador);
                $seguridad = IntentoAcceso::where('identificador', $identificador)
                    ->orWhere('identificador', $identificadorCanonico)
                    ->first();
                if ($seguridad) {
                    $seguridad->usuario_id = $usuario->usuario_id;
                    $seguridad->identificador = $identificadorCanonico;
                    $seguridad->save();
                } else {
                    $seguridad = IntentoAcceso::create([
                        'identificador' => $identificadorCanonico,
                        'usuario_id' => $usuario->usuario_id,
                        'intentos_fallidos' => 0,
                        'bloqueado_hasta' => null,
                        'ultimo_intento' => null,
                    ]);
                }
            }
        } else {
            $seguridad = IntentoAcceso::firstOrCreate(
                ['identificador' => $identificador],
                [
                    'usuario_id' => null,
                    'intentos_fallidos' => 0,
                    'bloqueado_hasta' => null,
                    'ultimo_intento' => null,
                ]
            );
        }

        // 3. Validar si la cuenta ya está inactiva/bloqueada definitivamente
        if (($usuario && strtolower($usuario->estado_cuenta) !== 'activo') || ($seguridad->intentos_fallidos >= 15)) {
            return response()->json([
                'error' => 'Tu cuenta se encuentra bloqueada por seguridad tras superar el límite de intentos permitidos.',
                'message' => 'Tu cuenta se encuentra bloqueada por seguridad.',
                'bloqueado_definitivo' => true,
                'requiere_modal_desbloqueo' => true,
            ], Response::HTTP_FORBIDDEN);
        }

        // 4. Validar si el identificador se encuentra en un periodo de bloqueo temporal activo (30s)
        if ($seguridad->bloqueado_hasta && now()->lessThan($seguridad->bloqueado_hasta)) {
            $segundos = max(1, (int) now()->diffInSeconds($seguridad->bloqueado_hasta));
            return response()->json([
                'message' => "Por seguridad, el acceso se bloqueó temporalmente. Podrás intentarlo de nuevo en {$segundos} segundos.",
                'error' => 'Por seguridad, el acceso se bloqueó temporalmente.',
                'retry_after' => $segundos,
                'bloqueo_temporal' => true,
            ], Response::HTTP_TOO_MANY_REQUESTS, [
                'Retry-After' => $segundos,
            ]);
        }

        // 5. Validar credenciales (existencia de usuario y hash de contraseña)
        $loginValido = $usuario && Hash::check($validated['password'], $usuario->password_hash);

        if (!$loginValido) {
            $seguridad->intentos_fallidos = ($seguridad->intentos_fallidos ?? 0) + 1;
            $seguridad->ultimo_intento = now();

            // FASE 3: 15avo fallo -> Bloqueo definitivo de la cuenta
            if ($seguridad->intentos_fallidos >= 15) {
                $seguridad->bloqueado_hasta = null;
                $seguridad->save();

                if ($usuario) {
                    $usuario->estado_cuenta = 'bloqueado';
                    $usuario->tokens()->delete();
                    $usuario->save();
                }

                return response()->json([
                    'error' => 'Tu cuenta ha sido bloqueada por superar 15 intentos fallidos consecutivos.',
                    'message' => 'Tu cuenta ha sido bloqueada por superar 15 intentos fallidos.',
                    'bloqueado_definitivo' => true,
                    'requiere_modal_desbloqueo' => true,
                ], Response::HTTP_FORBIDDEN);
            }

            // FASE 2: 10mo fallo -> Bloqueo temporal de prueba (30s) [En prod: now()->addMinutes(10) / 600s]
            if ($seguridad->intentos_fallidos === 10) {
                $seguridad->bloqueado_hasta = now()->addSeconds(30);
                $seguridad->save();

                return response()->json([
                    'message' => "Por seguridad, el acceso se bloqueó temporalmente. Podrás intentarlo de nuevo en 30 segundos.",
                    'error' => 'Por seguridad, el acceso se bloqueó temporalmente.',
                    'retry_after' => 30,
                    'bloqueo_temporal' => true,
                ], Response::HTTP_TOO_MANY_REQUESTS, [
                    'Retry-After' => 30,
                ]);
            }

            // FASE 1: 5to fallo -> Bloqueo temporal de prueba (30s) [En prod: now()->addMinutes(5) / 300s]
            if ($seguridad->intentos_fallidos === 5) {
                $seguridad->bloqueado_hasta = now()->addSeconds(30);
                $seguridad->save();

                return response()->json([
                    'message' => "Por seguridad, el acceso se bloqueó temporalmente. Podrás intentarlo de nuevo en 30 segundos.",
                    'error' => 'Por seguridad, el acceso se bloqueó temporalmente.',
                    'retry_after' => 30,
                    'bloqueo_temporal' => true,
                ], Response::HTTP_TOO_MANY_REQUESTS, [
                    'Retry-After' => 30,
                ]);
            }

            $seguridad->save();

            return response()->json([
                'error' => 'Usuario o contraseña incorrectos.',
                'message' => 'Usuario o contraseña incorrectos.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        // 6. Validar concordancia de rol según perfil seleccionado
        $rolNombre = strtolower($usuario->rol->nombre ?? '');
        $rolSolicitado = strtolower($validated['rol']);

        $esValido = match ($rolSolicitado) {
            'administrador' => in_array($rolNombre, ['superadmin', 'coordinador_educacion_continua', 'analista_financiero']),
            'monitor' => in_array($rolNombre, ['monitor', 'revisor_documental', 'docente']),
            'aspirante' => in_array($rolNombre, ['aspirante']),
            default => false,
        };

        if (!$esValido) {
            return response()->json([
                'error' => "Acceso denegado: Tu cuenta no posee permisos para el perfil [{$validated['rol']}]. Tu rol asignado es [{$rolNombre}].",
            ], Response::HTTP_FORBIDDEN);
        }

        // 7. Login exitoso: restablecer contador de intentos y bloqueo en tbl_intentos_acceso
        $seguridad->intentos_fallidos = 0;
        $seguridad->bloqueado_hasta = null;
        $seguridad->ultimo_intento = now();
        $seguridad->save();

        // 5. Generar token de acceso Sanctum
        $token = $usuario->createToken('sia_auth_token', [$rolSolicitado])->plainTextToken;

        // Determinar nombres y apellidos según el perfil asociado
        $usuario->load(['aspirante.tipoDocumento', 'aspirante.tipoAspirante', 'administrador', 'monitor']);
        $inactividadMinutos = in_array($rolSolicitado, ['administrador', 'monitor'], true) ? 240 : 30;

        return response()->json([
            'mensaje' => 'Inicio de sesión exitoso.',
            'access_token' => $token,
            'token_type' => 'Bearer',
            'inactividad_minutos' => $inactividadMinutos,
            'usuario' => $this->formatearUsuarioRespuesta($usuario, $rolSolicitado),
        ], Response::HTTP_OK);
    }

    /**
     * Retorna los datos del usuario autenticado actual.
     */
    public function me(Request $request): JsonResponse
    {
        $usuario = $request->user()->load(['rol', 'aspirante.tipoDocumento', 'aspirante.tipoAspirante', 'administrador', 'monitor']);

        return response()->json([
            'usuario' => $this->formatearUsuarioRespuesta($usuario),
        ]);
    }

    /**
     * Permite al usuario autenticado actualizar su correo, datos de contacto y contraseña personal.
     * Los datos sustanciales de identidad (nombre, documento) son de solo lectura.
     */
    public function actualizarPerfil(Request $request): JsonResponse
    {
        $usuario = $request->user()->load(['rol', 'aspirante.tipoDocumento', 'aspirante.tipoAspirante', 'administrador', 'monitor']);

        $telefonoRule = 'nullable|string|regex:/^[0-9+\-\s()]{7,20}$/|max:20';
        if ($usuario->aspirante) {
            $telefonoRule .= '|unique:tbl_aspirantes,telefono,' . $usuario->aspirante->aspirante_id . ',aspirante_id';
        }

        $validated = $request->validate([
            'correo' => 'nullable|email|max:150|unique:usuarios,correo,' . $usuario->usuario_id . ',usuario_id',
            'telefono' => $telefonoRule,
            'ciudad' => 'nullable|string|max:100',
            'direccion' => 'nullable|string|max:180',
            'password_actual' => 'nullable|string|min:8',
            'password_nuevo' => ['nullable', 'string', 'min:8', 'different:password_actual', 'regex:/^(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9]).{8,}$/'],
        ], [
            'correo.email' => 'Ingresa un correo electrónico válido.',
            'correo.unique' => 'Este correo electrónico ya está registrado en otra cuenta.',
            'telefono.regex' => 'Ingresa un número de teléfono válido (7 a 20 caracteres numéricos).',
            'telefono.unique' => 'Este número de teléfono ya está registrado en otra cuenta.',
            'password_nuevo.min' => 'La nueva contraseña debe tener al menos 8 caracteres.',
            'password_nuevo.different' => 'La nueva contraseña debe ser diferente a la actual.',
            'password_nuevo.regex' => 'La nueva contraseña debe tener mínimo 8 caracteres, al menos 1 letra mayúscula, 1 número y 1 carácter especial (ej. @, #, *, !).',
        ]);

        // Cambio de contraseña si se proporciona
        if ($request->filled('password_nuevo')) {
            if (!$request->filled('password_actual')) {
                return response()->json([
                    'error' => 'Debe ingresar su contraseña actual para establecer una nueva contraseña.',
                ], Response::HTTP_UNPROCESSABLE_ENTITY);
            }

            if (!Hash::check($request->password_actual, $usuario->password_hash)) {
                return response()->json([
                    'error' => 'La contraseña actual ingresada es incorrecta.',
                ], Response::HTTP_UNPROCESSABLE_ENTITY);
            }

            $usuario->password_hash = Hash::make($request->password_nuevo);
        }

        // Actualizar correo electrónico si fue enviado
        if ($request->filled('correo')) {
            $usuario->correo = strtolower(trim($validated['correo']));
        }

        $usuario->save();

        if ($request->filled('correo')) {
            IntentoAcceso::sincronizarUsuario($usuario, false);
        }

        // Actualizar datos de contacto según perfil (nunca datos sustanciales como nombre o identificación)
        if ($usuario->aspirante) {
            if ($request->has('telefono')) {
                $usuario->aspirante->telefono = $request->filled('telefono') ? trim($validated['telefono']) : null;
            }
            if ($request->filled('ciudad')) {
                $usuario->aspirante->ciudad = trim($validated['ciudad']);
            }
            if ($request->has('direccion')) {
                $usuario->aspirante->direccion = $request->filled('direccion') ? trim($validated['direccion']) : null;
            }
            $usuario->aspirante->save();
        } elseif ($request->filled('telefono')) {
            $telefonoLimpio = trim($validated['telefono']);
            if ($usuario->monitor) {
                $usuario->monitor->numero_telefono = $telefonoLimpio;
                $usuario->monitor->save();
            } elseif ($usuario->administrador) {
                $usuario->administrador->telefono = $telefonoLimpio;
                $usuario->administrador->save();
            }
        }

        $usuario->refresh()->load(['rol', 'aspirante.tipoDocumento', 'aspirante.tipoAspirante', 'administrador', 'monitor']);

        return response()->json([
            'mensaje' => 'Perfil actualizado exitosamente.',
            'usuario' => $this->formatearUsuarioRespuesta($usuario),
        ]);
    }

    /**
     * Formatea de manera uniforme la estructura de usuario devuelta al frontend.
     */
    private function formatearUsuarioRespuesta(Usuario $usuario, ?string $perfilActivo = null): array
    {
        $nombresApellidos = $usuario->correo;
        if ($usuario->aspirante) {
            $nombresApellidos = trim("{$usuario->aspirante->nombres} {$usuario->aspirante->apellidos}");
        } elseif ($usuario->administrador) {
            $nombresApellidos = trim("{$usuario->administrador->nombres} {$usuario->administrador->apellidos}");
        } elseif ($usuario->monitor) {
            $nombresApellidos = trim("{$usuario->monitor->nombres} {$usuario->monitor->apellidos}");
        }

        return [
            'usuario_id' => $usuario->usuario_id,
            'nombres_apellidos' => $nombresApellidos,
            'correo' => $usuario->correo,
            'rol' => $usuario->rol ? $usuario->rol->nombre : null,
            'perfil_activo' => $perfilActivo ?? $usuario->perfil_activo ?? ($usuario->rol ? $usuario->rol->nombre : null),
            'aspirante' => $usuario->aspirante,
            'administrador' => $usuario->administrador,
            'monitor' => $usuario->monitor,
        ];
    }

    /**
     * Cierra la sesión revocando los tokens del usuario.
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'mensaje' => 'Sesión cerrada correctamente.',
        ]);
    }
}
