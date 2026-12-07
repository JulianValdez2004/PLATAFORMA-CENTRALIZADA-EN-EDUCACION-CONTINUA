<?php

namespace Database\Seeders;

use App\Models\CarreraUnivalle;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CarreraUnivalleSeeder extends Seeder
{
    public function run(): void
    {
        $carreras = [
            ['codigo' => '3845', 'nombre' => 'Administración de Empresas'],
            ['codigo' => '3846', 'nombre' => 'Contaduría Pública'],
            ['codigo' => '3852', 'nombre' => 'Comercio Exterior'],
            ['codigo' => '3848', 'nombre' => 'Administración Pública'],
            ['codigo' => '3853', 'nombre' => 'Tecnología en Dirección de Empresas Turísticas y Hoteleras'],
            ['codigo' => '2839', 'nombre' => 'Tecnología en Gestión Logística'],
            ['codigo' => '2718', 'nombre' => 'Tecnología en Logística Portuaria y del Transporte'],
            ['codigo' => '2719', 'nombre' => 'Tecnología en Mantenimiento de Equipo Portuario'],
            ['codigo' => '3849', 'nombre' => 'Finanzas y Banca'],
            ['codigo' => '3850', 'nombre' => 'Gestión del Emprendimiento y la Innovación'],
            ['codigo' => '3743', 'nombre' => 'Ingeniería de Sistemas'],
            ['codigo' => '3751', 'nombre' => 'Ingeniería Industrial'],
            ['codigo' => '3747', 'nombre' => 'Ingeniería Civil'],
            ['codigo' => '3744', 'nombre' => 'Ingeniería Electrónica'],
            ['codigo' => '3746', 'nombre' => 'Ingeniería Eléctrica'],
            ['codigo' => '3748', 'nombre' => 'Ingeniería Mecánica'],
            ['codigo' => '3749', 'nombre' => 'Ingeniería Química'],
            ['codigo' => '3741', 'nombre' => 'Ingeniería de Materiales'],
            ['codigo' => '3745', 'nombre' => 'Ingeniería Agrícola'],
            ['codigo' => '3753', 'nombre' => 'Ingeniería de Alimentos'],
            ['codigo' => '3754', 'nombre' => 'Ingeniería Sanitaria y Ambiental'],
            ['codigo' => '3755', 'nombre' => 'Ingeniería Geomática'],
            ['codigo' => '2724', 'nombre' => 'Tecnología en Desarrollo de Software'],
            ['codigo' => '2725', 'nombre' => 'Tecnología en Electrónica Industrial'],
            ['codigo' => '2712', 'nombre' => 'Tecnología en Alimentos'],
            ['codigo' => '2722', 'nombre' => 'Tecnología en Sistemas Electromecánicos'],
            ['codigo' => '2721', 'nombre' => 'Tecnología en Construcciones Soldadas'],
            ['codigo' => '3492', 'nombre' => 'Matemáticas'],
            ['codigo' => '3493', 'nombre' => 'Física'],
            ['codigo' => '3494', 'nombre' => 'Química'],
            ['codigo' => '3495', 'nombre' => 'Biología'],
            ['codigo' => '3496', 'nombre' => 'Estadística'],
            ['codigo' => '2716', 'nombre' => 'Tecnología Agroambiental'],
            ['codigo' => '2133', 'nombre' => 'Tecnología en Agroforestería'],
            ['codigo' => '2715', 'nombre' => 'Tecnología en Ecología y Manejo Ambiental'],
            ['codigo' => '2713', 'nombre' => 'Tecnología en Manejo y Conservación de Suelos y Aguas'],
            ['codigo' => '2714', 'nombre' => 'Tecnología en Análisis y Laboratorio Químico'],
            ['codigo' => '3660', 'nombre' => 'Medicina y Cirugía'],
            ['codigo' => '3661', 'nombre' => 'Enfermería'],
            ['codigo' => '3662', 'nombre' => 'Odontología'],
            ['codigo' => '3663', 'nombre' => 'Bacteriología y Laboratorio Clínico'],
            ['codigo' => '3664', 'nombre' => 'Fisioterapia'],
            ['codigo' => '3665', 'nombre' => 'Fonoaudiología'],
            ['codigo' => '3666', 'nombre' => 'Terapia Ocupacional'],
            ['codigo' => '3250', 'nombre' => 'Historia'],
            ['codigo' => '3251', 'nombre' => 'Filosofía'],
            ['codigo' => '3252', 'nombre' => 'Licenciatura en Literatura'],
            ['codigo' => '3254', 'nombre' => 'Trabajo Social'],
            ['codigo' => '3461', 'nombre' => 'Psicología'],
            ['codigo' => '3840', 'nombre' => 'Economía'],
            ['codigo' => '3841', 'nombre' => 'Sociología'],
            ['codigo' => '3489', 'nombre' => 'Estudios Políticos y Resolución de Conflictos'],
            ['codigo' => '3484', 'nombre' => 'Licenciatura en Educación Física y Deportes'],
            ['codigo' => '3485', 'nombre' => 'Licenciatura en Ciencias Naturales'],
            ['codigo' => '3486', 'nombre' => 'Licenciatura en Matemáticas'],
            ['codigo' => '3487', 'nombre' => 'Licenciatura en Lenguas Extranjeras (Inglés - Francés)'],
            ['codigo' => '3488', 'nombre' => 'Licenciatura en Educación Popular'],
            ['codigo' => '3150', 'nombre' => 'Arquitectura'],
            ['codigo' => '3151', 'nombre' => 'Diseño Industrial'],
            ['codigo' => '3152', 'nombre' => 'Diseño Gráfico'],
            ['codigo' => '3153', 'nombre' => 'Comunicación Social - Periodismo'],
            ['codigo' => '3154', 'nombre' => 'Licenciatura en Artes Visuales'],
            ['codigo' => '3155', 'nombre' => 'Licenciatura en Arte Dramático'],
            ['codigo' => '3156', 'nombre' => 'Licenciatura en Música'],
            ['codigo' => '0000', 'nombre' => 'No encontré mi carrera'],
        ];

        $codigosPermitidos = array_column($carreras, 'codigo');

        DB::transaction(function () use ($carreras, $codigosPermitidos) {
            foreach ($carreras as $carrera) {
                CarreraUnivalle::updateOrCreate(
                    ['codigo' => $carrera['codigo']],
                    ['nombre' => $carrera['nombre']]
                );
            }

            $carreraFallbackId = CarreraUnivalle::where('codigo', '0000')->value('carrera_id');
            $nuevasPorNombre = CarreraUnivalle::whereIn('codigo', $codigosPermitidos)
                ->get()
                ->keyBy(fn ($c) => mb_strtolower(trim($c->nombre)));

            $viejas = CarreraUnivalle::whereNotIn('codigo', $codigosPermitidos)->get();
            foreach ($viejas as $vieja) {
                $reemplazo = $nuevasPorNombre->get(mb_strtolower(trim($vieja->nombre)));
                $nuevoId = $reemplazo?->carrera_id ?? $carreraFallbackId;

                if ($nuevoId) {
                    DB::table('tbl_informacion_aspirante_univalle')
                        ->where('carrera_id', $vieja->carrera_id)
                        ->update(['carrera_id' => $nuevoId]);

                    DB::table('tbl_monitores')
                        ->where('carrera_id', $vieja->carrera_id)
                        ->update(['carrera_id' => $nuevoId]);
                }

                $vieja->delete();
            }

            if (config('database.default') === 'pgsql') {
                DB::statement("SELECT setval(pg_get_serial_sequence('tbl_carreras_univalle', 'carrera_id'), coalesce(max(carrera_id), 1)) FROM tbl_carreras_univalle;");
            }
        });
    }
}
