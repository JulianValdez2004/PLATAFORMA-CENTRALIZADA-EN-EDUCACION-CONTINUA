<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InscripcionEmpresa extends Model
{
    protected $table = 'tbl_inscripciones_empresas';
    protected $primaryKey = 'inscripcion_empresa_id';
    public $timestamps = false;

    protected $fillable = [
        'oferta_academica_id',
        'nit',
        'nombre_empresa',
        'departamento',
        'ciudad',
        'direccion',
        'nombre_contacto',
        'correo_contacto',
        'telefono_contacto',
        'cantidad_inscritos',
        'monto_total',
        'archivo_ruta',
        'archivo_nombre',
        'observaciones',
        'registrado_por',
        'creado_en',
    ];

    protected $casts = [
        'oferta_academica_id' => 'integer',
        'cantidad_inscritos' => 'integer',
        'monto_total' => 'decimal:2',
        'creado_en' => 'datetime',
    ];

    public function ofertaAcademica(): BelongsTo
    {
        return $this->belongsTo(OfertaAcademica::class, 'oferta_academica_id', 'oferta_academica_id');
    }

    public function registradoPor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'registrado_por', 'usuario_id');
    }
}
