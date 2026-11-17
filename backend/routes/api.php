<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DocumentoInscripcionController;
use App\Http\Controllers\Api\OfertaAcademicaController;
use App\Http\Controllers\Api\RealtimeController;
use App\Http\Controllers\Api\RegistroAspiranteController;
use App\Http\Controllers\Api\UsuarioAdminController;
use App\Models\CarreraUnivalle;
use App\Models\CategoriaOferta;
use App\Models\Docente;
use App\Models\EstadoOferta;
use App\Models\PeriodoAcademico;
use App\Models\Rol;
use App\Models\TipoAspirante;
use App\Models\TipoDocumentoIdentidad;
use App\Models\TipoInscripcion;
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

// Sincronización en tiempo real
Route::get('/realtime-poll', [RealtimeController::class, 'poll']);

// Catálogos públicos y para formularios de creación
Route::get('/catalogos', function () {
    return response()->json([
        'roles' => Rol::all(),
        'tipos_aspirantes' => TipoAspirante::all(),
        'tipos_documento' => TipoDocumentoIdentidad::all(),
        'carreras' => CarreraUnivalle::orderBy('nombre')->get(),
        'tipos_inscripcion' => TipoInscripcion::orderBy('nombre')->get(),
        'periodos_academicos' => PeriodoAcademico::orderBy('anio', 'desc')->orderBy('periodo', 'desc')->get(),
        'estados_oferta' => EstadoOferta::orderBy('estado_oferta_id')->get(),
        'categorias_ofertas' => CategoriaOferta::all(),
        'docentes' => Docente::orderBy('nombres_apellidos')->get([
            'docente_id',
            'nombres_apellidos',
            'numero_documento',
            'telefono',
            'valor_hora_base',
        ]),
    ]);
});

// Oferta Académica Pública (Catálogo de Cursos)
Route::get('/ofertas', [OfertaAcademicaController::class, 'index']);
Route::get('/ofertas/{id}', [OfertaAcademicaController::class, 'show']);
Route::post('/ofertas/calcular-minimo', [OfertaAcademicaController::class, 'calcularMinimo']);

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

// Panel de Administración (Gestión de Personal, Cuentas y Ofertas)
Route::middleware('auth:sanctum')->prefix('admin')->group(function () {
    // Sincronización en tiempo real administrativa
    Route::get('/realtime-poll', [RealtimeController::class, 'poll']);

    // Gestión de Usuarios y Personal
    Route::get('/usuarios', [UsuarioAdminController::class, 'index']);
    Route::post('/usuarios', [UsuarioAdminController::class, 'store']);
    Route::put('/usuarios/{id}', [UsuarioAdminController::class, 'update']);
    Route::patch('/usuarios/{id}/toggle-estado', [UsuarioAdminController::class, 'toggleEstado']);

    // Gestión de Ofertas Académicas
    Route::get('/ofertas', [OfertaAcademicaController::class, 'index']);
    Route::get('/ofertas/{id}', [OfertaAcademicaController::class, 'show']);
    Route::post('/ofertas', [OfertaAcademicaController::class, 'store']);
    Route::put('/ofertas/{id}', [OfertaAcademicaController::class, 'update']);
    Route::post('/ofertas/calcular-minimo', [OfertaAcademicaController::class, 'calcularMinimo']);
});
