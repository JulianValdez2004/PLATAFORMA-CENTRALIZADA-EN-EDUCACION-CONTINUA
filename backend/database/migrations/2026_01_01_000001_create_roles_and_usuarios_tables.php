<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tbl_roles', function (Blueprint $table) {
            $table->id('rol_id');
            $table->string('nombre')->unique();
        });

        Schema::create('usuarios', function (Blueprint $table) {
            $table->id('usuario_id');
            $table->foreignId('rol_id')->constrained('tbl_roles', 'rol_id')->restrictOnDelete();
            $table->string('nombre_usuario')->unique();
            $table->string('correo')->unique();
            $table->string('password_hash');
            $table->string('estado_cuenta')->default('activo');
            $table->timestampTz('creado_en')->useCurrent();

            $table->index('rol_id', 'idx_usuarios_rol_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('usuarios');
        Schema::dropIfExists('tbl_roles');
    }
};
