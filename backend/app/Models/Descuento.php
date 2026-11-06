<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Descuento extends Model
{
    protected $table = 'tbl_descuentos';
    protected $primaryKey = 'descuento_id';
    public $timestamps = false;

    protected $fillable = [
        'tipo_aspirante_id',
        'nombre',
        'porcentaje',
        'activo'
    ];

    protected $casts = [
        'porcentaje' => 'decimal:2',
        'activo' => 'boolean',
    ];

    public function tipoAspirante(): BelongsTo
    {
        return $this->belongsTo(TipoAspirante::class, 'tipo_aspirante_id', 'tipo_aspirante_id');
    }

    public function liquidaciones(): HasMany
    {
        return $this->hasMany(LiquidacionInscripcion::class, 'descuento_id', 'descuento_id');
    }
}
