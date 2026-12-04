<?php

namespace App\Exports;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class PackingMarcacionesReportExport
{
    private const HEADER_FILL = '1F4E79';

    private const HEADER_FONT = 'FFFFFF';

    public function __construct(
        private array $data,
        private string $dateFrom,
        private string $dateTo,
    ) {}

    public function build(): Xlsx
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Marcaciones Packing');

        $sheet->setCellValue('A1', 'Reporte de Marcaciones Packing');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->mergeCells('A1:H1');

        $sheet->setCellValue('A2', "Periodo: {$this->dateFrom} al {$this->dateTo}");
        $sheet->getStyle('A2')->getFont()->setItalic(true);
        $sheet->mergeCells('A2:H2');

        $headers = [
            'Marcado en',
            'Trabajador',
            'Documento',
            'Contratista',
            'Tarjeta (Serie)',
            'QR',
            'Ubicación',
            'Dispositivo',
        ];

        $headerRow = 4;
        foreach ($headers as $colIndex => $header) {
            $col = chr(65 + $colIndex);
            $sheet->setCellValue("{$col}{$headerRow}", $header);
        }

        $lastCol = chr(65 + count($headers) - 1);
        $sheet->getStyle("A{$headerRow}:{$lastCol}{$headerRow}")
            ->getFont()->setBold(true)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color(self::HEADER_FONT));
        $sheet->getStyle("A{$headerRow}:{$lastCol}{$headerRow}")
            ->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new \PhpOffice\PhpSpreadsheet\Style\Color(self::HEADER_FILL));
        $sheet->getStyle("A{$headerRow}:{$lastCol}{$headerRow}")
            ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $currentRow = $headerRow + 1;
        foreach ($this->data as $row) {
            $sheet->setCellValue("A{$currentRow}", $row['marcado_en'] ?? '-');
            $sheet->setCellValue("B{$currentRow}", $row['trabajador'] ?? '-');
            $sheet->setCellValue("C{$currentRow}", $row['documento'] ?? '-');
            $sheet->setCellValue("D{$currentRow}", $row['contratista'] ?? '-');
            $sheet->setCellValue("E{$currentRow}", $row['numero_serie'] ?? '-');
            $sheet->setCellValue("F{$currentRow}", $row['codigo_qr'] ?? '-');
            $sheet->setCellValue("G{$currentRow}", $row['ubicacion'] ?? '-');
            $sheet->setCellValue("H{$currentRow}", $row['device_id'] ?? '-');
            $currentRow++;
        }

        foreach (range('A', 'H') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $sheet->getStyle("A{$headerRow}:{$lastCol}".($currentRow - 1))
            ->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

        return new Xlsx($spreadsheet);
    }
}
