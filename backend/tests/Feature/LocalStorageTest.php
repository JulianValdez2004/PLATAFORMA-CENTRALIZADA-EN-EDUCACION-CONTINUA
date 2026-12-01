<?php

namespace Tests\Feature;

use App\Services\GoogleDriveService;
use App\Services\LocalStorageService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LocalStorageTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('repositorio');
        Storage::fake('public');
    }

    public function test_resuelve_local_storage_service_desde_contenedor(): void
    {
        $service = app(GoogleDriveService::class);
        $this->assertInstanceOf(LocalStorageService::class, $service);
    }

    public function test_creacion_de_carpetas_es_idempotente_y_no_duplica(): void
    {
        $service = app(GoogleDriveService::class);

        $ruta1 = $service->obtenerOCrearCarpetaAspirante(
            '2026-1',
            'Diplomado en IA / ML',
            'Juan   Pérez',
            '1118234567'
        );

        $ruta2 = $service->obtenerOCrearCarpetaAspirante(
            '2026-1',
            'Diplomado en IA - ML',
            'Juan Pérez',
            '1118234567'
        );

        $this->assertEquals($ruta1, $ruta2);
        $this->assertEquals('inscripciones/2026-1/Diplomado en IA - ML/Juan Pérez - 1118234567', $ruta1);
        Storage::disk('repositorio')->assertExists($ruta1);
    }

    public function test_subida_de_archivo_sobrescribe_sin_duplicar(): void
    {
        $service = app(GoogleDriveService::class);
        $carpeta = $service->obtenerOCrearCarpetaAspirante('2026-1', 'Curso Prueba', 'Ana Gómez', '999888777');

        $archivo1 = UploadedFile::fake()->createWithContent('cedula.pdf', 'contenido-v1');
        $res1 = $service->uploadFile($archivo1, 'cedula_999888777.pdf', $carpeta);

        $archivo2 = UploadedFile::fake()->createWithContent('cedula.pdf', 'contenido-v2-actualizado');
        $res2 = $service->uploadFile($archivo2, 'cedula_999888777.pdf', $carpeta);

        $this->assertEquals($res1['id'], $res2['id']);
        $archivos = $service->listFiles($carpeta);
        $this->assertCount(1, $archivos);
        $this->assertEquals('contenido-v2-actualizado', $service->downloadFile($res2['id']));

        $this->assertTrue($service->deleteFile($res2['id']));
        $this->expectException(\RuntimeException::class);
        $service->getFile($res2['id']);
    }
}
