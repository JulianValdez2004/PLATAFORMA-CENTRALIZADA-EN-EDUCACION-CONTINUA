<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DocumentoInscripcion;
use App\Models\Inscripcion;
use App\Services\GoogleDriveService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class DocumentoInscripcionController extends Controller
{
    public function __construct(
        protected GoogleDriveService $driveService
    ) {}

    /**
     * Sube un soporte/comprobante a Google Drive y guarda la referencia en la BD.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'inscripcion_id' => 'required|integer|exists:tbl_inscripciones,inscripcion_id',
            'tipo_soporte' => 'required|string|max:100',
            'archivo' => 'required|file|mimes:pdf,jpeg,png,jpg|max:10240', // Max 10MB
        ]);

        $inscripcion = Inscripcion::findOrFail($validated['inscripcion_id']);
        $archivo = $request->file('archivo');

        return DB::transaction(function () use ($inscripcion, $archivo, $validated) {
            // 1. Obtener soporte previo si existe
            $documentoPrevio = DocumentoInscripcion::where('inscripcion_id', $inscripcion->inscripcion_id)
                ->where('tipo_soporte', $validated['tipo_soporte'])
                ->first();

            // Si ya existía un archivo en Drive para este tipo, se elimina para ahorrar espacio
            if ($documentoPrevio && !empty($documentoPrevio->ruta_relativa) && !str_starts_with($documentoPrevio->ruta_relativa, 'TEMP_DRIVE') && !str_starts_with($documentoPrevio->ruta_relativa, 'http')) {
                try {
                    $this->driveService->deleteFile($documentoPrevio->ruta_relativa);
                } catch (Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning("No se pudo eliminar soporte previo de Drive: " . $e->getMessage());
                }
            }

            // 2. Subir a Google Drive mediante GoogleDriveService
            $extension = $archivo->getClientOriginalExtension();
            $remoteFileName = sprintf(
                'ins_%d_%s_%s.%s',
                $inscripcion->inscripcion_id,
                preg_replace('/[^A-Za-z0-9_]/', '', $validated['tipo_soporte']),
                uniqid(),
                $extension
            );

            try {
                $uploaded = $this->driveService->uploadFile($archivo, $remoteFileName);
            } catch (Throwable $e) {
                return response()->json([
                    'error' => 'No fue posible transferir el archivo a Google Drive: ' . $e->getMessage()
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }

            // 3. Crear o actualizar registro en BD
            if ($documentoPrevio) {
                $documentoPrevio->update([
                    'ruta_relativa' => $uploaded['id'],
                    'estado' => 'cargado',
                    'observacion' => null,
                ]);
                $nuevoDocumento = $documentoPrevio;
            } else {
                $nuevoDocumento = DocumentoInscripcion::create([
                    'inscripcion_id' => $inscripcion->inscripcion_id,
                    'tipo_soporte' => $validated['tipo_soporte'],
                    'ruta_relativa' => $uploaded['id'],
                    'estado' => 'cargado',
                    'observacion' => null,
                ]);
            }

            return response()->json([
                'mensaje' => 'Documento almacenado exitosamente en Google Drive.',
                'data' => [
                    'documento_inscripcion_id' => $nuevoDocumento->documento_inscripcion_id,
                    'tipo_soporte' => $nuevoDocumento->tipo_soporte,
                    'google_drive_file_id' => $nuevoDocumento->ruta_relativa,
                    'webViewLink' => $uploaded['webViewLink'] ?? null,
                    'estado' => $nuevoDocumento->estado,
                ]
            ], Response::HTTP_CREATED);
        });
    }

    /**
     * Listar documentos asociados a una inscripción.
     */
    public function index(int $inscripcionId): JsonResponse
    {
        $documentos = DocumentoInscripcion::where('inscripcion_id', $inscripcionId)
            ->orderBy('documento_inscripcion_id', 'asc')
            ->get();

        return response()->json([
            'inscripcion_id' => $inscripcionId,
            'total' => $documentos->count(),
            'documentos' => $documentos
        ]);
    }

    /**
     * Obtener metadatos y URL de vista previa del archivo en Google Drive.
     */
    public function show(int $id): JsonResponse
    {
        $documento = DocumentoInscripcion::findOrFail($id);
        
        try {
            $meta = $this->driveService->getFile($documento->ruta_relativa);
            return response()->json([
                'documento' => $documento,
                'drive' => [
                    'id' => $meta->getId(),
                    'name' => $meta->getName(),
                    'mimeType' => $meta->getMimeType(),
                    'size' => $meta->getSize(),
                    'webViewLink' => $meta->getWebViewLink(),
                    'webContentLink' => $meta->getWebContentLink(),
                ]
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'documento' => $documento,
                'drive_error' => $e->getMessage()
            ]);
        }
    }
}
