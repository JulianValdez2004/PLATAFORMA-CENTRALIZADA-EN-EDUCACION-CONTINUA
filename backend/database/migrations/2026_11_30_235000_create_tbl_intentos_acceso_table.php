<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('tbl_intentos_acceso', function (Blueprint $table) {
            $table->id('intento_id');
            $table->string('identificador', 190)->unique();
            $table->foreignId('usuario_id')
                ->nullable()
                ->constrained('usuarios', 'usuario_id')
                ->cascadeOnDelete();
            $table->unsignedSmallInteger('intentos_fallidos')->default(0);
            $table->timestamp('bloqueado_hasta')->nullable();
            $table->timestamp('ultimo_intento')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tbl_intentos_acceso');
    }
};
