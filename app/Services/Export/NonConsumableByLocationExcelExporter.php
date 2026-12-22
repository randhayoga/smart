<?php

namespace App\Services\Export;

use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Generates styled Microsoft Excel (.xlsx) workbooks for the Non-Consumable Assets by Location report.
 * Matches the same-location header, 7-column table layout, and A4 landscape print setup.
 */
class NonConsumableByLocationExcelExporter
{
    /**
     * Build the PhpSpreadsheet instance from a prepared report payload.
     *
     * @param  array{header: array<string, mixed>, rows: array<int, array<string, mixed>>}  $report
     */
    public function buildSpreadsheet(array $report): Spreadsheet
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Daftar Aset');

        $spreadsheet->getDefaultStyle()->getFont()
            ->setName('Arial')
            ->setSize(9);

        $header = $report['header'];
        $rows = $report['rows'];

        $currentRow = 1;

        // Title Row
        $sheet->mergeCells("A{$currentRow}:G{$currentRow}");
        $sheet->setCellValue("A{$currentRow}", $header['title']);
        $sheet->getStyle("A{$currentRow}")->applyFromArray([
            'font' => ['bold' => true, 'size' => 13],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);
        $sheet->getRowDimension($currentRow)->setRowHeight(22);
        $currentRow++;

        // Optional Subtitles (Room, Building - Floor, Period)
        $subtitles = array_values(array_filter([
            $header['subtitle_room'] ?? null,
            $header['subtitle_location'] ?? null,
            $header['subtitle_period'] ?? null,
        ], fn ($value) => is_string($value) && trim($value) !== ''));

        foreach ($subtitles as $subtitle) {
            $sheet->mergeCells("A{$currentRow}:G{$currentRow}");
            $sheet->setCellValue("A{$currentRow}", $subtitle);
            $sheet->getStyle("A{$currentRow}")->applyFromArray([
                'font' => ['bold' => true, 'size' => 10],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
            ]);
            $sheet->getRowDimension($currentRow)->setRowHeight(17);
            $currentRow++;
        }

        // Blank spacer row
        $currentRow++;

        // Table Header Row
        $tableHeaderRow = $currentRow;
        $headers = ['No', 'Nomor Aset', 'Nama', 'Merek', 'Kategori', 'Lokasi', 'Status'];
        foreach ($headers as $colIndex => $label) {
            $colLetter = chr(ord('A') + $colIndex);
            $sheet->setCellValue("{$colLetter}{$tableHeaderRow}", $label);
        }

        $sheet->getStyle("A{$tableHeaderRow}:G{$tableHeaderRow}")->applyFromArray([
            'font' => ['bold' => true, 'size' => 9],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'F1F5F9'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => '333333'],
                ],
            ],
        ]);
        $sheet->getRowDimension($tableHeaderRow)->setRowHeight(20);
        $currentRow++;

        // Data Rows
        $firstDataRow = $currentRow;
        foreach ($rows as $row) {
            $sheet->setCellValueExplicit("A{$currentRow}", (string) $row['no'], DataType::TYPE_NUMERIC);
            $sheet->setCellValueExplicit("B{$currentRow}", (string) $row['number'], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("C{$currentRow}", (string) $row['name'], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("D{$currentRow}", (string) $row['brand'], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("E{$currentRow}", (string) $row['category'], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("F{$currentRow}", (string) $row['location'], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("G{$currentRow}", (string) $row['status'], DataType::TYPE_STRING);
            $currentRow++;
        }

        $lastDataRow = $currentRow - 1;
        if ($lastDataRow >= $firstDataRow) {
            $sheet->getStyle("A{$firstDataRow}:G{$lastDataRow}")->applyFromArray([
                'alignment' => [
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => '333333'],
                    ],
                ],
            ]);

            $sheet->getStyle("A{$firstDataRow}:A{$lastDataRow}")
                ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("G{$firstDataRow}:G{$lastDataRow}")
                ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        // Auto-size columns with clean minimum widths
        $minWidths = [
            'A' => 6,
            'B' => 18,
            'C' => 24,
            'D' => 14,
            'E' => 24,
            'F' => 22,
            'G' => 12,
        ];

        foreach ($minWidths as $col => $minWidth) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        $sheet->calculateColumnWidths();
        foreach ($minWidths as $col => $minWidth) {
            $calculated = $sheet->getColumnDimension($col)->getWidth();
            if ($calculated < $minWidth) {
                $sheet->getColumnDimension($col)->setAutoSize(false);
                $sheet->getColumnDimension($col)->setWidth($minWidth);
            }
        }

        // A4 Landscape Print Setup (fit 1 page wide, repeat table header row)
        $pageSetup = $sheet->getPageSetup();
        $pageSetup->setPaperSize(PageSetup::PAPERSIZE_A4);
        $pageSetup->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);
        $pageSetup->setFitToWidth(1);
        $pageSetup->setFitToHeight(0);
        $pageSetup->setRowsToRepeatAtTopByStartAndEnd($tableHeaderRow, $tableHeaderRow);
        $sheet->setShowGridlines(true);

        return $spreadsheet;
    }

    /**
     * Stream the generated workbook as an HTTP download response.
     *
     * @param  array{header: array<string, mixed>, rows: array<int, array<string, mixed>>}  $report
     */
    public function toStreamedResponse(array $report, string $filename): StreamedResponse
    {
        $spreadsheet = $this->buildSpreadsheet($report);

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }
}
