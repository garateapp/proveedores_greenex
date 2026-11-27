<?php

namespace App\Exports;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class MatrizDocumentacionExport
{
    private const HEADER_FILL = '1F4E79';

    private const HEADER_FONT = 'FFFFFF';

    private const COLORS = [
        'vigente' => 'C6EFCE',
        'faltante' => 'FFC7CE',
        'otro_contratista' => 'FCE4D6',
        'vencido' => 'FF9999',
        'pendiente_validacion' => 'FFEB9C',
        'rechazado' => 'E4B7B7',
    ];

    public function __construct(
        private array $matriz,
        private string $generadoEn,
    ) {}

    public function build(): Xlsx
    {
        $spreadsheet = new Spreadsheet;

        $this->buildMatrizSheet($spreadsheet);
        $this->buildDetalleSheet($spreadsheet);

        $spreadsheet->setActiveSheetIndex(0);

        return new Xlsx($spreadsheet);
    }

    private function buildMatrizSheet(Spreadsheet $spreadsheet): void
    {
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Matriz');

        $tiposDocumentos = $this->matriz['tipos_documentos'];
        $headers = [
            'Documento',
            'Trabajador',
            'Estado',
            'Contratista',
            'Total',
            'Vigentes',
            'Faltantes',
        ];

        foreach ($tiposDocumentos as $tipo) {
            $headers[] = $tipo['nombre'];
        }

        $headerRow = 4;
        $lastColumn = Coordinate::stringFromColumnIndex(count($headers));

        $sheet->setCellValue('A1', 'Matriz de documentación de trabajadores');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->mergeCells("A1:{$lastColumn}1");

        $sheet->setCellValue('A2', "Generado: {$this->generadoEn}");
        $sheet->mergeCells("A2:{$lastColumn}2");

        $this->writeHeaderRow($sheet, $headerRow, $headers);

        $row = $headerRow + 1;

        foreach ($this->matriz['filas'] as $fila) {
            $sheet->setCellValue("A{$row}", $fila['documento']);
            $sheet->setCellValue("B{$row}", $fila['nombre_completo']);
            $sheet->setCellValue("C{$row}", $fila['estado'] === 'activo' ? 'Activo' : 'Inactivo');
            $sheet->setCellValue("D{$row}", $fila['contratista']['razon_social'] ?? 'Sin contratista');
            $sheet->setCellValue("E{$row}", $fila['total']);
            $sheet->setCellValue("F{$row}", $fila['vigentes']);
            $sheet->setCellValue("G{$row}", $fila['faltantes']);

            $column = 8;

            foreach ($tiposDocumentos as $tipo) {
                $celda = $fila['celdas'][(string) $tipo['id']] ?? ['estado' => 'faltante'];
                $cell = Coordinate::stringFromColumnIndex($column).$row;

                $sheet->setCellValue($cell, $this->statusLabel($celda['estado']));
                $this->applyCellFill($sheet, $cell, $this->statusColor($celda['estado']));
                $sheet->getStyle($cell)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $column++;
            }

            $sheet->getStyle("A{$row}:{$lastColumn}{$row}")->applyFromArray($this->thinBorder());
            $row++;
        }

        $lastRow = $row - 1;

        if ($lastRow >= $headerRow + 1) {
            $sheet->setAutoFilter("A{$headerRow}:{$lastColumn}{$lastRow}");
        }

        $sheet->freezePane("E{$headerRow}");

        foreach (range(1, count($headers)) as $column) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($column))->setAutoSize(true);
        }
    }

    private function buildDetalleSheet(Spreadsheet $spreadsheet): void
    {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('Detalle');

        $headers = [
            'Documento',
            'Trabajador',
            'Contratista',
            'Tipo de documento',
            'Estado',
            'Motivo',
            'Fecha documento',
            'Vencimiento',
        ];

        $this->writeHeaderRow($sheet, 1, $headers);

        $row = 2;

        foreach ($this->matriz['filas'] as $fila) {
            foreach ($this->matriz['tipos_documentos'] as $tipo) {
                $celda = $fila['celdas'][(string) $tipo['id']] ?? ['estado' => 'faltante'];

                $sheet->setCellValue("A{$row}", $fila['documento']);
                $sheet->setCellValue("B{$row}", $fila['nombre_completo']);
                $sheet->setCellValue("C{$row}", $fila['contratista']['razon_social'] ?? 'Sin contratista');
                $sheet->setCellValue("D{$row}", $tipo['nombre']);
                $sheet->setCellValue("E{$row}", $this->statusLabel($celda['estado']));
                $sheet->setCellValue("F{$row}", $celda['motivo'] ?? '');
                $sheet->setCellValue("G{$row}", $celda['fecha'] ?? '');
                $sheet->setCellValue("H{$row}", $celda['fecha_vencimiento'] ?? '');

                $this->applyCellFill($sheet, "E{$row}", $this->statusColor($celda['estado']));
                $row++;
            }
        }

        $sheet->setAutoFilter("A1:H{$row}");
        $sheet->freezePane('A2');

        foreach (range(1, 8) as $column) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($column))->setAutoSize(true);
        }
    }

    private function writeHeaderRow(Worksheet $sheet, int $row, array $headers): void
    {
        $column = 1;

        foreach ($headers as $header) {
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($column).$row, $header);
            $column++;
        }

        $lastColumn = Coordinate::stringFromColumnIndex(count($headers));

        $sheet->getStyle("A{$row}:{$lastColumn}{$row}")
            ->getFont()
            ->setBold(true)
            ->getColor()
            ->setRGB(self::HEADER_FONT);

        $sheet->getStyle("A{$row}:{$lastColumn}{$row}")
            ->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->setStartColor(new Color(self::HEADER_FILL));

        $sheet->getStyle("A{$row}:{$lastColumn}{$row}")
            ->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_CENTER)
            ->setWrapText(true);

        $sheet->getRowDimension($row)->setRowHeight(30);
    }

    private function applyCellFill(Worksheet $sheet, string $cell, string $color): void
    {
        $sheet->getStyle($cell)
            ->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->setStartColor(new Color($color));
    }

    private function thinBorder(): array
    {
        return [
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => 'D9D9D9'],
                ],
            ],
        ];
    }

    private function statusLabel(string $estado): string
    {
        return [
            'vigente' => 'Vigente',
            'faltante' => 'Falta',
            'otro_contratista' => 'Otro contratista',
            'vencido' => 'Vencido',
            'pendiente_validacion' => 'Pendiente',
            'rechazado' => 'Rechazado',
        ][$estado] ?? $estado;
    }

    private function statusColor(string $estado): string
    {
        return self::COLORS[$estado] ?? 'FFFFFF';
    }
}
