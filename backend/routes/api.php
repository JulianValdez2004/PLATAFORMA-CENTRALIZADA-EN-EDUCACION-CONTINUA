<?php

use App\Http\Controllers\Api\DocumentoInscripcionController;
use App\Models\Rol;
use App\Models\TipoAspirante;
use App\Models\TipoDocumentoIdentidad;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rutas API - SIA Educación Continua
|--------------------------------------------------------------------------
*/

Route::get('/health', function () {
    try {
        DB::connection()->getPdo();
        $dbStatus = 'connected';
    } catch (\Throwable $e) {
        $dbStatus = 'error: ' . $e->getMessage();
    }

    return response()->json([
        'status' => 'ok',
        'sistema' => 'SIA - Educación Continua API',
        'database' => $dbStatus,
        'timestamp' => now()->toIso8601String(),
    ]);
});

Route::get('/catalogos', function () {
    return response()->json([
        'roles' => Rol::all(),
        'tipos_aspirantes' => TipoAspirante::all(),
        'tipos_documento' => TipoDocumentoIdentidad::all(),
    ]);
});

Route::post('/documentos-inscripcion', [DocumentoInscripcionController::class, 'store']);
Route::get('/inscripciones/{inscripcionId}/documentos', [DocumentoInscripcionController::class, 'index']);

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');
