<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $plantillas = [
            [
                'nombre' => 'Ficha de Inscripción Institucional',
                'tipo_soporte' => 'ficha_inscripcion',
                'descripcion' => 'Formato oficial de inscripción para aspirantes a programas de Educación Continua - Seccional Palmira. Diligencie todos los campos personales y académicos antes de firmar.',
                'ruta_drive_id' => 'PLANTILLA_FICHA_INSCRIPCION_UNIVALLE',
                'url_drive_vista' => 'https://drive.google.com',
                'nombre_archivo_original' => 'Ficha_Inscripcion_Educacion_Continua_Palmira.pdf',
                'mime_type' => 'application/pdf',
                'tamanio_bytes' => 184500,
                'es_obligatorio' => true,
                'solo_menor_edad' => false,
                'activo' => true,
            ],
            [
                'nombre' => 'Consentimiento Informado para Menores de Edad',
                'tipo_soporte' => 'consentimiento_informado',
                'descripcion' => 'Requisito legal obligatorio para aspirantes menores de 18 años. Debe ser diligenciado y firmado por el acudiente o tutor legal adjuntando copia del documento de identidad del acudiente.',
                'ruta_drive_id' => 'PLANTILLA_CONSENTIMIENTO_INFORMADO_MENORES',
                'url_drive_vista' => 'https://drive.google.com',
                'nombre_archivo_original' => 'Consentimiento_Informado_Menores_Edad_Univalle.pdf',
                'mime_type' => 'application/pdf',
                'tamanio_bytes' => 125300,
                'es_obligatorio' => true,
                'solo_menor_edad' => true,
                'activo' => true,
            ],
            [
                'nombre' => 'Instructivo de Pago y Entidades Bancarias',
                'tipo_soporte' => 'instructivo_pago',
                'descripcion' => 'Guía con convenios bancarios, código de recaudo y pasos para efectuar el pago de derechos de matrícula en ventanilla o PSE.',
                'ruta_drive_id' => 'PLANTILLA_INSTRUCTIVO_PAGO_CONVENIOS',
                'url_drive_vista' => 'https://drive.google.com',
                'nombre_archivo_original' => 'Guia_Pagos_Educacion_Continua.pdf',
                'mime_type' => 'application/pdf',
                'tamanio_bytes' => 98200,
                'es_obligatorio' => false,
                'solo_menor_edad' => false,
                'activo' => true,
            ],
            [
                'nombre' => 'Ficha de inscripción institucional PREICFES',
                'tipo_soporte' => 'ficha_inscripcion_preicfes',
                'descripcion' => 'Formato oficial de inscripción institucional para aspirantes al programa PREICFES - Seccional Palmira.',
                'ruta_drive_id' => 'PLANTILLA_FICHA_INSCRIPCION_PREICFES',
                'url_drive_vista' => 'https://drive.google.com',
                'nombre_archivo_original' => 'Ficha_Inscripcion_PREICFES_Univalle.pdf',
                'mime_type' => 'application/pdf',
                'tamanio_bytes' => 150000,
                'es_obligatorio' => true,
                'solo_menor_edad' => false,
                'activo' => true,
            ],
            [
                'nombre' => 'Portal de Pago en Línea de la Universidad del Valle',
                'tipo_soporte' => 'link_prl',
                'descripcion' => 'Realiza el pago en línea de tu matrícula mediante PSE, Recaudo Verde (Banco de Bogotá) o desprendible con código de barras.',
                'ruta_drive_id' => 'LINK_PRL_OFICIAL',
                'url_drive_vista' => 'https://pagoenlinea.univalle.edu.co/autoliquidacion/',
                'nombre_archivo_original' => null,
                'mime_type' => null,
                'tamanio_bytes' => null,
                'es_obligatorio' => true,
                'solo_menor_edad' => false,
                'activo' => true,
            ],
        ];

        foreach ($plantillas as $item) {
            $existe = DB::table('tbl_plantillas_documentos')
                ->where('tipo_soporte', $item['tipo_soporte'])
                ->exists();

            if (!$existe) {
                DB::table('tbl_plantillas_documentos')->insert($item);
            }
        }
    }

    public function down(): void
    {
        // No eliminar plantillas existentes en rollback para evitar pérdida de datos
    }
};
