<?php

use App\Http\Controllers\Api\AspiranteAdminController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ConfiguracionSoporteController;
use App\Http\Controllers\Api\DocenteAdminController;
use App\Http\Controllers\Api\DocumentoInscripcionController;
use App\Http\Controllers\Api\InscripcionController;
use App\Http\Controllers\Api\InscripcionEmpresaController;
use App\Http\Controllers\Api\NotificacionController;
use App\Http\Controllers\Api\OfertaAcademicaController;
use App\Http\Controllers\Api\ReporteExcelOfertaController;
use App\Http\Controllers\Api\ParametrosAcademicosController;
use App\Http\Controllers\Api\PlantillaDocumentoController;
use App\Http\Controllers\Api\RealtimeController;
use App\Http\Controllers\Api\RegistroAspiranteController;
use App\Http\Controllers\Api\ResumenAdminController;
use App\Http\Controllers\Api\UsuarioAdminController;
use App\Models\CarreraUnivalle;
use App\Models\CategoriaOferta;
use App\Models\Descuento;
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
| Rutas API - SIA Educación Continua (Seccional Palmira)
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
        'sistema' => 'SIA - Educación Continua API (Seccional Palmira)',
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
        'tipos_inscripcion' => TipoInscripcion::where('activo', true)->orderBy('nombre')->get(),
        'periodos_academicos' => PeriodoAcademico::orderBy('anio', 'desc')->orderBy('periodo', 'desc')->get(),
        'estados_oferta' => EstadoOferta::orderBy('estado_oferta_id')->get(),
        'categorias_ofertas' => CategoriaOferta::orderBy('nombre')->get(),
        'descuentos' => Descuento::with('tipoAspirante')->where('activo', true)->get(),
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
Route::get('/ofertas/{id}/imagen', [OfertaAcademicaController::class, 'streamImagen']);
Route::post('/ofertas/calcular-minimo', [OfertaAcademicaController::class, 'calcularMinimo']);

// Autenticación y Registro Real
Route::prefix('auth')->group(function () {
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/registro', [RegistroAspiranteController::class, 'registrar']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::put('/perfil', [AuthController::class, 'actualizarPerfil']);
        Route::post('/logout', [AuthController::class, 'logout']);
    });
});

// Canales de Ayuda y Soporte Institucional (Consulta Pública)
Route::get('/configuracion/soporte', [ConfiguracionSoporteController::class, 'show']);

// Plantillas y Formatos Oficiales de Inscripción (Descarga para Aspirantes)
Route::get('/plantillas-documentos', [PlantillaDocumentoController::class, 'index']);

// Subida y Consulta de Comprobantes en Google Drive
Route::post('/documentos-inscripcion', [DocumentoInscripcionController::class, 'store']);
Route::get('/documentos-inscripcion/{id}', [DocumentoInscripcionController::class, 'show']);
Route::get('/inscripciones/{inscripcionId}/documentos', [DocumentoInscripcionController::class, 'index']);

// Inscripciones de Aspirantes y Notificaciones del Sistema
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/notificaciones', [NotificacionController::class, 'index']);
    Route::patch('/notificaciones/{id}/leer', [NotificacionController::class, 'marcarLeida']);
    Route::post('/notificaciones/leer-todas', [NotificacionController::class, 'marcarTodasLeidas']);

    Route::post('/inscripciones', [InscripcionController::class, 'store']);
    Route::get('/mis-inscripciones', [InscripcionController::class, 'misInscripciones']);
    Route::post('/mis-inscripciones/{id}/corregir-documentos', [InscripcionController::class, 'corregirDocumentos']);
    Route::post('/mis-inscripciones/{id}/cuotas/{cuotaId}/subir-comprobante', [InscripcionController::class, 'subirComprobanteCuota']);
});

