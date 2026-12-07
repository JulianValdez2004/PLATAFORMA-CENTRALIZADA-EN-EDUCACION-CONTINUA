<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Acudiente;
use App\Models\Aspirante;
use App\Models\CarreraUnivalle;
use App\Models\InformacionAspiranteUnivalle;
use App\Models\InformacionLaboral;
use App\Models\Rol;
use App\Models\TipoAspirante;
use App\Models\Usuario;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class RegistroAspiranteController extends Controller
{
    /**
     * Registro transaccional de nuevos aspirantes con reglas dinámicas y control de excepciones.
     */
    public function registrar(Request $request): JsonResponse
    {
        // 1. Validación base de entradas
        $validated = $request->validate([
            'correo' => 'required|email|max:150|unique:usuarios,correo',
            'password' => ['required', 'string', 'min:8', 'confirmed', 'regex:/^(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9]).{8,}$/'],
            'telefono' => 'required|regex:/^[0-9]+$/|max:30|unique:tbl_aspirantes,telefono',
            'tipo_documento_id' => 'required|integer|exists:tbl_tipos_documento_identidad,tipo_documento_id',
            'numero_documento' => 'required|regex:/^[0-9]+$/|max:50|unique:tbl_aspirantes,numero_documento',
            'nombres' => 'required|string|max:100',
            'apellidos' => 'required|string|max:100',
            'fecha_nacimiento' => 'required|date|before:today',
            'ciudad' => 'required|string|max:100',
            'genero' => 'required|string|max:50',
            'tipo_aspirante_id' => 'required|integer|exists:tbl_tipos_aspirantes,tipo_aspirante_id',

            // Campos condicionales carrera
            'carrera_id' => 'nullable|integer|exists:tbl_carreras_univalle,carrera_id',
            'carrera_manual_codigo' => 'nullable|string|max:20',
            'carrera_manual_nombre' => 'nullable|string|max:150',

            // Campos condicionales acudiente (si es menor de edad - se permiten datos repetidos entre acudientes)
            'acudiente_numero_documento' => 'nullable|regex:/^[0-9]+$/|max:50',
            'acudiente_nombres' => 'nullable|string|max:100',
            'acudiente_apellidos' => 'nullable|string|max:100',
            'acudiente_correo' => 'nullable|email|max:150',
            'acudiente_telefono' => 'nullable|regex:/^[0-9]+$/|max:30',

            // Campos condicionales laborales (si es mayor de edad y egresado/externo)
            'empresa' => 'nullable|string|max:150',
            'profesion' => 'nullable|string|max:150',
        ], [
            'correo.unique' => 'Ya existe una cuenta registrada con este correo electrónico.',
            'telefono.unique' => 'Ya existe un aspirante registrado con este número de teléfono.',
            'numero_documento.unique' => 'Ya existe un aspirante registrado con este número de documento.',
        ]);

        // 2. Validación adicional de unicidad de documento en aspirantes
        $existeDocumento = Aspirante::where('numero_documento', trim($validated['numero_documento']))->exists();

        if ($existeDocumento) {
            return response()->json([
                'error' => 'Ya existe un aspirante registrado con este tipo y número de documento.',
            ], Response::HTTP_CONFLICT);
        }

        // 3. Obtener el Tipo de Aspirante para evaluar reglas de negocio
        $tipoAspirante = TipoAspirante::findOrFail($validated['tipo_aspirante_id']);
        $nombreTipo = Str::lower($tipoAspirante->nombre);
        $esEstudiante = Str::contains($nombreTipo, 'estudiante');
        $esEgresado = Str::contains($nombreTipo, 'egresado');
        $esExterno = Str::contains($nombreTipo, 'extern');

        // REGLA 1: Si es Estudiante o Egresado, el campo carrera_id es obligatorio
        $esCarreraManual = false;
        $codigoManual = trim((string) ($validated['carrera_manual_codigo'] ?? ''));
        $nombreManual = trim((string) ($validated['carrera_manual_nombre'] ?? ''));

        if ($esEstudiante || $esEgresado) {
            if (empty($validated['carrera_id'])) {
                return response()->json([
                    'error' => 'Para aspirantes vinculados como Estudiante o Egresado, debes seleccionar tu programa académico de la Universidad del Valle.',
                ], Response::HTTP_UNPROCESSABLE_ENTITY);
            }

            $carreraSeleccionada = CarreraUnivalle::find($validated['carrera_id']);
            if ($carreraSeleccionada && $carreraSeleccionada->codigo === '0000') {
                $esCarreraManual = true;
                if ($codigoManual === '' || $nombreManual === '') {
                    return response()->json([
                        'error' => 'Seleccionaste "No encontré mi carrera". Debes ingresar el código y el nombre del programa académico.',
                    ], Response::HTTP_UNPROCESSABLE_ENTITY);
                }

                if (CarreraUnivalle::whereRaw('LOWER(TRIM(codigo)) = ?', [Str::lower($codigoManual)])->exists()) {
                    return response()->json([
                        'error' => "Advertencia: ya existe una carrera registrada con el código \"{$codigoManual}\". Por favor selecciónala en la lista.",
                    ], Response::HTTP_UNPROCESSABLE_ENTITY);
                }

                if (CarreraUnivalle::whereRaw('LOWER(TRIM(nombre)) = ?', [Str::lower($nombreManual)])->exists()) {
                    return response()->json([
                        'error' => "Advertencia: ya existe una carrera registrada con el nombre \"{$nombreManual}\". Por favor selecciónala en la lista.",
                    ], Response::HTTP_UNPROCESSABLE_ENTITY);
                }
            }
        }

        // REGLA 2: Cálculo estricto de edad en el servidor
        $fechaNacimiento = Carbon::parse($validated['fecha_nacimiento']);
        $edad = $fechaNacimiento->age;

        if ($edad < 18) {
            // El aspirante es menor de edad: Validar campos obligatorios del acudiente
            if (
                empty($validated['acudiente_numero_documento']) ||
                empty($validated['acudiente_nombres']) ||
                empty($validated['acudiente_apellidos']) ||
                empty($validated['acudiente_correo']) ||
                empty($validated['acudiente_telefono'])
            ) {
                return response()->json([
                    'error' => "El aspirante es menor de edad ({$edad} años). Los datos del acudiente o representante legal son obligatorios.",
                ], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
        } else {
            // REGLA 3: Si es mayor de edad y es Externo o Egresado, la información laboral es obligatoria
            if (($esEgresado || $esExterno)) {
                if (empty(trim($validated['empresa'] ?? '')) || empty(trim($validated['profesion'] ?? ''))) {
                    return response()->json([
                        'error' => 'Para aspirantes externos o egresados mayores de edad, los campos de información laboral (empresa y cargo/ocupación) son obligatorios.',
                    ], Response::HTTP_UNPROCESSABLE_ENTITY);
                }
            }
        }

        // 4. Ejecución Transaccional Atómica (DB::transaction)
        try {
            $resultado = DB::transaction(function () use (
                $validated,
                $esEstudiante,
                $esEgresado,
                $esExterno,
                $edad,
                $esCarreraManual,
                $codigoManual,
                $nombreManual
            ) {
                // A. Obtener Rol de Aspirante
                $rolAspirante = Rol::whereRaw('LOWER(nombre) = ?', ['aspirante'])->first();
                if (!$rolAspirante) {
                    throw new \RuntimeException('El rol institucional de Aspirante no se encuentra configurado en el sistema.');
                }

                // B. Crear registro en usuarios
                $usuario = Usuario::create([
                    'rol_id' => $rolAspirante->rol_id,
                    'correo' => Str::lower(trim($validated['correo'])),
                    'password_hash' => Hash::make($validated['password']),
                    'telefono' => trim($validated['telefono']),
                    'estado_cuenta' => 'activo',
                    'perfil_activo' => 'aspirante',
                ]);

                // C. Crear registro base en tbl_aspirantes
                $aspirante = Aspirante::create([
                    'usuario_id' => $usuario->usuario_id,
                    'tipo_aspirante_id' => $validated['tipo_aspirante_id'],
                    'tipo_documento_id' => $validated['tipo_documento_id'],
                    'numero_documento' => trim($validated['numero_documento']),
                    'nombres' => trim($validated['nombres']),
                    'apellidos' => trim($validated['apellidos']),
                    'fecha_nacimiento' => $validated['fecha_nacimiento'],
                    'ciudad' => trim($validated['ciudad']),
                    'telefono' => trim($validated['telefono']),
                    'genero' => trim($validated['genero']),
                ]);

                // D. Condicional 1: Información Carrera Univalle (Estudiante o Egresado)
                if (($esEstudiante || $esEgresado) && !empty($validated['carrera_id'])) {
                    $carreraIdFinal = $validated['carrera_id'];
                    if ($esCarreraManual) {
                        $nuevaCarrera = CarreraUnivalle::create([
                            'codigo' => $codigoManual,
                            'nombre' => $nombreManual,
                        ]);
                        $carreraIdFinal = $nuevaCarrera->carrera_id;
                    }

                    InformacionAspiranteUnivalle::create([
                        'aspirante_id' => $aspirante->aspirante_id,
                        'carrera_id' => $carreraIdFinal,
                    ]);
                }

                // E. Condicional 2: Acudiente (Menor de 18 años)
                if ($edad < 18) {
                    Acudiente::create([
                        'aspirante_id' => $aspirante->aspirante_id,
                        'numero_documento' => trim($validated['acudiente_numero_documento']),
                        'nombres' => trim($validated['acudiente_nombres']),
                        'apellidos' => trim($validated['acudiente_apellidos']),
                        'correo' => Str::lower(trim($validated['acudiente_correo'])),
                        'telefono' => trim($validated['acudiente_telefono']),
                    ]);
                }

                // F. Condicional 3: Información Laboral (Mayor o igual a 18 Y (Egresado o Externo))
                if ($edad >= 18 && ($esEgresado || $esExterno)) {
                    if (!empty($validated['empresa']) || !empty($validated['profesion'])) {
                        InformacionLaboral::create([
                            'aspirante_id' => $aspirante->aspirante_id,
                            'empresa' => trim($validated['empresa'] ?? 'Independiente'),
                            'profesion' => trim($validated['profesion'] ?? 'No especificada'),
                        ]);
                    }
                }

                // G. Generar Token Sanctum para autenticación automática inmediata
                $token = $usuario->createToken('sia-auth-token', ['aspirante'])->plainTextToken;

                return [
                    'usuario' => [
                        'usuario_id' => $usuario->usuario_id,
                        'aspirante_id' => $aspirante->aspirante_id,
                        'correo' => $usuario->correo,
                        'nombres_apellidos' => "{$aspirante->nombres} {$aspirante->apellidos}",
                        'rol' => 'aspirante',
                        'edad' => $edad,
                        'es_menor_edad' => ($edad < 18),
                    ],
                    'access_token' => $token,
                ];
            });

            return response()->json([
                'mensaje' => 'Registro de aspirante completado exitosamente.',
                'access_token' => $resultado['access_token'],
                'token_type' => 'Bearer',
                'inactividad_minutos' => 30,
                'usuario' => $resultado['usuario'],
            ], Response::HTTP_CREATED);

        } catch (\Throwable $e) {
            return response()->json([
                'error' => 'Ocurrió un error interno durante el registro: ' . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
