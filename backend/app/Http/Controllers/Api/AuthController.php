<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Usuario;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpFoundation\Response;

class AuthController extends Controller
{
    /**
     * Autenticación real de credenciales y emisión de token Bearer con Sanctum.
     */
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'login' => 'required|string|max:150', // Correo o nombre_usuario
            'password' => 'required|string',
            'rol' => 'required|string|in:administrador,monitor,aspirante',
        ]);

        // 1. Buscar usuario por correo o por nombre_usuario
        $loginInput = trim($validated['login']);
        $usuario = Usuario::with('rol')
            ->where('correo', $loginInput)
            ->orWhere('nombre_usuario', $loginInput)
            ->first();

        // 2. Verificar existencia y contraseña hasheada
        if (!$usuario || !Hash::check($validated['password'], $usuario->password_hash)) {
            return response()->json([
                'error' => 'Credenciales inválidas. Verifica tu usuario/correo y contraseña.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        // 3. Verificar estado de la cuenta
        if (strtolower($usuario->estado_cuenta) !== 'activo') {
            return response()->json([
                'error' => 'Tu cuenta se encuentra inactiva o suspendida. Comunícate con la administración de Sede Palmira.',
            ], Response::HTTP_FORBIDDEN);
        }

        // 4. Validar concordancia de rol según perfil seleccionado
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
            'password_nuevo' => 'nullable|string|min:8|different:password_actual',
        ], [
            'correo.email' => 'Ingresa un correo electrónico válido.',
            'correo.unique' => 'Este correo electrónico ya está registrado en otra cuenta.',
            'telefono.regex' => 'Ingresa un número de teléfono válido (7 a 20 caracteres numéricos).',
            'telefono.unique' => 'Este número de teléfono ya está registrado en otra cuenta.',
            'password_nuevo.min' => 'La nueva contraseña debe tener al menos 8 caracteres.',
            'password_nuevo.different' => 'La nueva contraseña debe ser diferente a la actual.',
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
        $nombresApellidos = $usuario->nombre_usuario;
        if ($usuario->aspirante) {
            $nombresApellidos = trim("{$usuario->aspirante->nombres} {$usuario->aspirante->apellidos}");
        } elseif ($usuario->administrador) {
            $nombresApellidos = trim("{$usuario->administrador->nombres} {$usuario->administrador->apellidos}");
        } elseif ($usuario->monitor) {
            $nombresApellidos = trim("{$usuario->monitor->nombres} {$usuario->monitor->apellidos}");
        }

        return [
            'usuario_id' => $usuario->usuario_id,
            'nombre_usuario' => $usuario->nombre_usuario,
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
