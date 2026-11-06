<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TipoDocumentoIdentidad extends Model
{
    protected $table = 'tbl_tipos_documento_identidad';
    protected $primaryKey = 'tipo_documento_id';
    public $timestamps = false;

    protected $fillable = ['nombre'];

    public function aspirantes(): HasMany
    {
        return $this->hasMany(Aspirante::class, 'tipo_documento_id', 'tipo_documento_id');
    }
}
