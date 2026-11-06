<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CategoriaOferta extends Model
{
    protected $table = 'tbl_categorias_ofertas';
    protected $primaryKey = 'categoria_id';
    public $timestamps = false;

    protected $fillable = [
        'nombre',
        'descripcion',
    ];

    public function ofertas(): HasMany
    {
        return $this->hasMany(OfertaAcademica::class, 'categoria_id', 'categoria_id');
    }
}
