<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlantillaDocumento extends Model
{
    protected $table = 'tbl_plantillas_documentos';
    protected $primaryKey = 'plantilla_documento_id';
    public $timestamps = false;

    protected $fillable = [
        'nombre',
        'tipo_soporte',
        'descripcion',
        'ruta_drive_id',
        'url_drive_vista',
        'nombre_archivo_original',
        'mime_type',
        'tamanio_bytes',
        'es_obligatorio',
        'solo_menor_edad',
        'activo',
        'subido_por',
        'creado_en',
        'actualizado_en',
    ];

    protected $casts = [
        'es_obligatorio' => 'boolean',
        'solo_menor_edad' => 'boolean',
        'activo' => 'boolean',
        'tamanio_bytes' => 'integer',
        'creado_en' => 'datetime',
        'actualizado_en' => 'datetime',
    ];

    public function subidoPorUsuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'subido_por', 'usuario_id');
    }
}
