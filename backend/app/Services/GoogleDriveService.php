<?php

namespace App\Services;

use Google\Client;
use Google\Service\Drive;
use Google\Service\Drive\DriveFile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Exception;

class GoogleDriveService
{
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

        // Check folder metadata
        $folder = $service->files->get($this->folderId, [
            'fields' => 'id, name, mimeType, capabilities, owners, driveId',
            'supportsAllDrives' => true,
        ]);

        return [
            'status' => 'success',
            'message' => 'Conexión a Google Drive exitosa',
            'folder_id' => $folder->getId(),
            'folder_name' => $folder->getName(),
            'can_add_children' => $folder->getCapabilities()?->canAddChildren ?? false,
        ];
    }

    /**
     * Upload an Illuminate UploadedFile to Google Drive.
     *
     * @param UploadedFile $file
     * @param string|null $customFileName
     * @param string|null $targetFolderId
     * @return array [id, name, mimeType, size, webViewLink]
     */
    public function uploadFile(UploadedFile $file, ?string $customFileName = null, ?string $targetFolderId = null): array
    {
        $service = $this->getDriveService();
        $parentFolder = $targetFolderId ?: $this->folderId;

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
            'webViewLink' => $uploadedFile->getWebViewLink(),
            'webContentLink' => $uploadedFile->getWebContentLink(),
        ];
    }

    /**
     * Upload raw content/string as a file to Google Drive.
     */
    public function uploadRaw(string $content, string $fileName, string $mimeType = 'text/plain', ?string $targetFolderId = null): array
    {
        $service = $this->getDriveService();
        $parentFolder = $targetFolderId ?: $this->folderId;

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
            'webViewLink' => $uploadedFile->getWebViewLink(),
        ];
    }

    /**
     * Get file metadata.
     */
    public function getFile(string $fileId): DriveFile
    {
        $service = $this->getDriveService();
        return $service->files->get($fileId, [
            'fields' => 'id, name, mimeType, size, webViewLink, webContentLink, createdTime'
        ]);
    }

    /**
     * Download or get file stream content.
     */
    public function downloadFile(string $fileId)
    {
        $service = $this->getDriveService();
        $response = $service->files->get($fileId, ['alt' => 'media']);
        return $response->getBody()->getContents();
    }

    /**
     * Delete file from Google Drive.
     */
    public function deleteFile(string $fileId): bool
    {
        $service = $this->getDriveService();
        $service->files->delete($fileId);
        return true;
    }

    /**
     * List files in the configured folder.
     */
    public function listFiles(?string $folderId = null, int $pageSize = 20): array
    {
        $service = $this->getDriveService();
        $parent = $folderId ?: $this->folderId;

        $query = "'{$parent}' in parents and trashed = false";
        $results = $service->files->listFiles([
            'q' => $query,
            'pageSize' => $pageSize,
            'fields' => 'files(id, name, mimeType, size, webViewLink, createdTime)',
        ]);

        $files = [];
        foreach ($results->getFiles() as $file) {
            $files[] = [
                'id' => $file->getId(),
                'name' => $file->getName(),
                'mime_type' => $file->getMimeType(),
                'size' => $file->getSize(),
                'webViewLink' => $file->getWebViewLink(),
            ];
        }

        return $files;
    }
}
