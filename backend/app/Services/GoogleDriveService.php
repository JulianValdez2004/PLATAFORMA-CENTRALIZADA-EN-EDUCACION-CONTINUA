<?php

namespace App\Services;

use Google\Client;
use Google\Service\Drive;
use Google\Service\Drive\DriveFile;
use Google\Service\Drive\Permission;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Exception;
use Throwable;

class GoogleDriveService
{
    const CARPETA_DOCUMENTOS_INSCRIPCION = 'documentos de inscripcion';
    const CARPETA_INSCRIPCIONES = 'inscripciones';

    protected ?Client $client = null;
    protected ?Drive $driveService = null;
    protected string $folderId;

    public function __construct()
    {
        $this->folderId = config('services.google_drive.folder_id') ?? env('GOOGLE_DRIVE_FOLDER_ID', '');
    }

    /**
     * Get or initialize Google Drive Client.
     */
    protected function getDriveService(): Drive
    {
        if ($this->driveService) {
            return $this->driveService;
        }

        $clientId = config('services.google_drive.client_id');
        $clientSecret = config('services.google_drive.client_secret');
        $refreshToken = config('services.google_drive.refresh_token');

        $this->client = new Client();

        // Si están configuradas las credenciales OAuth2 (cuenta personal @gmail.com)
        if (!empty($clientId) && !empty($clientSecret) && !empty($refreshToken)) {
            $this->client->setClientId($clientId);
            $this->client->setClientSecret($clientSecret);
            $this->client->addScope([
                Drive::DRIVE,
                Drive::DRIVE_FILE,
            ]);
            $this->client->setAccessType('offline');
            $token = $this->client->fetchAccessTokenWithRefreshToken($refreshToken);
            
            if (isset($token['error'])) {
                throw new Exception("Error al refrescar token de Google Drive: " . ($token['error_description'] ?? $token['error']));
            }
        } else {
            // Fallback a Service Account
            $credentialsPath = config('services.google_drive.credentials_path');
            
            // Resolve absolute path if relative
            if (!file_exists($credentialsPath)) {
                $credentialsPath = base_path($credentialsPath);
            }

            if (!file_exists($credentialsPath)) {
                throw new Exception("Credenciales de Google no encontradas en: {$credentialsPath}");
            }

            $this->client->setAuthConfig($credentialsPath);
            $this->client->addScope([
                Drive::DRIVE,
                Drive::DRIVE_FILE,
            ]);
            $this->client->setAccessType('offline');
        }

        $this->driveService = new Drive($this->client);

        return $this->driveService;
    }

    /**
     * Test connection to Google Drive and verify folder access.
     */
    public function testConnection(): array
    {
        $service = $this->getDriveService();
        $targetFolder = $this->folderId ?: 'root';

        // Check folder metadata
        $folder = $service->files->get($targetFolder, [
            'fields' => 'id, name, mimeType, capabilities, owners, driveId',
            'supportsAllDrives' => true,
        ]);

        return [
            'status' => 'success',
            'message' => 'Conexión a Google Drive exitosa',
            'folder_id' => $folder->getId(),
            'folder_name' => $folder->getName(),
            'can_add_children' => $folder->getCapabilities()?->canAddChildren ?? true,
        ];
    }

    /**
     * Busca o crea una carpeta por su nombre dentro de una carpeta padre.
     * Operación idempotente: si ya existe la retorna, si no existe la crea.
     *
     * @param string $folderName Nombre de la carpeta
     * @param string|null $parentId ID de la carpeta padre (si es null usa la raíz o base)
     * @return string ID de la carpeta en Google Drive
     */
    public function findOrCreateFolder(string $folderName, ?string $parentId = null): string
    {
        $service = $this->getDriveService();
        $parent = $parentId ?: ($this->folderId ?: 'root');

        $safeName = str_replace("'", "\\'", trim($folderName));
        $query = "name = '{$safeName}' and mimeType = 'application/vnd.google-apps.folder' and '{$parent}' in parents and trashed = false";

        $response = $service->files->listFiles([
            'q' => $query,
            'spaces' => 'drive',
            'fields' => 'files(id, name)',
            'pageSize' => 1,
            'supportsAllDrives' => true,
            'includeItemsFromAllDrives' => true,
        ]);

        $files = $response->getFiles();
        if (!empty($files)) {
            return $files[0]->getId();
        }

        // Crear carpeta si no existe
        $folderMetadata = new DriveFile([
            'name' => trim($folderName),
            'mimeType' => 'application/vnd.google-apps.folder',
            'parents' => [$parent],
        ]);

        $created = $service->files->create($folderMetadata, [
            'fields' => 'id, name',
            'supportsAllDrives' => true,
        ]);

        Log::info("GoogleDrive: Carpeta creada '{$folderName}' (ID: {$created->getId()}) dentro de padre '{$parent}'");

        return $created->getId();
    }

