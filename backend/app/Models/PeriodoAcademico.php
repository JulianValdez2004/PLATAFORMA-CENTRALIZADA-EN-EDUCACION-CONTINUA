<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PeriodoAcademico extends Model
{
    protected $table = 'tbl_periodos_academicos';
    protected $primaryKey = 'periodo_academico_id';
    public $timestamps = false;

    protected $fillable = [
        'anio',
        'periodo',
    ];

    protected $casts = [
        'anio' => 'integer',
        'periodo' => 'integer',
    ];

    protected $appends = [
        'codigo',
    ];

    public function getCodigoAttribute(): string
    {
        return "{$this->anio}-{$this->periodo}";
    }

    public function ofertas(): HasMany
    {
        return $this->hasMany(OfertaAcademica::class, 'periodo_academico_id', 'periodo_academico_id');
    }
}
