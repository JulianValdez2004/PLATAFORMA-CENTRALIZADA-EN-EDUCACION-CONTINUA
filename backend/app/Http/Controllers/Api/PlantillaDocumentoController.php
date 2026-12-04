<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PlantillaDocumento;
use App\Services\GoogleDriveService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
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
        PlantillaDocumento::firstOrCreate(
            ['tipo_soporte' => 'link_prl'],
            [
                'nombre' => 'Portal de Pago en Línea de la Universidad del Valle',
                'descripcion' => 'Realiza el pago en línea de tu matrícula mediante PSE, Recaudo Verde (Banco de Bogotá) o desprendible con código de barras.',
                'ruta_drive_id' => 'LINK_PRL_OFICIAL',
                'url_drive_vista' => 'https://pagoenlinea.univalle.edu.co/autoliquidacion/',
                'es_obligatorio' => true,
                'activo' => true,
            ]
        );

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
        return response()->json([
            'error' => 'No está permitido subir nuevos formatos oficiales; solo se mantienen los formatos institucionales existentes.'
        ], Response::HTTP_FORBIDDEN);
    }

    /**
     * Actualizar únicamente la descripción y/o el documento de una plantilla oficial.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $plantilla = PlantillaDocumento::findOrFail($id);

        $validated = $request->validate([
            'descripcion' => 'nullable|string|max:1000',
            'url_drive_vista' => 'nullable|url|max:500',
            'archivo' => 'nullable|file|mimes:pdf,doc,docx,xls,xlsx|max:10240',
        ], [
            'archivo.mimes' => 'El documento debe ser PDF, Word (.doc, .docx) o Excel (.xls, .xlsx).',
            'archivo.max' => 'El archivo no debe superar los 10 MB.',
        ]);

        if (array_key_exists('url_drive_vista', $validated) && $validated['url_drive_vista']) {
            $plantilla->url_drive_vista = trim($validated['url_drive_vista']);
        }

        if (array_key_exists('descripcion', $validated)) {
            $plantilla->descripcion = $validated['descripcion'] !== null
                ? trim($validated['descripcion'])
                : null;
        }

        if ($request->hasFile('archivo')) {
            $diskName = config('filesystems.repositorio_disk', 'repositorio');
            $disk = Storage::disk($diskName);

            if (
                $plantilla->ruta_drive_id &&
                !str_starts_with($plantilla->ruta_drive_id, 'PLANTILLA_') &&
                $disk->exists($plantilla->ruta_drive_id)
            ) {
                $disk->delete($plantilla->ruta_drive_id);
            }

            $file = $request->file('archivo');
            $rutaRelativa = $file->store('plantillas', $diskName);

            $plantilla->ruta_drive_id = $rutaRelativa;
            $plantilla->url_drive_vista = url('/api/archivos/descargar') . '?path=' . urlencode($rutaRelativa);
            $plantilla->nombre_archivo_original = $file->getClientOriginalName();
            $plantilla->mime_type = $file->getClientMimeType();
            $plantilla->tamanio_bytes = $file->getSize();
            $plantilla->subido_por = $request->user()?->usuario_id;
        }

        $plantilla->actualizado_en = now();
        $plantilla->save();

        return response()->json([
            'status' => 'success',
            'mensaje' => 'Formato oficial actualizado exitosamente.',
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
