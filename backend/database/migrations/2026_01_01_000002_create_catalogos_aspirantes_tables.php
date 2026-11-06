<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tbl_tipos_aspirantes', function (Blueprint $table) {
            $table->id('tipo_aspirante_id');
            $table->string('nombre')->unique();
        });

        Schema::create('tbl_tipos_documento_identidad', function (Blueprint $table) {
            $table->id('tipo_documento_id');
            $table->string('nombre');
        });

        Schema::create('tbl_carreras_univalle', function (Blueprint $table) {
            $table->id('carrera_id');
            $table->string('codigo')->unique();
            $table->string('nombre');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_carreras_univalle');
        Schema::dropIfExists('tbl_tipos_documento_identidad');
        Schema::dropIfExists('tbl_tipos_aspirantes');
    }
};
