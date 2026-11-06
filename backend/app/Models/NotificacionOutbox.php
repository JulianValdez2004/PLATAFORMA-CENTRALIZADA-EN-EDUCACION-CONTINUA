<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotificacionOutbox extends Model
{
    protected $table = 'tbl_notificaciones_outbox';
    protected $primaryKey = 'outbox_id';
    public $timestamps = false;

    protected $fillable = [
        'usuario_destinatario_id',
        'destinatario',
        'tipo',
        'payload',
        'clave_idempotencia',
        'estado',
        'intentos',
        'proximo_intento_en',
        'token_bloqueo',
        'bloqueado_hasta',
        'ultimo_error',
        'creado_en',
        'enviado_en'
    ];

    protected $casts = [
        'payload' => 'array',
        'intentos' => 'integer',
        'proximo_intento_en' => 'datetime',
        'bloqueado_hasta' => 'datetime',
        'creado_en' => 'datetime',
        'enviado_en' => 'datetime',
    ];

    public function destinatarioUsuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_destinatario_id', 'usuario_id');
    }
}
