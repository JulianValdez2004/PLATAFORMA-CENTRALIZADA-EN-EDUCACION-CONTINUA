<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\OfertaAcademica;
use App\Services\ReporteExcelOfertaService;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReporteExcelOfertaController extends Controller
{
    protected ReporteExcelOfertaService $excelService;

    public function __construct(ReporteExcelOfertaService $excelService)
    {
        $this->excelService = $excelService;
    }

    /**
     * Exporta el reporte integral de la oferta académica en formato Excel .xlsx
     * Incluye ficha técnica, docentes, gastos, viabilidad, aspirantes y control de cuotas.
     */
    public function exportarOferta(int $id, Request $request): StreamedResponse
    {
        $oferta = OfertaAcademica::findOrFail($id);

        $spreadsheet = $this->excelService->generar($id);

        // Generar nombre de archivo formal y limpio
        $slug = preg_replace('/[^A-Za-z0-9_\-]/', '_', $oferta->codigo_oferta ?: ('CUR-' . $oferta->oferta_academica_id));
        $fecha = date('Ymd_His');
        $fileName = "Reporte_SIA_{$slug}_{$fecha}.xlsx";

        $response = new StreamedResponse(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            // Desactivar precálculo pesado en streaming
            $writer->setPreCalculateFormulas(false);
            $writer->save('php://output');
        });

        $response->headers->set('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $response->headers->set('Content-Disposition', 'attachment; filename="' . $fileName . '"');
        $response->headers->set('Cache-Control', 'max-age=0, no-cache, no-store, must-revalidate');
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('Expires', '0');

        return $response;
    }
}
