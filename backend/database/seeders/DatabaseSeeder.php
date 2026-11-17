<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolSeeder::class,
            TipoAspiranteSeeder::class,
            TipoDocumentoIdentidadSeeder::class,
            UsuarioSeeder::class,
            OfertaAcademicaSeeder::class,
            InscripcionSeeder::class,
        ]);
    }
}
