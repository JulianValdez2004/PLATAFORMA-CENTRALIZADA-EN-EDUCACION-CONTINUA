<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TipoAspirante extends Model
{
    protected $table = 'tbl_tipos_aspirantes';
    protected $primaryKey = 'tipo_aspirante_id';
    public $timestamps = false;

    protected $fillable = ['nombre'];

    public function aspirantes(): HasMany
    {
        return $this->hasMany(Aspirante::class, 'tipo_aspirante_id', 'tipo_aspirante_id');
    }

    public function descuentos(): HasMany
    {
        return $this->hasMany(Descuento::class, 'tipo_aspirante_id', 'tipo_aspirante_id');
    }
}