    /**
     * Obtiene o crea la carpeta principal "documentos de inscripcion".
     * Destinada a plantillas y formatos oficiales institucionales.
     */
    public function obtenerCarpetaDocumentosInscripcion(): string
    {
        return $this->findOrCreateFolder(self::CARPETA_DOCUMENTOS_INSCRIPCION);
    }

    /**
     * Obtiene o crea la carpeta principal "inscripciones".
     * Raíz de las postulaciones de aspirantes.
     */
    public function obtenerCarpetaInscripciones(): string
    {
        return $this->findOrCreateFolder(self::CARPETA_INSCRIPCIONES);
    }

    /**
     * Capa 1: Obtiene o crea la carpeta del periodo académico (ej: "2026-1")
     * dentro de la carpeta principal "inscripciones".
     *
     * @param string $codigoPeriodo Ej: "2026-1"
     */
    public function obtenerOCrearCarpetaPeriodo(string $codigoPeriodo): string
    {
        $inscripcionesFolderId = $this->obtenerCarpetaInscripciones();
        $nombreLimpio = trim($codigoPeriodo) ?: '2026-1';
        return $this->findOrCreateFolder($nombreLimpio, $inscripcionesFolderId);
    }

    /**
     * Capa 2: Obtiene o crea la carpeta del programa / oferta académica
     * dentro de la carpeta del periodo académico correspondiente.
     *
     * @param string $codigoPeriodo Ej: "2026-1"
     * @param string $nombreOferta Ej: "Diplomado en Inteligencia Artificial y Machine Learning"
     */
    public function obtenerOCrearCarpetaOferta(string $codigoPeriodo, string $nombreOferta): string
    {
        $periodoFolderId = $this->obtenerOCrearCarpetaPeriodo($codigoPeriodo);
        $nombreLimpio = trim(str_replace(['/', '\\'], '-', $nombreOferta)) ?: 'Programa Academico';
        return $this->findOrCreateFolder($nombreLimpio, $periodoFolderId);
    }

    /**
     * Capa 3: Obtiene o crea la subcarpeta del aspirante
     * dentro de la carpeta de la oferta académica.
     * Nombre estructurado: "Nombres Apellidos - Documento"
     *
     * @param string $codigoPeriodo Ej: "2026-1"
     * @param string $nombreOferta Ej: "Diplomado en Inteligencia Artificial"
     * @param string $nombreAspirante Ej: "Juan Carlos Pérez"
     * @param string $numeroDocumento Ej: "1118234567"
     */
    public function obtenerOCrearCarpetaAspirante(
        string $codigoPeriodo,
        string $nombreOferta,
        string $nombreAspirante,
        string $numeroDocumento
    ): string {
        $ofertaFolderId = $this->obtenerOCrearCarpetaOferta($codigoPeriodo, $nombreOferta);
        $nombreLimpio = trim(str_replace(['/', '\\'], '-', "{$nombreAspirante} - {$numeroDocumento}"));
        return $this->findOrCreateFolder($nombreLimpio, $ofertaFolderId);
    }

    /**
     * Alias de conveniencia para obtenerOCrearCarpetaAspirante.
     */
    public function obtenerCarpetaAspirante(
        string $codigoPeriodo,
        string $nombreOferta,
        string $nombreAspirante,
        string $numeroDocumento
    ): string {
        return $this->obtenerOCrearCarpetaAspirante($codigoPeriodo, $nombreOferta, $nombreAspirante, $numeroDocumento);
    }

