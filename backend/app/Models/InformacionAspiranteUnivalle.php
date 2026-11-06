<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InformacionAspiranteUnivalle extends Model
{
    protected $table = 'tbl_informacion_aspirante_univalle';
    protected $primaryKey = 'info_univalle_id';
    public $timestamps = false;

    protected $fillable = [
        'aspirante_id',
        'carrera_id',
    ];

    public function aspirante(): BelongsTo
    {
        return $this->belongsTo(Aspirante::class, 'aspirante_id', 'aspirante_id');
    }

    public function carrera(): BelongsTo
    {
        return $this->belongsTo(CarreraUnivalle::class, 'carrera_id', 'carrera_id');
    }
}
