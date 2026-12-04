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

        return $this->streamSpreadsheet($spreadsheet, $fileName);
    }

    /**
     * Exporta el consolidado oficial del periodo (cursos y docentes por curso).
     */
    public function exportarConsolidadoPeriodo(Request $request): StreamedResponse
    {
        $periodo = $request->query('periodo');
        $query = OfertaAcademica::with(['categoria', 'periodoAcademico', 'estadoOferta', 'docentes'])
            ->withCount(['inscripciones', 'inscripciones as pagos_confirmados_count' => function ($q) {
                $q->where('estado_inscripcion', 'confirmada');
            }]);

        if ($periodo && $periodo !== 'todos') {
            $partes = explode('-', $periodo);
            if (count($partes) === 2) {
                $query->whereHas('periodoAcademico', function ($q) use ($partes) {
                    $q->where('anio', (int) $partes[0])->where('periodo', (int) $partes[1]);
                });
            }
        }

        $ofertas = $query->orderBy('oferta_academica_id', 'desc')->get();

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();

        // Hoja 1: Cursos del Periodo
        $sheetCursos = $spreadsheet->getActiveSheet();
        $sheetCursos->setTitle('Cursos del Periodo');
        $this->aplicarEncabezadoInstitucional(
            $sheetCursos,
            'SIA EDUCACIÓN CONTINUA • CONSOLIDADO DEL PERIODO ' . strtoupper($periodo ?: 'TODOS'),
            'K'
        );

        $headersCursos = ['Código', 'Programa de Educación Continua', 'Categoría', 'Modalidad', 'Periodo', 'Cupo Máximo', 'Inscritos', 'Pagos Confirmados', 'Precio Base', 'Recaudación Mínima', 'Estado'];
        $sheetCursos->fromArray([$headersCursos], null, 'A4');
        $this->estilizarCabeceraTabla($sheetCursos, 'A4:K4');

        $row = 5;
        $totalCupos = 0;
        $totalInscritos = 0;
        $totalPagos = 0;
        foreach ($ofertas as $idx => $oferta) {
            $inscritos = (int) ($oferta->inscripciones_count ?? 0);
            $pagos = (int) ($oferta->pagos_confirmados_count ?? 0);
            $totalCupos += (int) $oferta->cupo_maximo;
            $totalInscritos += $inscritos;
            $totalPagos += $pagos;

            $sheetCursos->fromArray([[
                $oferta->codigo_oferta ?: ('CUR-' . $oferta->oferta_academica_id),
                $oferta->nombre,
                $oferta->categoria?->nombre ?? '',
                $oferta->modalidad === 'Virtual' ? 'Virtual (PAT)' : $oferta->modalidad,
                is_object($oferta->periodoAcademico) ? ($oferta->periodoAcademico->anio . '-' . $oferta->periodoAcademico->periodo) : ($oferta->periodo_academico ?? ''),
                (int) $oferta->cupo_maximo,
                $inscritos,
                $pagos,
                (float) $oferta->precio_base,
                (float) $oferta->recaudacion_minima,
                $oferta->estadoOferta?->nombre ?? '',
            ]], null, 'A' . $row);

            $this->estilizarFilaDatos($sheetCursos, "A{$row}:K{$row}", $idx % 2 === 1);
            $sheetCursos->getStyle("I{$row}:J{$row}")->getNumberFormat()->setFormatCode('$ #,##0');
            $row++;
        }

        // Fila de totales
        $sheetCursos->fromArray([['TOTALES', '', '', '', '', $totalCupos, $totalInscritos, $totalPagos, '', '', '']], null, 'A' . $row);
        $this->estilizarFilaTotales($sheetCursos, "A{$row}:K{$row}");
        $this->autoAjustarColumnas($sheetCursos, 'A', 'K');

        // Hoja 2: Docentes por Curso
        $sheetDocentes = $spreadsheet->createSheet();
        $sheetDocentes->setTitle('Docentes por Curso');
        $this->aplicarEncabezadoInstitucional(
            $sheetDocentes,
            'SIA EDUCACIÓN CONTINUA • DOCENTES ASIGNADOS POR CURSO (' . strtoupper($periodo ?: 'TODOS') . ')',
            'J'
        );

        $headersDoc = ['Documento', 'Docente', 'Correo', 'Teléfono', 'Código Curso', 'Curso / Programa', 'Módulo / Área', 'Horas Asignadas', 'Valor Hora', 'Total Honorarios'];
        $sheetDocentes->fromArray([$headersDoc], null, 'A4');
        $this->estilizarCabeceraTabla($sheetDocentes, 'A4:J4');

        $rowDoc = 5;
        $totalHoras = 0;
        $totalHonorarios = 0;
        $idxDoc = 0;
        foreach ($ofertas as $oferta) {
            $codigoCurso = $oferta->codigo_oferta ?: ('CUR-' . $oferta->oferta_academica_id);
            foreach ($oferta->docentes as $doc) {
                $horas = (int) ($doc->pivot?->horas_asignadas ?? 0);
                $valorHora = (float) ($doc->pivot?->valor_hora ?? $doc->valor_hora_base ?? 0);
                $subtotal = $horas * $valorHora;
                $totalHoras += $horas;
                $totalHonorarios += $subtotal;

                $sheetDocentes->fromArray([[
                    $doc->numero_documento,
                    $doc->nombres_apellidos,
                    $doc->correo,
                    $doc->telefono,
                    $codigoCurso,
                    $oferta->nombre,
                    $doc->pivot?->area_materia ?? $doc->area_especialidad ?? '',
                    $horas,
                    $valorHora,
                    $subtotal,
                ]], null, 'A' . $rowDoc);

                $this->estilizarFilaDatos($sheetDocentes, "A{$rowDoc}:J{$rowDoc}", $idxDoc % 2 === 1);
                $sheetDocentes->getStyle("I{$rowDoc}:J{$rowDoc}")->getNumberFormat()->setFormatCode('$ #,##0');
                $rowDoc++;
                $idxDoc++;
            }
        }

        $sheetDocentes->fromArray([['TOTALES', '', '', '', '', '', '', $totalHoras, '', $totalHonorarios]], null, 'A' . $rowDoc);
        $this->estilizarFilaTotales($sheetDocentes, "A{$rowDoc}:J{$rowDoc}");
        $sheetDocentes->getStyle("J{$rowDoc}")->getNumberFormat()->setFormatCode('$ #,##0');
        $this->autoAjustarColumnas($sheetDocentes, 'A', 'J');

        $slugPeriodo = preg_replace('/[^A-Za-z0-9_\-]/', '_', $periodo ?: 'Todos');
        $fileName = "Consolidado_SIA_{$slugPeriodo}_" . date('Ymd_His') . ".xlsx";
        return $this->streamSpreadsheet($spreadsheet, $fileName);
    }

    /**
     * Exporta métricas operacionales de cursos de Educación Continua.
     */
    public function exportarMetricasCursos(Request $request): StreamedResponse
    {
        $periodo = $request->query('periodo');
        $query = OfertaAcademica::with(['periodoAcademico', 'estadoOferta'])
            ->withCount(['inscripciones', 'inscripciones as pagos_confirmados_count' => function ($q) {
                $q->where('estado_inscripcion', 'confirmada');
            }]);

        if ($periodo && $periodo !== 'todos') {
            $partes = explode('-', $periodo);
            if (count($partes) === 2) {
                $query->whereHas('periodoAcademico', function ($q) use ($partes) {
                    $q->where('anio', (int) $partes[0])->where('periodo', (int) $partes[1]);
                });
            }
        }

        $ofertas = $query->orderBy('oferta_academica_id', 'desc')->get();

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Métricas Operacionales');
        $this->aplicarEncabezadoInstitucional(
            $sheet,
            'SIA EDUCACIÓN CONTINUA • MÉTRICAS OPERACIONALES POR CURSO (' . strtoupper($periodo ?: 'TODOS') . ')',
            'H'
        );

        $sheet->fromArray([
            ['Código', 'Curso / Programa', 'Modalidad', 'Cupos', 'Inscritos', 'Pagos Confirmados', 'Ocupación (%)', 'Estado']
        ], null, 'A4');
        $this->estilizarCabeceraTabla($sheet, 'A4:H4');

        $row = 5;
        $totalCupos = 0;
        $totalInscritos = 0;
        $totalPagos = 0;
        foreach ($ofertas as $idx => $oferta) {
            $cupos = max(1, (int) $oferta->cupo_maximo);
            $inscritos = (int) ($oferta->inscripciones_count ?? 0);
            $pagos = (int) ($oferta->pagos_confirmados_count ?? 0);
            $ocupacion = round(($inscritos / $cupos) * 100, 1);

            $totalCupos += (int) $oferta->cupo_maximo;
            $totalInscritos += $inscritos;
            $totalPagos += $pagos;

            $sheet->fromArray([[
                $oferta->codigo_oferta ?: ('CUR-' . $oferta->oferta_academica_id),
                $oferta->nombre,
                $oferta->modalidad === 'Virtual' ? 'Virtual (PAT)' : $oferta->modalidad,
                (int) $oferta->cupo_maximo,
                $inscritos,
                $pagos,
                $ocupacion . '%',
                $oferta->estadoOferta?->nombre ?? '',
            ]], null, 'A' . $row);
            $this->estilizarFilaDatos($sheet, "A{$row}:H{$row}", $idx % 2 === 1);
            $row++;
        }

        $ocupacionTotal = $totalCupos > 0 ? round(($totalInscritos / $totalCupos) * 100, 1) . '%' : '0%';
        $sheet->fromArray([['TOTALES', '', '', $totalCupos, $totalInscritos, $totalPagos, $ocupacionTotal, '']], null, 'A' . $row);
        $this->estilizarFilaTotales($sheet, "A{$row}:H{$row}");
        $this->autoAjustarColumnas($sheet, 'A', 'H');

        $slugPeriodo = preg_replace('/[^A-Za-z0-9_\-]/', '_', $periodo ?: 'Todos');
        $fileName = "Metricas_Cursos_SIA_{$slugPeriodo}_" . date('Ymd_His') . ".xlsx";
        return $this->streamSpreadsheet($spreadsheet, $fileName);
    }

    private function aplicarEncabezadoInstitucional($sheet, string $subtitulo, string $ultimaCol): void
    {
        $sheet->mergeCells("A1:{$ultimaCol}1");
        $sheet->setCellValue('A1', 'UNIVERSIDAD DEL VALLE — SECCIONAL PALMIRA');
        $sheet->getStyle("A1:{$ultimaCol}1")->applyFromArray([
            'font' => ['bold' => true, 'size' => 13, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => 'C20E1A']],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER, 'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(28);

        $sheet->mergeCells("A2:{$ultimaCol}2");
        $sheet->setCellValue('A2', $subtitulo);
        $sheet->getStyle("A2:{$ultimaCol}2")->applyFromArray([
            'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => '0B1C30']],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER, 'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(2)->setRowHeight(20);
        $sheet->getRowDimension(3)->setRowHeight(8);
    }

    private function estilizarCabeceraTabla($sheet, string $rango): void
    {
        $sheet->getStyle($rango)->applyFromArray([
            'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => 'C20E1A']],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER, 'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => '9B1D1C']]],
        ]);
        $sheet->getRowDimension(4)->setRowHeight(22);
    }

    private function estilizarFilaDatos($sheet, string $rango, bool $zebra): void
    {
        $style = [
            'font' => ['size' => 10, 'color' => ['rgb' => '1E293B']],
            'alignment' => ['vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
        ];
        if ($zebra) {
            $style['fill'] = ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F1F5F9']];
        }
        $sheet->getStyle($rango)->applyFromArray($style);
    }

    private function estilizarFilaTotales($sheet, string $rango): void
    {
        $sheet->getStyle($rango)->applyFromArray([
            'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => '0B1C30']],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E2E8F0']],
            'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => '94A3B8']]],
        ]);
    }

    private function autoAjustarColumnas($sheet, string $inicio, string $fin): void
    {
        foreach (range($inicio, $fin) as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
    }

    private function streamSpreadsheet($spreadsheet, string $fileName): StreamedResponse
    {
        $response = new StreamedResponse(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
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