    /**
     * Upload an Illuminate UploadedFile to Google Drive.
     *
     * @param UploadedFile $file
     * @param string|null $customFileName
     * @param string|null $targetFolderId
     * @return array [id, name, mimeType, size, webViewLink, webContentLink]
     */
    public function uploadFile(UploadedFile $file, ?string $customFileName = null, ?string $targetFolderId = null): array
    {
        $service = $this->getDriveService();
        $parentFolder = $targetFolderId ?: ($this->folderId ?: 'root');

        $fileName = $customFileName ?: $file->getClientOriginalName();
        $mimeType = $file->getMimeType() ?: 'application/octet-stream';

        $fileMetadata = new DriveFile([
            'name' => $fileName,
            'parents' => [$parentFolder],
        ]);

        $content = file_get_contents($file->getRealPath());

        $uploadedFile = $service->files->create($fileMetadata, [
            'data' => $content,
            'mimeType' => $mimeType,
            'uploadType' => 'multipart',
            'fields' => 'id, name, mimeType, size, webViewLink, webContentLink',
            'supportsAllDrives' => true,
        ]);

        return [
            'id' => $uploadedFile->getId(),
            'name' => $uploadedFile->getName(),
            'mime_type' => $uploadedFile->getMimeType(),
            'size' => $uploadedFile->getSize(),
            'webViewLink' => $uploadedFile->getWebViewLink() ?? "https://drive.google.com/file/d/{$uploadedFile->getId()}/view",
            'webContentLink' => $uploadedFile->getWebContentLink(),
        ];
    }

    /**
     * Upload raw content/string as a file to Google Drive.
     */
    public function uploadRaw(string $content, string $fileName, string $mimeType = 'text/plain', ?string $targetFolderId = null): array
    {
        $service = $this->getDriveService();
        $parentFolder = $targetFolderId ?: ($this->folderId ?: 'root');

        $fileMetadata = new DriveFile([
            'name' => $fileName,
            'parents' => [$parentFolder],
        ]);

        $uploadedFile = $service->files->create($fileMetadata, [
            'data' => $content,
            'mimeType' => $mimeType,
            'uploadType' => 'multipart',
            'fields' => 'id, name, mimeType, size, webViewLink, webContentLink',
            'supportsAllDrives' => true,
        ]);

        return [
            'id' => $uploadedFile->getId(),
            'name' => $uploadedFile->getName(),
            'mime_type' => $uploadedFile->getMimeType(),
            'size' => $uploadedFile->getSize(),
            'webViewLink' => $uploadedFile->getWebViewLink() ?? "https://drive.google.com/file/d/{$uploadedFile->getId()}/view",
        ];
    }

    /**
     * Get file metadata.
     */
    public function getFile(string $fileId): DriveFile
    {
        $service = $this->getDriveService();
        return $service->files->get($fileId, [
            'fields' => 'id, name, mimeType, size, webViewLink, webContentLink, createdTime',
            'supportsAllDrives' => true,
        ]);
    }

    /**
     * Download or get file stream content.
     */
    public function downloadFile(string $fileId)
    {
        $service = $this->getDriveService();
        $response = $service->files->get($fileId, ['alt' => 'media', 'supportsAllDrives' => true]);
        return $response->getBody()->getContents();
    }

    /**
     * Delete file from Google Drive.
     */
    public function deleteFile(string $fileId): bool
    {
        $service = $this->getDriveService();
        $service->files->delete($fileId, ['supportsAllDrives' => true]);
        return true;
    }

    /**
     * List files in the configured folder.
     */
    public function listFiles(?string $folderId = null, int $pageSize = 20): array
    {
        $service = $this->getDriveService();
        $parent = $folderId ?: ($this->folderId ?: 'root');

        $query = "'{$parent}' in parents and trashed = false";
        $results = $service->files->listFiles([
            'q' => $query,
            'pageSize' => $pageSize,
            'fields' => 'files(id, name, mimeType, size, webViewLink, createdTime)',
            'supportsAllDrives' => true,
            'includeItemsFromAllDrives' => true,
        ]);

        $files = [];
        foreach ($results->getFiles() as $file) {
            $files[] = [
                'id' => $file->getId(),
                'name' => $file->getName(),
                'mime_type' => $file->getMimeType(),
                'size' => $file->getSize(),
                'webViewLink' => $file->getWebViewLink() ?? "https://drive.google.com/file/d/{$file->getId()}/view",
            ];
        }

        return $files;
    }

    /**
     * Hace que un archivo en Google Drive sea accesible públicamente para lectura mediante URL.
     */
    public function makeFilePublic(string $fileId): void
    {
        try {
            $service = $this->getDriveService();
            $permission = new Permission([
                'type' => 'anyone',
                'role' => 'reader',
            ]);
            $service->permissions->create($fileId, $permission, [
                'supportsAllDrives' => true,
            ]);
        } catch (\Throwable $e) {
            Log::warning("Drive: No se pudo hacer público el archivo {$fileId}: " . $e->getMessage());
        }
    }
}
