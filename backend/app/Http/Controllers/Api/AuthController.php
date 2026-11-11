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
        $usuario->load(['aspirante', 'administrador', 'monitor']);
        $nombresApellidos = $usuario->nombre_usuario;
        if ($usuario->aspirante) {
            $nombresApellidos = "{$usuario->aspirante->nombres} {$usuario->aspirante->apellidos}";
        } elseif ($usuario->administrador) {
            $nombresApellidos = "{$usuario->administrador->nombres} {$usuario->administrador->apellidos}";
        } elseif ($usuario->monitor) {
            $nombresApellidos = "{$usuario->monitor->nombres} {$usuario->monitor->apellidos}";
        }

        return response()->json([
            'mensaje' => 'Inicio de sesión exitoso.',
            'access_token' => $token,
            'token_type' => 'Bearer',
            'usuario' => [
                'usuario_id' => $usuario->usuario_id,
                'nombre_usuario' => $usuario->nombre_usuario,
                'nombres_apellidos' => $nombresApellidos,
                'correo' => $usuario->correo,
                'rol' => $usuario->rol->nombre,
                'perfil_activo' => $rolSolicitado,
                'administrador' => $usuario->administrador,
                'monitor' => $usuario->monitor,
            ],
        ], Response::HTTP_OK);
    }

    /**
     * Retorna los datos del usuario autenticado actual.
     */
    public function me(Request $request): JsonResponse
    {
        $usuario = $request->user()->load(['rol', 'aspirante', 'administrador', 'monitor']);
        $nombresApellidos = $usuario->nombre_usuario;
        if ($usuario->aspirante) {
            $nombresApellidos = "{$usuario->aspirante->nombres} {$usuario->aspirante->apellidos}";
        } elseif ($usuario->administrador) {
            $nombresApellidos = "{$usuario->administrador->nombres} {$usuario->administrador->apellidos}";
        } elseif ($usuario->monitor) {
            $nombresApellidos = "{$usuario->monitor->nombres} {$usuario->monitor->apellidos}";
        }

        return response()->json([
            'usuario' => [
                'usuario_id' => $usuario->usuario_id,
                'nombre_usuario' => $usuario->nombre_usuario,
                'nombres_apellidos' => $nombresApellidos,
                'correo' => $usuario->correo,
                'rol' => $usuario->rol ? $usuario->rol->nombre : null,
                'perfil_activo' => $usuario->perfil_activo ?? ($usuario->rol ? $usuario->rol->nombre : null),
                'administrador' => $usuario->administrador,
                'monitor' => $usuario->monitor,
            ],
        ]);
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
