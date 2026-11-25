<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Docente extends Model
{
    use HasFactory;

    protected $table = 'tbl_docentes';
    protected $primaryKey = 'docente_id';
    public $timestamps = true;

    protected $fillable = [
        'numero_documento',
        'nombres_apellidos',
        'correo',
        'telefono',
        'valor_hora_base',
        'estado',
        'area_especialidad',
    ];

    protected $casts = [
        'valor_hora_base' => 'decimal:2',
    ];

    public function ofertas(): BelongsToMany
    {
        return $this->belongsToMany(OfertaAcademica::class, 'tbl_oferta_docentes', 'docente_id', 'oferta_academica_id')
                    ->withPivot('oferta_docente_id', 'area_materia', 'horas_asignadas', 'valor_hora', 'valor_honorarios');
    }
}
