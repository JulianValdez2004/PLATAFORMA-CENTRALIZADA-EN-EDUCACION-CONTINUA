<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\InscripcionEmpresa;
use App\Models\OfertaAcademica;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class InscripcionEmpresaController extends Controller
{
    /**
     * Listar inscripciones globales de empresas.
     */
    public function index(Request $request): JsonResponse
    {
        $query = InscripcionEmpresa::with([
            'ofertaAcademica:oferta_academica_id,nombre,periodo_academico_id,estado_oferta_id,modalidad',
            'ofertaAcademica.periodoAcademico:periodo_academico_id,anio,periodo',
            'registradoPor:usuario_id,correo',
        ])->orderByDesc('creado_en');

        if ($request->filled('oferta_academica_id') && $request->oferta_academica_id !== 'Todas') {
            $query->where('oferta_academica_id', (int) $request->oferta_academica_id);
        }

        if ($request->filled('q')) {
            $q = '%' . strtolower(trim((string) $request->query('q'))) . '%';
            $query->where(function ($sub) use ($q) {
                $sub->whereRaw('LOWER(nombre_empresa) LIKE ?', [$q])
                    ->orWhereRaw('LOWER(nit) LIKE ?', [$q])
                    ->orWhereRaw('LOWER(ciudad) LIKE ?', [$q])
                    ->orWhereRaw('LOWER(correo_contacto) LIKE ?', [$q]);
            });
        }

        $lista = $query->get();

        return response()->json([
            'status' => 'success',
            'data' => $lista,
            'resumen' => [
                'total_empresas' => $lista->count(),
                'total_inscritos' => (int) $lista->sum('cantidad_inscritos'),
                'total_recaudado' => round((float) $lista->sum('monto_total'), 2),
            ],
        ]);
    }

    /**
     * Validar datos compartidos para registro y actualización de inscripción empresarial.
     */
    private function validarDatosEmpresa(Request $request): array
    {
        return $request->validate([
            'oferta_academica_id' => 'required|integer|exists:tbl_ofertas_academicas,oferta_academica_id',
            'nit' => 'required|string|max:40',
            'nombre_empresa' => 'required|string|max:200',
            'departamento' => 'required|string|max:120',
            'ciudad' => 'required|string|max:120',
            'direccion' => 'nullable|string|max:200',
            'nombre_contacto' => 'required|string|max:150',
            'correo_contacto' => 'required|email|max:150',
            'telefono_contacto' => 'required|regex:/^[0-9+\-\s()]{7,30}$/',
            'cantidad_inscritos' => 'required|integer|min:1|max:5000',
            'monto_total' => 'required|numeric|min:0',
            'archivo' => 'nullable|file|mimes:pdf,xlsx,xls|max:5120',
            'observaciones' => 'nullable|string|max:1000',
        ], [
            'oferta_academica_id.required' => 'Debes seleccionar el programa académico.',
            'nit.required' => 'El NIT de la empresa es obligatorio.',
            'nombre_empresa.required' => 'El nombre o razón social de la empresa es obligatorio.',
            'departamento.required' => 'El departamento es obligatorio.',
            'ciudad.required' => 'La ciudad es obligatoria.',
            'nombre_contacto.required' => 'El nombre del contacto es obligatorio.',
            'correo_contacto.required' => 'El correo de contacto es obligatorio.',
            'correo_contacto.email' => 'Ingresa un correo de contacto válido.',
            'telefono_contacto.required' => 'El teléfono de contacto es obligatorio.',
            'telefono_contacto.regex' => 'El teléfono de contacto debe tener entre 7 y 30 dígitos.',
            'cantidad_inscritos.required' => 'La cantidad de inscritos es obligatoria.',
            'cantidad_inscritos.min' => 'La cantidad de inscritos debe ser al menos 1.',
            'monto_total.required' => 'El precio total pactado es obligatorio.',
            'archivo.mimes' => 'El archivo de trabajadores debe ser PDF o Excel (.pdf, .xlsx, .xls).',
            'archivo.max' => 'El archivo no debe superar los 5 MB.',
        ]);
    }

    /**
     * Verificar cupos disponibles en la oferta y ampliar si el usuario lo confirmó.
     */
    private function verificarYAmpliarCupos(
        Request $request,
        OfertaAcademica $oferta,
        int $cantidadSolicitada,
        int $cuposLiberados = 0
    ): ?JsonResponse {
        $cuposRestantes = max(0, (int) $oferta->cupo_maximo - (int) $oferta->inscritos_confirmados + $cuposLiberados);

        if ($cantidadSolicitada <= $cuposRestantes) {
            return null;
        }

        $faltantes = $cantidadSolicitada - $cuposRestantes;
        if (!$request->boolean('ampliar_cupo')) {
            return response()->json([
                'error' => "La cantidad de trabajadores a inscribir ({$cantidadSolicitada}) supera los cupos disponibles ({$cuposRestantes}). Faltan {$faltantes} cupo(s).",
                'requiere_ampliacion_cupo' => true,
                'cupos_restantes' => $cuposRestantes,
                'cupos_faltantes' => $faltantes,
                'cupo_actual' => (int) $oferta->cupo_maximo,
                'cupo_nuevo' => (int) $oferta->cupo_maximo + $faltantes,
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $oferta->cupo_maximo = (int) $oferta->cupo_maximo + $faltantes;
        $oferta->save();

        return null;
    }

    /**
     * Registrar una inscripción global de empresa para un programa académico.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $this->validarDatosEmpresa($request);

        OfertaAcademica::sincronizarEstadosVencidos();
        $oferta = OfertaAcademica::findOrFail($validated['oferta_academica_id']);

        if (!$oferta->estaInscripcionAbierta()) {
            return response()->json([
                'error' => 'Solo se pueden registrar inscripciones de empresas en programas con estado de Inscripción Abierta vigente.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        if ($errorCupo = $this->verificarYAmpliarCupos($request, $oferta, (int) $validated['cantidad_inscritos'])) {
            return $errorCupo;
        }

        $archivoRuta = null;
        $archivoNombre = null;
        if ($request->hasFile('archivo')) {
            $file = $request->file('archivo');
            $diskName = config('filesystems.repositorio_disk', 'repositorio');
            $archivoNombre = $file->getClientOriginalName();
            $archivoRuta = $file->store("empresas/{$validated['oferta_academica_id']}", $diskName);
        }

        $usuario = $request->user();

        $registro = InscripcionEmpresa::create([
            'oferta_academica_id' => (int) $validated['oferta_academica_id'],
            'nit' => trim($validated['nit']),
            'nombre_empresa' => trim($validated['nombre_empresa']),
            'departamento' => trim($validated['departamento']),
            'ciudad' => trim($validated['ciudad']),
            'direccion' => !empty($validated['direccion']) ? trim($validated['direccion']) : null,
            'nombre_contacto' => trim($validated['nombre_contacto']),
            'correo_contacto' => strtolower(trim($validated['correo_contacto'])),
            'telefono_contacto' => trim($validated['telefono_contacto']),
            'cantidad_inscritos' => (int) $validated['cantidad_inscritos'],
            'monto_total' => round((float) $validated['monto_total'], 2),
            'archivo_ruta' => $archivoRuta,
            'archivo_nombre' => $archivoNombre,
            'observaciones' => !empty($validated['observaciones']) ? trim($validated['observaciones']) : null,
            'registrado_por' => $usuario ? $usuario->usuario_id : null,
            'creado_en' => now(),
        ]);

        $registro->load([
            'ofertaAcademica:oferta_academica_id,nombre,periodo_academico_id,estado_oferta_id,modalidad',
            'ofertaAcademica.periodoAcademico:periodo_academico_id,anio,periodo',
            'registradoPor:usuario_id,correo',
        ]);

        return response()->json([
            'status' => 'success',
            'mensaje' => 'Inscripción global de empresa registrada exitosamente.',
            'data' => $registro,
        ], Response::HTTP_CREATED);
    }

    /**
     * Visualizar en línea (o descargar si ?download=1) el archivo PDF/Excel de trabajadores adjunto.
     */
    public function descargarArchivo(Request $request, int $id)
    {
        $registro = InscripcionEmpresa::findOrFail($id);
        if (!$registro->archivo_ruta) {
            return response()->json(['error' => 'Esta inscripción empresarial no tiene archivo adjunto.'], 404);
        }

        $diskName = config('filesystems.repositorio_disk', 'repositorio');
        $disk = Storage::disk($diskName);
        if (!$disk->exists($registro->archivo_ruta)) {
            return response()->json(['error' => 'El archivo no se encontró en el almacenamiento.'], 404);
        }

        $filename = $registro->archivo_nombre ?: basename($registro->archivo_ruta);

        if ($request->boolean('download')) {
            return $disk->download($registro->archivo_ruta, $filename);
        }

        $fullPath = $disk->path($registro->archivo_ruta);
        $mimeType = $disk->mimeType($registro->archivo_ruta) ?: 'application/octet-stream';

        return response()->file($fullPath, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => 'inline; filename="' . $filename . '"',
        ]);
    }

    /**
     * Actualizar una inscripción empresarial existente (no se permite eliminar).
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $registro = InscripcionEmpresa::findOrFail($id);
        $validated = $this->validarDatosEmpresa($request);

        OfertaAcademica::sincronizarEstadosVencidos();
        $oferta = OfertaAcademica::findOrFail($validated['oferta_academica_id']);
        $mismaOferta = (int) $oferta->oferta_academica_id === (int) $registro->oferta_academica_id;

        if (!$mismaOferta && !$oferta->estaInscripcionAbierta()) {
            return response()->json([
                'error' => 'Solo puedes reasignar la inscripción a un programa con estado de Inscripción Abierta vigente.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $cuposLiberados = $mismaOferta ? (int) $registro->cantidad_inscritos : 0;
        if ($errorCupo = $this->verificarYAmpliarCupos($request, $oferta, (int) $validated['cantidad_inscritos'], $cuposLiberados)) {
            return $errorCupo;
        }

        if ($request->hasFile('archivo')) {
            $diskName = config('filesystems.repositorio_disk', 'repositorio');
            $disk = Storage::disk($diskName);
            if ($registro->archivo_ruta && $disk->exists($registro->archivo_ruta)) {
                $disk->delete($registro->archivo_ruta);
            }
            $file = $request->file('archivo');
            $registro->archivo_nombre = $file->getClientOriginalName();
            $registro->archivo_ruta = $file->store("empresas/{$validated['oferta_academica_id']}", $diskName);
        }

        $registro->oferta_academica_id = (int) $validated['oferta_academica_id'];
        $registro->nit = trim($validated['nit']);
        $registro->nombre_empresa = trim($validated['nombre_empresa']);
        $registro->departamento = trim($validated['departamento']);
        $registro->ciudad = trim($validated['ciudad']);
        $registro->direccion = !empty($validated['direccion']) ? trim($validated['direccion']) : null;
        $registro->nombre_contacto = trim($validated['nombre_contacto']);
        $registro->correo_contacto = strtolower(trim($validated['correo_contacto']));
        $registro->telefono_contacto = trim($validated['telefono_contacto']);
        $registro->cantidad_inscritos = (int) $validated['cantidad_inscritos'];
        $registro->monto_total = round((float) $validated['monto_total'], 2);
        $registro->observaciones = !empty($validated['observaciones']) ? trim($validated['observaciones']) : null;
        $registro->save();

        $registro->load([
            'ofertaAcademica:oferta_academica_id,nombre,periodo_academico_id,estado_oferta_id,modalidad',
            'ofertaAcademica.periodoAcademico:periodo_academico_id,anio,periodo',
            'registradoPor:usuario_id,correo',
        ]);

        return response()->json([
            'status' => 'success',
            'mensaje' => 'Inscripción de empresa actualizada correctamente.',
            'data' => $registro,
        ]);
    }
}
