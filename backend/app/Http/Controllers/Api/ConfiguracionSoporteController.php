<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ConfiguracionSoporte;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ConfiguracionSoporteController extends Controller
{
    /**
     * Consulta pública de los canales de ayuda y soporte institucional.
     */
    public function show(): JsonResponse
    {
        $config = ConfiguracionSoporte::obtenerConfiguracion();

        return response()->json([
            'status' => 'success',
            'data' => $config,
        ]);
    }

    /**
     * Actualiza la información de ayuda y soporte institucional (exclusivo Administrador).
     */
    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'titulo' => 'required|string|max:200',
            'descripcion' => 'required|string|max:1000',
            'direccion' => 'required|string|max:300',
            'correo_soporte' => 'required|email|max:150',
            'telefono_pbx' => 'required|string|max:100',
            'horario_atencion' => 'required|string|max:200',
            'whatsapp' => 'nullable|string|max:50',
            'enlace_preguntas_frecuentes' => 'nullable|url|max:300',
            'url_politica_datos' => 'nullable|url|max:500',
        ]);

        $config = ConfiguracionSoporte::obtenerConfiguracion();
        $config->fill($validated);
        $config->actualizado_en = now();
        $config->save();

        return response()->json([
            'status' => 'success',
            'mensaje' => 'Canales de soporte institucional actualizados exitosamente.',
            'data' => $config,
        ], Response::HTTP_OK);
    }
}
