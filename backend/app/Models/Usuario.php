<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Usuario extends Authenticatable
{
    use HasApiTokens;

    protected $table = 'usuarios';
    protected $primaryKey = 'usuario_id';
    public $timestamps = false;

    protected $fillable = [
        'rol_id',
        'nombre_usuario',
        'correo',
        'password_hash',
        'estado_cuenta',
        'creado_en'
    ];

    protected $hidden = ['password_hash'];

    public function getAuthPassword(): string
    {
        return $this->password_hash;
    }

    public function intentoAcceso(): HasOne
    {
        return $this->hasOne(IntentoAcceso::class, 'usuario_id', 'usuario_id');
    }

    public function rol(): BelongsTo
    {
        return $this->belongsTo(Rol::class, 'rol_id', 'rol_id');
    }

    public function aspirante(): HasOne
    {
        return $this->hasOne(Aspirante::class, 'usuario_id', 'usuario_id');
    }

    public function administrador(): HasOne
    {
        return $this->hasOne(Administrador::class, 'usuario_id', 'usuario_id');
    }

    public function monitor(): HasOne
    {
        return $this->hasOne(Monitor::class, 'usuario_id', 'usuario_id');
    }

    public function revisionesRealizadas(): HasMany
    {
        return $this->hasMany(RevisionInscripcion::class, 'usuario_revisor_id', 'usuario_id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(LogAdministrativo::class, 'usuario_id', 'usuario_id');
    }
}
