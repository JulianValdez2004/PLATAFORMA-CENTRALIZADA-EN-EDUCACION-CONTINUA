<?php

namespace App\Services;

use App\Models\OfertaAcademica;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ReporteExcelOfertaService
{
    // Paleta Oficial Universidad del Valle
    private const COLOR_ROJO_UNIVALLE = 'C20E1A';
    private const COLOR_ROJO_OSCURO   = '9B1D1C';
    private const COLOR_AZUL_MARINO   = '0B1C30';
    private const COLOR_AZUL_PALE     = 'EFF6FF';
    private const COLOR_GRIS_FONDO    = 'F8FAFC';
    private const COLOR_GRIS_ZEBRA    = 'F1F5F9';
    private const COLOR_GRIS_BORDE    = 'CBD5E1';
    private const COLOR_VERDE_TEXTO   = '15803D';
    private const COLOR_VERDE_FONDO   = 'DCFCE7';
    private const COLOR_AMBAR_TEXTO   = 'B45309';
    private const COLOR_AMBAR_FONDO   = 'FEF3C7';

    /**
     * Genera el libro Excel institucional completo para la oferta académica.
     */
    public function generar(int $ofertaId): Spreadsheet
    {
        $oferta = OfertaAcademica::with([
            'categoria',
            'tipoInscripcion',
            'periodoAcademico',
            'estadoOferta',
            'docentes',
            'gastos',
            'inscripciones.aspirante.tipoAspirante',
            'inscripciones.aspirante.tipoDocumento',
            'inscripciones.aspirante.usuario',
            'inscripciones.liquidacion.descuento',
            'inscripciones.liquidacion.cuotas.comprobanteDocumento',
            'inscripcionesEmpresas',
        ])->findOrFail($ofertaId);

        $spreadsheet = new Spreadsheet();
        $spreadsheet->getProperties()
            ->setCreator('Universidad del Valle - Seccional Palmira')
            ->setLastModifiedBy('SIA Educación Continua')
            ->setTitle('Reporte Integral - ' . $oferta->nombre)
            ->setSubject('Liquidación y Control de Inscripciones')
            ->setDescription('Reporte financiero, padrón de aspirantes y control de cuotas');

        // Hoja 1: Resumen y Viabilidad Financiera
        $sheet1 = $spreadsheet->getActiveSheet();
        $sheet1->setTitle('Resumen y Viabilidad');
        $this->construirHoja1Resumen($sheet1, $oferta);

        // Hoja 2: Aspirantes y Liquidaciones
        $sheet2 = $spreadsheet->createSheet();
        $sheet2->setTitle('Aspirantes y Liquidación');
        $this->construirHoja2Aspirantes($sheet2, $oferta);

        // Hoja 3: Detalle y Control de Cuotas
        $sheet3 = $spreadsheet->createSheet();
        $sheet3->setTitle('Control de Cuotas');
        $this->construirHoja3Cuotas($sheet3, $oferta);

        // Hoja 4: Inscripciones Globales de Empresas
        $sheet4 = $spreadsheet->createSheet();
        $sheet4->setTitle('Empresas (Global)');
        $this->construirHoja4Empresas($sheet4, $oferta);

        // Seleccionar la primera hoja por defecto
        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    /**
     * HOJA 1: RESUMEN INSTITUCIONAL, FICHA TÉCNICA, DOCENTES, GASTOS Y VIABILIDAD
     */
    private function construirHoja1Resumen(Worksheet $sheet, OfertaAcademica $oferta): void
    {
        $sheet->setShowGridLines(true);

        // 1. Banner Institucional
        $sheet->mergeCells('A1:G1');
        $sheet->setCellValue('A1', 'UNIVERSIDAD DEL VALLE — SECCIONAL PALMIRA');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle('A1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::COLOR_ROJO_UNIVALLE);
        $sheet->getRowDimension(1)->setRowHeight(32);

        $sheet->mergeCells('A2:G2');
        $sheet->setCellValue('A2', 'SIA EDUCACIÓN CONTINUA • REPORTE INTEGRAL DE PROGRAMA ACADÉMICO');
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(10)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle('A2')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::COLOR_AZUL_MARINO);
        $sheet->getRowDimension(2)->setRowHeight(22);

        // 2. Ficha Técnica del Curso
        $row = 4;
        $sheet->mergeCells("A{$row}:G{$row}");
        $sheet->setCellValue("A{$row}", '1. FICHA TÉCNICA Y PARÁMETROS DEL PROGRAMA');
        $this->estilarSubtituloSeccion($sheet, "A{$row}:G{$row}");
        $sheet->getRowDimension($row)->setRowHeight(24);

        $row++;
        $codigoPeriodo = is_string($oferta->periodo_academico) && !empty($oferta->periodo_academico)
            ? $oferta->periodo_academico
            : (is_object($oferta->getRelationValue('periodoAcademico')) ? ($oferta->getRelationValue('periodoAcademico')->codigo ?? '2026-1') : '2026-1');

        $datosFicha = [
            ['Nombre del Programa:', $oferta->nombre, 'Periodo Académico:', $codigoPeriodo],
            ['Categoría Curricular:', $oferta->categoria?->nombre ?: 'Sin categoría', 'Tipo de Inscripción / Área:', $oferta->tipoInscripcion?->nombre ?: 'General'],
            ['Modalidad:', $oferta->modalidad, 'Intensidad Horaria:', ($oferta->intensidad_horaria ?: 0) . ' horas lectivas'],
            ['Cupo Máximo:', ($oferta->cupo_maximo ?: 0) . ' participantes', 'Inscritos Mínimos (Meta):', ($oferta->minimo_inscritos ?: 0) . ' participantes'],
            ['Precio Base por Participante:', (float) $oferta->precio_base, 'Meta Mínima de Recaudo:', (float) $oferta->recaudacion_minima],
            ['Apertura de Inscripciones:', $this->formatearFecha($oferta->fecha_apertura), 'Cierre de Inscripciones:', $this->formatearFecha($oferta->fecha_cierre_inscripciones)],
            ['Inicio de Clases:', $this->formatearFecha($oferta->fecha_inicio), 'Finalización de Clases:', $this->formatearFecha($oferta->fecha_fin)],
            ['Financiación a Cuotas:', $oferta->permite_cuotas ? ('Habilitada (Hasta ' . ($oferta->max_cuotas ?: 2) . ' cuotas)') : 'Pago Único (Contado)', 'Estado de la Convocatoria:', $oferta->estadoOferta?->nombre ?: 'Vigente'],
        ];

        foreach ($datosFicha as $item) {
            $sheet->setCellValue("A{$row}", $item[0]);
            $sheet->mergeCells("B{$row}:C{$row}");
            $sheet->setCellValue("B{$row}", $item[1]);

            $sheet->setCellValue("D{$row}", $item[2]);
            $sheet->mergeCells("E{$row}:G{$row}");
            $sheet->setCellValue("E{$row}", $item[3]);

            $sheet->getStyle("A{$row}")->getFont()->setBold(true)->setSize(9)->getColor()->setRGB('475569');
            $sheet->getStyle("B{$row}")->getFont()->setSize(9.5)->getColor()->setRGB('0F172A');
            $sheet->getStyle("D{$row}")->getFont()->setBold(true)->setSize(9)->getColor()->setRGB('475569');
            $sheet->getStyle("E{$row}")->getFont()->setSize(9.5)->getColor()->setRGB('0F172A');

            // Formato de moneda para los precios
            if (is_numeric($item[1])) {
                $sheet->getStyle("B{$row}")->getNumberFormat()->setFormatCode('"$"#,##0');
                $sheet->getStyle("B{$row}")->getFont()->setBold(true);
            }
            if (is_numeric($item[3])) {
                $sheet->getStyle("E{$row}")->getNumberFormat()->setFormatCode('"$"#,##0');
                $sheet->getStyle("E{$row}")->getFont()->setBold(true);
            }

            $sheet->getStyle("A{$row}:G{$row}")->getBorders()->getBottom()->setBorderStyle(Border::BORDER_HAIR)->getColor()->setRGB('E2E8F0');
            $sheet->getRowDimension($row)->setRowHeight(20);
            $row++;
        }

        // 3. Tabla de Equipo Docente
        $row += 2;
        $sheet->mergeCells("A{$row}:G{$row}");
        $sheet->setCellValue("A{$row}", '2. EQUIPO DOCENTE Y DISTRIBUCIÓN MODULAR DE HORAS');
        $this->estilarSubtituloSeccion($sheet, "A{$row}:G{$row}");
        $sheet->getRowDimension($row)->setRowHeight(24);

        $row++;
        $headersDocentes = ['#', 'Nombres y Apellidos del Docente', 'Materia / Módulo Temático', 'Horas Asignadas', 'Tarifa por Hora', 'Subtotal Honorarios', 'Correo Electrónico'];
        $cols = ['A', 'B', 'C', 'D', 'E', 'F', 'G'];
        foreach ($headersDocentes as $i => $h) {
            $sheet->setCellValue("{$cols[$i]}{$row}", $h);
        }
        $this->estilarCabeceraTabla($sheet, "A{$row}:G{$row}");
        $sheet->getRowDimension($row)->setRowHeight(22);

        $rowStartDoc = $row + 1;
        $idxDoc = 1;
        $totalHorasDoc = 0;
        $totalHonorariosDoc = 0.0;

        foreach ($oferta->docentes as $doc) {
            $row++;
            $horas = isset($doc->pivot->horas_asignadas) ? (int) $doc->pivot->horas_asignadas : (int) $oferta->intensidad_horaria;
            $tarifa = isset($doc->pivot->valor_hora) && (float) $doc->pivot->valor_hora > 0 ? (float) $doc->pivot->valor_hora : (float) $doc->valor_hora_base;
            $honorarios = isset($doc->pivot->valor_honorarios) && (float) $doc->pivot->valor_honorarios > 0 ? (float) $doc->pivot->valor_honorarios : ($horas * $tarifa);

            $totalHorasDoc += $horas;
            $totalHonorariosDoc += $honorarios;

            $sheet->setCellValue("A{$row}", $idxDoc++);
            $sheet->setCellValue("B{$row}", $doc->nombres_apellidos);
            $sheet->setCellValue("C{$row}", $doc->pivot?->area_materia ?: 'Docencia General');
            $sheet->setCellValue("D{$row}", $horas);
            $sheet->setCellValue("E{$row}", $tarifa);
            $sheet->setCellValue("F{$row}", $honorarios);
            $sheet->setCellValue("G{$row}", $doc->correo ?: 'No especificado');

            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("D{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle("E{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle("F{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

            $sheet->getStyle("E{$row}")->getNumberFormat()->setFormatCode('"$"#,##0');
            $sheet->getStyle("F{$row}")->getNumberFormat()->setFormatCode('"$"#,##0');

            $sheet->getStyle("A{$row}:G{$row}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('E2E8F0');
            $sheet->getRowDimension($row)->setRowHeight(19);
        }

        if ($idxDoc === 1) {
            $row++;
            $sheet->mergeCells("A{$row}:G{$row}");
            $sheet->setCellValue("A{$row}", 'No se registran docentes asignados a este programa.');
            $sheet->getStyle("A{$row}")->getFont()->setItalic(true)->getColor()->setRGB('64748B');
            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getRowDimension($row)->setRowHeight(20);
        } else {
            // Fila de Total Docentes
            $row++;
            $sheet->mergeCells("A{$row}:C{$row}");
            $sheet->setCellValue("A{$row}", 'TOTAL ASIGNACIÓN DOCENTE:');
            $sheet->setCellValue("D{$row}", "=SUM(D{$rowStartDoc}:D" . ($row - 1) . ")");
            $sheet->setCellValue("E{$row}", 'Subtotal:');
            $sheet->setCellValue("F{$row}", "=SUM(F{$rowStartDoc}:F" . ($row - 1) . ")");
            $sheet->setCellValue("G{$row}", '');

            $sheet->getStyle("A{$row}:G{$row}")->getFont()->setBold(true)->setSize(9.5);
            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle("E{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle("F{$row}")->getNumberFormat()->setFormatCode('"$"#,##0');
            $sheet->getStyle("A{$row}:G{$row}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F1F5F9');
            $sheet->getStyle("A{$row}:G{$row}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB(self::COLOR_GRIS_BORDE);
            $sheet->getRowDimension($row)->setRowHeight(22);
        }

        // 4. Tabla de Otros Gastos Operativos
        $row += 2;
        $sheet->mergeCells("A{$row}:G{$row}");
        $sheet->setCellValue("A{$row}", '3. OTROS GASTOS OPERATIVOS DEL PROGRAMA');
        $this->estilarSubtituloSeccion($sheet, "A{$row}:G{$row}");
        $sheet->getRowDimension($row)->setRowHeight(24);

        $row++;
        $sheet->setCellValue("A{$row}", '#');
        $sheet->mergeCells("B{$row}:D{$row}");
        $sheet->setCellValue("B{$row}", 'Concepto / Rubro de Gasto');
        $sheet->setCellValue("E{$row}", 'Observaciones');
        $sheet->mergeCells("F{$row}:G{$row}");
        $sheet->setCellValue("F{$row}", 'Valor del Gasto (COP)');
        $this->estilarCabeceraTabla($sheet, "A{$row}:G{$row}");
        $sheet->getRowDimension($row)->setRowHeight(22);

        $rowStartGastos = $row + 1;
        $idxGasto = 1;
        $totalGastos = 0.0;

        foreach ($oferta->gastos as $gasto) {
            $row++;
            $val = (float) $gasto->valor;
            $totalGastos += $val;

            $sheet->setCellValue("A{$row}", $idxGasto++);
            $sheet->mergeCells("B{$row}:D{$row}");
            $sheet->setCellValue("B{$row}", $gasto->concepto);
            $sheet->setCellValue("E{$row}", $gasto->observaciones ?: 'Sin observaciones');
            $sheet->mergeCells("F{$row}:G{$row}");
            $sheet->setCellValue("F{$row}", $val);

            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("F{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle("F{$row}")->getNumberFormat()->setFormatCode('"$"#,##0');

            $sheet->getStyle("A{$row}:G{$row}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('E2E8F0');
            $sheet->getRowDimension($row)->setRowHeight(19);
        }

        if ($idxGasto === 1) {
            $row++;
            $sheet->mergeCells("A{$row}:G{$row}");
            $sheet->setCellValue("A{$row}", 'No se registran rubros de gastos operativos adicionales.');
            $sheet->getStyle("A{$row}")->getFont()->setItalic(true)->getColor()->setRGB('64748B');
            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getRowDimension($row)->setRowHeight(20);
        } else {
            // Fila de Total Gastos
            $row++;
            $sheet->mergeCells("A{$row}:E{$row}");
            $sheet->setCellValue("A{$row}", 'TOTAL OTROS GASTOS OPERATIVOS:');
            $sheet->mergeCells("F{$row}:G{$row}");
            $sheet->setCellValue("F{$row}", "=SUM(F{$rowStartGastos}:F" . ($row - 1) . ")");

            $sheet->getStyle("A{$row}:G{$row}")->getFont()->setBold(true)->setSize(9.5);
            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle("F{$row}")->getNumberFormat()->setFormatCode('"$"#,##0');
            $sheet->getStyle("A{$row}:G{$row}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F1F5F9');
            $sheet->getStyle("A{$row}:G{$row}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB(self::COLOR_GRIS_BORDE);
            $sheet->getRowDimension($row)->setRowHeight(22);
        }

        // 5. Balance Financiero y Viabilidad
        $row += 2;
        $sheet->mergeCells("A{$row}:G{$row}");
        $sheet->setCellValue("A{$row}", '4. BALANCE FINANCIERO Y ANÁLISIS DE VIABILIDAD');
        $this->estilarSubtituloSeccion($sheet, "A{$row}:G{$row}");
        $sheet->getRowDimension($row)->setRowHeight(24);

        // Cálculos de liquidaciones reales
        $recaudoBrutoPleno = 0.0;
        $totalDescuentos = 0.0;
        $recaudoNetoLiquidado = 0.0;
        $totalPagadoConfirmado = 0.0;

        $inscripcionesActivas = $oferta->inscripciones->reject(
            fn($ins) => in_array($ins->estado_inscripcion, ['rechazada', 'cancelada'])
        );

        foreach ($inscripcionesActivas as $ins) {
            $liq = $ins->liquidacion;
            if ($liq) {
                $recaudoBrutoPleno += (float) $liq->valor_base;
                $totalDescuentos += (float) $liq->valor_descuento;
                $recaudoNetoLiquidado += (float) $liq->total_a_pagar;

                foreach ($liq->cuotas as $c) {
                    $est = $c->estado_pago ?: $c->estado;
                    if ($est === 'pagada') {
                        $totalPagadoConfirmado += (float) ($c->valor_confirmado ?: ($c->valor_esperado ?: $c->monto_esperado));
                    }
                }
            } else {
                $recaudoBrutoPleno += (float) $oferta->precio_base;
                $recaudoNetoLiquidado += (float) $oferta->precio_base;
                if ($ins->estado_inscripcion === 'aprobada') {
                    $totalPagadoConfirmado += (float) $oferta->precio_base;
                }
            }
        }

        $empresasInscritos = (int) ($oferta->inscripcionesEmpresas?->sum('cantidad_inscritos') ?? 0);
        $empresasRecaudo = (float) ($oferta->inscripcionesEmpresas?->sum('monto_total') ?? 0);

        $recaudoBrutoPleno += $empresasRecaudo;
        $recaudoNetoLiquidado += $empresasRecaudo;
        $totalPagadoConfirmado += $empresasRecaudo;
        $totalParticipantesGlobal = $inscripcionesActivas->count() + $empresasInscritos;

        $imprevistos = round(((int) $oferta->cupo_maximo * (float) $oferta->precio_base) * 0.05, 2);
        $costoOperativoTotal = $totalHonorariosDoc + $totalGastos + $imprevistos;
        $margenReal = $totalPagadoConfirmado - $costoOperativoTotal;
        $viabilidadAlcanzada = ($totalPagadoConfirmado >= (float) $oferta->recaudacion_minima) && ($totalPagadoConfirmado >= $costoOperativoTotal);

        $itemsBalance = [
            ['Total Participantes Registrados:', $totalParticipantesGlobal . ' inscritos (Ind: ' . $inscripcionesActivas->count() . ' / Emp: ' . $empresasInscritos . ')', 'Recaudo Bruto Pleno:', $recaudoBrutoPleno],
            ['Meta de Inscritos Mínimos:', ($oferta->minimo_inscritos ?: 0) . ' participantes', '(-) Total Descuentos Institucionales:', $totalDescuentos],
            ['Total Recaudado Efectivo (Caja):', $totalPagadoConfirmado, '(=) Recaudo Neto Facturado (Total):', $recaudoNetoLiquidado],
            ['Meta de Recaudación Mínima:', (float) $oferta->recaudacion_minima, '(-) Costo Operativo Total (Docentes + Gastos):', $costoOperativoTotal],
            ['Saldo Pendiente de Cobro:', max(0, $recaudoNetoLiquidado - $totalPagadoConfirmado), '(=) Margen Operacional Real Actual:', $margenReal],
            ['Estado de Viabilidad Financiera:', $viabilidadAlcanzada ? 'VIABILIDAD ALCANZADA (Punto de Equilibrio Cubierto)' : 'EN PROCESO (Faltante para cubrir punto de equilibrio)', 'Cobertura de Costos Operativos:', $costoOperativoTotal > 0 ? round(($totalPagadoConfirmado / $costoOperativoTotal) * 100, 1) . '%' : '100%'],
        ];

        foreach ($itemsBalance as $b) {
            $row++;
            $sheet->setCellValue("A{$row}", $b[0]);
            $sheet->mergeCells("B{$row}:C{$row}");
            $sheet->setCellValue("B{$row}", $b[1]);

            $sheet->setCellValue("D{$row}", $b[2]);
            $sheet->mergeCells("E{$row}:G{$row}");
            $sheet->setCellValue("E{$row}", $b[3]);

            $sheet->getStyle("A{$row}")->getFont()->setBold(true)->setSize(9)->getColor()->setRGB('475569');
            $sheet->getStyle("D{$row}")->getFont()->setBold(true)->setSize(9)->getColor()->setRGB('475569');
            $sheet->getStyle("B{$row}")->getFont()->setSize(9.5);
            $sheet->getStyle("E{$row}")->getFont()->setSize(9.5);

            if (is_numeric($b[1])) {
                $sheet->getStyle("B{$row}")->getNumberFormat()->setFormatCode('"$"#,##0');
                $sheet->getStyle("B{$row}")->getFont()->setBold(true);
            }
            if (is_numeric($b[3])) {
                $sheet->getStyle("E{$row}")->getNumberFormat()->setFormatCode('"$"#,##0');
                $sheet->getStyle("E{$row}")->getFont()->setBold(true);
            }

            // Resaltar margen y viabilidad
            if (str_contains($b[2], 'Margen Operacional Real')) {
                $sheet->getStyle("E{$row}")->getFont()->setBold(true)->setSize(10.5);
                $sheet->getStyle("E{$row}")->getFont()->getColor()->setRGB($margenReal >= 0 ? self::COLOR_VERDE_TEXTO : 'DC2626');
            }

            if (str_contains($b[0], 'Estado de Viabilidad')) {
                $sheet->getStyle("B{$row}")->getFont()->setBold(true);
                $sheet->getStyle("B{$row}")->getFont()->getColor()->setRGB($viabilidadAlcanzada ? self::COLOR_VERDE_TEXTO : self::COLOR_AMBAR_TEXTO);
            }

            $sheet->getStyle("A{$row}:G{$row}")->getBorders()->getBottom()->setBorderStyle(Border::BORDER_HAIR)->getColor()->setRGB('E2E8F0');
            $sheet->getRowDimension($row)->setRowHeight(21);
        }

        // Anchos automáticos de columna
        foreach (range('A', 'G') as $c) {
            $sheet->getColumnDimension($c)->setAutoSize(true);
        }
    }

    /**
     * HOJA 2: PADRÓN NOMINAL DE ASPIRANTES, CONDICIÓN, BENEFICIO, TOTALES Y SALDOS
     */
    private function construirHoja2Aspirantes(Worksheet $sheet, OfertaAcademica $oferta): void
    {
        $sheet->setShowGridLines(true);

        // 1. Banner
        $sheet->mergeCells('A1:R1');
        $sheet->setCellValue('A1', 'UNIVERSIDAD DEL VALLE — SECCIONAL PALMIRA');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle('A1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::COLOR_ROJO_UNIVALLE);
        $sheet->getRowDimension(1)->setRowHeight(28);

        $sheet->mergeCells('A2:R2');
        $sheet->setCellValue('A2', 'PADRÓN NOMINAL DE ASPIRANTES E INSCRIPCIONES • PROGRAMA: ' . mb_strtoupper($oferta->nombre));
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(10)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle('A2')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::COLOR_AZUL_MARINO);
        $sheet->getRowDimension(2)->setRowHeight(22);

        // 2. Cabeceras de la Tabla de Aspirantes
        $headers = [
            '#',
            'No. Inscripción',
            'Tipo Doc.',
            'No. Identificación',
            'Nombres y Apellidos del Aspirante',
            'Correo Electrónico',
            'Celular / Teléfono',
            'Ciudad Residencia',
            'Rol / Condición Institucional',
            'Beneficio Institucional',
            '% Dcto.',
            'Valor Base (COP)',
            'Descuento (COP)',
            'Total Liquidado (COP)',
            'Modalidad Pago',
            'Total Abonado / Pagado (COP)',
            'Saldo Pendiente (COP)',
            'Estado Inscripción',
        ];

        $cols = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L', 'M', 'N', 'O', 'P', 'Q', 'R'];
        $rowHeader = 4;

        foreach ($headers as $i => $h) {
            $sheet->setCellValue("{$cols[$i]}{$rowHeader}", $h);
        }
        $this->estilarCabeceraTabla($sheet, "A{$rowHeader}:R{$rowHeader}");
        $sheet->getRowDimension($rowHeader)->setRowHeight(26);

        // Freeze pane justo debajo de la cabecera
        $sheet->freezePane('E5');

        $row = $rowHeader;
        $rowStartData = $row + 1;
        $idx = 1;

        foreach ($oferta->inscripciones as $ins) {
            $row++;
            $asp = $ins->aspirante;
            $liq = $ins->liquidacion;

            // Valores de liquidación
            $valBase = $liq ? (float) $liq->valor_base : (float) $oferta->precio_base;
            $pctDesc = $liq ? ((float) $liq->porcentaje_aplicado / 100.0) : 0.0;
            $valDesc = $liq ? (float) $liq->valor_descuento : 0.0;
            $totalLiq = $liq ? (float) $liq->total_a_pagar : $valBase;

            // Calcular abonado real a partir de cuotas pagadas
            $totalAbonado = 0.0;
            if ($liq && $liq->cuotas->count() > 0) {
                foreach ($liq->cuotas as $c) {
                    $est = $c->estado_pago ?: $c->estado;
                    if ($est === 'pagada') {
                        $totalAbonado += (float) ($c->valor_confirmado ?: ($c->valor_esperado ?: $c->monto_esperado));
                    }
                }
            } else {
                if ($ins->estado_inscripcion === 'aprobada') {
                    $totalAbonado = $totalLiq;
                }
            }

            $totalCuotasLiq = $liq && $liq->cuotas ? $liq->cuotas->count() : 1;
            $modalidad = $liq ? ($liq->modalidad_pago === 'cuotas' ? ('Diferido (' . ($totalCuotasLiq > 0 ? $totalCuotasLiq : 2) . ' cuotas)') : 'Pago Contado') : 'Pago Contado';

            $sheet->setCellValue("A{$row}", $idx++);
            $sheet->setCellValue("B{$row}", $ins->codigo_inscripcion ?: ('INS-' . str_pad($ins->inscripcion_id, 5, '0', STR_PAD_LEFT)));
            $sheet->setCellValue("C{$row}", $asp?->tipoDocumento?->codigo ?: 'CC');
            $sheet->setCellValue("D{$row}", $asp?->numero_documento ?: 'Sin documento');
            $sheet->setCellValue("E{$row}", $asp ? trim($asp->nombres . ' ' . $asp->apellidos) : 'Sin nombre');
            $sheet->setCellValue("F{$row}", $asp?->correo ?: ($asp?->usuario?->correo ?: ($asp?->usuario?->email ?: 'Sin correo')));
            $sheet->setCellValue("G{$row}", $asp?->telefono ?: 'No registra');
            $sheet->setCellValue("H{$row}", $asp?->ciudad ?: ($asp?->ciudad_residencia ?: 'No especificada'));
            $sheet->setCellValue("I{$row}", $asp?->tipoAspirante?->nombre ?: 'Comunidad General');
            $sheet->setCellValue("J{$row}", $liq?->descuento?->nombre ?: ($pctDesc > 0 ? 'Descuento Institucional' : 'Tarifa Plena'));
            $sheet->setCellValue("K{$row}", $pctDesc);
            $sheet->setCellValue("L{$row}", $valBase);
            $sheet->setCellValue("M{$row}", $valDesc);
            $sheet->setCellValue("N{$row}", $totalLiq);
            $sheet->setCellValue("O{$row}", $modalidad);
            $sheet->setCellValue("P{$row}", $totalAbonado);
            $sheet->setCellValue("Q{$row}", "=N{$row}-P{$row}");
            $sheet->setCellValue("R{$row}", mb_strtoupper($ins->estado_inscripcion));

            // Alineaciones y formatos
            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("B{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("C{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("D{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("K{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle("L{$row}:N{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle("P{$row}:Q{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle("R{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            // Formato porcentaje y dinero
            $sheet->getStyle("K{$row}")->getNumberFormat()->setFormatCode('0.0%');
            $sheet->getStyle("L{$row}")->getNumberFormat()->setFormatCode('"$"#,##0');
            $sheet->getStyle("M{$row}")->getNumberFormat()->setFormatCode('"$"#,##0');
            $sheet->getStyle("N{$row}")->getNumberFormat()->setFormatCode('"$"#,##0');
            $sheet->getStyle("P{$row}")->getNumberFormat()->setFormatCode('"$"#,##0');
            $sheet->getStyle("Q{$row}")->getNumberFormat()->setFormatCode('"$"#,##0');

            // Formato condicional de estado de inscripción
            if ($ins->estado_inscripcion === 'aprobada') {
                $sheet->getStyle("R{$row}")->getFont()->setBold(true)->getColor()->setRGB(self::COLOR_VERDE_TEXTO);
                $sheet->getStyle("R{$row}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::COLOR_VERDE_FONDO);
            } elseif ($ins->estado_inscripcion === 'rechazada') {
                $sheet->getStyle("R{$row}")->getFont()->setBold(true)->getColor()->setRGB('DC2626');
                $sheet->getStyle("R{$row}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FEE2E2');
            } else {
                $sheet->getStyle("R{$row}")->getFont()->setBold(true)->getColor()->setRGB(self::COLOR_AMBAR_TEXTO);
                $sheet->getStyle("R{$row}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::COLOR_AMBAR_FONDO);
            }

            $sheet->getStyle("A{$row}:R{$row}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('E2E8F0');
            $sheet->getRowDimension($row)->setRowHeight(20);
        }

        // Fila de Totales de la Hoja de Aspirantes
        if ($idx > 1) {
            $row++;
            $sheet->mergeCells("A{$row}:K{$row}");
            $sheet->setCellValue("A{$row}", 'TOTALES GENERALES CONSOLIDADOS:');
            $sheet->setCellValue("L{$row}", "=SUM(L{$rowStartData}:L" . ($row - 1) . ")");
            $sheet->setCellValue("M{$row}", "=SUM(M{$rowStartData}:M" . ($row - 1) . ")");
            $sheet->setCellValue("N{$row}", "=SUM(N{$rowStartData}:N" . ($row - 1) . ")");
            $sheet->setCellValue("O{$row}", '');
            $sheet->setCellValue("P{$row}", "=SUM(P{$rowStartData}:P" . ($row - 1) . ")");
            $sheet->setCellValue("Q{$row}", "=SUM(Q{$rowStartData}:Q" . ($row - 1) . ")");
            $sheet->setCellValue("R{$row}", '');

            $sheet->getStyle("A{$row}:R{$row}")->getFont()->setBold(true)->setSize(9.5);
            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle("L{$row}:N{$row}")->getNumberFormat()->setFormatCode('"$"#,##0');
            $sheet->getStyle("P{$row}:Q{$row}")->getNumberFormat()->setFormatCode('"$"#,##0');

            $sheet->getStyle("A{$row}:R{$row}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E2E8F0');
            $sheet->getStyle("A{$row}:R{$row}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_MEDIUM)->getColor()->setRGB('94A3B8');
            $sheet->getRowDimension($row)->setRowHeight(24);

            // Activar autofiltros en el rango de datos
            $sheet->setAutoFilter("A{$rowHeader}:R" . ($row - 1));
        }

        foreach (range('A', 'R') as $c) {
            $sheet->getColumnDimension($c)->setAutoSize(true);
        }
    }

    /**
     * HOJA 3: CONTROL DE CUOTAS, RECIBOS BANCARIOS Y MONTOS CONFIRMADOS
     */
    private function construirHoja3Cuotas(Worksheet $sheet, OfertaAcademica $oferta): void
    {
        $sheet->setShowGridLines(true);

        // 1. Banner
        $sheet->mergeCells('A1:J1');
        $sheet->setCellValue('A1', 'UNIVERSIDAD DEL VALLE — SECCIONAL PALMIRA');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle('A1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::COLOR_ROJO_UNIVALLE);
        $sheet->getRowDimension(1)->setRowHeight(28);

        $sheet->mergeCells('A2:J2');
        $sheet->setCellValue('A2', 'TRAZABILIDAD Y CONTROL DE CUOTAS BANCARIAS • CURSO: ' . mb_strtoupper($oferta->nombre));
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(10)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle('A2')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::COLOR_AZUL_MARINO);
        $sheet->getRowDimension(2)->setRowHeight(22);

        // 2. Cabeceras
        $headers = [
            '#',
            'No. Inscripción',
            'Aspirante',
            'Documento Identidad',
            'Cuota',
            'Monto Programado (COP)',
            'Monto Confirmado en Recibo (COP)',
            'Estado de la Cuota',
            'Fecha de Confirmación',
            'Observaciones del Revisor',
        ];

        $cols = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J'];
        $rowHeader = 4;

        foreach ($headers as $i => $h) {
            $sheet->setCellValue("{$cols[$i]}{$rowHeader}", $h);
        }
        $this->estilarCabeceraTabla($sheet, "A{$rowHeader}:J{$rowHeader}");
        $sheet->getRowDimension($rowHeader)->setRowHeight(26);

        $sheet->freezePane('C5');

        $row = $rowHeader;
        $rowStartCuotas = $row + 1;
        $idxCuota = 1;

        foreach ($oferta->inscripciones as $ins) {
            if (in_array($ins->estado_inscripcion, ['rechazada', 'cancelada'])) {
                continue;
            }
            $asp = $ins->aspirante;
            $liq = $ins->liquidacion;

            if (!$liq || $liq->cuotas->count() === 0) {
                // Si no tiene registro modular de cuotas pero está aprobada, registramos como pago único
                $row++;
                $val = (float) ($liq ? $liq->total_a_pagar : $oferta->precio_base);
                $confirmado = ($ins->estado_inscripcion === 'aprobada') ? $val : 0.0;

                $sheet->setCellValue("A{$row}", $idxCuota++);
                $sheet->setCellValue("B{$row}", $ins->codigo_inscripcion ?: ('INS-' . $ins->inscripcion_id));
                $sheet->setCellValue("C{$row}", $asp ? trim($asp->nombres . ' ' . $asp->apellidos) : 'Sin nombre');
                $sheet->setCellValue("D{$row}", $asp?->numero_documento ?: 'Sin doc');
                $sheet->setCellValue("E{$row}", 'Pago Único (Contado)');
                $sheet->setCellValue("F{$row}", $val);
                $sheet->setCellValue("G{$row}", $confirmado);
                $sheet->setCellValue("H{$row}", $ins->estado_inscripcion === 'aprobada' ? 'PAGADA' : 'PENDIENTE');
                $sheet->setCellValue("I{$row}", $this->formatearFecha($ins->fecha_inscripcion));
                $sheet->setCellValue("J{$row}", 'Pago contado liquidado al registrar');

                $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("B{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("D{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("E{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("F{$row}:G{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                $sheet->getStyle("H{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                $sheet->getStyle("F{$row}")->getNumberFormat()->setFormatCode('"$"#,##0');
                $sheet->getStyle("G{$row}")->getNumberFormat()->setFormatCode('"$"#,##0');

                $sheet->getStyle("A{$row}:J{$row}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('E2E8F0');
                $sheet->getRowDimension($row)->setRowHeight(20);
                continue;
            }

            foreach ($liq->cuotas as $c) {
                $row++;
                $montoEsperado = (float) ($c->valor_esperado ?: $c->monto_esperado);
                $estadoCuota = $c->estado_pago ?: $c->estado;
                $montoConfirmado = (float) ($c->valor_confirmado ?: ($estadoCuota === 'pagada' ? $montoEsperado : 0.0));
                $fechaConfirmacion = $c->confirmado_en ?: ($c->fecha_pago ?: null);

                $sheet->setCellValue("A{$row}", $idxCuota++);
                $sheet->setCellValue("B{$row}", $ins->codigo_inscripcion ?: ('INS-' . $ins->inscripcion_id));
                $sheet->setCellValue("C{$row}", $asp ? trim($asp->nombres . ' ' . $asp->apellidos) : 'Sin nombre');
                $sheet->setCellValue("D{$row}", $asp?->numero_documento ?: 'Sin doc');
                $totalCuotas = $liq && $liq->cuotas ? $liq->cuotas->count() : max(1, (int) $c->numero_cuota);
                $sheet->setCellValue("E{$row}", 'Cuota ' . $c->numero_cuota . ' de ' . $totalCuotas);
                $sheet->setCellValue("F{$row}", $montoEsperado);
                $sheet->setCellValue("G{$row}", $montoConfirmado);
                $sheet->setCellValue("H{$row}", mb_strtoupper($estadoCuota));
                $sheet->setCellValue("I{$row}", $fechaConfirmacion ? $this->formatearFecha($fechaConfirmacion) : 'Pendiente');
                $sheet->setCellValue("J{$row}", $c->observaciones ?: ($estadoCuota === 'pagada' ? 'Comprobante bancario validado' : 'Pendiente de validación'));

                $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("B{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("D{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("E{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("F{$row}:G{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                $sheet->getStyle("H{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                $sheet->getStyle("F{$row}")->getNumberFormat()->setFormatCode('"$"#,##0');
                $sheet->getStyle("G{$row}")->getNumberFormat()->setFormatCode('"$"#,##0');

                // Color según estado de la cuota
                if ($estadoCuota === 'pagada') {
                    $sheet->getStyle("H{$row}")->getFont()->setBold(true)->getColor()->setRGB(self::COLOR_VERDE_TEXTO);
                    $sheet->getStyle("H{$row}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::COLOR_VERDE_FONDO);
                } elseif ($estadoCuota === 'en_revision') {
                    $sheet->getStyle("H{$row}")->getFont()->setBold(true)->getColor()->setRGB('1D4ED8');
                    $sheet->getStyle("H{$row}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::COLOR_AZUL_PALE);
                } elseif ($estadoCuota === 'rechazada') {
                    $sheet->getStyle("H{$row}")->getFont()->setBold(true)->getColor()->setRGB('DC2626');
                    $sheet->getStyle("H{$row}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FEE2E2');
                } else {
                    $sheet->getStyle("H{$row}")->getFont()->setBold(true)->getColor()->setRGB('64748B');
                }

                $sheet->getStyle("A{$row}:J{$row}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('E2E8F0');
                $sheet->getRowDimension($row)->setRowHeight(20);
            }
        }

        // Fila de Totales de Cuotas
        if ($idxCuota > 1) {
            $row++;
            $sheet->mergeCells("A{$row}:E{$row}");
            $sheet->setCellValue("A{$row}", 'TOTALES RECAUDO EN CUOTAS:');
            $sheet->setCellValue("F{$row}", "=SUM(F{$rowStartCuotas}:F" . ($row - 1) . ")");
            $sheet->setCellValue("G{$row}", "=SUM(G{$rowStartCuotas}:G" . ($row - 1) . ")");
            $sheet->mergeCells("H{$row}:J{$row}");
            $sheet->setCellValue("H{$row}", '');

            $sheet->getStyle("A{$row}:J{$row}")->getFont()->setBold(true)->setSize(9.5);
            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle("F{$row}:G{$row}")->getNumberFormat()->setFormatCode('"$"#,##0');

            $sheet->getStyle("A{$row}:J{$row}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E2E8F0');
            $sheet->getStyle("A{$row}:J{$row}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_MEDIUM)->getColor()->setRGB('94A3B8');
            $sheet->getRowDimension($row)->setRowHeight(24);

            $sheet->setAutoFilter("A{$rowHeader}:J" . ($row - 1));
        }

        foreach (range('A', 'J') as $c) {
            $sheet->getColumnDimension($c)->setAutoSize(true);
        }
    }

    /**
     * HOJA 4: INSCRIPCIONES GLOBALES DE EMPRESAS
     */
    private function construirHoja4Empresas(Worksheet $sheet, OfertaAcademica $oferta): void
    {
        $sheet->setShowGridLines(true);

        $sheet->mergeCells('A1:I1');
        $sheet->setCellValue('A1', 'INSCRIPCIONES GLOBALES DE EMPRESAS — ' . strtoupper($oferta->nombre));
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(12)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle('A1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::COLOR_ROJO_UNIVALLE);
        $sheet->getRowDimension(1)->setRowHeight(28);

        $headers = ['Empresa / Razón Social', 'NIT', 'Departamento', 'Ciudad', 'Contacto', 'Correo', 'Teléfono', 'Inscritos', 'Monto Pactado'];
        $row = 3;
        foreach ($headers as $idx => $titulo) {
            $col = Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue("{$col}{$row}", $titulo);
        }
        $this->estilarCabeceraTabla($sheet, "A{$row}:I{$row}");
        $sheet->getRowDimension($row)->setRowHeight(24);

        $empresas = $oferta->inscripcionesEmpresas ?? collect();
        if ($empresas->isEmpty()) {
            $row++;
            $sheet->mergeCells("A{$row}:I{$row}");
            $sheet->setCellValue("A{$row}", 'No hay inscripciones globales de empresas registradas para este programa.');
            $sheet->getStyle("A{$row}")->getFont()->setItalic(true)->getColor()->setRGB('64748B');
            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        } else {
            $totalInscritosEmp = 0;
            $totalMontoEmp = 0.0;
            foreach ($empresas as $emp) {
                $row++;
                $sheet->setCellValue("A{$row}", $emp->nombre_empresa);
                $sheet->setCellValue("B{$row}", $emp->nit);
                $sheet->setCellValue("C{$row}", $emp->departamento);
                $sheet->setCellValue("D{$row}", $emp->ciudad);
                $sheet->setCellValue("E{$row}", $emp->nombre_contacto);
                $sheet->setCellValue("F{$row}", $emp->correo_contacto);
                $sheet->setCellValue("G{$row}", $emp->telefono_contacto);
                $sheet->setCellValue("H{$row}", (int) $emp->cantidad_inscritos);
                $sheet->setCellValue("I{$row}", (float) $emp->monto_total);
                $sheet->getStyle("I{$row}")->getNumberFormat()->setFormatCode('"$"#,##0');
                $sheet->getStyle("H{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                $totalInscritosEmp += (int) $emp->cantidad_inscritos;
                $totalMontoEmp += (float) $emp->monto_total;
            }

            $row++;
            $sheet->mergeCells("A{$row}:G{$row}");
            $sheet->setCellValue("A{$row}", 'TOTAL EMPRESAS:');
            $sheet->setCellValue("H{$row}", $totalInscritosEmp);
            $sheet->setCellValue("I{$row}", $totalMontoEmp);
            $sheet->getStyle("A{$row}:I{$row}")->getFont()->setBold(true);
            $sheet->getStyle("A{$row}:I{$row}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::COLOR_GRIS_ZEBRA);
            $sheet->getStyle("H{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("I{$row}")->getNumberFormat()->setFormatCode('"$"#,##0');
        }

        foreach (range('A', 'I') as $c) {
            $sheet->getColumnDimension($c)->setAutoSize(true);
        }
    }

    /**
     * Estilar encabezado de sección temática.
     */
    private function estilarSubtituloSeccion(Worksheet $sheet, string $rango): void
    {
        $sheet->getStyle($rango)->getFont()->setBold(true)->setSize(10.5)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle($rango)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::COLOR_AZUL_MARINO);
        $sheet->getStyle($rango)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER)->setIndent(1);
    }

    /**
     * Estilar cabecera de tabla de datos.
     */
    private function estilarCabeceraTabla(Worksheet $sheet, string $rango): void
    {
        $sheet->getStyle($rango)->getFont()->setBold(true)->setSize(9.5)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle($rango)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::COLOR_ROJO_UNIVALLE);
        $sheet->getStyle($rango)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle($rango)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('FFFFFF');
    }

    private function formatearFecha(?string $fecha): string
    {
        if (!$fecha) return 'No definida';
        $limpia = explode('T', explode(' ', $fecha)[0])[0];
        $partes = explode('-', $limpia);
        if (count($partes) === 3) {
            return "{$partes[2]}/{$partes[1]}/{$partes[0]}";
        }
        return $fecha;
    }
}
