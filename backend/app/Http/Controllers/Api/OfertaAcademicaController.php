<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\OfertaAcademica;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OfertaAcademicaController extends Controller
{
    /**
     * Listado público de la oferta académica disponible para aspirantes.
     */
    public function index(Request $request): JsonResponse
    {
        $query = OfertaAcademica::with('categoria:categoria_id,nombre')
            ->where('estado', 'activo');

        if ($request->filled('modalidad') && $request->modalidad !== 'Todas') {
            $query->where('modalidad', $request->modalidad);
        }

        if ($request->filled('area') && $request->area !== 'Todas') {
            $query->where('area', $request->area);
        }

        if ($request->filled('categoria_id')) {
            $query->where('categoria_id', $request->categoria_id);
        }

        $ofertas = $query->orderBy('oferta_academica_id', 'asc')->get();

        return response()->json([
            'status' => 'success',
            'total' => $ofertas->count(),
            'data' => $ofertas,
        ]);
    }

    /**
     * Detalle específico de una oferta académica.
     */
    public function show(int $id): JsonResponse
    {
        $oferta = OfertaAcademica::with(['categoria', 'docentes'])->find($id);

        if (!$oferta) {
            return response()->json(['error' => 'Oferta académica no encontrada'], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => $oferta,
        ]);
    }
}
