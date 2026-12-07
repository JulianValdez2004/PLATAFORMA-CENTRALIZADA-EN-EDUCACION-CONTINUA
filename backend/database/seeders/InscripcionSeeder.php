<?php

namespace Database\Seeders;

use App\Models\Acudiente;
use App\Models\Aspirante;
use App\Models\CarreraUnivalle;
use App\Models\CuotaInscripcion;
use App\Models\Descuento;
use App\Models\DocumentoInscripcion;
use App\Models\InformacionAspiranteUnivalle;
use App\Models\InformacionEscolar;
use App\Models\InformacionLaboral;
use App\Models\Inscripcion;
use App\Models\LiquidacionInscripcion;
use App\Models\OfertaAcademica;
use App\Models\TipoAspirante;
use App\Models\TipoDocumentoIdentidad;
use App\Models\Usuario;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class InscripcionSeeder extends Seeder
{
    public function run(): void
    {
        $rolAspiranteId = DB::table('tbl_roles')->where('nombre', 'aspirante')->value('rol_id') ?? 6;
        $adminUserId = DB::table('usuarios')->where('correo', 'admin.palmira@correounivalle.edu.co')->value('usuario_id')
            ?: DB::table('usuarios')->whereHas('rol', fn($q) => $q->where('nombre', 'superadmin'))->value('usuario_id')
            ?: 1;

        $tipoDocCC = TipoDocumentoIdentidad::firstOrCreate(
            ['tipo_documento_id' => 1],
            ['nombre' => 'Cédula de Ciudadanía (CC)']
        );
        $tipoDocTI = TipoDocumentoIdentidad::firstOrCreate(
            ['tipo_documento_id' => 2],
            ['nombre' => 'Tarjeta de Identidad (TI)']
        );

        $tipoEstudiante = TipoAspirante::where('nombre', 'like', '%Estudiante%')->first();
        $tipoEgresado   = TipoAspirante::where('nombre', 'like', '%Egresado%')->first();
        $tipoDocente    = TipoAspirante::where('nombre', 'like', '%Docente%')->orWhere('nombre', 'like', '%Funcionario%')->first();
        $tipoExterno    = TipoAspirante::where('nombre', 'like', '%Externo%')->orWhere('nombre', 'like', '%General%')->first();
        $tipoConvenio   = TipoAspirante::where('nombre', 'like', '%Convenio%')->first();

        $tipoEstId = $tipoEstudiante ? $tipoEstudiante->tipo_aspirante_id : 1;
        $tipoEgrId = $tipoEgresado ? $tipoEgresado->tipo_aspirante_id : 2;
        $tipoExtId = $tipoExterno ? $tipoExterno->tipo_aspirante_id : 4;
        $tipoDocId = $tipoDocente ? $tipoDocente->tipo_aspirante_id : $tipoExtId;
        $tipoConId = $tipoConvenio ? $tipoConvenio->tipo_aspirante_id : $tipoExtId;

        // Directorio de aspirantes con perfiles completos
        $aspirantesBase = [
            // Palmira
            ['nombres' => 'Laura Camila', 'apellidos' => 'Gómez Restrepo', 'ciudad' => 'Palmira', 'tipo_id' => $tipoEstId, 'genero' => 'Femenino', 'edad' => 21],
            ['nombres' => 'Sebastián', 'apellidos' => 'Hernández Ruiz', 'ciudad' => 'Palmira', 'tipo_id' => $tipoEgrId, 'genero' => 'Masculino', 'edad' => 26],
            ['nombres' => 'Valentina', 'apellidos' => 'Pérez Morales', 'ciudad' => 'Palmira', 'tipo_id' => $tipoExtId, 'genero' => 'Femenino', 'edad' => 29],
            ['nombres' => 'Mateo', 'apellidos' => 'Cardona Silva', 'ciudad' => 'Palmira', 'tipo_id' => $tipoEstId, 'genero' => 'Masculino', 'edad' => 20],
            ['nombres' => 'Daniela', 'apellidos' => 'Vargas Ortiz', 'ciudad' => 'Palmira', 'tipo_id' => $tipoDocId, 'genero' => 'Femenino', 'edad' => 34],
            ['nombres' => 'Nicolás', 'apellidos' => 'Torres Castro', 'ciudad' => 'Palmira', 'tipo_id' => $tipoExtId, 'genero' => 'Masculino', 'edad' => 24],
            ['nombres' => 'Sofía', 'apellidos' => 'Ramos Salazar', 'ciudad' => 'Palmira', 'tipo_id' => $tipoEstId, 'genero' => 'Femenino', 'edad' => 22],
            ['nombres' => 'Alejandro', 'apellidos' => 'Molina Castaño', 'ciudad' => 'Palmira', 'tipo_id' => $tipoEgrId, 'genero' => 'Masculino', 'edad' => 27],
            // Menor de edad con acudiente
            ['nombres' => 'Samuel David', 'apellidos' => 'Blandón Rios', 'ciudad' => 'Palmira', 'tipo_id' => $tipoExtId, 'genero' => 'Masculino', 'edad' => 16, 'es_menor' => true],

            // Cali
            ['nombres' => 'Juliana', 'apellidos' => 'Quintero Reyes', 'ciudad' => 'Cali', 'tipo_id' => $tipoEstId, 'genero' => 'Femenino', 'edad' => 23],
            ['nombres' => 'Andrés Felipe', 'apellidos' => 'Montoya Díaz', 'ciudad' => 'Cali', 'tipo_id' => $tipoConId, 'genero' => 'Masculino', 'edad' => 31],
            ['nombres' => 'Mariana', 'apellidos' => 'Suárez Gil', 'ciudad' => 'Cali', 'tipo_id' => $tipoEgrId, 'genero' => 'Femenino', 'edad' => 28],
            ['nombres' => 'Felipe', 'apellidos' => 'López Mendoza', 'ciudad' => 'Cali', 'tipo_id' => $tipoEstId, 'genero' => 'Masculino', 'edad' => 19],
            ['nombres' => 'Isabela', 'apellidos' => 'Giraldo Vega', 'ciudad' => 'Cali', 'tipo_id' => $tipoExtId, 'genero' => 'Femenino', 'edad' => 25],
            // Menor de edad con acudiente
            ['nombres' => 'Valeria', 'apellidos' => 'Chavez Ocampo', 'ciudad' => 'Cali', 'tipo_id' => $tipoExtId, 'genero' => 'Femenino', 'edad' => 17, 'es_menor' => true],

            // Guadalajara de Buga
            ['nombres' => 'Diego Fernando', 'apellidos' => 'Acosta Peña', 'ciudad' => 'Guadalajara de Buga', 'tipo_id' => $tipoEgrId, 'genero' => 'Masculino', 'edad' => 30],
            ['nombres' => 'Gabriela', 'apellidos' => 'Pardo Caicedo', 'ciudad' => 'Guadalajara de Buga', 'tipo_id' => $tipoEstId, 'genero' => 'Femenino', 'edad' => 21],
            ['nombres' => 'Cristian', 'apellidos' => 'Navarro Bueno', 'ciudad' => 'Guadalajara de Buga', 'tipo_id' => $tipoExtId, 'genero' => 'Masculino', 'edad' => 26],

            // Yumbo
            ['nombres' => 'Paula Andrea', 'apellidos' => 'Cabrera Solano', 'ciudad' => 'Yumbo', 'tipo_id' => $tipoEstId, 'genero' => 'Femenino', 'edad' => 22],
            ['nombres' => 'Kevin', 'apellidos' => 'Ospina Bravo', 'ciudad' => 'Yumbo', 'tipo_id' => $tipoExtId, 'genero' => 'Masculino', 'edad' => 24],

            // Jamundí
            ['nombres' => 'Manuela', 'apellidos' => 'Guerrero Parra', 'ciudad' => 'Jamundí', 'tipo_id' => $tipoEgrId, 'genero' => 'Femenino', 'edad' => 27],

            // Candelaria
            ['nombres' => 'Santiago', 'apellidos' => 'Mejía Hurtado', 'ciudad' => 'Candelaria', 'tipo_id' => $tipoEstId, 'genero' => 'Masculino', 'edad' => 23],

            // Pradera
            ['nombres' => 'Diana Marcela', 'apellidos' => 'Bermúdez Lozano', 'ciudad' => 'Pradera', 'tipo_id' => $tipoExtId, 'genero' => 'Femenino', 'edad' => 32],

            // Bogotá D.C.
            ['nombres' => 'Esteban', 'apellidos' => 'Beltrán Cruz', 'ciudad' => 'Bogotá D.C.', 'tipo_id' => $tipoExtId, 'genero' => 'Masculino', 'edad' => 35],
            ['nombres' => 'Carolina', 'apellidos' => 'Rendón Forero', 'ciudad' => 'Bogotá D.C.', 'tipo_id' => $tipoEgrId, 'genero' => 'Femenino', 'edad' => 29],

            // Medellín
            ['nombres' => 'David', 'apellidos' => 'Henao Restrepo', 'ciudad' => 'Medellín', 'tipo_id' => $tipoExtId, 'genero' => 'Masculino', 'edad' => 28],
        ];

        $aspirantesCreados = [];
        $baseDocNum = 114400100;
        $passwordHash = Hash::make('AspiranteUnivalle2026*');
        $carreras = CarreraUnivalle::all();

        foreach ($aspirantesBase as $i => $data) {
            $docNum = (string) ($baseDocNum + $i);
            $correo = "aspirante.demo{$i}@univalle.edu.co";
            $esMenor = !empty($data['es_menor']);

            $usuario = Usuario::firstOrCreate(
                ['correo' => $correo],
                [
                    'rol_id' => $rolAspiranteId,
                    'password_hash' => $passwordHash,
                    'estado_cuenta' => 'activo',
                    'creado_en' => now(),
                ]
            );

            $fechaNac = now()->subYears($data['edad'])->format('Y-m-d');
            $tipoDoc = $esMenor ? $tipoDocTI : $tipoDocCC;
            $telefono = '31' . str_pad((string) (50000000 + ($i * 1234567) % 49999999), 8, '0', STR_PAD_LEFT);
            $calles = ['Calle 30 # 28-14', 'Carrera 29 # 32-45', 'Avenida Bolívar # 12-08', 'Calle 42 # 18-22', 'Carrera 15 # 48-90'];
            $barrios = ['Barrio La Italia', 'Barrio Versalles', 'Barrio El Bosque', 'Barrio San Pedro', 'Barrio Las Mercedes'];
            $direccion = $calles[$i % count($calles)] . ', ' . $barrios[$i % count($barrios)];

            $aspirante = Aspirante::updateOrCreate(
                ['usuario_id' => $usuario->usuario_id],
                [
                    'tipo_aspirante_id' => $data['tipo_id'],
                    'tipo_documento_id' => $tipoDoc->tipo_documento_id,
                    'numero_documento' => $docNum,
                    'nombres' => $data['nombres'],
                    'apellidos' => $data['apellidos'],
                    'fecha_nacimiento' => $fechaNac,
                    'ciudad' => $data['ciudad'],
                    'telefono' => $telefono,
                    'direccion' => $direccion,
                    'genero' => $data['genero'],
                ]
            );

            $aspirantesCreados[] = $aspirante;

            // Información complementaria
            if ($esMenor) {
                // Registrar acudiente
                Acudiente::updateOrCreate(
                    ['aspirante_id' => $aspirante->aspirante_id],
                    [
                        'numero_documento' => '31' . rand(1000000, 9999999),
                        'nombres' => 'Claudia Patricia',
                        'apellidos' => 'Ríos de Blandón',
                        'correo' => "acudiente.demo{$i}@gmail.com",
                        'telefono' => '317' . rand(1000000, 9999999),
                    ]
                );
                // Información escolar
                InformacionEscolar::updateOrCreate(
                    ['aspirante_id' => $aspirante->aspirante_id],
                    [
                        'colegio' => 'Institución Educativa Cárdenas Centro',
                        'grado' => '11° Grado de Bachillerato',
                    ]
                );
            } elseif ($data['tipo_id'] === $tipoEstId && $carreras->isNotEmpty()) {
                $carrera = $carreras[$i % $carreras->count()];
                InformacionAspiranteUnivalle::updateOrCreate(
                    ['aspirante_id' => $aspirante->aspirante_id],
                    ['carrera_id' => $carrera->carrera_id]
                );
            } elseif ($data['tipo_id'] === $tipoEgrId) {
                if ($carreras->isNotEmpty()) {
                    $carrera = $carreras[($i + 2) % $carreras->count()];
                    InformacionAspiranteUnivalle::updateOrCreate(
                        ['aspirante_id' => $aspirante->aspirante_id],
                        ['carrera_id' => $carrera->carrera_id]
                    );
                }
                $empresas = [
                    ['empresa' => 'Ingenio Manuelita S.A.', 'profesion' => 'Ingeniero de Procesos Industriales'],
                    ['empresa' => 'Carvajal Tecnología y Servicios', 'profesion' => 'Especialista en Sistemas'],
                    ['empresa' => 'Bancolombia S.A.', 'profesion' => 'Analista Financiero Senior'],
                    ['empresa' => 'Smurfit Kappa Colombia', 'profesion' => 'Coordinador de Calidad'],
                ];
                $emp = $empresas[$i % count($empresas)];
                InformacionLaboral::updateOrCreate(
                    ['aspirante_id' => $aspirante->aspirante_id],
                    ['empresa' => $emp['empresa'], 'profesion' => $emp['profesion']]
                );
            } elseif ($data['tipo_id'] === $tipoExtId) {
                $empresasExt = [
                    ['empresa' => 'Clínica Palma Real', 'profesion' => 'Enfermera Coordinadora'],
                    ['empresa' => 'Alcaldía Municipal de Palmira', 'profesion' => 'Técnico Administrativo'],
                    ['empresa' => 'Comfandi Palmira', 'profesion' => 'Gestor Cultural'],
                    ['empresa' => 'Consultoría Privada', 'profesion' => 'Asesor Independiente'],
                ];
                $emp = $empresasExt[$i % count($empresasExt)];
                InformacionLaboral::updateOrCreate(
                    ['aspirante_id' => $aspirante->aspirante_id],
                    ['empresa' => $emp['empresa'], 'profesion' => $emp['profesion']]
                );
            }
        }

        // Obtener ofertas vigentes
        $ofertas = OfertaAcademica::orderBy('oferta_academica_id')->get();
        if ($ofertas->isEmpty()) {
            return;
        }

        // Distribución de aspirantes por curso para demostrar estadísticas realistas:
        // Curso 1 (Fundamentos programación): 18 inscritos (Completa cupo mínimo 15)
        // Curso 2 (Gestión proyectos): 14 inscritos (Completa cupo mínimo 12)
        // Curso 3 (Diseño UX): 8 inscritos (Pendiente cupo mínimo 15)
        // Curso 4 (Marketing digital): 6 inscritos (Pendiente cupo mínimo 12)
        // Curso 5 (Análisis datos): 16 inscritos (Completa cupo mínimo 15)
        // Curso 6 (Comunicación): 5 inscritos (Pendiente cupo mínimo 10)
        $cuotasPorCurso = [
            0 => 18,
            1 => 14,
            2 => 8,
            3 => 6,
            4 => 16,
            5 => 5,
        ];

        $descuentosDB = Descuento::all()->keyBy('tipo_aspirante_id');
        $totalAspirantes = count($aspirantesCreados);

        foreach ($ofertas as $idx => $oferta) {
            $cantInscritos = $cuotasPorCurso[$idx % count($cuotasPorCurso)] ?? 10;

            for ($k = 0; $k < $cantInscritos; $k++) {
                $aspirante = $aspirantesCreados[($k + ($idx * 3)) % $totalAspirantes];

                // Los dos últimos de la lista pueden estar en revisión para probar validación
                $esEnRevision = ($k === ($cantInscritos - 1) && $idx % 2 === 0);
                $estadoInscripcion = $esEnRevision ? 'en_revision' : 'aceptada';

                $inscripcion = Inscripcion::updateOrCreate(
                    [
                        'aspirante_id' => $aspirante->aspirante_id,
                        'oferta_academica_id' => $oferta->oferta_academica_id,
                    ],
                    [
                        'estado_inscripcion' => $estadoInscripcion,
                        'fecha_inscripcion' => now()->subDays(rand(5, 30)),
                        'aceptado_por' => $estadoInscripcion === 'aceptada' ? $adminUserId : null,
                        'aceptado_en' => $estadoInscripcion === 'aceptada' ? now()->subDays(rand(1, 10)) : null,
                    ]
                );

                // Liquidación financiera completa con descuento snapshot
                $descuentoModel = $descuentosDB->get($aspirante->tipo_aspirante_id);
                $porcentaje = $descuentoModel ? (float) $descuentoModel->porcentaje : 0.00;
                $valorBase = (float) $oferta->precio_base;
                $valorDescuento = round(($valorBase * $porcentaje) / 100, 2);
                $totalPagar = round($valorBase - $valorDescuento, 2);

                // Modalidad de pago
                $permiteCuotas = (bool) $oferta->permite_cuotas;
                $modalidadPago = ($permiteCuotas && ($k % 2 === 0)) ? 'cuotas' : 'contado';

                $liquidacion = LiquidacionInscripcion::updateOrCreate(
                    ['inscripcion_id' => $inscripcion->inscripcion_id],
                    [
                        'descuento_id' => $descuentoModel ? $descuentoModel->descuento_id : null,
                        'valor_base' => $valorBase,
                        'porcentaje_aplicado' => $porcentaje,
                        'valor_descuento' => $valorDescuento,
                        'total_a_pagar' => $totalPagar,
                        'modalidad_pago' => $modalidadPago,
                        'creado_en' => $inscripcion->fecha_inscripcion,
                    ]
                );

                // Documentos de inscripción
                $docIdentidad = DocumentoInscripcion::updateOrCreate(
                    [
                        'inscripcion_id' => $inscripcion->inscripcion_id,
                        'tipo_soporte' => 'documento_identidad',
                    ],
                    [
                        'ruta_relativa' => '1DocIdent_' . $aspirante->numero_documento,
                        'estado' => $esEnRevision ? 'cargado' : 'aprobado',
                        'observacion' => $esEnRevision ? 'Pendiente cotejo con documento original' : 'Documento verificado y legible',
                    ]
                );

                $docDescuento = null;
                if ($porcentaje > 0) {
                    $docDescuento = DocumentoInscripcion::updateOrCreate(
                        [
                            'inscripcion_id' => $inscripcion->inscripcion_id,
                            'tipo_soporte' => 'soporte_descuento',
                        ],
                        [
                            'ruta_relativa' => '1SopDesc_' . $aspirante->numero_documento,
                            'estado' => $esEnRevision ? 'cargado' : 'aprobado',
                            'observacion' => 'Tabulado de matrícula o carné institucional verificado',
                        ]
                    );
                }

                $docComprobante = DocumentoInscripcion::updateOrCreate(
                    [
                        'inscripcion_id' => $inscripcion->inscripcion_id,
                        'tipo_soporte' => 'comprobante_pago',
                    ],
                    [
                        'ruta_relativa' => '1Pago_' . $aspirante->numero_documento . '_C1',
                        'estado' => $esEnRevision ? 'cargado' : 'aprobado',
                        'observacion' => 'Consignación o transferencia electrónica Univalle',
                    ]
                );

                // Cuotas de pago según modalidad
                CuotaInscripcion::where('liquidacion_id', $liquidacion->liquidacion_id)->delete();

                if ($modalidadPago === 'contado') {
                    CuotaInscripcion::create([
                        'liquidacion_id' => $liquidacion->liquidacion_id,
                        'numero_cuota' => 1,
                        'valor_esperado' => $totalPagar,
                        'valor_reportado' => $totalPagar,
                        'valor_confirmado' => $esEnRevision ? null : $totalPagar,
                        'estado_pago' => $esEnRevision ? 'en_revision' : 'pagada',
                        'fecha_vencimiento' => $oferta->fecha_cierre_inscripciones ?: now()->addDays(15),
                        'comprobante_documento_id' => $docComprobante->documento_inscripcion_id,
                        'confirmado_por' => $esEnRevision ? null : $adminUserId,
                        'confirmado_en' => $esEnRevision ? null : now()->subDays(rand(1, 5)),
                    ]);
                } else {
                    // Plan de cuotas (2 o 3 cuotas)
                    $maxCuotas = $oferta->max_cuotas ?: 2;
                    $valorCuota = round($totalPagar / $maxCuotas, 2);
                    $sumaCuotas = 0;

                    for ($c = 1; $c <= $maxCuotas; $c++) {
                        $monto = ($c === $maxCuotas) ? ($totalPagar - $sumaCuotas) : $valorCuota;
                        $sumaCuotas += $monto;

                        $fechaVenc = match ($c) {
                            1 => $oferta->fecha_apertura ? Carbon::parse($oferta->fecha_apertura)->addDays(15) : now()->addDays(5),
                            2 => $oferta->fecha_inicio ? Carbon::parse($oferta->fecha_inicio)->addDays(15) : now()->addDays(25),
                            default => $oferta->fecha_fin ? Carbon::parse($oferta->fecha_fin)->subDays(10) : now()->addDays(45),
                        };

                        if ($c === 1) {
                            $estadoCuota = $esEnRevision ? 'en_revision' : 'pagada';
                            CuotaInscripcion::create([
                                'liquidacion_id' => $liquidacion->liquidacion_id,
                                'numero_cuota' => $c,
                                'valor_esperado' => $monto,
                                'valor_reportado' => $monto,
                                'valor_confirmado' => $esEnRevision ? null : $monto,
                                'estado_pago' => $estadoCuota,
                                'fecha_vencimiento' => $fechaVenc,
                                'comprobante_documento_id' => $docComprobante->documento_inscripcion_id,
                                'confirmado_por' => $esEnRevision ? null : $adminUserId,
                                'confirmado_en' => $esEnRevision ? null : now()->subDays(rand(1, 5)),
                            ]);
                        } elseif ($c === 2) {
                            // En algunos casos la 2da cuota ya fue cargada para revisión
                            $tieneSegundaCuota = ($k % 4 === 0 && !$esEnRevision);
                            CuotaInscripcion::create([
                                'liquidacion_id' => $liquidacion->liquidacion_id,
                                'numero_cuota' => $c,
                                'valor_esperado' => $monto,
                                'valor_reportado' => $tieneSegundaCuota ? $monto : null,
                                'valor_confirmado' => null,
                                'estado_pago' => $tieneSegundaCuota ? 'en_revision' : 'pendiente',
                                'fecha_vencimiento' => $fechaVenc,
                                'comprobante_documento_id' => $tieneSegundaCuota ? $docComprobante->documento_inscripcion_id : null,
                                'confirmado_por' => null,
                                'confirmado_en' => null,
                            ]);
                        } else {
                            CuotaInscripcion::create([
                                'liquidacion_id' => $liquidacion->liquidacion_id,
                                'numero_cuota' => $c,
                                'valor_esperado' => $monto,
                                'valor_reportado' => null,
                                'valor_confirmado' => null,
                                'estado_pago' => 'pendiente',
                                'fecha_vencimiento' => $fechaVenc,
                                'comprobante_documento_id' => null,
                                'confirmado_por' => null,
                                'confirmado_en' => null,
                            ]);
                        }
                    }
                }
            }
        }
    }
}
