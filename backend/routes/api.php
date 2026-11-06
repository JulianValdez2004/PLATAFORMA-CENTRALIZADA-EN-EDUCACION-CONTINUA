<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DocumentoInscripcionController;
use App\Http\Controllers\Api\OfertaAcademicaController;
use App\Models\Rol;
use App\Models\TipoAspirante;
use App\Models\TipoDocumentoIdentidad;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rutas API - SIA Educación Continua (Sede Palmira)
|--------------------------------------------------------------------------
*/

// Health Check
Route::get('/health', function () {
    try {
        DB::connection()->getPdo();
        $dbStatus = 'connected';
    } catch (\Throwable $e) {
        $dbStatus = 'error: ' . $e->getMessage();
    }

    return response()->json([
        'status' => 'ok',
        'sistema' => 'SIA - Educación Continua API (Sede Palmira)',
        'database' => $dbStatus,
        'timestamp' => now()->toIso8601String(),
    ]);
});

// Catálogos públicos
Route::get('/catalogos', function () {
    return response()->json([
        'roles' => Rol::all(),
        'tipos_aspirantes' => TipoAspirante::all(),
        'tipos_documento' => TipoDocumentoIdentidad::all(),
    ]);
});

// Oferta Académica Pública (Catálogo de Cursos)
Route::get('/ofertas', [OfertaAcademicaController::class, 'index']);
Route::get('/ofertas/{id}', [OfertaAcademicaController::class, 'show']);

// Autenticación Real
Route::prefix('auth')->group(function () {
    Route::post('/login', [AuthController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
    });
});

// Subida de Comprobantes a Google Drive
Route::post('/documentos-inscripcion', [DocumentoInscripcionController::class, 'store']);
Route::get('/inscripciones/{inscripcionId}/documentos', [DocumentoInscripcionController::class, 'index']);
