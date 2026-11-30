<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NotificacionSistema extends Model
{
    protected $table = 'tbl_notificaciones_sistema';
    protected $primaryKey = 'notificacion_id';
    public $timestamps = false;

    protected $fillable = [
        'usuario_id',
        'rol_destino',
        'modulo_permiso',
        'tipo',
        'titulo',
        'mensaje',
        'ruta_destino',
        'clave_unica',
        'leida',
        'creado_en',
    ];

    protected $casts = [
        'leida' => 'boolean',
        'creado_en' => 'datetime',
    ];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id', 'usuario_id');
    }

    public function lecturas(): HasMany
    {
        return $this->hasMany(NotificacionLectura::class, 'notificacion_id', 'notificacion_id');
    }
}
