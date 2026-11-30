<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\NotificacionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificacionController extends Controller
{
    public function __construct(
        protected NotificacionService $notificacionService
    ) {}

    /**
     * Lista las notificaciones del usuario autenticado según su rol y permisos.
     */
    public function index(Request $request): JsonResponse
    {
        $resultado = $this->notificacionService->obtenerParaUsuario($request->user());

        return response()->json([
            'status' => 'success',
            'data' => $resultado['data'],
            'no_leidas' => $resultado['no_leidas'],
            'inscripciones_pendientes' => $resultado['inscripciones_pendientes'],
        ]);
    }

    /**
     * Marca una notificación como leída.
     */
    public function marcarLeida(Request $request, string $id): JsonResponse
    {
        if (ctype_digit($id)) {
            $this->notificacionService->marcarComoLeida($request->user(), (int) $id);
        }

        return response()->json([
            'status' => 'success',
            'mensaje' => 'Notificación marcada como leída.',
        ]);
    }

    /**
     * Marca todas las notificaciones del usuario como leídas.
     */
    public function marcarTodasLeidas(Request $request): JsonResponse
    {
        $this->notificacionService->marcarTodasLeidas($request->user());

        return response()->json([
            'status' => 'success',
            'mensaje' => 'Todas las notificaciones fueron marcadas como leídas.',
        ]);
    }
}
