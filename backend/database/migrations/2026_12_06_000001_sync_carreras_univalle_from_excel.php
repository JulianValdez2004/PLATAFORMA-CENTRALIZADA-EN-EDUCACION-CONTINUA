<?php

use Database\Seeders\CarreraUnivalleSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        (new CarreraUnivalleSeeder())->run();
    }

    public function down(): void
    {
        // No revertimos el catálogo oficial de carreras históricas Univalle
    }
};
