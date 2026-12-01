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
        'estado',
        'observacion',
    ];

    protected $casts = [
        'observacion' => 'string',
    ];

    protected $appends = [
        'url_drive_vista',
    ];

    public function getUrlDriveVistaAttribute(): ?string
    {
        if (!$this->ruta_relativa) {
            return null;
        }
        if (str_starts_with($this->ruta_relativa, 'http')) {
            return $this->ruta_relativa;
        }
        if (env('FILESYSTEM_REPOSITORIO_DRIVER', 'local') === 'local') {
            return url('/api/archivos/descargar?path=' . urlencode($this->ruta_relativa));
        }
        return "https://drive.google.com/file/d/{$this->ruta_relativa}/view";
    }

    public function inscripcion(): BelongsTo
    {
        return $this->belongsTo(Inscripcion::class, 'inscripcion_id', 'inscripcion_id');
    }

    public function cuotasComoComprobante(): HasMany
    {
        return $this->hasMany(CuotaInscripcion::class, 'comprobante_documento_id', 'documento_inscripcion_id');
    }
}
