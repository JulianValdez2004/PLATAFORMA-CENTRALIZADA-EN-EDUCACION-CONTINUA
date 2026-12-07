<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CarreraUnivalle extends Model
{
    protected $table = 'tbl_carreras_univalle';
    protected $primaryKey = 'carrera_id';
    public $timestamps = false;

    protected $fillable = [
        'codigo',
        'nombre',
    ];

    public function scopeOrdenadas($query)
    {
        return $query->orderByRaw("CASE WHEN codigo = '0000' THEN 0 ELSE 1 END, nombre ASC");
    }

    public function aspirantesUnivalle(): HasMany
    {
        return $this->hasMany(InformacionAspiranteUnivalle::class, 'carrera_id', 'carrera_id');
    }
}
