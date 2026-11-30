<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotificacionLectura extends Model
{
    protected $table = 'tbl_notificaciones_lecturas';
    public $timestamps = false;

    protected $fillable = [
        'notificacion_id',
        'usuario_id',
        'leida_en',
    ];

    protected $casts = [
        'leida_en' => 'datetime',
    ];

    public function notificacion(): BelongsTo
    {
        return $this->belongsTo(NotificacionSistema::class, 'notificacion_id', 'notificacion_id');
    }
}
