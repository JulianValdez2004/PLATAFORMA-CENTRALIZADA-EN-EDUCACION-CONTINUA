<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DocumentoInscripcion;
use App\Models\Inscripcion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class DocumentoInscripcionController extends Controller
{
    /**
     * Sube un comprobante a Google Drive mediante Service Account y guarda el ID en la BD.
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
            // 1. Obtener última versión del tipo de soporte para esta inscripción
            $documentoPrevio = DocumentoInscripcion::where('inscripcion_id', $inscripcion->inscripcion_id)
                ->where('tipo_soporte', $validated['tipo_soporte'])
                ->where('es_actual', true)
                ->lockForUpdate()
                ->first();

            $nuevaVersion = $documentoPrevio ? ($documentoPrevio->version + 1) : 1;

            if ($documentoPrevio) {
                $documentoPrevio->update(['es_actual' => false]);
            }

            // 2. Subir a Google Drive usando stream para no saturar memoria RAM
            $extension = $archivo->getClientOriginalExtension();
            $remoteFileName = sprintf(
                'ins_%d_%s_v%d_%s.%s',
                $inscripcion->inscripcion_id,
                preg_replace('/[^A-Za-z0-9_]/', '', $validated['tipo_soporte']),
                $nuevaVersion,
                uniqid(),
                $extension
            );

            $stream = fopen($archivo->getRealPath(), 'r+');
            $subido = Storage::disk('google')->put($remoteFileName, $stream);
            if (is_resource($stream)) {
                fclose($stream);
            }

            if (!$subido) {
                return response()->json([
                    'error' => 'No fue posible transferir el archivo a Google Drive.'
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }

            // 3. Obtener el ID alfanumérico del archivo en Google Drive vía metadata
            $googleDriveFileId = Storage::disk('google')->getAdapter()->getMetadata($remoteFileName)->extraMetadata()['id'] ?? $remoteFileName;

            // 4. Crear registro en BD guardando exclusivamente el ID alfanumérico
            $nuevoDocumento = DocumentoInscripcion::create([
                'inscripcion_id' => $inscripcion->inscripcion_id,
                'tipo_soporte' => $validated['tipo_soporte'],
                'ruta_relativa' => $googleDriveFileId,
                'version' => $nuevaVersion,
                'es_actual' => true,
                'estado' => 'cargado',
                'cargado_en' => now(),
            ]);

            return response()->json([
                'mensaje' => 'Documento almacenado exitosamente en Google Drive.',
                'data' => [
                    'documento_inscripcion_id' => $nuevoDocumento->documento_inscripcion_id,
                    'tipo_soporte' => $nuevoDocumento->tipo_soporte,
                    'google_drive_file_id' => $nuevoDocumento->ruta_relativa,
                    'version' => $nuevoDocumento->version,
                    'cargado_en' => $nuevoDocumento->cargado_en,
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
            ->orderBy('cargado_en', 'desc')
            ->get();

        return response()->json([
            'inscripcion_id' => $inscripcionId,
            'total' => $documentos->count(),
            'documentos' => $documentos
        ]);
    }
}
