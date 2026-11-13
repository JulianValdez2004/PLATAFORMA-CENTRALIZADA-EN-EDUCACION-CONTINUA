<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Crear tabla tbl_tipos_inscripciones (áreas de conocimiento / tipo de inscripción: Tecnología, Salud, etc.)
        Schema::create('tbl_tipos_inscripciones', function (Blueprint $table) {
            $table->id('tipo_inscripcion_id');
            $table->string('nombre')->unique();
        });

        // 2. Crear tabla tbl_periodos_academicos (id, anio [20xx], periodo [1 o 2])
        Schema::create('tbl_periodos_academicos', function (Blueprint $table) {
            $table->id('periodo_academico_id');
            $table->integer('anio');
            $table->smallInteger('periodo');

            $table->unique(['anio', 'periodo'], 'uk_periodo_academico_anio_periodo');
        });

        // 3. Crear tabla tbl_estados_ofertas (id, nombre, descripcion)
        Schema::create('tbl_estados_ofertas', function (Blueprint $table) {
            $table->id('estado_oferta_id');
            $table->string('nombre')->unique();
            $table->text('descripcion')->nullable();
        });

        // 4. Sembrar catálogos iniciales para permitir migración de filas existentes
        $tiposInscripcionBase = [
            ['tipo_inscripcion_id' => 1, 'nombre' => 'Tecnología'],
            ['tipo_inscripcion_id' => 2, 'nombre' => 'Negocios'],
            ['tipo_inscripcion_id' => 3, 'nombre' => 'Diseño'],
            ['tipo_inscripcion_id' => 4, 'nombre' => 'Salud'],
            ['tipo_inscripcion_id' => 5, 'nombre' => 'Educación'],
            ['tipo_inscripcion_id' => 6, 'nombre' => 'Humanidades'],
            ['tipo_inscripcion_id' => 7, 'nombre' => 'Ingeniería'],
        ];
        DB::table('tbl_tipos_inscripciones')->insert($tiposInscripcionBase);

        $periodosBase = [
            ['periodo_academico_id' => 1, 'anio' => 2025, 'periodo' => 1],
            ['periodo_academico_id' => 2, 'anio' => 2025, 'periodo' => 2],
            ['periodo_academico_id' => 3, 'anio' => 2026, 'periodo' => 1],
            ['periodo_academico_id' => 4, 'anio' => 2026, 'periodo' => 2],
            ['periodo_academico_id' => 5, 'anio' => 2027, 'periodo' => 1],
            ['periodo_academico_id' => 6, 'anio' => 2027, 'periodo' => 2],
        ];
        DB::table('tbl_periodos_academicos')->insert($periodosBase);

        $estadosBase = [
            [
                'estado_oferta_id' => 1,
                'nombre' => 'Inscripción Abierta',
                'descripcion' => 'El programa académico se encuentra abierto y disponible para inscripción de aspirantes.',
            ],
            [
                'estado_oferta_id' => 2,
                'nombre' => 'Inscripción Finalizada',
                'descripcion' => 'El periodo de inscripciones ha concluido o se ha cubierto el límite de cupos disponibles.',
            ],
            [
                'estado_oferta_id' => 3,
                'nombre' => 'Cancelada',
                'descripcion' => 'El programa fue cancelado por no alcanzar el punto de equilibrio / recaudación mínima requerida.',
            ],
        ];
        DB::table('tbl_estados_ofertas')->insert($estadosBase);

        // 5. Ajustar tabla tbl_ofertas_academicas
        Schema::table('tbl_ofertas_academicas', function (Blueprint $table) {
            $table->foreignId('tipo_inscripcion_id')
                ->nullable()
                ->after('categoria_id')
                ->constrained('tbl_tipos_inscripciones', 'tipo_inscripcion_id')
                ->restrictOnDelete();

            $table->foreignId('periodo_academico_id')
                ->nullable()
                ->after('precio_base')
                ->constrained('tbl_periodos_academicos', 'periodo_academico_id')
                ->restrictOnDelete();

            $table->foreignId('estado_oferta_id')
                ->nullable()
                ->after('cupo_maximo')
                ->constrained('tbl_estados_ofertas', 'estado_oferta_id')
                ->restrictOnDelete();

            $table->decimal('recaudacion_minima', 14, 2)->default(0.00)->after('precio_base');
            $table->text('imagen_url')->nullable()->after('url_pago');
        });

        // 6. Migrar datos existentes en tbl_ofertas_academicas
        if (Schema::hasColumn('tbl_ofertas_academicas', 'area')) {
            $ofertas = DB::table('tbl_ofertas_academicas')->get();
            foreach ($ofertas as $oferta) {
                // Tipo de inscripcion desde 'area'
                $tipoId = 1; // default Tecnología
                if (!empty($oferta->area)) {
                    $tipoMatch = DB::table('tbl_tipos_inscripciones')->where('nombre', 'ILIKE', trim($oferta->area))->first();
                    if ($tipoMatch) {
                        $tipoId = $tipoMatch->tipo_inscripcion_id;
                    } else {
                        $nuevoId = DB::table('tbl_tipos_inscripciones')->insertGetId(['nombre' => trim($oferta->area)]);
                        $tipoId = $nuevoId;
                    }
                }

                // Periodo académico
                $periodoId = 3; // default 2026-1
                if (!empty($oferta->periodo_academico) && preg_match('/^(\d{4})-(\d)$/', trim($oferta->periodo_academico), $matches)) {
                    $anio = (int) $matches[1];
                    $per = (int) $matches[2];
                    $periodoMatch = DB::table('tbl_periodos_academicos')->where('anio', $anio)->where('periodo', $per)->first();
                    if ($periodoMatch) {
                        $periodoId = $periodoMatch->periodo_academico_id;
                    }
                }

                // Estado oferta
                $estadoId = 1; // Inscripción Abierta
                if (!empty($oferta->estado)) {
                    $estadoStr = strtolower(trim($oferta->estado));
                    if (str_contains($estadoStr, 'finaliz') || str_contains($estadoStr, 'cerrad') || str_contains($estadoStr, 'inactiv')) {
                        $estadoId = 2;
                    } elseif (str_contains($estadoStr, 'cancel')) {
                        $estadoId = 3;
                    }
                }

                // Recaudacion minima calculada si existe minimo_inscritos y precio_base
                $recaudacionCalc = 0.00;
                if (!empty($oferta->minimo_inscritos) && !empty($oferta->precio_base)) {
                    $recaudacionCalc = (float) $oferta->minimo_inscritos * (float) $oferta->precio_base;
                }

                DB::table('tbl_ofertas_academicas')
                    ->where('oferta_academica_id', $oferta->oferta_academica_id)
                    ->update([
                        'tipo_inscripcion_id' => $tipoId,
                        'periodo_academico_id' => $periodoId,
                        'estado_oferta_id' => $estadoId,
                        'recaudacion_minima' => $recaudacionCalc,
                    ]);
            }
        }

        // 7. Hacer obligatorias las foreign keys tras la migración de datos
        Schema::table('tbl_ofertas_academicas', function (Blueprint $table) {
            $table->foreignId('tipo_inscripcion_id')->nullable(false)->change();
            $table->foreignId('periodo_academico_id')->nullable(false)->change();
            $table->foreignId('estado_oferta_id')->nullable(false)->change();
        });

        // 8. Eliminar columnas obsoletas
        Schema::table('tbl_ofertas_academicas', function (Blueprint $table) {
            if (Schema::hasColumn('tbl_ofertas_academicas', 'area')) {
                $table->dropColumn('area');
            }
            if (Schema::hasColumn('tbl_ofertas_academicas', 'periodo_academico')) {
                $table->dropColumn('periodo_academico');
            }
            if (Schema::hasColumn('tbl_ofertas_academicas', 'estado')) {
                $table->dropIndex('idx_ofertas_estado');
                $table->dropColumn('estado');
            }
        });

        // Índices de optimización
        Schema::table('tbl_ofertas_academicas', function (Blueprint $table) {
            $table->index('tipo_inscripcion_id', 'idx_ofertas_tipo_inscripcion_id');
            $table->index('periodo_academico_id', 'idx_ofertas_periodo_academico_id');
            $table->index('estado_oferta_id', 'idx_ofertas_estado_oferta_id');
        });
    }

    public function down(): void
    {
        Schema::table('tbl_ofertas_academicas', function (Blueprint $table) {
            $table->string('area')->default('General');
            $table->string('periodo_academico')->default('2026-1');
            $table->string('estado')->default('activo');

            $table->dropForeign(['tipo_inscripcion_id']);
            $table->dropForeign(['periodo_academico_id']);
            $table->dropForeign(['estado_oferta_id']);

            $table->dropColumn([
                'tipo_inscripcion_id',
                'periodo_academico_id',
                'estado_oferta_id',
                'recaudacion_minima',
                'imagen_url',
            ]);
        });

        Schema::dropIfExists('tbl_estados_ofertas');
        Schema::dropIfExists('tbl_periodos_academicos');
        Schema::dropIfExists('tbl_tipos_inscripciones');
    }
};
