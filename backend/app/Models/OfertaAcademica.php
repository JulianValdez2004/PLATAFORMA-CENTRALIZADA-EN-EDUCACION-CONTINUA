<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class OfertaAcademica extends Model
{
    protected $table = 'tbl_ofertas_academicas';
    protected $primaryKey = 'oferta_academica_id';
    public $timestamps = false;

    protected $fillable = [
        'categoria_id',
        'tipo_inscripcion_id',
        'nombre',
        'descripcion',
        'modalidad',
        'intensidad_horaria',
        'precio_base',
        'permite_cuotas',
        'max_cuotas',
        'recaudacion_minima',
        'periodo_academico_id',
        'fecha_apertura',
        'fecha_cierre_inscripciones',
        'fecha_inicio',
        'fecha_fin',
        'minimo_inscritos',
        'cupo_maximo',
        'estado_oferta_id',
        'url_pago',
        'imagen_url',
        'creado_en'
    ];

    protected $casts = [
        'precio_base' => 'decimal:2',
        'permite_cuotas' => 'boolean',
        'max_cuotas' => 'integer',
        'recaudacion_minima' => 'decimal:2',
        'intensidad_horaria' => 'integer',
        'minimo_inscritos' => 'integer',
        'cupo_maximo' => 'integer',
        'tipo_inscripcion_id' => 'integer',
        'periodo_academico_id' => 'integer',
        'estado_oferta_id' => 'integer',
        'fecha_apertura' => 'date:Y-m-d',
        'fecha_cierre_inscripciones' => 'date:Y-m-d',
        'fecha_inicio' => 'date:Y-m-d',
        'fecha_fin' => 'date:Y-m-d',
        'creado_en' => 'datetime'
    ];

    protected $appends = [
        'area',
        'periodo_academico',
        'estado',
        'inscritos_confirmados',
    ];

    protected static function booted(): void
    {
        static::created(function (OfertaAcademica $oferta) {
            try {
                $periodo = $oferta->periodoAcademico()->first();
                $codigoPeriodo = $periodo ? $periodo->codigo : '2026-1';
                app(\App\Services\GoogleDriveService::class)->obtenerOCrearCarpetaOferta($codigoPeriodo, $oferta->nombre);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning("Drive: No se pudo auto-crear carpeta para oferta {$oferta->nombre}: " . $e->getMessage());
            }
        });
    }

    /**
     * Calcula automáticamente el número mínimo de inscritos requerido para alcanzar la recaudación mínima.
     * Fórmula: ceil(recaudacion_minima / precio_base)
     */
    public static function calcularMinimoInscritos(float $recaudacionMinima, float $precioBase): int
    {
        if ($precioBase <= 0 || $recaudacionMinima <= 0) {
            return 0;
        }

        return (int) ceil($recaudacionMinima / $precioBase);
    }

    /**
     * Accesor de retrocompatibilidad para 'area' (obtiene el nombre de tipoInscripcion).
     */
    public function getAreaAttribute(): ?string
    {
        $relation = $this->relationLoaded('tipoInscripcion')
            ? $this->getRelation('tipoInscripcion')
            : $this->tipoInscripcion()->first();

        return $relation?->nombre;
    }

    /**
     * Accesor de retrocompatibilidad para 'periodo_academico' (formato YYYY-P).
     */
    public function getPeriodoAcademicoAttribute(): ?string
    {
        $relation = $this->relationLoaded('periodoAcademico')
            ? $this->getRelation('periodoAcademico')
            : $this->periodoAcademico()->first();

        return $relation?->codigo;
    }

    /**
     * Accesor de retrocompatibilidad para 'estado' (obtiene el nombre del estado).
     */
    public function getEstadoAttribute(): ?string
    {
        $relation = $this->relationLoaded('estadoOferta')
            ? $this->getRelation('estadoOferta')
            : $this->estadoOferta()->first();

        return $relation?->nombre;
    }

    /**
     * Cantidad de inscritos confirmados en la oferta académica.
     */
    public function getInscritosConfirmadosAttribute(): int
    {
        if (array_key_exists('inscritos_confirmados', $this->attributes)) {
            return (int) $this->attributes['inscritos_confirmados'];
        }

        if ($this->relationLoaded('inscripciones')) {
            return $this->inscripciones->count();
        }

        return $this->inscripciones()->count();
    }

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(CategoriaOferta::class, 'categoria_id', 'categoria_id');
    }

    public function tipoInscripcion(): BelongsTo
    {
        return $this->belongsTo(TipoInscripcion::class, 'tipo_inscripcion_id', 'tipo_inscripcion_id');
    }

    public function periodoAcademico(): BelongsTo
    {
        return $this->belongsTo(PeriodoAcademico::class, 'periodo_academico_id', 'periodo_academico_id');
    }

    public function estadoOferta(): BelongsTo
    {
        return $this->belongsTo(EstadoOferta::class, 'estado_oferta_id', 'estado_oferta_id');
    }

    public function docentes(): BelongsToMany
    {
        return $this->belongsToMany(Docente::class, 'tbl_oferta_docentes', 'oferta_academica_id', 'docente_id')
                    ->withPivot('oferta_docente_id', 'area_materia', 'horas_asignadas', 'valor_hora', 'valor_honorarios');
    }

    public function gastos(): HasMany
    {
        return $this->hasMany(OfertaGasto::class, 'oferta_academica_id', 'oferta_academica_id');
    }

    public function inscripciones(): HasMany
    {
        return $this->hasMany(Inscripcion::class, 'oferta_academica_id', 'oferta_academica_id');
    }
}
