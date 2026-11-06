<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LiquidacionInscripcion extends Model
{
    protected $table = 'tbl_liquidaciones_inscripcion';
    protected $primaryKey = 'liquidacion_id';
    public $timestamps = false;

    protected $fillable = [
        'inscripcion_id',
        'descuento_id',
        'valor_base',
        'porcentaje_aplicado',
        'valor_descuento',
        'total_a_pagar',
        'modalidad_pago',
        'creado_en'
    ];

    protected $casts = [
        'valor_base' => 'decimal:2',
        'porcentaje_aplicado' => 'decimal:2',
        'valor_descuento' => 'decimal:2',
        'total_a_pagar' => 'decimal:2',
        'creado_en' => 'datetime',
    ];

    public function inscripcion(): BelongsTo
    {
        return $this->belongsTo(Inscripcion::class, 'inscripcion_id', 'inscripcion_id');
    }

    public function descuento(): BelongsTo
    {
        return $this->belongsTo(Descuento::class, 'descuento_id', 'descuento_id');
    }

    public function cuotas(): HasMany
    {
        return $this->hasMany(CuotaInscripcion::class, 'liquidacion_id', 'liquidacion_id');
    }
}
