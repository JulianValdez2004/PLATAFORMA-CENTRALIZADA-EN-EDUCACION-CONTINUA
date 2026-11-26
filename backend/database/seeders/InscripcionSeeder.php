<?php

namespace Database\Seeders;

use App\Models\Aspirante;
use App\Models\CarreraUnivalle;
use App\Models\InformacionAspiranteUnivalle;
use App\Models\InformacionLaboral;
use App\Models\Inscripcion;
use App\Models\OfertaAcademica;
use App\Models\TipoAspirante;
use App\Models\TipoDocumentoIdentidad;
use App\Models\Usuario;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class InscripcionSeeder extends Seeder
{
    public function run(): void
    {
        $rolAspiranteId = DB::table('tbl_roles')->where('nombre', 'aspirante')->value('rol_id') ?? 6;

        $tipoDocCC = TipoDocumentoIdentidad::firstOrCreate(
            ['tipo_documento_id' => 1],
            ['nombre' => 'Cédula de Ciudadanía (CC)']
        );

        $tipoEstudiante = TipoAspirante::where('nombre', 'like', '%Estudiante%')->first();
        $tipoEgresado   = TipoAspirante::where('nombre', 'like', '%Egresado%')->first();
        $tipoExterno    = TipoAspirante::where('nombre', 'like', '%Externo%')->orWhere('nombre', 'like', '%General%')->first();

        $tipoEstId = $tipoEstudiante ? $tipoEstudiante->tipo_aspirante_id : 1;
        $tipoEgrId = $tipoEgresado ? $tipoEgresado->tipo_aspirante_id : 2;
        $tipoExtId = $tipoExterno ? $tipoExterno->tipo_aspirante_id : 4;

        $aspirantesBase = [
            // Palmira
            ['nombres' => 'Laura Camila', 'apellidos' => 'Gómez Restrepo', 'ciudad' => 'Palmira', 'tipo_id' => $tipoEstId, 'genero' => 'Femenino'],
            ['nombres' => 'Sebastián', 'apellidos' => 'Hernández Ruiz', 'ciudad' => 'Palmira', 'tipo_id' => $tipoEgrId, 'genero' => 'Masculino'],
            ['nombres' => 'Valentina', 'apellidos' => 'Pérez Morales', 'ciudad' => 'Palmira', 'tipo_id' => $tipoExtId, 'genero' => 'Femenino'],
            ['nombres' => 'Mateo', 'apellidos' => 'Cardona Silva', 'ciudad' => 'Palmira', 'tipo_id' => $tipoEstId, 'genero' => 'Masculino'],
            ['nombres' => 'Daniela', 'apellidos' => 'Vargas Ortiz', 'ciudad' => 'Palmira', 'tipo_id' => $tipoEgrId, 'genero' => 'Femenino'],
            ['nombres' => 'Nicolás', 'apellidos' => 'Torres Castro', 'ciudad' => 'Palmira', 'tipo_id' => $tipoExtId, 'genero' => 'Masculino'],
            ['nombres' => 'Sofía', 'apellidos' => 'Ramos Salazar', 'ciudad' => 'Palmira', 'tipo_id' => $tipoEstId, 'genero' => 'Femenino'],
            ['nombres' => 'Alejandro', 'apellidos' => 'Molina Castaño', 'ciudad' => 'Palmira', 'tipo_id' => $tipoEgrId, 'genero' => 'Masculino'],

            // Cali
            ['nombres' => 'Juliana', 'apellidos' => 'Quintero Reyes', 'ciudad' => 'Cali', 'tipo_id' => $tipoEstId, 'genero' => 'Femenino'],
            ['nombres' => 'Andrés Felipe', 'apellidos' => 'Montoya Díaz', 'ciudad' => 'Cali', 'tipo_id' => $tipoExtId, 'genero' => 'Masculino'],
            ['nombres' => 'Mariana', 'apellidos' => 'Suárez Gil', 'ciudad' => 'Cali', 'tipo_id' => $tipoEgrId, 'genero' => 'Femenino'],
            ['nombres' => 'Felipe', 'apellidos' => 'López Mendoza', 'ciudad' => 'Cali', 'tipo_id' => $tipoEstId, 'genero' => 'Masculino'],
            ['nombres' => 'Isabela', 'apellidos' => 'Giraldo Vega', 'ciudad' => 'Cali', 'tipo_id' => $tipoExtId, 'genero' => 'Femenino'],

            // Guadalajara de Buga
            ['nombres' => 'Diego Fernando', 'apellidos' => 'Acosta Peña', 'ciudad' => 'Guadalajara de Buga', 'tipo_id' => $tipoEgrId, 'genero' => 'Masculino'],
            ['nombres' => 'Gabriela', 'apellidos' => 'Pardo Caicedo', 'ciudad' => 'Guadalajara de Buga', 'tipo_id' => $tipoEstId, 'genero' => 'Femenino'],
            ['nombres' => 'Cristian', 'apellidos' => 'Navarro Bueno', 'ciudad' => 'Guadalajara de Buga', 'tipo_id' => $tipoExtId, 'genero' => 'Masculino'],

            // Yumbo
            ['nombres' => 'Paula Andrea', 'apellidos' => 'Cabrera Solano', 'ciudad' => 'Yumbo', 'tipo_id' => $tipoEstId, 'genero' => 'Femenino'],
            ['nombres' => 'Kevin', 'apellidos' => 'Ospina Bravo', 'ciudad' => 'Yumbo', 'tipo_id' => $tipoExtId, 'genero' => 'Masculino'],

            // Jamundí
            ['nombres' => 'Manuela', 'apellidos' => 'Guerrero Parra', 'ciudad' => 'Jamundí', 'tipo_id' => $tipoEgrId, 'genero' => 'Femenino'],

            // Candelaria
            ['nombres' => 'Santiago', 'apellidos' => 'Mejía Hurtado', 'ciudad' => 'Candelaria', 'tipo_id' => $tipoEstId, 'genero' => 'Masculino'],

            // Pradera
            ['nombres' => 'Diana Marcela', 'apellidos' => 'Bermúdez Lozano', 'ciudad' => 'Pradera', 'tipo_id' => $tipoExtId, 'genero' => 'Femenino'],

            // Bogotá D.C.
            ['nombres' => 'Esteban', 'apellidos' => 'Beltrán Cruz', 'ciudad' => 'Bogotá D.C.', 'tipo_id' => $tipoExtId, 'genero' => 'Masculino'],
            ['nombres' => 'Carolina', 'apellidos' => 'Rendón Forero', 'ciudad' => 'Bogotá D.C.', 'tipo_id' => $tipoEgrId, 'genero' => 'Femenino'],

            // Medellín
            ['nombres' => 'David', 'apellidos' => 'Henao Restrepo', 'ciudad' => 'Medellín', 'tipo_id' => $tipoExtId, 'genero' => 'Masculino'],
        ];

        $aspirantesCreados = [];
        $baseDocNum = 114400100;
        $passwordHash = Hash::make('AspiranteUnivalle2026*');

        foreach ($aspirantesBase as $i => $data) {
            $docNum = (string) ($baseDocNum + $i);
            $correo = "aspirante.demo{$i}@univalle.edu.co";

            $usuario = Usuario::firstOrCreate(
                ['correo' => $correo],
                [
                    'rol_id' => $rolAspiranteId,
                    'nombre_usuario' => "asp.demo{$i}",
                    'password_hash' => $passwordHash,
                    'estado_cuenta' => 'activo',
                    'creado_en' => now(),
                ]
            );

            $aspirante = Aspirante::firstOrCreate(
                ['usuario_id' => $usuario->usuario_id],
                [
                    'tipo_aspirante_id' => $data['tipo_id'],
                    'tipo_documento_id' => $tipoDocCC->tipo_documento_id,
                    'numero_documento' => $docNum,
                    'nombres' => $data['nombres'],
                    'apellidos' => $data['apellidos'],
                    'fecha_nacimiento' => '1998-07-10',
                    'ciudad' => $data['ciudad'],
                    'genero' => $data['genero'],
                ]
            );

            $aspirantesCreados[] = $aspirante;

            // Asignar información complementaria según el perfil
            $primeraCarrera = CarreraUnivalle::first();
            if ($data['tipo_id'] === $tipoEstId && $primeraCarrera) {
                InformacionAspiranteUnivalle::firstOrCreate(
                    ['aspirante_id' => $aspirante->aspirante_id],
                    ['carrera_id' => $primeraCarrera->carrera_id]
                );
            } elseif ($data['tipo_id'] === $tipoEgrId) {
                if ($primeraCarrera) {
                    InformacionAspiranteUnivalle::firstOrCreate(
                        ['aspirante_id' => $aspirante->aspirante_id],
                        ['carrera_id' => $primeraCarrera->carrera_id]
                    );
                }
                $empresas = [
                    ['empresa' => 'Ingenio Manuelita S.A.', 'profesion' => 'Ingeniero de Procesos Industriales'],
                    ['empresa' => 'Carvajal Tecnología y Servicios', 'profesion' => 'Especialista en Sistemas'],
                    ['empresa' => 'Bancolombia S.A.', 'profesion' => 'Analista Financiero Senior'],
                    ['empresa' => 'Smurfit Kappa Colombia', 'profesion' => 'Coordinador de Calidad'],
                ];
                $emp = $empresas[$i % count($empresas)];
                InformacionLaboral::firstOrCreate(
                    ['aspirante_id' => $aspirante->aspirante_id],
                    ['empresa' => $emp['empresa'], 'profesion' => $emp['profesion']]
                );
            } elseif ($data['tipo_id'] === $tipoExtId) {
                // Algunos externos tienen empleo, otros no
                if ($i % 2 === 0) {
                    $empresasExt = [
                        ['empresa' => 'Clínica Palma Real', 'profesion' => 'Enfermera Coordinadora'],
                        ['empresa' => 'Alcaldía Municipal de Palmira', 'profesion' => 'Técnico Administrativo'],
                        ['empresa' => 'Comfandi Palmira', 'profesion' => 'Gestor Cultural'],
                        ['empresa' => 'Consultoría Privada', 'profesion' => 'Asesor Independiente'],
                    ];
                    $emp = $empresasExt[$i % count($empresasExt)];
                    InformacionLaboral::firstOrCreate(
                        ['aspirante_id' => $aspirante->aspirante_id],
                        ['empresa' => $emp['empresa'], 'profesion' => $emp['profesion']]
                    );
                }
            }
        }

        // Obtener ofertas vigentes
        $ofertas = OfertaAcademica::orderBy('oferta_academica_id')->get();
        if ($ofertas->isEmpty()) {
            return;
        }

        // Distribución de aspirantes por curso para demostrar estadísticas realistas:
        // Curso 1 (Fundamentos programación): 18 inscritos (Completa cupo mínimo 15)
        // Curso 2 (Gestión proyectos): 14 inscritos (Completa cupo mínimo 12)
        // Curso 3 (Diseño UX): 8 inscritos (Pendiente cupo mínimo 15)
        // Curso 4 (Marketing digital): 6 inscritos (Pendiente cupo mínimo 12)
        // Curso 5 (Análisis datos): 16 inscritos (Completa cupo mínimo 15)
        // Curso 6 (Comunicación): 5 inscritos (Pendiente cupo mínimo 10)
        $cuotasPorCurso = [
            0 => 18,
            1 => 14,
            2 => 8,
            3 => 6,
            4 => 16,
            5 => 5,
        ];

        $totalAspirantes = count($aspirantesCreados);

        foreach ($ofertas as $idx => $oferta) {
            $cantInscritos = $cuotasPorCurso[$idx % count($cuotasPorCurso)] ?? 10;
            // Tomar cíclicamente aspirantes
            for ($k = 0; $k < $cantInscritos; $k++) {
                $aspirante = $aspirantesCreados[($k + ($idx * 3)) % $totalAspirantes];

                Inscripcion::firstOrCreate(
                    [
                        'aspirante_id' => $aspirante->aspirante_id,
                        'oferta_academica_id' => $oferta->oferta_academica_id,
                    ],
                    [
                        'estado_inscripcion' => 'aceptada',
                        'fecha_inscripcion' => now()->subDays(rand(1, 25)),
                        'aceptado_en' => now()->subDays(rand(1, 10)),
                    ]
                );
            }
        }
    }
}
