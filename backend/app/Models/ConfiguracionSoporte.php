<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConfiguracionSoporte extends Model
{
    protected $table = 'tbl_configuracion_soporte';
    protected $primaryKey = 'configuracion_id';
    public $timestamps = false;

    protected $fillable = [
        'titulo',
        'descripcion',
        'direccion',
        'correo_soporte',
        'telefono_pbx',
        'horario_atencion',
        'whatsapp',
        'enlace_preguntas_frecuentes',
      'url_politica_datos',
        'actualizado_en',
    ];

    protected $casts = [
        'actualizado_en' => 'datetime',
    ];

    /**
     * Retorna la configuración de soporte activa o crea una por defecto.
     */
    public static function obtenerConfiguracion(): self
    {
        $config = self::first();
        if (!$config) {
            $config = self::create([
                'titulo' => 'Ayuda y Soporte Institucional',
                'descripcion' => 'El Sistema Integrado de Educación Continua de la Universidad del Valle Seccional Palmira permite consultar la oferta académica, inscribirse en línea y gestionar certificaciones oficiales.',
                'direccion' => 'Carrera 31 # 44-53, Palmira, Valle del Cauca. Edificio Administrativo - Coordinación de Extensión.',
                'correo_soporte' => 'educacioncontinua.palmira@correounivalle.edu.co',
                'telefono_pbx' => '+57 (602) 271 8000 Ext. 3100 / 3105',
                'horario_atencion' => 'Lunes a Viernes de 8:00 a.m. a 12:00 m. y de 2:00 p.m. a 6:00 p.m.',
                'whatsapp' => '+57 315 777 0001',
                'enlace_preguntas_frecuentes' => 'https://palmira.univalle.edu.co/educacion-continua',
                'actualizado_en' => now(),
            ]);
        }
        return $config;
    }
}
