<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InformacionLaboral extends Model
{
    protected $table = 'tbl_informacion_laboral';
    protected $primaryKey = 'info_laboral_id';
    public $timestamps = false;

    protected $fillable = [
        'aspirante_id',
        'empresa',
        'profesion',
    ];

    public function aspirante(): BelongsTo
    {
        return $this->belongsTo(Aspirante::class, 'aspirante_id', 'aspirante_id');
    }
}
