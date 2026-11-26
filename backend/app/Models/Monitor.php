<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Monitor extends Model
{
    protected $table = 'tbl_monitores';
    protected $primaryKey = 'monitor_id';
    public $timestamps = false;

    protected $fillable = [
        'usuario_id',
        'nombres',
        'apellidos',
        'es_estudiante',
        'codigo_estudiante',
        'carrera_id',
        'carrera',
        'numero_telefono',
        'semestre_actual',
        'permisos',
        'creado_en',
    ];

    protected $casts = [
        'es_estudiante' => 'boolean',
        'semestre_actual' => 'integer',
        'permisos' => 'array',
    ];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id', 'usuario_id');
    }

    public function carreraUnivalle(): BelongsTo
    {
        return $this->belongsTo(CarreraUnivalle::class, 'carrera_id', 'carrera_id');
    }
}
