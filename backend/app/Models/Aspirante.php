<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Aspirante extends Model
{
    protected $table = 'tbl_aspirantes';
    protected $primaryKey = 'aspirante_id';
    public $timestamps = false;

    protected $fillable = [
        'usuario_id',
        'tipo_aspirante_id',
        'tipo_documento_id',
        'numero_documento',
        'nombres',
        'apellidos',
        'fecha_nacimiento',
        'ciudad',
        'telefono',
        'direccion',
        'genero'
    ];

    protected $casts = [
        'fecha_nacimiento' => 'date',
    ];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id', 'usuario_id');
    }

    public function tipoAspirante(): BelongsTo
    {
        return $this->belongsTo(TipoAspirante::class, 'tipo_aspirante_id', 'tipo_aspirante_id');
    }

    public function tipoDocumento(): BelongsTo
    {
        return $this->belongsTo(TipoDocumentoIdentidad::class, 'tipo_documento_id', 'tipo_documento_id');
    }

    public function acudientes(): HasMany
    {
        return $this->hasMany(Acudiente::class, 'aspirante_id', 'aspirante_id');
    }

    public function informacionLaboral(): HasOne
    {
        return $this->hasOne(InformacionLaboral::class, 'aspirante_id', 'aspirante_id');
    }

    public function informacionEscolar(): HasOne
    {
        return $this->hasOne(InformacionEscolar::class, 'aspirante_id', 'aspirante_id');
    }

    public function informacionUnivalle(): HasOne
    {
        return $this->hasOne(InformacionAspiranteUnivalle::class, 'aspirante_id', 'aspirante_id');
    }

    public function inscripciones(): HasMany
    {
        return $this->hasMany(Inscripcion::class, 'aspirante_id', 'aspirante_id');
    }
}
