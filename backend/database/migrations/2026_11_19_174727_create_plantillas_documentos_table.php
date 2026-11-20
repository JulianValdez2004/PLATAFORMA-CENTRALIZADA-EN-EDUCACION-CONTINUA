<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tbl_plantillas_documentos', function (Blueprint $table) {
            $table->id('plantilla_documento_id');
            $table->string('nombre'); // Ej: Ficha de Inscripción Institucional
            $table->string('tipo_soporte'); // 'ficha_inscripcion', 'consentimiento_informado', etc.
            $table->text('descripcion')->nullable();
            $table->text('ruta_drive_id'); // ID de Google Drive
            $table->text('url_drive_vista')->nullable();
            $table->string('nombre_archivo_original')->nullable();
            $table->string('mime_type')->nullable();
            $table->integer('tamanio_bytes')->nullable();
            $table->boolean('es_obligatorio')->default(true);
            $table->boolean('solo_menor_edad')->default(false);
            $table->boolean('activo')->default(true);
            $table->foreignId('subido_por')->nullable()->constrained('usuarios', 'usuario_id')->nullOnDelete();
            $table->timestampTz('creado_en')->useCurrent();
            $table->timestampTz('actualizado_en')->useCurrent();

            $table->index('tipo_soporte', 'idx_plantillas_tipo');
            $table->index('activo', 'idx_plantillas_activo');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_plantillas_documentos');
    }
};
