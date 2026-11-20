<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Aspirante;
use App\Models\DocumentoInscripcion;
use App\Models\Inscripcion;
use App\Models\OfertaAcademica;
use App\Models\RevisionInscripcion;
use App\Services\GoogleDriveService;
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
            'documentos' => function ($q) {
                $q->where('es_actual', true);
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
        if (!$usuario || !$usuario->aspirante) {
            return response()->json(['error' => 'Aspirante no encontrado para el usuario actual.'], 404);
        }

        $inscripciones = Inscripcion::with([
            'ofertaAcademica.tipoInscripcion',
            'ofertaAcademica.periodoAcademico',
            'ofertaAcademica.docentes',
            'documentos' => function ($q) {
                $q->where('es_actual', true);
            },
        ])->where('aspirante_id', $usuario->aspirante->aspirante_id)
          ->orderBy('fecha_inscripcion', 'desc')
          ->get();

        return response()->json([
            'status' => 'success',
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

        if (!$aspirante) {
            return response()->json([
                'error' => 'No se encontró un perfil de aspirante asociado para formalizar la inscripción.'
            ], Response::HTTP_BAD_REQUEST);
        }

        $oferta = OfertaAcademica::findOrFail($validated['oferta_academica_id']);

        // Verificar si ya existe una inscripción previa para esta oferta
        $inscripcionExistente = Inscripcion::where('aspirante_id', $aspirante->aspirante_id)
            ->where('oferta_academica_id', $oferta->oferta_academica_id)
            ->first();

        if ($inscripcionExistente && in_array(strtolower($inscripcionExistente->estado_inscripcion), ['pendiente', 'aprobada', 'aceptada'])) {
            return response()->json([
                'error' => 'Ya posees una inscripción registrada o en proceso para este programa académico.'
            ], Response::HTTP_CONFLICT);
        }

        return DB::transaction(function () use ($aspirante, $oferta, $request, $esMenorEdad) {
            // 1. Crear el registro de inscripción en estado 'pendiente' (pendiente de revisión)
            $inscripcion = Inscripcion::create([
                'aspirante_id' => $aspirante->aspirante_id,
                'oferta_academica_id' => $oferta->oferta_academica_id,
                'estado_inscripcion' => 'pendiente',
                'fecha_inscripcion' => now(),
            ]);

            // 2. Mapear y subir cada uno de los archivos a Google Drive
            $archivosMap = [
                'documento_identidad' => 'Documento de Identidad',
                'ficha_inscripcion' => 'Ficha de Inscripción',
                'comprobante_pago' => 'Comprobante de Pago',
            ];

            if ($esMenorEdad && $request->hasFile('consentimiento_informado')) {
                $archivosMap['consentimiento_informado'] = 'Consentimiento Informado';
            }

            $documentosGuardados = [];

            foreach ($archivosMap as $inputKey => $tipoNombre) {
                if ($request->hasFile($inputKey)) {
                    $file = $request->file($inputKey);
                    $ext = $file->getClientOriginalExtension();
                    $remoteName = sprintf(
                        'INS_%d_%s_%s.%s',
                        $inscripcion->inscripcion_id,
                        strtoupper(preg_replace('/[^A-Za-z0-9_]/', '', $inputKey)),
                        time(),
                        $ext
                    );

                    // Subir a Google Drive
                    try {
                        $uploaded = $this->driveService->uploadFile($file, $remoteName);
                        $driveId = $uploaded['id'];
                    } catch (Throwable $e) {
                        // Fallback temporal si hubiera algún problema de red con Drive
                        $driveId = 'TEMP_DRIVE_' . uniqid();
                    }

                    $doc = DocumentoInscripcion::create([
                        'inscripcion_id' => $inscripcion->inscripcion_id,
                        'tipo_soporte' => $tipoNombre,
                        'ruta_relativa' => $driveId,
                        'version' => 1,
                        'es_actual' => true,
                        'estado' => 'cargado',
                        'cargado_en' => now(),
                    ]);

                    $documentosGuardados[] = [
                        'tipo_soporte' => $doc->tipo_soporte,
                        'google_drive_id' => $doc->ruta_relativa,
                        'documento_id' => $doc->documento_inscripcion_id,
                    ];
                }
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
            'documentos' => function ($q) {
                $q->orderBy('version', 'desc');
            },
        ])->findOrFail($id);

        return response()->json([
            'status' => 'success',
            'data' => $inscripcion,
        ]);
    }

    /**
     * Cambio de estado administrativo (Aprobar, Devolver con observación, Rechazar).
     */
    public function cambiarEstado(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'nuevo_estado' => 'required|string|in:aprobada,aceptada,devuelta,en_devolucion,rechazada,pendiente',
            'observacion' => 'nullable|string|max:1000',
        ]);

        $inscripcion = Inscripcion::findOrFail($id);
        $usuario = $request->user();

        $estadoNormalizado = match ($validated['nuevo_estado']) {
            'aceptada' => 'aprobada',
            'en_devolucion' => 'devuelta',
            default => $validated['nuevo_estado'],
        };

        $inscripcion->estado_inscripcion = $estadoNormalizado;
        if (in_array($estadoNormalizado, ['aprobada', 'aceptada'])) {
            $inscripcion->aceptado_por = $usuario ? $usuario->usuario_id : null;
            $inscripcion->aceptado_en = now();
        }
        $inscripcion->save();

        // Registrar trazabilidad en tbl_revisiones_inscripcion
        RevisionInscripcion::create([
            'inscripcion_id' => $inscripcion->inscripcion_id,
            'usuario_revisor_id' => $usuario ? $usuario->usuario_id : 1,
            'estado_resultante' => $estadoNormalizado,
            'observacion_general' => $validated['observacion'] ?? null,
            'fecha_revision' => now(),
        ]);

        return response()->json([
            'status' => 'success',
            'mensaje' => 'Estado de la inscripción actualizado correctamente a: ' . ucfirst($estadoNormalizado),
            'data' => $inscripcion,
        ]);
    }
}
