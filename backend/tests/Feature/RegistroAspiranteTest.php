<?php

namespace Tests\Feature;

use App\Models\CarreraUnivalle;
use App\Models\TipoAspirante;
use App\Models\TipoDocumentoIdentidad;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class RegistroAspiranteTest extends TestCase
{
    use DatabaseTransactions;
    protected function setUp(): void
    {
        parent::setUp();
    }

    public function test_registro_aspirante_externo_mayor_de_edad_exitoso(): void
    {
        $tipoDoc = TipoDocumentoIdentidad::first();
        $tipoAspirante = TipoAspirante::whereRaw('LOWER(nombre) LIKE ?', ['%extern%'])->first();

        $numeroDoc = '999' . rand(100000, 999999);
        $payload = [
            'correo' => "externo.test.{$numeroDoc}@gmail.com",
            'password' => 'PasswordSegura2026*',
            'password_confirmation' => 'PasswordSegura2026*',
            'telefono' => '315' . rand(1000000, 9999999),
            'tipo_documento_id' => $tipoDoc->tipo_documento_id,
            'numero_documento' => $numeroDoc,
            'nombres' => 'Juan Carlos',
            'apellidos' => 'Molina Perez',
            'fecha_nacimiento' => '1995-05-15', // 31 años
            'ciudad' => 'Palmira',
            'genero' => 'Masculino',
            'tipo_aspirante_id' => $tipoAspirante->tipo_aspirante_id,
            'empresa' => 'Independiente',
            'profesion' => 'Desarrollador Web',
        ];

        $response = $this->postJson('/api/auth/registro', $payload);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'mensaje',
                'access_token',
                'token_type',
                'usuario' => [
                    'usuario_id',
                    'aspirante_id',
                    'correo',
                    'rol',
                    'es_menor_edad',
                ],
            ]);

        $this->assertDatabaseHas('usuarios', ['correo' => "externo.test.{$numeroDoc}@gmail.com"]);
        $this->assertDatabaseHas('tbl_aspirantes', ['numero_documento' => $numeroDoc]);
        $this->assertDatabaseHas('tbl_informacion_laboral', ['profesion' => 'Desarrollador Web']);
    }

    public function test_registro_aspirante_estudiante_requiere_carrera(): void
    {
        $tipoDoc = TipoDocumentoIdentidad::first();
        $tipoAspirante = TipoAspirante::whereRaw('LOWER(nombre) LIKE ?', ['%estudiante%'])->first();

        $numeroDoc = '888' . rand(100000, 999999);
        $payload = [
            'correo' => "estudiante.sin.carrera.{$numeroDoc}@gmail.com",
            'password' => 'PasswordSegura2026*',
            'password_confirmation' => 'PasswordSegura2026*',
            'telefono' => '316' . rand(1000000, 9999999),
            'tipo_documento_id' => $tipoDoc->tipo_documento_id,
            'numero_documento' => $numeroDoc,
            'nombres' => 'Laura',
            'apellidos' => 'Gomez',
            'fecha_nacimiento' => '2002-08-20',
            'ciudad' => 'Palmira',
            'genero' => 'Femenino',
            'tipo_aspirante_id' => $tipoAspirante->tipo_aspirante_id,
            // Falta carrera_id intencionalmente
        ];

        $response = $this->postJson('/api/auth/registro', $payload);

        $response->assertStatus(422)
            ->assertJsonFragment(['error' => 'Para aspirantes vinculados como Estudiante o Egresado, debes seleccionar tu programa académico de la Universidad del Valle.']);
    }

    public function test_registro_aspirante_estudiante_con_carrera_exitoso(): void
    {
        $tipoDoc = TipoDocumentoIdentidad::first();
        $tipoAspirante = TipoAspirante::whereRaw('LOWER(nombre) LIKE ?', ['%estudiante%'])->first();
        $carrera = CarreraUnivalle::first();

        $numeroDoc = '777' . rand(100000, 999999);
        $payload = [
            'correo' => "estudiante.carrera.{$numeroDoc}@gmail.com",
            'password' => 'PasswordSegura2026*',
            'password_confirmation' => 'PasswordSegura2026*',
            'telefono' => '312' . rand(1000000, 9999999),
            'tipo_documento_id' => $tipoDoc->tipo_documento_id,
            'numero_documento' => $numeroDoc,
            'nombres' => 'Andres',
            'apellidos' => 'Torres',
            'fecha_nacimiento' => '2003-01-15',
            'ciudad' => 'Palmira',
            'genero' => 'Masculino',
            'tipo_aspirante_id' => $tipoAspirante->tipo_aspirante_id,
            'carrera_id' => $carrera->carrera_id,
        ];

        $response = $this->postJson('/api/auth/registro', $payload);

        $response->assertStatus(201);
        $aspiranteId = $response->json('usuario.aspirante_id');
        $this->assertDatabaseHas('tbl_informacion_aspirante_univalle', [
            'aspirante_id' => $aspiranteId,
            'carrera_id' => $carrera->carrera_id,
        ]);
    }

    public function test_registro_menor_de_edad_requiere_acudiente(): void
    {
        $tipoDoc = TipoDocumentoIdentidad::first();
        $tipoAspirante = TipoAspirante::whereRaw('LOWER(nombre) LIKE ?', ['%extern%'])->first();

        $numeroDoc = '666' . rand(100000, 999999);
        // Menor de 18 años: nació hace 16 años
        $fechaMenor = now()->subYears(16)->format('Y-m-d');

        $payload = [
            'correo' => "menor.sin.acudiente.{$numeroDoc}@gmail.com",
            'password' => 'PasswordSegura2026*',
            'password_confirmation' => 'PasswordSegura2026*',
            'telefono' => '310' . rand(1000000, 9999999),
            'tipo_documento_id' => $tipoDoc->tipo_documento_id,
            'numero_documento' => $numeroDoc,
            'nombres' => 'Camilo',
            'apellidos' => 'Rios',
            'fecha_nacimiento' => $fechaMenor,
            'ciudad' => 'Palmira',
            'genero' => 'Masculino',
            'tipo_aspirante_id' => $tipoAspirante->tipo_aspirante_id,
            // Falta datos de acudiente
        ];

        $response = $this->postJson('/api/auth/registro', $payload);

        $response->assertStatus(422);
        $this->assertStringContainsString('Los datos del acudiente o representante legal son obligatorios', $response->json('error'));
    }

    public function test_registro_menor_de_edad_con_acudiente_exitoso(): void
    {
        $tipoDoc = TipoDocumentoIdentidad::first();
        $tipoAspirante = TipoAspirante::whereRaw('LOWER(nombre) LIKE ?', ['%extern%'])->first();

        $numeroDoc = '555' . rand(100000, 999999);
        $fechaMenor = now()->subYears(15)->format('Y-m-d');

        $payload = [
            'correo' => "menor.valido.{$numeroDoc}@gmail.com",
            'password' => 'PasswordSegura2026*',
            'password_confirmation' => 'PasswordSegura2026*',
            'telefono' => '314' . rand(1000000, 9999999),
            'tipo_documento_id' => $tipoDoc->tipo_documento_id,
            'numero_documento' => $numeroDoc,
            'nombres' => 'Valentina',
            'apellidos' => 'Soto',
            'fecha_nacimiento' => $fechaMenor,
            'ciudad' => 'Palmira',
            'genero' => 'Femenino',
            'tipo_aspirante_id' => $tipoAspirante->tipo_aspirante_id,
            'acudiente_numero_documento' => '31888999',
            'acudiente_nombres' => 'Gloria',
            'acudiente_apellidos' => 'Soto Morales',
            'acudiente_correo' => 'tutor.gloria@gmail.com',
            'acudiente_telefono' => '3156667788',
        ];

        $response = $this->postJson('/api/auth/registro', $payload);

        $response->assertStatus(201);
        $this->assertTrue($response->json('usuario.es_menor_edad'));
        $aspiranteId = $response->json('usuario.aspirante_id');

        $this->assertDatabaseHas('tbl_acudientes', [
            'aspirante_id' => $aspiranteId,
            'nombres' => 'Gloria',
            'correo' => 'tutor.gloria@gmail.com',
        ]);
    }
}
