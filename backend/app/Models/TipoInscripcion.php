<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TipoInscripcion extends Model
{
    protected $table = 'tbl_tipos_inscripciones';
    protected $primaryKey = 'tipo_inscripcion_id';
    public $timestamps = false;

    protected $fillable = [
        'nombre',
        'descripcion',
        'icono',
        'color',
        'activo',
    ];

    protected $casts = [
        'activo' => 'boolean',
    ];

    public function ofertas(): HasMany
    {
        return $this->hasMany(OfertaAcademica::class, 'tipo_inscripcion_id', 'tipo_inscripcion_id');
    }
}
