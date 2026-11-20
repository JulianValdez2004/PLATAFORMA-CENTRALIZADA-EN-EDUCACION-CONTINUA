<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\GoogleDriveService;
use Throwable;

class TestGoogleDrive extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'drive:test {--upload : Whether to test creating and deleting a test file}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test Google Drive API connection and permissions';

    /**
     * Execute the console command.
     */
    public function handle(GoogleDriveService $driveService)
    {
        $this->info("=== Iniciando prueba de conexión con Google Drive ===");

        try {
            $this->comment("1. Verificando acceso a la carpeta configurada...");
            $res = $driveService->testConnection();
            $this->info("✔ Acceso concedido a la carpeta: " . $res['folder_name'] . " (ID: " . $res['folder_id'] . ")");
            $this->line("   Permiso de añadir archivos (canAddChildren): " . ($res['can_add_children'] ? 'SÍ' : 'NO'));

            $this->comment("2. Listando archivos existentes en la carpeta...");
            $files = $driveService->listFiles(null, 10);
            $this->info("✔ Total de archivos encontrados: " . count($files));
            foreach ($files as $file) {
                $this->line("   - " . $file['name'] . " (ID: " . $file['id'] . ", Tipo: " . $file['mime_type'] . ")");
            }

            if ($this->option('upload')) {
                $this->comment("3. Probando subida de archivo de prueba...");
                $testContent = "Archivo de prueba de conectividad SIA Educación Continua - " . now()->toIso8601String();
                $testName = "test_conexion_" . time() . ".txt";
                $uploaded = $driveService->uploadRaw($testContent, $testName, 'text/plain');

                $this->info("✔ Archivo subido con éxito! ID: " . $uploaded['id']);
                $this->line("   Enlace de vista previa: " . ($uploaded['webViewLink'] ?? 'N/A'));

                $this->comment("4. Eliminando archivo de prueba...");
                $driveService->deleteFile($uploaded['id']);
                $this->info("✔ Archivo de prueba eliminado correctamente de Google Drive.");
            }

            $this->info("=== ¡TODAS LAS PRUEBAS DE GOOGLE DRIVE FUERON EXITOSAS! ===");
            return Command::SUCCESS;
        } catch (Throwable $e) {
            $this->error("❌ ERROR AL CONECTAR CON GOOGLE DRIVE:");
            $this->error($e->getMessage());
            $this->line($e->getTraceAsString());
            return Command::FAILURE;
        }
    }
}
