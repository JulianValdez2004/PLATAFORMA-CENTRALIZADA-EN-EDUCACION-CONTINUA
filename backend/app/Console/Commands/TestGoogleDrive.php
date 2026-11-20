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
    protected $signature = 'drive:test {--upload : Whether to test creating and deleting a test file} {--folders : Test hierarchical folder creation}';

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

            if ($this->option('folders')) {
                $this->comment("3. Probando creación y resolución de la jerarquía de carpetas...");

                $this->line("   -> Creando/Obteniendo carpeta principal: 'documentos de inscripcion'...");
                $docsFolderId = $driveService->obtenerCarpetaDocumentosInscripcion();
                $this->info("   ✔ Carpeta 'documentos de inscripcion' OK! (ID: {$docsFolderId})");

                $this->line("   -> Creando/Obteniendo carpeta principal: 'inscripciones'...");
                $insFolderId = $driveService->obtenerCarpetaInscripciones();
                $this->info("   ✔ Carpeta 'inscripciones' OK! (ID: {$insFolderId})");

                $this->line("   -> Capa 1: Creando carpeta de periodo: '2026-1'...");
                $periodoId = $driveService->obtenerOCrearCarpetaPeriodo('2026-1');
                $this->info("   ✔ Capa 1 '2026-1' OK! (ID: {$periodoId})");

                $this->line("   -> Capa 2: Creando carpeta de programa: 'Diplomado en Inteligencia Artificial'...");
                $ofertaId = $driveService->obtenerOCrearCarpetaOferta('2026-1', 'Diplomado en Inteligencia Artificial');
                $this->info("   ✔ Capa 2 'Diplomado en Inteligencia Artificial' OK! (ID: {$ofertaId})");

                $this->line("   -> Capa 3: Creando carpeta de aspirante: 'Aspirante Prueba Univalle - 1118234567'...");
                $aspiranteFolderId = $driveService->obtenerOCrearCarpetaAspirante('2026-1', 'Diplomado en Inteligencia Artificial', 'Aspirante Prueba Univalle', '1118234567');
                $this->info("   ✔ Capa 3 'Aspirante Prueba Univalle - 1118234567' OK! (ID: {$aspiranteFolderId})");

                $this->line("   -> Subiendo documento de prueba dentro de la carpeta del aspirante...");
                $testDoc = $driveService->uploadRaw("Contenido prueba cédula", "TEST_DOCUMENTO_IDENTIDAD_1118234567.txt", "text/plain", $aspiranteFolderId);
                $this->info("   ✔ Documento almacenado en la carpeta del aspirante! (ID: {$testDoc['id']})");
                $this->line("      Enlace de vista previa: " . ($testDoc['webViewLink'] ?? 'N/A'));

                $this->line("   -> Eliminando documento de prueba...");
                $driveService->deleteFile($testDoc['id']);
                $this->info("   ✔ Documento de prueba eliminado correctamente de la carpeta del aspirante.");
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
