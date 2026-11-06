<?php

namespace Tests\Feature;

use Tests\TestCase;

class OfertaAcademicaTest extends TestCase
{
    public function test_catalogo_ofertas_retorna_lista_publica(): void
    {
        $response = $this->getJson('/api/ofertas');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'total',
                'data' => [
                    '*' => [
                        'oferta_academica_id',
                        'nombre',
                        'descripcion',
                        'modalidad',
                        'area',
                        'intensidad_horaria',
                        'precio_base',
                    ]
                ]
            ]);

        $this->assertGreaterThanOrEqual(6, $response->json('total'));
    }

    public function test_catalogo_ofertas_filtra_por_modalidad(): void
    {
        $response = $this->getJson('/api/ofertas?modalidad=Virtual');

        $response->assertStatus(200);
        foreach ($response->json('data') as $oferta) {
            $this->assertEquals('Virtual', $oferta['modalidad']);
        }
    }
}
