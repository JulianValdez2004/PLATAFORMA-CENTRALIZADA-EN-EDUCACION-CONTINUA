<?php

namespace App\Services;

use Google\Service\Drive\DriveFile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Servicio de almacenamiento local que replica la estructura jerárquica
 * y la interfaz pública de GoogleDriveService, evitando duplicación de
 * carpetas y archivos.
 */
class LocalStorageService extends GoogleDriveService
{
    protected string $disk;

    public function __construct()
    {
        parent::__construct();
        $this->disk = config('filesystems.repositorio_disk', 'repositorio');
    }

    /**
     * Sanitiza un segmento de ruta (nombre de carpeta o archivo) para evitar
     * caracteres inválidos y duplicados por espacios o barras.
     */
    protected function sanitizeSegment(string $name, string $fallback = 'sin_nombre'): string
    {
        $cleaned = str_replace(['/', '\\', ':', '*', '?', '"', '<', '>', '|'], '-', $name);
        $cleaned = preg_replace('/\s+/', ' ', trim($cleaned));
        $cleaned = trim($cleaned, " .-");

        return $cleaned !== '' ? $cleaned : $fallback;
    }

    /**
     * Normaliza una ruta relativa dentro del disco local.
     */
    protected function normalizePath(string $path): string
    {
        $path = str_replace('\\', '/', $path);
        $path = preg_replace('#/+#', '/', $path);

        return trim($path, '/');
    }

    /**
     * Verifica la disponibilidad del disco local.
     */
    public function testConnection(): array
    {
        $disk = Storage::disk($this->disk);
        $rootPath = $disk->path('');

        if (!is_dir($rootPath)) {
            $disk->makeDirectory('');
        }

        return [
            'status' => 'success',
            'message' => 'Conexión a almacenamiento local exitosa',
            'folder_id' => $this->disk,
            'folder_name' => $rootPath,
            'can_add_children' => is_writable($rootPath),
        ];
    }

    /**
     * Busca o crea una carpeta por su nombre dentro de una carpeta padre.
     * Operación idempotente: si ya existe la retorna, si no existe la crea.
     */
    public function findOrCreateFolder(string $folderName, ?string $parentId = null): string
    {
        $safeName = $this->sanitizeSegment($folderName, 'carpeta');
        $parent = $parentId ? $this->normalizePath($parentId) : '';
        $relativePath = $parent !== '' ? "{$parent}/{$safeName}" : $safeName;

        $storage = Storage::disk($this->disk);
        if (!$storage->exists($relativePath)) {
            $storage->makeDirectory($relativePath);
            Log::info("LocalStorage: Carpeta creada '{$relativePath}'");
        }

        return $relativePath;
    }

    /**
     * Sube un archivo al almacenamiento local, sobrescribiendo si ya existe
     * un archivo con el mismo nombre en la carpeta destino para evitar duplicados.
     */
    public function uploadFile(UploadedFile $file, ?string $customFileName = null, ?string $targetFolderId = null): array
    {
        $folderPath = $targetFolderId ? $this->normalizePath($targetFolderId) : '';
        $storage = Storage::disk($this->disk);

        if ($folderPath !== '' && !$storage->exists($folderPath)) {
            $storage->makeDirectory($folderPath);
        }

        $rawName = $customFileName ?: $file->getClientOriginalName();
        $extension = pathinfo($rawName, PATHINFO_EXTENSION);
        $baseName = pathinfo($rawName, PATHINFO_FILENAME);
        $safeBase = $this->sanitizeSegment($baseName, 'archivo_' . Str::random(6));
        $fileName = $extension !== '' ? "{$safeBase}.{$extension}" : $safeBase;

        $relativePath = $folderPath !== '' ? "{$folderPath}/{$fileName}" : $fileName;

        // putFileAs sobrescribe si existe la misma ruta, evitando duplicados
        $storedPath = $storage->putFileAs($folderPath, $file, $fileName);
        $finalPath = $this->normalizePath($storedPath ?: $relativePath);

        $mimeType = $file->getMimeType() ?: ($storage->mimeType($finalPath) ?: 'application/octet-stream');
        $size = $storage->size($finalPath);
        $url = url('/api/archivos/descargar?path=' . urlencode($finalPath));

        return [
            'id' => $finalPath,
            'name' => $fileName,
            'mimeType' => $mimeType,
            'size' => $size,
            'webViewLink' => $url,
            'webContentLink' => $url,
        ];
    }

    /**
     * Obtiene metadatos de un archivo local como instancia de DriveFile
     * para mantener compatibilidad de firma con GoogleDriveService.
     */
    public function getFile(string $fileId): DriveFile
    {
        $path = $this->normalizePath($fileId);
        $storage = Storage::disk($this->disk);

        if (!$storage->exists($path)) {
            throw new \RuntimeException("Archivo no encontrado en almacenamiento local: {$path}");
        }

        $url = url('/api/archivos/descargar?path=' . urlencode($path));

        return new DriveFile([
            'id' => $path,
            'name' => basename($path),
            'mimeType' => $storage->mimeType($path) ?: 'application/octet-stream',
            'size' => $storage->size($path),
            'webViewLink' => $url,
            'webContentLink' => $url,
        ]);
    }

    /**
     * Descarga el contenido binario de un archivo local.
     */
    public function downloadFile(string $fileId): string
    {
        $path = $this->normalizePath($fileId);
        return Storage::disk($this->disk)->get($path) ?? '';
    }

    /**
     * Elimina un archivo local si existe.
     */
    public function deleteFile(string $fileId): bool
    {
        $path = $this->normalizePath($fileId);
        $storage = Storage::disk($this->disk);

        if ($storage->exists($path)) {
            return $storage->delete($path);
        }

        return false;
    }

    /**
     * Lista archivos dentro de una carpeta local.
     */
    public function listFiles(?string $folderId = null, int $limit = 50): array
    {
        $folderPath = $folderId ? $this->normalizePath($folderId) : '';
        $storage = Storage::disk($this->disk);

        if ($folderPath !== '' && !$storage->exists($folderPath)) {
            return [];
        }

        $files = array_slice($storage->files($folderPath), 0, $limit);
        $result = [];

        foreach ($files as $filePath) {
            $norm = $this->normalizePath($filePath);
            $url = url('/api/archivos/descargar?path=' . urlencode($norm));
            $result[] = [
                'id' => $norm,
                'name' => basename($norm),
                'mimeType' => $storage->mimeType($norm) ?: 'application/octet-stream',
                'size' => $storage->size($norm),
                'webViewLink' => $url,
                'webContentLink' => $url,
            ];
        }

        return $result;
    }

    /**
     * Copia el archivo al disco 'public' si se requiere acceso público directo.
     */
    public function makeFilePublic(string $fileId): void
    {
        $path = $this->normalizePath($fileId);
        $storage = Storage::disk($this->disk);

        if ($storage->exists($path)) {
            $content = $storage->get($path);
            Storage::disk('public')->put("repositorio/{$path}", $content);
        }
    }
}
