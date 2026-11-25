<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OfertaGasto extends Model
{
    use HasFactory;

    protected $table = 'tbl_oferta_gastos';
    protected $primaryKey = 'gasto_id';
    public $timestamps = true;

    protected $fillable = [
        'oferta_academica_id',
        'concepto',
        'valor',
        'observaciones',
    ];

    protected $casts = [
        'valor' => 'decimal:2',
    ];

    public function oferta(): BelongsTo
    {
        return $this->belongsTo(OfertaAcademica::class, 'oferta_academica_id', 'oferta_academica_id');
    }
}
