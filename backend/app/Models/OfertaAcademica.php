<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class OfertaAcademica extends Model
{
    protected $table = 'tbl_ofertas_academicas';
    protected $primaryKey = 'oferta_academica_id';
    public $timestamps = false;

    protected $fillable = [
        'categoria_id',
        'nombre',
        'descripcion',
        'modalidad',
        'area',
        'intensidad_horaria',
        'precio_base',
        'periodo_academico',
        'fecha_apertura',
        'fecha_cierre_inscripciones',
        'fecha_inicio',
        'fecha_fin',
        'minimo_inscritos',
        'cupo_maximo',
        'estado',
        'url_pago',
        'creado_en'
    ];

    protected $casts = [
        'precio_base' => 'decimal:2',
        'intensidad_horaria' => 'integer',
        'minimo_inscritos' => 'integer',
        'cupo_maximo' => 'integer',
        'fecha_apertura' => 'date',
        'fecha_cierre_inscripciones' => 'date',
        'fecha_inicio' => 'date',
        'fecha_fin' => 'date',
        'creado_en' => 'datetime'
    ];

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(CategoriaOferta::class, 'categoria_id', 'categoria_id');
    }

    public function docentes(): BelongsToMany
    {
        return $this->belongsToMany(Docente::class, 'tbl_oferta_docentes', 'oferta_academica_id', 'docente_id')
                    ->withPivot('oferta_docente_id', 'valor_honorarios');
    }

    public function inscripciones(): HasMany
    {
        return $this->hasMany(Inscripcion::class, 'oferta_academica_id', 'oferta_academica_id');
    }
}
