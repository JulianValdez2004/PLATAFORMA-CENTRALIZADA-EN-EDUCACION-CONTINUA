<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DocumentoInscripcionController;
use App\Http\Controllers\Api\OfertaAcademicaController;
use App\Http\Controllers\Api\RegistroAspiranteController;
use App\Http\Controllers\Api\UsuarioAdminController;
use App\Models\CarreraUnivalle;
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
        'carreras' => CarreraUnivalle::orderBy('nombre')->get(),
    ]);
});

// Oferta Académica Pública (Catálogo de Cursos)
Route::get('/ofertas', [OfertaAcademicaController::class, 'index']);
Route::get('/ofertas/{id}', [OfertaAcademicaController::class, 'show']);

// Autenticación y Registro Real
Route::prefix('auth')->group(function () {
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/registro', [RegistroAspiranteController::class, 'registrar']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
    });
});

// Subida de Comprobantes a Google Drive
Route::post('/documentos-inscripcion', [DocumentoInscripcionController::class, 'store']);
Route::get('/inscripciones/{inscripcionId}/documentos', [DocumentoInscripcionController::class, 'index']);

// Panel de Administración (Gestión de Personal y Cuentas)
Route::middleware('auth:sanctum')->prefix('admin')->group(function () {
    Route::get('/usuarios', [UsuarioAdminController::class, 'index']);
    Route::post('/usuarios', [UsuarioAdminController::class, 'store']);
    Route::put('/usuarios/{id}', [UsuarioAdminController::class, 'update']);
    Route::patch('/usuarios/{id}/toggle-estado', [UsuarioAdminController::class, 'toggleEstado']);
});
