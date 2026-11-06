<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Acudiente extends Model
{
    protected $table = 'tbl_acudientes';
    protected $primaryKey = 'acudiente_id';
    public $timestamps = false;

    protected $fillable = [
        'aspirante_id',
        'numero_documento',
        'nombres',
        'apellidos',
        'correo',
        'telefono',
    ];

    public function aspirante(): BelongsTo
    {
        return $this->belongsTo(Aspirante::class, 'aspirante_id', 'aspirante_id');
    }
}
