<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LogAdministrativo extends Model
{
    protected $table = 'tbl_logs_administrativos';
    protected $primaryKey = 'log_id';
    public $timestamps = false;

    protected $fillable = [
        'usuario_id',
        'nombre_usuario',
        'rol_al_actuar',
        'accion',
        'fecha',
        'inscripcion_id',
        'oferta_academica_id',
        'entidad_afectada',
        'identificador_entidad',
        'detalle'
    ];

    protected $casts = [
        'fecha' => 'datetime',
        'detalle' => 'array',
    ];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id', 'usuario_id');
    }

    public function inscripcion(): BelongsTo
    {
        return $this->belongsTo(Inscripcion::class, 'inscripcion_id', 'inscripcion_id');
    }

    public function ofertaAcademica(): BelongsTo
    {
        return $this->belongsTo(OfertaAcademica::class, 'oferta_academica_id', 'oferta_academica_id');
    }
}
