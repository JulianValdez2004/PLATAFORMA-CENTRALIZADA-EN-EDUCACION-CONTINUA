<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InformacionEscolar extends Model
{
    protected $table = 'tbl_informacion_escolar';
    protected $primaryKey = 'info_escolar_id';
    public $timestamps = false;

    protected $fillable = [
        'aspirante_id',
        'colegio',
        'grado',
    ];

    public function aspirante(): BelongsTo
    {
        return $this->belongsTo(Aspirante::class, 'aspirante_id', 'aspirante_id');
    }
}
