<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IntentoAcceso extends Model
{
    protected $table = 'tbl_intentos_acceso';
    protected $primaryKey = 'intento_id';
    public $timestamps = false;

    protected $fillable = [
        'identificador',
        'usuario_id',
        'intentos_fallidos',
        'bloqueado_hasta',
        'ultimo_intento',
    ];

    protected $casts = [
        'intentos_fallidos' => 'integer',
        'bloqueado_hasta' => 'datetime',
        'ultimo_intento' => 'datetime',
    ];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id', 'usuario_id');
    }

    /**
     * Sincroniza el identificador único del usuario en tbl_intentos_acceso y opcionalmente reinicia los fallos.
     */
    public static function sincronizarUsuario(Usuario $usuario, bool $reiniciarIntentos = false): void
    {
        $correoNorm = strtolower(trim($usuario->correo ?? ''));
        $registro = self::where('usuario_id', $usuario->usuario_id)->first();

        if ($registro) {
            if ($correoNorm !== '' && $registro->identificador !== $correoNorm) {
                self::where('identificador', $correoNorm)
                    ->where('intento_id', '!=', $registro->intento_id)
                    ->whereNull('usuario_id')
                    ->delete();
                $registro->identificador = $correoNorm;
            }
            if ($reiniciarIntentos) {
                $registro->intentos_fallidos = 0;
                $registro->bloqueado_hasta = null;
            }
            $registro->save();
            return;
        }

        if ($reiniciarIntentos && $correoNorm !== '') {
            self::where('identificador', $correoNorm)
                ->orWhere('identificador', strtolower(trim($usuario->nombre_usuario ?? '')))
                ->update([
                    'intentos_fallidos' => 0,
                    'bloqueado_hasta' => null,
                ]);
        }
    }
}
