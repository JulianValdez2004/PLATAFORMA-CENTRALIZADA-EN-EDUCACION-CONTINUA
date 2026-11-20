<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PlantillaDocumento;
use App\Services\GoogleDriveService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class PlantillaDocumentoController extends Controller
{
    public function __construct(
        protected GoogleDriveService $driveService
    ) {}

    /**
     * Listado público / para aspirantes de plantillas vigentes para descargar.
     */
    public function index(Request $request): JsonResponse
    {
        $query = PlantillaDocumento::query();

        // Si es consulta pública/aspirante, solo plantillas activas
        if (!$request->boolean('todas')) {
            $query->where('activo', true);
        }

        $plantillas = $query->orderBy('es_obligatorio', 'desc')
            ->orderBy('nombre', 'asc')
            ->get();

        return response()->json([
            'status' => 'success',
            'total' => $plantillas->count(),
            'data' => $plantillas,
        ]);
    }

    /**
     * Subida de una nueva plantilla institucional a Google Drive por el Administrador.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nombre' => 'required|string|max:200',
            'tipo_soporte' => 'required|string|max:100',
            'descripcion' => 'nullable|string|max:1000',
            'archivo' => 'required|file|mimes:pdf,docx,doc,xlsx|max:5120', // Máx 5MB para plantillas
            'es_obligatorio' => 'nullable|boolean',
            'solo_menor_edad' => 'nullable|boolean',
        ]);

        $archivo = $request->file('archivo');
        $usuario = $request->user();

        try {
            $nombreRemoto = sprintf(
                'PLANTILLA_%s_%s.%s',
                strtoupper(preg_replace('/[^A-Za-z0-9_]/', '', $validated['tipo_soporte'])),
                time(),
                $archivo->getClientOriginalExtension()
            );

            // Obtener o crear la carpeta institucional "documentos de inscripcion"
            $carpetaPlantillasId = $this->driveService->obtenerCarpetaDocumentosInscripcion();

            // Subir a la carpeta "documentos de inscripcion" en Google Drive
            $uploaded = $this->driveService->uploadFile($archivo, $nombreRemoto, $carpetaPlantillasId);

            $plantilla = PlantillaDocumento::create([
                'nombre' => $validated['nombre'],
                'tipo_soporte' => $validated['tipo_soporte'],
                'descripcion' => $validated['descripcion'] ?? null,
                'ruta_drive_id' => $uploaded['id'],
                'url_drive_vista' => $uploaded['webViewLink'] ?? "https://drive.google.com/file/d/{$uploaded['id']}/view",
                'nombre_archivo_original' => $archivo->getClientOriginalName(),
                'mime_type' => $uploaded['mime_type'] ?? $archivo->getMimeType(),
                'tamanio_bytes' => $archivo->getSize(),
                'es_obligatorio' => $request->boolean('es_obligatorio', true),
                'solo_menor_edad' => $request->boolean('solo_menor_edad', false),
                'activo' => true,
                'subido_por' => $usuario ? $usuario->usuario_id : null,
                'creado_en' => now(),
                'actualizado_en' => now(),
            ]);

            return response()->json([
                'status' => 'success',
                'mensaje' => 'Plantilla de documento almacenada y sincronizada con Google Drive exitosamente.',
                'data' => $plantilla,
            ], Response::HTTP_CREATED);
        } catch (Throwable $e) {
            return response()->json([
                'status' => 'error',
                'mensaje' => 'Error al subir la plantilla a Google Drive: ' . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Actualizar metadatos de una plantilla.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $plantilla = PlantillaDocumento::findOrFail($id);

        $validated = $request->validate([
            'nombre' => 'sometimes|required|string|max:200',
            'descripcion' => 'nullable|string|max:1000',
            'es_obligatorio' => 'nullable|boolean',
            'solo_menor_edad' => 'nullable|boolean',
            'activo' => 'nullable|boolean',
        ]);

        $plantilla->update(array_merge($validated, ['actualizado_en' => now()]));

        return response()->json([
            'status' => 'success',
            'mensaje' => 'Plantilla actualizada exitosamente.',
            'data' => $plantilla,
        ]);
    }

    /**
     * Alternar estado activo / inactivo de la plantilla.
     */
    public function toggleEstado(int $id): JsonResponse
    {
        $plantilla = PlantillaDocumento::findOrFail($id);
        $plantilla->activo = !$plantilla->activo;
        $plantilla->actualizado_en = now();
        $plantilla->save();

        return response()->json([
            'status' => 'success',
            'mensaje' => 'Estado de plantilla actualizado: ' . ($plantilla->activo ? 'Activa' : 'Inactiva'),
            'data' => $plantilla,
        ]);
    }

    /**
     * Eliminar plantilla.
     */
    public function destroy(int $id): JsonResponse
    {
        $plantilla = PlantillaDocumento::findOrFail($id);

        // Opcional: intentar eliminar de Google Drive si tiene un ID válido
        try {
            if ($plantilla->ruta_drive_id && !str_starts_with($plantilla->ruta_drive_id, 'PLANTILLA_')) {
                $this->driveService->deleteFile($plantilla->ruta_drive_id);
            }
        } catch (Throwable) {
            // Continuar con la eliminación en BD aunque falle en Drive
        }

        $plantilla->delete();

        return response()->json([
            'status' => 'success',
            'mensaje' => 'Plantilla eliminada exitosamente.',
        ]);
    }
}
