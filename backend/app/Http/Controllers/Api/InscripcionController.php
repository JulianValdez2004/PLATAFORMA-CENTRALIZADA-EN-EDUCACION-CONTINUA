<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Aspirante;
use App\Models\CuotaInscripcion;
use App\Models\Descuento;
use App\Models\DocumentoInscripcion;
use App\Models\Inscripcion;
use App\Models\LiquidacionInscripcion;
use App\Models\OfertaAcademica;
use App\Models\RevisionInscripcion;
use App\Services\GoogleDriveService;
use App\Services\NotificacionService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class InscripcionController extends Controller
{
    public function __construct(
        protected GoogleDriveService $driveService
    ) {}

    /**
     * Listado de inscripciones para el panel de administración.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Inscripcion::with([
            'aspirante.tipoAspirante',
            'aspirante.tipoDocumento',
            'aspirante.usuario',
            'ofertaAcademica.tipoInscripcion',
            'ofertaAcademica.periodoAcademico',
            'liquidacion.cuotas.comprobanteDocumento',
            'liquidacion.descuento',
            'documentos' => function ($q) {
                $q->orderBy('documento_inscripcion_id', 'asc');
            },
        ]);

        if ($request->filled('oferta_academica_id')) {
            $query->where('oferta_academica_id', $request->oferta_academica_id);
        }

        if ($request->filled('estado')) {
            $query->where('estado_inscripcion', $request->estado);
        }

        if ($request->filled('search')) {
            $search = strtolower(trim($request->search));
            $query->whereHas('aspirante', function ($q) use ($search) {
                $q->whereRaw('LOWER(nombres) LIKE ?', ["%{$search}%"])
                  ->orWhereRaw('LOWER(apellidos) LIKE ?', ["%{$search}%"])
                  ->orWhere('numero_documento', 'LIKE', "%{$search}%");
            });
        }

        $inscripciones = $query->orderBy('fecha_inscripcion', 'desc')->get();

        return response()->json([
            'status' => 'success',
            'total' => $inscripciones->count(),
            'data' => $inscripciones,
        ]);
    }

    /**
     * Mis inscripciones (para el aspirante autenticado).
     */
    public function misInscripciones(Request $request): JsonResponse
    {
        $usuario = $request->user();
        if (!$usuario) {
            return response()->json(['error' => 'No autenticado.'], 401);
        }

        $aspirante = $usuario->aspirante;
        if (!$aspirante) {
            $aspirante = Aspirante::where('usuario_id', $usuario->usuario_id)->first();
        }

        if (!$aspirante) {
            return response()->json([
                'status' => 'success',
                'total' => 0,
                'data' => [],
            ]);
        }

        $inscripciones = Inscripcion::with([
            'ofertaAcademica.tipoInscripcion',
            'ofertaAcademica.periodoAcademico',
            'ofertaAcademica.categoria',
            'ofertaAcademica.docentes',
            'liquidacion.cuotas.comprobanteDocumento',
            'liquidacion.descuento',
            'documentos' => function ($q) {
                $q->orderBy('documento_inscripcion_id', 'asc');
            },
            'revisiones' => function ($q) {
                $q->orderBy('fecha_revision', 'desc');
            },
        ])->where('aspirante_id', $aspirante->aspirante_id)
          ->orderBy('fecha_inscripcion', 'desc')
          ->orderBy('inscripcion_id', 'desc')
          ->get();

        return response()->json([
            'status' => 'success',
            'total' => $inscripciones->count(),
            'data' => $inscripciones,
        ]);
    }

    /**
     * Crear inscripción completa con documentos adjuntos a Google Drive.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'oferta_academica_id' => 'required|integer|exists:tbl_ofertas_academicas,oferta_academica_id',
            'es_menor_edad' => 'nullable|boolean',
            // Documentos obligatorios (Máx 2MB por archivo, formatos admitidos: PDF, JPG, PNG)
            'documento_identidad' => 'required|file|mimes:pdf,jpeg,png,jpg|max:2048',
            'ficha_inscripcion' => 'required|file|mimes:pdf,jpeg,png,jpg|max:2048',
            'comprobante_pago' => 'required|file|mimes:pdf,jpeg,png,jpg|max:2048',
            // Condicional: Consentimiento informado obligatorio si es menor de edad
            'consentimiento_informado' => 'nullable|file|mimes:pdf,jpeg,png,jpg|max:2048',
            'tabulado_universitario' => 'nullable|file|mimes:pdf,jpeg,png,jpg|max:2048',
            'diploma_acta_grado' => 'nullable|file|mimes:pdf,jpeg,png,jpg|max:2048',
        ], [
            'documento_identidad.required' => 'El documento de identidad es obligatorio.',
            'documento_identidad.max' => 'El documento de identidad no debe superar los 2 MB de tamaño.',
            'documento_identidad.mimes' => 'El documento de identidad debe estar en formato PDF, JPG o PNG.',
            'ficha_inscripcion.required' => 'La ficha de inscripción diligenciada es obligatoria.',
            'ficha_inscripcion.max' => 'La ficha de inscripción no debe superar los 2 MB de tamaño.',
            'ficha_inscripcion.mimes' => 'La ficha de inscripción debe estar en formato PDF, JPG o PNG.',
            'comprobante_pago.required' => 'El comprobante de pago es obligatorio.',
            'comprobante_pago.max' => 'El comprobante de pago no debe superar los 2 MB de tamaño.',
            'comprobante_pago.mimes' => 'El comprobante de pago debe estar en formato PDF, JPG o PNG.',
            'consentimiento_informado.max' => 'El consentimiento informado no debe superar los 2 MB de tamaño.',
            'consentimiento_informado.mimes' => 'El consentimiento informado debe estar en formato PDF, JPG o PNG.',
            'tabulado_universitario.max' => 'El tabulado universitario no debe superar los 2 MB de tamaño.',
            'tabulado_universitario.mimes' => 'El tabulado universitario debe estar en formato PDF, JPG o PNG.',
            'diploma_acta_grado.max' => 'La copia del diploma o acta de grado no debe superar los 2 MB de tamaño.',
            'diploma_acta_grado.mimes' => 'La copia del diploma o acta de grado debe estar en formato PDF, JPG o PNG.',
        ]);

        $esMenorEdad = $request->boolean('es_menor_edad');
        if ($esMenorEdad && !$request->hasFile('consentimiento_informado')) {
            return response()->json([
                'errors' => [
                    'consentimiento_informado' => ['El consentimiento informado es obligatorio para aspirantes menores de 18 años.']
                ]
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $usuario = $request->user();
        $aspirante = null;

        if ($usuario && $usuario->aspirante) {
            $aspirante = $usuario->aspirante;
        } elseif ($request->filled('aspirante_id')) {
            $aspirante = Aspirante::find($request->aspirante_id);
        }

        // Si el usuario autenticado aún no tiene perfil de aspirante (ej. admin o usuario institucional probando la plataforma),
        // se auto-aprovisiona de inmediato para permitir la postulación sin fricción
        if (!$aspirante && $usuario) {
            $tipoDoc = DB::table('tbl_tipos_documento_identidad')->first();
            $tipoAsp = DB::table('tbl_tipos_aspirantes')->first();

            $nombres = 'Usuario';
            $apellidos = 'Univalle';
            $telefono = '3150000000';

            if ($usuario->administrador) {
                $nombres = $usuario->administrador->nombres ?? $nombres;
                $apellidos = $usuario->administrador->apellidos ?? $apellidos;
                $telefono = $usuario->administrador->telefono ?? $telefono;
            } elseif (!empty($usuario->correo)) {
                $nombres = ucfirst(explode('@', $usuario->correo)[0]);
            }

            $numDoc = '1118' . str_pad((string) $usuario->usuario_id, 6, '0', STR_PAD_LEFT);

            $aspirante = Aspirante::firstOrCreate(
                ['usuario_id' => $usuario->usuario_id],
                [
                    'tipo_aspirante_id' => $tipoAsp ? $tipoAsp->tipo_aspirante_id : 1,
                    'tipo_documento_id' => $tipoDoc ? $tipoDoc->tipo_documento_id : 1,
                    'numero_documento' => $numDoc,
                    'nombres' => $nombres,
                    'apellidos' => $apellidos,
                    'fecha_nacimiento' => '1998-01-15',
                    'ciudad' => 'Palmira',
                    'genero' => 'No especificado',
                    'telefono' => $telefono,
                ]
            );
        }

        if (!$aspirante) {
            return response()->json([
                'error' => 'No se encontró un perfil de aspirante asociado para formalizar la inscripción.'
            ], Response::HTTP_BAD_REQUEST);
        }

        $oferta = OfertaAcademica::findOrFail($validated['oferta_academica_id']);

        OfertaAcademica::sincronizarEstadosVencidos();
        $oferta->refresh();

        if (!$oferta->estaInscripcionAbierta()) {
            return response()->json([
                'error' => 'Las inscripciones para este programa académico no están abiertas o han finalizado.'
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        // Validar que el aspirante no se inscriba dos veces en el mismo programa académico (salvo que la anterior esté rechazada)
        $inscripcionExistente = Inscripcion::where('aspirante_id', $aspirante->aspirante_id)
            ->where('oferta_academica_id', $oferta->oferta_academica_id)
            ->whereRaw('LOWER(estado_inscripcion) != ?', ['rechazada'])
            ->first();

        if ($inscripcionExistente) {
            $estadoFormateado = match(strtolower($inscripcionExistente->estado_inscripcion)) {
                'pendiente', 'en espera' => 'en espera de revisión',
                'aprobada', 'aceptada' => 'aprobada',
                'devuelta' => 'devuelta para corrección',
                'rechazada' => 'rechazada',
                default => $inscripcionExistente->estado_inscripcion
            };

            return response()->json([
                'error' => "Ya te encuentras inscrito en este programa académico. Tu solicitud actual se encuentra {$estadoFormateado} (Radicado #INS-{$inscripcionExistente->inscripcion_id}).",
                'inscripcion_id' => $inscripcionExistente->inscripcion_id,
                'estado' => $inscripcionExistente->estado_inscripcion,
                'ya_inscrito' => true,
            ], Response::HTTP_CONFLICT);
        }

        return DB::transaction(function () use ($aspirante, $oferta, $request, $esMenorEdad) {
            // 1. Crear el registro de inscripción en estado 'pendiente'
            $inscripcion = Inscripcion::create([
                'aspirante_id' => $aspirante->aspirante_id,
                'oferta_academica_id' => $oferta->oferta_academica_id,
                'estado_inscripcion' => 'pendiente',
                'fecha_inscripcion' => now(),
            ]);

            // 2. Obtener o crear la subcarpeta del aspirante en Google Drive siguiendo la jerarquía:
            // "inscripciones" -> "{periodo}" -> "{programa}" -> "{aspirante - documento}"
            $codigoPeriodo = '2026-1';
            if (!empty($oferta->periodo_academico) && is_string($oferta->periodo_academico)) {
                $codigoPeriodo = $oferta->periodo_academico;
            } elseif ($oferta->periodoAcademico()->first()) {
                $codigoPeriodo = $oferta->periodoAcademico()->first()->codigo ?? '2026-1';
            }

            $nombreAspirante = trim("{$aspirante->nombres} {$aspirante->apellidos}") ?: 'Aspirante';
            $documentoAspirante = trim((string) $aspirante->numero_documento) ?: (string) $aspirante->aspirante_id;

            $carpetaAspiranteId = null;
            try {
                $carpetaAspiranteId = $this->driveService->obtenerOCrearCarpetaAspirante(
                    $codigoPeriodo,
                    $oferta->nombre,
                    $nombreAspirante,
                    $documentoAspirante
                );
            } catch (Throwable $e) {
                \Illuminate\Support\Facades\Log::warning("No se pudo obtener carpeta jerárquica para aspirante en Drive: " . $e->getMessage());
            }

            // 3. Mapear y subir cada uno de los archivos a la carpeta del aspirante
            $archivosMap = [
                'documento_identidad' => 'Documento de Identidad',
                'ficha_inscripcion' => 'Ficha de Inscripción',
                'comprobante_pago' => 'Comprobante de Pago',
            ];

            if ($esMenorEdad && $request->hasFile('consentimiento_informado')) {
                $archivosMap['consentimiento_informado'] = 'Consentimiento Informado';
            }
            if ($request->hasFile('tabulado_universitario')) {
                $archivosMap['tabulado_universitario'] = 'Tabulado Universitario';
            }
            if ($request->hasFile('diploma_acta_grado')) {
                $archivosMap['diploma_acta_grado'] = 'Copia del Diploma o Acta de Grado';
            }

            $documentosGuardados = [];

            foreach ($archivosMap as $inputKey => $tipoNombre) {
                if ($request->hasFile($inputKey)) {
                    $file = $request->file($inputKey);
                    $ext = $file->getClientOriginalExtension();
                    $remoteName = sprintf(
                        '%s_%s.%s',
                        strtoupper(preg_replace('/[^A-Za-z0-9_]/', '', $inputKey)),
                        $documentoAspirante,
                        $ext
                    );

                    // Subir a Google Drive directamente dentro de la carpeta del aspirante
                    $uploaded = $this->driveService->uploadFile($file, $remoteName, $carpetaAspiranteId);
                    $driveId = $uploaded['id'];

                    $doc = DocumentoInscripcion::create([
                        'inscripcion_id' => $inscripcion->inscripcion_id,
                        'tipo_soporte' => $tipoNombre,
                        'ruta_relativa' => $driveId,
                        'estado' => 'cargado',
                        'observacion' => null,
                    ]);

                    $documentosGuardados[] = [
                        'tipo_soporte' => $doc->tipo_soporte,
                        'google_drive_id' => $doc->ruta_relativa,
                        'documento_id' => $doc->documento_inscripcion_id,
                    ];
                }
            }

            // 4. Liquidación y Snapshot de Descuentos Institucionales
            $valorBase = (float) $oferta->precio_base;
            $descuento = null;
            $porcentajeAplicado = 0.00;
            $valorDescuento = 0.00;

            if ($aspirante->tipo_aspirante_id) {
                $descuento = Descuento::where('tipo_aspirante_id', $aspirante->tipo_aspirante_id)
                    ->where('activo', true)
                    ->first();
                if ($descuento) {
                    $porcentajeAplicado = (float) $descuento->porcentaje;
                    $valorDescuento = round($valorBase * ($porcentajeAplicado / 100), 2);
                }
            }

            $totalAPagar = max(0, $valorBase - $valorDescuento);

            // Modalidad de pago (contado vs cuotas)
            $permiteCuotas = (bool) $oferta->permite_cuotas;
            $modalidadDeseada = $request->input('modalidad_pago', 'contado');
            $modalidadPago = ($permiteCuotas && $modalidadDeseada === 'cuotas') ? 'cuotas' : 'contado';

            $numCuotas = 1;
            if ($modalidadPago === 'cuotas') {
                $maxCuotas = max(2, (int) ($oferta->max_cuotas ?? 2));
                $numCuotas = min($maxCuotas, max(2, (int) $request->input('numero_cuotas', 2)));
            }

            $liquidacion = LiquidacionInscripcion::create([
                'inscripcion_id' => $inscripcion->inscripcion_id,
                'descuento_id' => $descuento?->descuento_id,
                'valor_base' => $valorBase,
                'porcentaje_aplicado' => $porcentajeAplicado,
                'valor_descuento' => $valorDescuento,
                'total_a_pagar' => $totalAPagar,
                'modalidad_pago' => $modalidadPago,
                'creado_en' => now(),
            ]);

            // 5. Generar Plan de Cuotas
            $comprobanteDocId = null;
            foreach ($documentosGuardados as $docG) {
                if ($docG['tipo_soporte'] === 'Comprobante de Pago') {
                    $comprobanteDocId = $docG['documento_id'];
                    break;
                }
            }

            $valorCuotaBase = round($totalAPagar / $numCuotas, 2);
            $residuo = $totalAPagar - ($valorCuotaBase * $numCuotas);

            for ($i = 1; $i <= $numCuotas; $i++) {
                $valorEsperado = ($i === $numCuotas) ? ($valorCuotaBase + $residuo) : $valorCuotaBase;
                $cuotaDocId = ($i === 1) ? $comprobanteDocId : null;
                $estadoCuota = ($i === 1) ? 'en_revision' : 'pendiente';

                $fechaVenc = now()->addDays(5);
                if ($i > 1) {
                    $fechaVenc = $oferta->fecha_inicio
                        ? Carbon::parse($oferta->fecha_inicio)->addMonths($i - 1)
                        : now()->addMonths($i - 1);
                }

                CuotaInscripcion::create([
                    'liquidacion_id' => $liquidacion->liquidacion_id,
                    'numero_cuota' => $i,
                    'valor_esperado' => $valorEsperado,
                    'valor_reportado' => ($i === 1) ? $valorEsperado : null,
                    'valor_confirmado' => null,
                    'estado_pago' => $estadoCuota,
                    'fecha_vencimiento' => $fechaVenc,
                    'comprobante_documento_id' => $cuotaDocId,
                ]);
            }

            try {
                $notifService = app(NotificacionService::class);
                $notifService->notificarAspirante(
                    $aspirante->usuario_id,
                    'inscripcion_enviada',
                    'Inscripción enviada con éxito',
                    "Tu inscripción al programa \"{$oferta->nombre}\" ha sido enviada con éxito y se encuentra en espera de revisión.",
                    '/mis-inscripciones'
                );
                $notifService->notificarStaff(
                    'inscripciones',
                    'nueva_inscripcion',
                    'Nueva inscripción recibida',
                    "{$aspirante->nombres} {$aspirante->apellidos} envió su inscripción al programa \"{$oferta->nombre}\".",
                    '/admin/inscripciones'
                );
            } catch (Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Error registrando notificación de inscripción: ' . $e->getMessage());
            }

            return response()->json([
                'status' => 'success',
                'mensaje' => '¡Tu inscripción ha sido enviada exitosamente! Se encuentra en estado Pendiente de Revisión.',
                'data' => [
                    'inscripcion_id' => $inscripcion->inscripcion_id,
                    'estado_inscripcion' => $inscripcion->estado_inscripcion,
                    'fecha_inscripcion' => $inscripcion->fecha_inscripcion,
                    'programa' => $oferta->nombre,
                    'aspirante' => $aspirante->nombres . ' ' . $aspirante->apellidos,
                    'documentos_cargados' => $documentosGuardados,
                    'liquidacion' => $liquidacion->load('cuotas'),
                ]
            ], Response::HTTP_CREATED);
        });
    }

    /**
     * Detalle de una inscripción con sus documentos y trazabilidad.
     */
    public function show(int $id): JsonResponse
    {
        $inscripcion = Inscripcion::with([
            'aspirante.tipoAspirante',
            'aspirante.tipoDocumento',
            'aspirante.usuario',
            'aspirante.informacionUnivalle.carrera',
            'ofertaAcademica.tipoInscripcion',
            'ofertaAcademica.periodoAcademico',
            'ofertaAcademica.docentes',
            'liquidacion.cuotas.comprobanteDocumento',
            'liquidacion.descuento',
            'documentos' => function ($q) {
                $q->orderBy('documento_inscripcion_id', 'asc');
            },
            'revisiones' => function ($q) {
                $q->orderBy('fecha_revision', 'desc');
            },
        ])->findOrFail($id);

        return response()->json([
            'status' => 'success',
            'data' => $inscripcion,
        ]);
    }

    /**
     * Cambio de estado administrativo (Aprobar, Devolver con observación, Rechazar).
     * Aplica checklist de documentos y restringe aprobación si hay algún soporte rechazado.
     */
    public function cambiarEstado(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'nuevo_estado' => 'required|string|in:aprobada,aceptada,devuelta,en_devolucion,rechazada,pendiente',
            'observacion' => 'nullable|string|max:1000',
            'monto_devolucion' => 'nullable|numeric|min:0',
            'documentos' => 'nullable|array',
            'documentos.*.documento_inscripcion_id' => 'required_with:documentos|integer|exists:tbl_documentos_inscripcion,documento_inscripcion_id',
            'documentos.*.estado' => 'required_with:documentos|string|in:cargado,valido,aprobado,rechazado',
            'documentos.*.observacion' => 'nullable|string|max:1000',
        ], [
            'nuevo_estado.in' => 'El estado administrativo seleccionado no es válido.',
            'documentos.*.estado.in' => 'Cada documento debe ser evaluado como Válido o Rechazado antes de guardar la decisión.',
        ]);

        $inscripcion = Inscripcion::with('documentos')->findOrFail($id);
        $usuario = $request->user();

        $estadoNormalizado = match ($validated['nuevo_estado']) {
            'aceptada' => 'aprobada',
            'en_devolucion' => 'devuelta',
            default => $validated['nuevo_estado'],
        };

        // 1. Actualizar estado y observación individual de cada soporte evaluado
        if (!empty($validated['documentos'])) {
            foreach ($validated['documentos'] as $docData) {
                $doc = $inscripcion->documentos->firstWhere('documento_inscripcion_id', $docData['documento_inscripcion_id']);
                if ($doc) {
                    $doc->estado = $docData['estado'];
                    $doc->observacion = ($docData['estado'] === 'rechazado') ? ($docData['observacion'] ?? null) : null;
                    $doc->save();
                }
            }
        }

        // 2. Regla de negocio: Si algún documento está marcado como "rechazado",
        // queda bloqueada la opción de "Aprobar" (solo se permite Devolver o Rechazar).
        $hayDocumentosRechazados = DocumentoInscripcion::where('inscripcion_id', $inscripcion->inscripcion_id)
            ->where('estado', 'rechazado')
            ->exists();

        if ($hayDocumentosRechazados && in_array($estadoNormalizado, ['aprobada', 'aceptada'])) {
            return response()->json([
                'error' => 'No es posible aprobar la inscripción mientras existan documentos rechazados. Debes devolver la inscripción al aspirante para que subsane los soportes o rechazarla.'
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        // 3. Actualizar estado de la inscripción
        $inscripcion->estado_inscripcion = $estadoNormalizado;
        if (in_array($estadoNormalizado, ['aprobada', 'aceptada'])) {
            $inscripcion->aceptado_por = $usuario ? $usuario->usuario_id : null;
            $inscripcion->aceptado_en = now();
            $inscripcion->monto_devolucion = 0;
            $inscripcion->estado_devolucion = null;

            // Si la inscripción tiene liquidación y Cuota 1, registrar el valor consignado y marcar pagada
            $liq = $inscripcion->liquidacion()->first();
            if ($liq) {
                $cuota1 = $liq->cuotas()->where('numero_cuota', 1)->first();
                if ($cuota1) {
                    $valorConfirmado = $request->filled('valor_confirmado')
                        ? (float) $request->input('valor_confirmado')
                        : ($cuota1->valor_confirmado ?: (float) $cuota1->valor_esperado);

                    $cuota1->valor_confirmado = $valorConfirmado;
                    $cuota1->confirmado_por = $usuario ? $usuario->usuario_id : null;
                    $cuota1->confirmado_en = now();
                    $cuota1->estado_pago = 'pagada';
                    $cuota1->save();
                }
            }
        } else {
            $inscripcion->aceptado_por = null;
            $inscripcion->aceptado_en = null;

            if ($estadoNormalizado === 'rechazada') {
                $montoDevolucion = (float) ($validated['monto_devolucion'] ?? 0);
                $inscripcion->monto_devolucion = $montoDevolucion;
                $inscripcion->estado_devolucion = $montoDevolucion > 0 ? 'pendiente' : null;
                if ($montoDevolucion > 0) {
                    $inscripcion->devolucion_observacion = $validated['observacion'] ?? null;
                } else {
                    $inscripcion->devolucion_observacion = null;
                    $inscripcion->devolucion_completada_en = null;
                    $inscripcion->devolucion_completada_por = null;
                }
            } else {
                $inscripcion->monto_devolucion = 0;
                $inscripcion->estado_devolucion = null;
            }
        }
        $inscripcion->save();

        // 4. Registrar trazabilidad en tbl_revisiones_inscripcion
        RevisionInscripcion::create([
            'inscripcion_id' => $inscripcion->inscripcion_id,
            'usuario_revisor_id' => $usuario ? $usuario->usuario_id : 1,
            'estado_resultante' => $estadoNormalizado,
            'observacion_general' => $validated['observacion'] ?? null,
            'fecha_revision' => now(),
        ]);

        $inscripcion->load(['documentos', 'revisiones', 'liquidacion.cuotas.comprobanteDocumento', 'liquidacion.descuento', 'aspirante', 'ofertaAcademica']);

        try {
            $aspUsuarioId = $inscripcion->aspirante?->usuario_id;
            $progNombre = $inscripcion->ofertaAcademica?->nombre ?? 'el programa académico';
            if ($aspUsuarioId) {
                $notifService = app(NotificacionService::class);
                [$tipoNotif, $tituloNotif, $msgNotif] = match ($estadoNormalizado) {
                    'aceptada' => [
                        'inscripcion_aprobada',
                        'Inscripción aprobada',
                        "Tu inscripción al programa \"{$progNombre}\" ha sido aprobada con éxito.",
                    ],
                    'devuelta' => [
                        'inscripcion_devuelta',
                        'Inscripción devuelta para corrección',
                        "Tu inscripción al programa \"{$progNombre}\" fue devuelta para corrección de documentos.",
                    ],
                    'rechazada' => [
                        'inscripcion_rechazada',
                        'Solicitud de inscripción rechazada',
                        "Tu solicitud de inscripción al programa \"{$progNombre}\" ha sido rechazada.",
                    ],
                    default => [
                        'inscripcion_actualizada',
                        'Estado de inscripción actualizado',
                        "Tu inscripción al programa \"{$progNombre}\" cambió a estado: {$estadoNormalizado}.",
                    ],
                };
                $notifService->notificarAspirante($aspUsuarioId, $tipoNotif, $tituloNotif, $msgNotif, '/mis-inscripciones');
            }
        } catch (Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Error notificando cambio de estado: ' . $e->getMessage());
        }

        return response()->json([
            'status' => 'success',
            'mensaje' => 'Estado de la inscripción actualizado correctamente a: ' . ucfirst($estadoNormalizado),
            'data' => $inscripcion,
        ]);
    }

    /**
     * Subsanación de documentos rechazados por parte del aspirante.
     * Elimina el archivo rechazado de Google Drive para liberar espacio y guarda el nuevo.
     */
    public function corregirDocumentos(Request $request, int $id): JsonResponse
    {
        $usuario = $request->user();
        if (!$usuario) {
            return response()->json(['error' => 'No autenticado.'], Response::HTTP_UNAUTHORIZED);
        }

        $aspirante = $usuario->aspirante ?: Aspirante::where('usuario_id', $usuario->usuario_id)->first();
        if (!$aspirante) {
            return response()->json(['error' => 'No se encontró el registro de aspirante asociado.'], Response::HTTP_NOT_FOUND);
        }

        $inscripcion = Inscripcion::with(['ofertaAcademica.periodoAcademico', 'documentos'])->findOrFail($id);

        if ($inscripcion->aspirante_id !== $aspirante->aspirante_id) {
            return response()->json(['error' => 'No estás autorizado para modificar esta inscripción.'], Response::HTTP_FORBIDDEN);
        }

        if (!in_array($inscripcion->estado_inscripcion, ['devuelta', 'en_devolucion'])) {
            return response()->json(['error' => 'Solo se pueden subsanar documentos de inscripciones en estado devuelta.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $archivos = $request->file('archivos') ?: $request->allFiles();
        if (empty($archivos)) {
            return response()->json(['error' => 'No se adjuntó ningún archivo para corregir.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        // Carpeta jerárquica del aspirante en Google Drive
        $oferta = $inscripcion->ofertaAcademica;
        $periodoCodigo = is_string($oferta->periodo_academico)
            ? $oferta->periodo_academico
            : ($oferta->periodoAcademico?->codigo ?? '2026-1');
        $nombrePrograma = $oferta->nombre;
        $nombreAspirante = trim("{$aspirante->nombres} {$aspirante->apellidos}");
        $documentoAspirante = $aspirante->numero_documento;

        $carpetaAspiranteId = $this->driveService->obtenerOCrearCarpetaAspirante(
            $periodoCodigo,
            $nombrePrograma,
            $nombreAspirante,
            $documentoAspirante
        );

        $documentosActualizados = [];

        foreach ($archivos as $key => $file) {
            if (!$file || !$file->isValid()) continue;

            $doc = null;
            if (is_numeric($key)) {
                $doc = $inscripcion->documentos->firstWhere('documento_inscripcion_id', (int) $key);
            } else {
                $doc = $inscripcion->documentos->first(function ($d) use ($key) {
                    return strtolower($d->tipo_soporte) === strtolower($key) ||
                           strtoupper(preg_replace('/[^A-Za-z0-9_]/', '', $d->tipo_soporte)) === strtoupper(preg_replace('/[^A-Za-z0-9_]/', '', $key));
                });
            }

            if (!$doc) continue;

            // 1. ELIMINAR el documento anterior rechazado de Google Drive para no duplicar almacenamiento
            $oldDriveId = $doc->ruta_relativa;
            if (!empty($oldDriveId) && !str_starts_with($oldDriveId, 'TEMP_DRIVE') && !str_starts_with($oldDriveId, 'http')) {
                try {
                    $this->driveService->deleteFile($oldDriveId);
                } catch (Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning("No se pudo eliminar el archivo rechazado {$oldDriveId} de Drive: " . $e->getMessage());
                }
            }

            // 2. Subir el nuevo archivo corregido a Google Drive
            $ext = $file->getClientOriginalExtension();
            $remoteName = sprintf(
                '%s_%s.%s',
                strtoupper(preg_replace('/[^A-Za-z0-9_]/', '', $doc->tipo_soporte)),
                $documentoAspirante,
                $ext
            );

            try {
                $uploaded = $this->driveService->uploadFile($file, $remoteName, $carpetaAspiranteId);
                $newDriveId = $uploaded['id'];
            } catch (Throwable $e) {
                \Illuminate\Support\Facades\Log::error("Error subiendo soporte corregido a Drive: " . $e->getMessage());
                return response()->json([
                    'error' => 'No fue posible guardar el documento en Google Drive: ' . $e->getMessage(),
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }

            // 3. Actualizar registro: nuevo Drive ID, estado 'cargado' y limpiar observación
            $doc->ruta_relativa = $newDriveId;
            $doc->estado = 'cargado';
            $doc->observacion = null;
            $doc->save();

            $documentosActualizados[] = $doc->documento_inscripcion_id;
        }

        if (empty($documentosActualizados)) {
            return response()->json(['error' => 'No se encontraron soportes válidos para actualizar con los archivos enviados.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        // 4. Cambiar estado de la inscripción a 'pendiente' para reingresar a la cola de revisión
        $inscripcion->estado_inscripcion = 'pendiente';
        $inscripcion->save();

        // 5. Registrar trazabilidad
        RevisionInscripcion::create([
            'inscripcion_id' => $inscripcion->inscripcion_id,
            'usuario_revisor_id' => $usuario->usuario_id,
            'estado_resultante' => 'pendiente',
            'observacion_general' => 'Documentos corregidos y reenviados por el aspirante.',
            'fecha_revision' => now(),
        ]);

        $inscripcion->load(['documentos', 'revisiones']);

        return response()->json([
            'status' => 'success',
            'mensaje' => 'Documentos corregidos exitosamente. Tu solicitud ha regresado a estado Pendiente de Revisión.',
            'data' => $inscripcion,
        ]);
    }

    /**
     * Registrar / Confirmar el valor efectivamente consignado para una cuota específica.
     */
    public function confirmarPagoCuota(Request $request, int $id, int $cuotaId): JsonResponse
    {
        $validated = $request->validate([
            'valor_confirmado' => 'required|numeric|min:0',
            'accion' => 'required|string|in:aprobar,rechazar',
            'observacion' => 'nullable|string|max:1000',
        ]);

        $inscripcion = Inscripcion::with(['liquidacion.cuotas.comprobanteDocumento'])->findOrFail($id);
        $usuario = $request->user();

        $cuota = CuotaInscripcion::where('cuota_id', $cuotaId)
            ->where('liquidacion_id', $inscripcion->liquidacion?->liquidacion_id)
            ->firstOrFail();

        if ($validated['accion'] === 'aprobar') {
            $cuota->valor_confirmado = $validated['valor_confirmado'];
            $cuota->confirmado_por = $usuario ? $usuario->usuario_id : null;
            $cuota->confirmado_en = now();
            $cuota->estado_pago = 'pagada';
            $cuota->save();

            if ($cuota->comprobanteDocumento) {
                $cuota->comprobanteDocumento->estado = 'valido';
                $cuota->comprobanteDocumento->save();
            }

            // Trazabilidad
            RevisionInscripcion::create([
                'inscripcion_id' => $inscripcion->inscripcion_id,
                'usuario_revisor_id' => $usuario ? $usuario->usuario_id : 1,
                'estado_resultante' => $inscripcion->estado_inscripcion,
                'observacion_general' => "Pago de Cuota #{$cuota->numero_cuota} aprobado con valor consignado de $" . number_format($validated['valor_confirmado'], 0, ',', '.'),
                'fecha_revision' => now(),
            ]);

            $mensaje = "Pago de la Cuota #{$cuota->numero_cuota} aprobado y registrado exitosamente.";
        } else {
            $cuota->estado_pago = 'rechazada';
            $cuota->save();

            if ($cuota->comprobanteDocumento) {
                $cuota->comprobanteDocumento->estado = 'rechazado';
                $cuota->comprobanteDocumento->observacion = $validated['observacion'] ?? 'Comprobante no válido.';
                $cuota->comprobanteDocumento->save();
            }

            RevisionInscripcion::create([
                'inscripcion_id' => $inscripcion->inscripcion_id,
                'usuario_revisor_id' => $usuario ? $usuario->usuario_id : 1,
                'estado_resultante' => $inscripcion->estado_inscripcion,
                'observacion_general' => "Comprobante de Cuota #{$cuota->numero_cuota} rechazado: " . ($validated['observacion'] ?? 'Sin observación.'),
                'fecha_revision' => now(),
            ]);

            $mensaje = "Comprobante de la Cuota #{$cuota->numero_cuota} rechazado.";
        }

        $inscripcion->load(['liquidacion.cuotas.comprobanteDocumento', 'revisiones', 'aspirante', 'ofertaAcademica']);

        try {
            $aspUsuarioId = $inscripcion->aspirante?->usuario_id;
            $progNombre = $inscripcion->ofertaAcademica?->nombre ?? 'tu programa';
            if ($aspUsuarioId) {
                $notifService = app(NotificacionService::class);
                if ($validated['accion'] === 'aprobar') {
                    $notifService->notificarAspirante(
                        $aspUsuarioId,
                        'cuota_aprobada',
                        "Pago de Cuota #{$cuota->numero_cuota} confirmado",
                        "Tu pago de la Cuota #{$cuota->numero_cuota} para \"{$progNombre}\" ha sido confirmado.",
                        '/mis-inscripciones'
                    );
                } else {
                    $notifService->notificarAspirante(
                        $aspUsuarioId,
                        'cuota_rechazada',
                        "Comprobante de Cuota #{$cuota->numero_cuota} devuelto",
                        "El comprobante de la Cuota #{$cuota->numero_cuota} para \"{$progNombre}\" fue rechazado y requiere corrección.",
                        '/mis-inscripciones'
                    );
                }
            }
        } catch (Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Error notificando pago de cuota: ' . $e->getMessage());
        }

        return response()->json([
            'status' => 'success',
            'mensaje' => $mensaje,
            'data' => $inscripcion,
        ]);
    }

    /**
     * Subida de comprobante para cuotas posteriores (2, 3...) por parte del aspirante.
     */
    public function subirComprobanteCuota(Request $request, int $id, int $cuotaId): JsonResponse
    {
        $usuario = $request->user();
        if (!$usuario) {
            return response()->json(['error' => 'No autenticado.'], Response::HTTP_UNAUTHORIZED);
        }

        $aspirante = $usuario->aspirante ?: Aspirante::where('usuario_id', $usuario->usuario_id)->first();
        if (!$aspirante) {
            return response()->json(['error' => 'No se encontró el registro de aspirante asociado.'], Response::HTTP_NOT_FOUND);
        }

        $inscripcion = Inscripcion::with(['ofertaAcademica.periodoAcademico', 'liquidacion.cuotas'])->findOrFail($id);

        if ($inscripcion->aspirante_id !== $aspirante->aspirante_id) {
            return response()->json(['error' => 'No estás autorizado para modificar esta inscripción.'], Response::HTTP_FORBIDDEN);
        }

        if (in_array($inscripcion->estado_inscripcion, ['rechazada', 'cancelada'])) {
            return response()->json([
                'error' => 'No es posible subir comprobantes de cuotas para una inscripción rechazada o cancelada.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $cuota = CuotaInscripcion::where('cuota_id', $cuotaId)
            ->where('liquidacion_id', $inscripcion->liquidacion?->liquidacion_id)
            ->firstOrFail();

        $request->validate([
            'comprobante' => 'required|file|mimes:pdf,jpeg,png,jpg|max:2048',
        ], [
            'comprobante.required' => 'Debes adjuntar el archivo del comprobante de pago.',
            'comprobante.max' => 'El comprobante de pago no debe superar los 2 MB de tamaño.',
            'comprobante.mimes' => 'El comprobante de pago debe estar en formato PDF, JPG o PNG.',
        ]);

        $file = $request->file('comprobante');
        $ext = $file->getClientOriginalExtension();
        $remoteName = sprintf(
            'COMPROBANTE_CUOTA_%d_%s.%s',
            $cuota->numero_cuota,
            $aspirante->numero_documento,
            $ext
        );

        $oferta = $inscripcion->ofertaAcademica;
        $periodoCodigo = is_string($oferta->periodo_academico)
            ? $oferta->periodo_academico
            : ($oferta->periodoAcademico?->codigo ?? '2026-1');
        $nombrePrograma = $oferta->nombre;
        $nombreAspirante = trim("{$aspirante->nombres} {$aspirante->apellidos}");
        $documentoAspirante = $aspirante->numero_documento;

        try {
            $carpetaAspiranteId = $this->driveService->obtenerOCrearCarpetaAspirante(
                $periodoCodigo,
                $nombrePrograma,
                $nombreAspirante,
                $documentoAspirante
            );

            $uploaded = $this->driveService->uploadFile($file, $remoteName, $carpetaAspiranteId);
            $driveId = $uploaded['id'];
        } catch (Throwable $e) {
            \Illuminate\Support\Facades\Log::error("Error subiendo comprobante de cuota a Drive: " . $e->getMessage());
            return response()->json([
                'error' => 'No fue posible guardar el comprobante en Google Drive: ' . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        $doc = DocumentoInscripcion::create([
            'inscripcion_id' => $inscripcion->inscripcion_id,
            'tipo_soporte' => "Comprobante de Pago - Cuota {$cuota->numero_cuota}",
            'ruta_relativa' => $driveId,
            'estado' => 'cargado',
            'observacion' => null,
        ]);

        $cuota->comprobante_documento_id = $doc->documento_inscripcion_id;
        $cuota->estado_pago = 'en_revision';
        $cuota->save();

        RevisionInscripcion::create([
            'inscripcion_id' => $inscripcion->inscripcion_id,
            'usuario_revisor_id' => $usuario->usuario_id,
            'estado_resultante' => $inscripcion->estado_inscripcion,
            'observacion_general' => "Comprobante cargado para la Cuota #{$cuota->numero_cuota}.",
            'fecha_revision' => now(),
        ]);

        $inscripcion->load(['liquidacion.cuotas.comprobanteDocumento', 'documentos', 'revisiones']);

        return response()->json([
            'status' => 'success',
            'mensaje' => "Comprobante para la Cuota #{$cuota->numero_cuota} subido exitosamente. Se encuentra en revisión institucional.",
            'data' => $inscripcion,
        ]);
    }

    /**
     * Listar inscripciones rechazadas/canceladas con monto de devolución > 0.
     */
    public function listarDevoluciones(Request $request): JsonResponse
    {
        $query = Inscripcion::with([
            'aspirante.usuario:usuario_id,correo',
            'aspirante.tipoDocumento',
            'ofertaAcademica:oferta_academica_id,nombre,periodo_academico_id',
            'ofertaAcademica.periodoAcademico:periodo_academico_id,anio,periodo',
            'revisiones',
            'devolucionCompletadaPor:usuario_id,correo',
        ])->where('monto_devolucion', '>', 0);

        $all = (clone $query)->get();

        $pendientesCount = $all->where('estado_devolucion', 'pendiente')->count();
        $completadasCount = $all->where('estado_devolucion', 'completada')->count();
        $montoPendiente = (float) $all->where('estado_devolucion', 'pendiente')->sum('monto_devolucion');
        $montoCompletado = (float) $all->where('estado_devolucion', 'completada')->sum('monto_devolucion');

        if ($request->filled('estado_devolucion') && $request->estado_devolucion !== 'todos') {
            $query->where('estado_devolucion', $request->estado_devolucion);
        }

        if ($request->filled('q')) {
            $q = mb_strtolower(trim($request->q));
            $query->where(function ($sub) use ($q) {
                $sub->whereHas('aspirante', function ($qa) use ($q) {
                    $qa->whereRaw('LOWER(nombres) LIKE ?', ["%{$q}%"])
                        ->orWhereRaw('LOWER(apellidos) LIKE ?', ["%{$q}%"])
                        ->orWhere('numero_documento', 'LIKE', "%{$q}%")
                        ->orWhereHas('usuario', fn($qu) => $qu->whereRaw('LOWER(correo) LIKE ?', ["%{$q}%"]));
                })->orWhereHas('ofertaAcademica', function ($qo) use ($q) {
                    $qo->whereRaw('LOWER(nombre) LIKE ?', ["%{$q}%"]);
                });
            });
        }

        $items = $query->orderByRaw("CASE WHEN estado_devolucion = 'pendiente' THEN 0 ELSE 1 END")
            ->orderByDesc('fecha_inscripcion')
            ->get();

        return response()->json([
            'data' => $items,
            'metricas' => [
                'total' => $all->count(),
                'pendientes' => $pendientesCount,
                'completadas' => $completadasCount,
                'monto_pendiente' => $montoPendiente,
                'monto_completado' => $montoCompletado,
            ],
        ]);
    }

    /**
     * Marcar una devolución de dinero como completada.
     */
    public function completarDevolucion(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'observacion' => 'nullable|string|max:1000',
        ]);

        $inscripcion = Inscripcion::with(['aspirante', 'ofertaAcademica'])->findOrFail($id);

        if ((float) $inscripcion->monto_devolucion <= 0) {
            return response()->json([
                'error' => 'Esta inscripción no tiene un monto de devolución registrado.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $usuario = $request->user();
        $inscripcion->estado_devolucion = 'completada';
        $inscripcion->devolucion_observacion = $validated['observacion'] ?? null;
        $inscripcion->devolucion_completada_en = now();
        $inscripcion->devolucion_completada_por = $usuario ? $usuario->usuario_id : null;
        $inscripcion->save();

        try {
            $aspUsuarioId = $inscripcion->aspirante?->usuario_id;
            $progNombre = $inscripcion->ofertaAcademica?->nombre ?? 'el programa académico';
            $montoFormateado = '$ ' . number_format((float) $inscripcion->monto_devolucion, 0, ',', '.');
            if ($aspUsuarioId) {
                app(NotificacionService::class)->crearParaUsuario(
                    $aspUsuarioId,
                    'aspirante',
                    'devolucion_completada',
                    'Devolución de dinero completada',
                    "Se ha completado la devolución de dinero por {$montoFormateado} correspondiente a tu inscripción en \"{$progNombre}\".",
                    '/mis-inscripciones'
                );
            }
        } catch (Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Error notificando devolución completada: ' . $e->getMessage());
        }

        $inscripcion->load([
            'aspirante.usuario:usuario_id,correo',
            'aspirante.tipoDocumento',
            'ofertaAcademica:oferta_academica_id,nombre,periodo_academico_id',
            'devolucionCompletadaPor:usuario_id,correo',
        ]);

        return response()->json([
            'mensaje' => 'Devolución marcada como completada exitosamente.',
            'data' => $inscripcion,
        ]);
    }
}
