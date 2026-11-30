<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Inscripcion extends Model
{
    protected $table = 'tbl_inscripciones';
    protected $primaryKey = 'inscripcion_id';
    public $timestamps = false;

    protected $fillable = [
        'aspirante_id',
        'oferta_academica_id',
        'estado_inscripcion',
        'monto_devolucion',
        'estado_devolucion',
        'devolucion_observacion',
        'devolucion_completada_en',
        'devolucion_completada_por',
        'fecha_inscripcion',
        'aceptado_por',
        'aceptado_en'
    ];

    protected $casts = [
        'monto_devolucion' => 'decimal:2',
        'devolucion_completada_en' => 'datetime',
        'fecha_inscripcion' => 'datetime',
        'aceptado_en' => 'datetime',
    ];

    public function aspirante(): BelongsTo
    {
        return $this->belongsTo(Aspirante::class, 'aspirante_id', 'aspirante_id');
    }

    public function ofertaAcademica(): BelongsTo
    {
        return $this->belongsTo(OfertaAcademica::class, 'oferta_academica_id', 'oferta_academica_id');
    }

    public function oferta(): BelongsTo
    {
        return $this->ofertaAcademica();
    }

    public function aceptadoPorUsuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'aceptado_por', 'usuario_id');
    }

    public function devolucionCompletadaPor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'devolucion_completada_por', 'usuario_id');
    }

    public function documentos(): HasMany
    {
        return $this->hasMany(DocumentoInscripcion::class, 'inscripcion_id', 'inscripcion_id');
    }

    public function revisiones(): HasMany
    {
        return $this->hasMany(RevisionInscripcion::class, 'inscripcion_id', 'inscripcion_id');
    }

    public function liquidacion(): HasOne
    {
        return $this->hasOne(LiquidacionInscripcion::class, 'inscripcion_id', 'inscripcion_id');
    }
}
