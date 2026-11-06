<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RevisionInscripcion extends Model
{
    protected $table = 'tbl_revisiones_inscripcion';
    protected $primaryKey = 'revision_id';
    public $timestamps = false;

    protected $fillable = [
        'inscripcion_id',
        'usuario_revisor_id',
        'estado_resultante',
        'observacion_general',
        'fecha_revision'
    ];

    protected $casts = [
        'fecha_revision' => 'datetime',
    ];

    public function inscripcion(): BelongsTo
    {
        return $this->belongsTo(Inscripcion::class, 'inscripcion_id', 'inscripcion_id');
    }

    public function revisor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_revisor_id', 'usuario_id');
    }
}
