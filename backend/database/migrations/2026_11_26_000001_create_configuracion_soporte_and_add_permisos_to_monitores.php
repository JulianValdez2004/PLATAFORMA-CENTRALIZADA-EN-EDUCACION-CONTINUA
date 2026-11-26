<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tabla de configuración de canales de ayuda y soporte institucional
        if (!Schema::hasTable('tbl_configuracion_soporte')) {
            Schema::create('tbl_configuracion_soporte', function (Blueprint $table) {
                $table->id('configuracion_id');
                $table->string('titulo')->default('Ayuda y Soporte Institucional');
                $table->text('descripcion')->nullable();
                $table->string('direccion')->nullable();
                $table->string('correo_soporte')->nullable();
                $table->string('telefono_pbx')->nullable();
                $table->string('horario_atencion')->nullable();
                $table->string('whatsapp')->nullable();
                $table->string('enlace_preguntas_frecuentes')->nullable();
                $table->timestamp('actualizado_en')->useCurrent();
            });

            // Fila inicial institucional de Univalle Seccional Palmira
            DB::table('tbl_configuracion_soporte')->insert([
                'titulo' => 'Ayuda y Soporte Institucional',
                'descripcion' => 'El Sistema Integrado de Educación Continua de la Universidad del Valle Seccional Palmira permite consultar la oferta académica, inscribirse en línea y gestionar certificaciones oficiales.',
                'direccion' => 'Carrera 31 # 44-53, Palmira, Valle del Cauca. Edificio Administrativo - Coordinación de Extensión.',
                'correo_soporte' => 'educacioncontinua.palmira@correounivalle.edu.co',
                'telefono_pbx' => '+57 (602) 271 8000 Ext. 3100 / 3105',
                'horario_atencion' => 'Lunes a Viernes de 8:00 a.m. a 12:00 m. y de 2:00 p.m. a 6:00 p.m.',
                'whatsapp' => '+57 315 777 0001',
                'enlace_preguntas_frecuentes' => 'https://palmira.univalle.edu.co/educacion-continua',
                'actualizado_en' => now(),
            ]);
        }

        // 2. Columna de permisos en tbl_monitores
        if (Schema::hasTable('tbl_monitores') && !Schema::hasColumn('tbl_monitores', 'permisos')) {
            Schema::table('tbl_monitores', function (Blueprint $table) {
                $table->json('permisos')->nullable()->after('semestre_actual');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('tbl_monitores') && Schema::hasColumn('tbl_monitores', 'permisos')) {
            Schema::table('tbl_monitores', function (Blueprint $table) {
                $table->dropColumn('permisos');
            });
        }

        Schema::dropIfExists('tbl_configuracion_soporte');
    }
};