// Panel de Administración (Gestión de Personal, Cuentas y Ofertas)
Route::middleware('auth:sanctum')->prefix('admin')->group(function () {
    // Resumen Institucional y Métricas
    Route::get('/resumen/metricas', [ResumenAdminController::class, 'metricas']);

    // Gestión de Inscripciones (Revisión de documentos y cambios de estado)
    Route::get('/inscripciones', [InscripcionController::class, 'index']);
    Route::get('/inscripciones/{id}', [InscripcionController::class, 'show']);
    Route::patch('/inscripciones/{id}/cambiar-estado', [InscripcionController::class, 'cambiarEstado']);
    Route::post('/inscripciones/{id}/cuotas/{cuotaId}/confirmar-pago', [InscripcionController::class, 'confirmarPagoCuota']);
    Route::get('/devoluciones', [InscripcionController::class, 'listarDevoluciones']);
    Route::post('/devoluciones/{id}/completar', [InscripcionController::class, 'completarDevolucion']);

    // Gestión de Inscripciones Globales de Empresas
    Route::get('/inscripciones-empresas', [InscripcionEmpresaController::class, 'index']);
    Route::post('/inscripciones-empresas', [InscripcionEmpresaController::class, 'store']);
    Route::post('/inscripciones-empresas/{id}', [InscripcionEmpresaController::class, 'update']);
    Route::get('/inscripciones-empresas/{id}/archivo', [InscripcionEmpresaController::class, 'descargarArchivo']);

    // Gestión de Plantillas Documentales de Inscripción
    Route::get('/plantillas-documentos', [PlantillaDocumentoController::class, 'index']);
    Route::post('/plantillas-documentos', [PlantillaDocumentoController::class, 'store']);
    Route::put('/plantillas-documentos/{id}', [PlantillaDocumentoController::class, 'update']);
    Route::post('/plantillas-documentos/{id}', [PlantillaDocumentoController::class, 'update']);
    Route::patch('/plantillas-documentos/{id}/toggle-estado', [PlantillaDocumentoController::class, 'toggleEstado']);
    Route::delete('/plantillas-documentos/{id}', [PlantillaDocumentoController::class, 'destroy']);

    // Gestión de Usuarios y Personal
    Route::get('/usuarios', [UsuarioAdminController::class, 'index']);
    Route::post('/usuarios', [UsuarioAdminController::class, 'store']);
    Route::put('/usuarios/{id}', [UsuarioAdminController::class, 'update']);
    Route::patch('/usuarios/{id}/toggle-estado', [UsuarioAdminController::class, 'toggleEstado']);

    // Gestión de Docentes
    Route::get('/docentes', [DocenteAdminController::class, 'index']);
    Route::get('/docentes/pagos-por-periodo', [DocenteAdminController::class, 'pagosPorPeriodo']);
    Route::get('/docentes/{id}', [DocenteAdminController::class, 'show']);
    Route::post('/docentes', [DocenteAdminController::class, 'store']);
    Route::put('/docentes/{id}', [DocenteAdminController::class, 'update']);
    Route::patch('/docentes/{id}/toggle-estado', [DocenteAdminController::class, 'toggleEstado']);

    // Gestión de Aspirantes
    Route::get('/aspirantes', [AspiranteAdminController::class, 'index']);
    Route::get('/aspirantes/{id}', [AspiranteAdminController::class, 'show']);
    Route::put('/aspirantes/{id}', [AspiranteAdminController::class, 'update']);
    Route::patch('/aspirantes/{id}/toggle-estado', [AspiranteAdminController::class, 'toggleEstado']);

    // Gestión de Ofertas Académicas
    Route::get('/ofertas', [OfertaAcademicaController::class, 'index']);
    Route::get('/ofertas/{id}', [OfertaAcademicaController::class, 'show']);
    Route::get('/ofertas/{id}/exportar-excel', [ReporteExcelOfertaController::class, 'exportarOferta']);
    Route::get('/reportes/consolidado-periodo', [ReporteExcelOfertaController::class, 'exportarConsolidadoPeriodo']);
    Route::get('/reportes/metricas-cursos', [ReporteExcelOfertaController::class, 'exportarMetricasCursos']);
    Route::post('/ofertas', [OfertaAcademicaController::class, 'store']);
    Route::post('/ofertas/{id}', [OfertaAcademicaController::class, 'update']);
    Route::put('/ofertas/{id}', [OfertaAcademicaController::class, 'update']);
    Route::post('/ofertas/calcular-minimo', [OfertaAcademicaController::class, 'calcularMinimo']);

    // Gestión de Parámetros Académicos (Periodos y Categorías de Filtrado)
    Route::prefix('parametros')->group(function () {
        // Periodos Académicos
        Route::get('/periodos', [ParametrosAcademicosController::class, 'indexPeriodos']);
        Route::post('/periodos', [ParametrosAcademicosController::class, 'storePeriodo']);
        Route::put('/periodos/{id}', [ParametrosAcademicosController::class, 'updatePeriodo']);
        Route::patch('/periodos/{id}/toggle-estado', [ParametrosAcademicosController::class, 'toggleEstadoPeriodo']);
        Route::delete('/periodos/{id}', [ParametrosAcademicosController::class, 'destroyPeriodo']);

        // Categorías y Áreas de Cursos
        Route::get('/areas', [ParametrosAcademicosController::class, 'indexAreas']);
        Route::post('/areas', [ParametrosAcademicosController::class, 'storeArea']);
        Route::put('/areas/{id}', [ParametrosAcademicosController::class, 'updateArea']);
        Route::patch('/areas/{id}/toggle-estado', [ParametrosAcademicosController::class, 'toggleEstadoArea']);
        Route::delete('/areas/{id}', [ParametrosAcademicosController::class, 'destroyArea']);

        // Tipos de Programa (Cursos, Diplomados, Talleres)
        Route::get('/categorias-oferta', [ParametrosAcademicosController::class, 'indexCategoriasOferta']);

        // Descuentos Institucionales por Rol de Aspirante
        Route::get('/descuentos', [ParametrosAcademicosController::class, 'indexDescuentos']);
        Route::put('/descuentos/{id}', [ParametrosAcademicosController::class, 'updateDescuento']);
    });

    // Configuración del Sistema y Canales de Soporte
    Route::prefix('configuracion')->group(function () {
        Route::get('/soporte', [ConfiguracionSoporteController::class, 'show']);
        Route::put('/soporte', [ConfiguracionSoporteController::class, 'update']);
    });
});

// Descarga / visualización de archivos en almacenamiento local
Route::get('/archivos/descargar', function (\Illuminate\Http\Request $request) {
    $path = trim(str_replace(['\\', '..'], ['/', ''], (string) $request->query('path', '')), '/');
    $disk = \Illuminate\Support\Facades\Storage::disk('repositorio');

    if ($path === '' || !$disk->exists($path)) {
        return response()->json(['message' => 'Archivo no encontrado'], 404);
    }

    if ($request->boolean('download')) {
        return $disk->download($path);
    }

    return $disk->response($path, basename($path), [
        'Content-Disposition' => 'inline; filename="' . basename($path) . '"',
    ]);
});
