<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DocumentoInscripcion extends Model
{
    protected $table = 'tbl_documentos_inscripcion';
    protected $primaryKey = 'documento_inscripcion_id';
    public $timestamps = false;

    protected $fillable = [
        'inscripcion_id',
        'tipo_soporte',
        'ruta_relativa',
        'version',
        'es_actual',
        'estado',
        'cargado_en',
        'revisado_por',
        'revisado_en'
    ];

    protected $casts = [
        'version' => 'integer',
        'es_actual' => 'boolean',
        'cargado_en' => 'datetime',
        'revisado_en' => 'datetime',
    ];

    public function inscripcion(): BelongsTo
    {
        return $this->belongsTo(Inscripcion::class, 'inscripcion_id', 'inscripcion_id');
    }

    public function revisadoPorUsuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'revisado_por', 'usuario_id');
    }

    public function cuotasComoComprobante(): HasMany
    {
        return $this->hasMany(CuotaInscripcion::class, 'comprobante_documento_id', 'documento_inscripcion_id');
    }
}
