<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CuotaInscripcion extends Model
{
    protected $table = 'tbl_cuotas_inscripcion';
    protected $primaryKey = 'cuota_id';
    public $timestamps = false;

    protected $fillable = [
        'liquidacion_id',
        'numero_cuota',
        'valor_esperado',
        'valor_reportado',
        'valor_confirmado',
        'estado_pago',
        'fecha_vencimiento',
        'comprobante_documento_id',
        'confirmado_por',
        'confirmado_en'
    ];

    protected $casts = [
        'numero_cuota' => 'integer',
        'valor_esperado' => 'decimal:2',
        'valor_reportado' => 'decimal:2',
        'valor_confirmado' => 'decimal:2',
        'fecha_vencimiento' => 'date',
        'confirmado_en' => 'datetime',
    ];

    public function liquidacion(): BelongsTo
    {
        return $this->belongsTo(LiquidacionInscripcion::class, 'liquidacion_id', 'liquidacion_id');
    }

    public function comprobanteDocumento(): BelongsTo
    {
        return $this->belongsTo(DocumentoInscripcion::class, 'comprobante_documento_id', 'documento_inscripcion_id');
    }

    public function confirmadoPorUsuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'confirmado_por', 'usuario_id');
    }
}
