<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Ampliar tbl_periodos_academicos
        Schema::table('tbl_periodos_academicos', function (Blueprint $table) {
            if (!Schema::hasColumn('tbl_periodos_academicos', 'activo')) {
                $table->boolean('activo')->default(true);
            }
            if (!Schema::hasColumn('tbl_periodos_academicos', 'fecha_inicio')) {
                $table->date('fecha_inicio')->nullable();
            }
            if (!Schema::hasColumn('tbl_periodos_academicos', 'fecha_fin')) {
                $table->date('fecha_fin')->nullable();
            }
            if (!Schema::hasColumn('tbl_periodos_academicos', 'observaciones')) {
                $table->text('observaciones')->nullable();
            }
        });

        // 2. Ampliar tbl_tipos_inscripciones (Áreas / Categorías de filtrado)
        Schema::table('tbl_tipos_inscripciones', function (Blueprint $table) {
            if (!Schema::hasColumn('tbl_tipos_inscripciones', 'descripcion')) {
                $table->text('descripcion')->nullable();
            }
            if (!Schema::hasColumn('tbl_tipos_inscripciones', 'icono')) {
                $table->string('icono', 50)->nullable()->default('folder');
            }
            if (!Schema::hasColumn('tbl_tipos_inscripciones', 'color')) {
                $table->string('color', 20)->nullable()->default('#C20E1A');
            }
            if (!Schema::hasColumn('tbl_tipos_inscripciones', 'activo')) {
                $table->boolean('activo')->default(true);
            }
        });

        // 3. Sincronizar secuencias serial en PostgreSQL para evitar colisión de claves primarias
        if (config('database.default') === 'pgsql') {
            \Illuminate\Support\Facades\DB::statement("SELECT setval(pg_get_serial_sequence('tbl_periodos_academicos', 'periodo_academico_id'), coalesce(max(periodo_academico_id), 1)) FROM tbl_periodos_academicos;");
            \Illuminate\Support\Facades\DB::statement("SELECT setval(pg_get_serial_sequence('tbl_tipos_inscripciones', 'tipo_inscripcion_id'), coalesce(max(tipo_inscripcion_id), 1)) FROM tbl_tipos_inscripciones;");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tbl_periodos_academicos', function (Blueprint $table) {
            $table->dropColumn(['activo', 'fecha_inicio', 'fecha_fin', 'observaciones']);
        });

        Schema::table('tbl_tipos_inscripciones', function (Blueprint $table) {
            $table->dropColumn(['descripcion', 'icono', 'color', 'activo']);
        });

        // 3. Sincronizar secuencias serial en PostgreSQL para evitar colisión de claves primarias
        if (config('database.default') === 'pgsql') {
            \Illuminate\Support\Facades\DB::statement("SELECT setval(pg_get_serial_sequence('tbl_periodos_academicos', 'periodo_academico_id'), coalesce(max(periodo_academico_id), 1)) FROM tbl_periodos_academicos;");
            \Illuminate\Support\Facades\DB::statement("SELECT setval(pg_get_serial_sequence('tbl_tipos_inscripciones', 'tipo_inscripcion_id'), coalesce(max(tipo_inscripcion_id), 1)) FROM tbl_tipos_inscripciones;");
        }
    }
};
