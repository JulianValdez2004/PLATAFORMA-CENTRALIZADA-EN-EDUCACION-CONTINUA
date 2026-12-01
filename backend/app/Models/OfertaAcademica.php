<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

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
        'dinero_recaudado',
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
     * Sincroniza a "Inscripción Finalizada" las ofertas abiertas cuya fecha límite de inscripciones ya venció.
     */
    public static function sincronizarEstadosVencidos(): int
    {
        return static::where('estado_oferta_id', EstadoOferta::INSCRIPCION_ABIERTA)
            ->whereNotNull('fecha_cierre_inscripciones')
            ->whereDate('fecha_cierre_inscripciones', '<', now()->toDateString())
            ->update(['estado_oferta_id' => EstadoOferta::INSCRIPCION_FINALIZADA]);
    }

    /**
     * Determina si la oferta académica tiene inscripciones abiertas vigentes.
     */
    public function estaInscripcionAbierta(): bool
    {
        if ((int) $this->estado_oferta_id !== EstadoOferta::INSCRIPCION_ABIERTA) {
            return false;
        }

        if ($this->fecha_cierre_inscripciones) {
            $cierre = Carbon::parse($this->fecha_cierre_inscripciones)->endOfDay();
            if ($cierre->isPast()) {
                return false;
            }
        }

        return true;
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
        $individuales = 0;
        if (array_key_exists('inscritos_confirmados', $this->attributes)) {
            $individuales = (int) $this->attributes['inscritos_confirmados'];
        } elseif ($this->relationLoaded('inscripciones')) {
            $individuales = $this->inscripciones->count();
        } else {
            $individuales = $this->inscripciones()->count();
        }

        $empresas = 0;
        if (array_key_exists('empresas_inscritos_sum', $this->attributes)) {
            $empresas = (int) $this->attributes['empresas_inscritos_sum'];
        } elseif (Schema::hasTable('tbl_inscripciones_empresas')) {
            if ($this->relationLoaded('inscripcionesEmpresas')) {
                $empresas = (int) $this->inscripcionesEmpresas->sum('cantidad_inscritos');
            } else {
                $empresas = (int) $this->inscripcionesEmpresas()->sum('cantidad_inscritos');
            }
        }

        return $individuales + $empresas;
    }

    /**
     * Suma de los montos validados (valor_confirmado) en inscripciones aceptadas/aprobadas + inscripciones de empresas.
     */
    public function getDineroRecaudadoAttribute(): float
    {
        if (array_key_exists('dinero_recaudado', $this->attributes)) {
            return (float) $this->attributes['dinero_recaudado'];
        }

        $total = DB::table('tbl_cuotas_inscripcion as c')
            ->join('tbl_liquidaciones_inscripcion as l', 'l.liquidacion_id', '=', 'c.liquidacion_id')
            ->join('tbl_inscripciones as i', 'i.inscripcion_id', '=', 'l.inscripcion_id')
            ->where('i.oferta_academica_id', $this->oferta_academica_id)
            ->whereIn(DB::raw('LOWER(i.estado_inscripcion)'), ['aprobada', 'aceptada', 'pagada', 'confirmada'])
            ->where('c.estado_pago', 'pagada')
            ->whereNotNull('c.valor_confirmado')
            ->sum('c.valor_confirmado');

        $empresasTotal = Schema::hasTable('tbl_inscripciones_empresas')
            ? (float) $this->inscripcionesEmpresas()->sum('monto_total')
            : 0.0;

        return round((float) $total + $empresasTotal, 2);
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

    public function inscripcionesEmpresas(): HasMany
    {
        return $this->hasMany(InscripcionEmpresa::class, 'oferta_academica_id', 'oferta_academica_id');
    }
}
