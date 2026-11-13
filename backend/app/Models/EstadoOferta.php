<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EstadoOferta extends Model
{
    protected $table = 'tbl_estados_ofertas';
    protected $primaryKey = 'estado_oferta_id';
    public $timestamps = false;

    public const INSCRIPCION_ABIERTA = 1;
    public const INSCRIPCION_FINALIZADA = 2;
    public const CANCELADA = 3;

    protected $fillable = [
        'nombre',
        'descripcion',
    ];

    public function ofertas(): HasMany
    {
        return $this->hasMany(OfertaAcademica::class, 'estado_oferta_id', 'estado_oferta_id');
    }
}
