<?php

namespace App\Services\Export;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Generates audit-ready Microsoft Excel (.xlsx) workbooks for Preventive Maintenance exports.
 * Matches maintenance_template_smart.xlsx styling, vertical location/asset merges, and A4 landscape print repeat.
 */
class PreventiveMaintenanceExcelExporter
{
    /**
     * Build the PhpSpreadsheet workbook from a prepared Preventive Maintenance report payload.
     *
     * @param  array<string, mixed>  $report
     */
    public function buildSpreadsheet(array $report): Spreadsheet
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Checklist Maintenance');

        $spreadsheet->getDefaultStyle()->getFont()
            ->setName('Calibri')
            ->setSize(8);

        $mode = (string) $report['mode'];
        $header = $report['header'];
        $timeColumns = $report['time_columns'];
        $assets = $report['assets'];
        $notes = $report['notes'];
        $exportedBy = (string) ($report['exported_by'] ?? '-');

        $timeColCount = count($timeColumns);
        $firstTimeColIdx = 9; // Column I
        $lastTimeColIdx = $firstTimeColIdx + $timeColCount - 1;
        $performerColIdx = $lastTimeColIdx + 1;
        $lastColLetter = Coordinate::stringFromColumnIndex($performerColIdx);
        $firstTimeColLetter = Coordinate::stringFromColumnIndex($firstTimeColIdx);
        $lastTimeColLetter = Coordinate::stringFromColumnIndex($lastTimeColIdx);

        $currentRow = 1;

        // Row 1: Title
        $sheet->mergeCells("A{$currentRow}:{$lastColLetter}{$currentRow}");
        $sheet->setCellValue("A{$currentRow}", $header['title']);
        $sheet->getStyle("A{$currentRow}")->applyFromArray([
            'font' => ['bold' => true, 'size' => 12],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);
        $sheet->getRowDimension($currentRow)->setRowHeight(22);
        $currentRow++;

        // Metadata Rows: Pekerjaan, Jadwal, [Bulan], Tahun
        $metaLines = [
            "Pekerjaan: {$header['instruction']}",
            "Jadwal: {$header['schedule_label']}",
        ];
        if (!empty($header['month_label'])) {
            $metaLines[] = "Bulan: {$header['month_label']}";
        }
        $metaLines[] = "Tahun: {$header['year_label']}";

        foreach ($metaLines as $line) {
            $sheet->mergeCells("A{$currentRow}:{$lastColLetter}{$currentRow}");
            $sheet->setCellValue("A{$currentRow}", $line);
            $sheet->getStyle("A{$currentRow}")->applyFromArray([
                'font' => ['bold' => true, 'size' => 9],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_LEFT,
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
            ]);
            $sheet->getRowDimension($currentRow)->setRowHeight(16);
            $currentRow++;
        }

        // Table Header (2 rows)
        $headerRow1 = $currentRow;
        $headerRow2 = $currentRow + 1;

        $sheet->mergeCells("A{$headerRow1}:A{$headerRow2}");
        $sheet->setCellValue("A{$headerRow1}", 'Lokasi (Gedung)');

        $sheet->mergeCells("B{$headerRow1}:C{$headerRow1}");
        $sheet->setCellValue("B{$headerRow1}", 'Lokasi (Lantai)');
        $sheet->setCellValue("B{$headerRow2}", 'Lantai');
        $sheet->setCellValue("C{$headerRow2}", 'Nama Ruangan');

        $sheet->mergeCells("D{$headerRow1}:G{$headerRow1}");
        $sheet->setCellValue("D{$headerRow1}", 'Detail Aset');
        $sheet->setCellValue("D{$headerRow2}", 'Nomor');
        $sheet->setCellValue("E{$headerRow2}", 'Tipe');
        $sheet->setCellValue("F{$headerRow2}", 'Merk');
        $sheet->setCellValue("G{$headerRow2}", 'Spesifikasi');

        $sheet->mergeCells("H{$headerRow1}:H{$headerRow2}");
        $sheet->setCellValue("H{$headerRow1}", 'Detail Checklist');

        if ($mode === 'yearly') {
            $sheet->mergeCells("{$firstTimeColLetter}{$headerRow1}:{$firstTimeColLetter}{$headerRow2}");
            $sheet->setCellValue("{$firstTimeColLetter}{$headerRow1}", $header['table_group_title']);
        } else {
            if ($timeColCount > 1) {
                $sheet->mergeCells("{$firstTimeColLetter}{$headerRow1}:{$lastTimeColLetter}{$headerRow1}");
            }
            $sheet->setCellValue("{$firstTimeColLetter}{$headerRow1}", $header['table_group_title']);
            foreach ($timeColumns as $idx => $colDef) {
                $colLetter = Coordinate::stringFromColumnIndex($firstTimeColIdx + $idx);
                $sheet->setCellValueExplicit("{$colLetter}{$headerRow2}", (string) $colDef['label'], DataType::TYPE_STRING);
            }
        }

        $sheet->mergeCells("{$lastColLetter}{$headerRow1}:{$lastColLetter}{$headerRow2}");
        $sheet->setCellValue("{$lastColLetter}{$headerRow1}", "Nama\nPetugas");

        $sheet->getStyle("A{$headerRow1}:{$lastColLetter}{$headerRow2}")->applyFromArray([
            'font' => ['bold' => true, 'size' => 9],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'DBE5F2'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => '000000'],
                ],
            ],
        ]);
        $sheet->getRowDimension($headerRow1)->setRowHeight(20);
        $sheet->getRowDimension($headerRow2)->setRowHeight(18);

        $currentRow = $headerRow2 + 1;
        $firstDataRow = $currentRow;

        // Track contiguous building (level_1) and floor (level_1 + level_2) row spans for vertical merging
        $buildingSpans = [];
        $floorSpans = [];

        if (empty($assets)) {
            $sheet->mergeCells("A{$currentRow}:{$lastColLetter}{$currentRow}");
            $sheet->setCellValue("A{$currentRow}", 'Tidak ada data aset aktif untuk jadwal ini.');
            $sheet->getStyle("A{$currentRow}:{$lastColLetter}{$currentRow}")->applyFromArray([
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => '000000'],
                    ],
                ],
            ]);
            $sheet->getRowDimension($currentRow)->setRowHeight(22);
            $currentRow++;
        } else {
            foreach ($assets as $asset) {
                $checklistRows = $asset['checklist_rows'];
                $rowCount = max(1, count($checklistRows));
                $startRow = $currentRow;
                $endRow = $startRow + $rowCount - 1;

                // Track building span
                $bKey = (string) $asset['level_1'];
                $lastBIdx = count($buildingSpans) - 1;
                if ($lastBIdx >= 0 && $buildingSpans[$lastBIdx]['label'] === $bKey) {
                    $buildingSpans[$lastBIdx]['end'] = $endRow;
                } else {
                    $buildingSpans[] = ['label' => $bKey, 'start' => $startRow, 'end' => $endRow];
                }

                // Track floor span (scoped to same building)
                $fCompositeKey = $bKey . "\0" . (string) $asset['level_2'];
                $lastFIdx = count($floorSpans) - 1;
                if ($lastFIdx >= 0 && $floorSpans[$lastFIdx]['key'] === $fCompositeKey) {
                    $floorSpans[$lastFIdx]['end'] = $endRow;
                } else {
                    $floorSpans[] = [
                        'key' => $fCompositeKey,
                        'label' => (string) $asset['level_2'],
                        'start' => $startRow,
                        'end' => $endRow,
                    ];
                }

                // Asset-level merged cells (C:G and performer column)
                $sheet->setCellValueExplicit("C{$startRow}", (string) $asset['level_3'], DataType::TYPE_STRING);
                $sheet->setCellValueExplicit("D{$startRow}", (string) $asset['number'], DataType::TYPE_STRING);
                $sheet->setCellValueExplicit("E{$startRow}", (string) $asset['type_label'], DataType::TYPE_STRING);
                $sheet->setCellValueExplicit("F{$startRow}", (string) $asset['brand'], DataType::TYPE_STRING);
                $sheet->setCellValueExplicit("G{$startRow}", (string) $asset['specification'], DataType::TYPE_STRING);
                $sheet->setCellValueExplicit("{$lastColLetter}{$startRow}", (string) $asset['performers_text'], DataType::TYPE_STRING);

                if ($endRow > $startRow) {
                    foreach (['C', 'D', 'E', 'F', 'G', $lastColLetter] as $mergeCol) {
                        $sheet->mergeCells("{$mergeCol}{$startRow}:{$mergeCol}{$endRow}");
                    }
                }

                // Checklist rows & time bucket results
                foreach ($checklistRows as $ciIdx => $ciRow) {
                    $r = $startRow + $ciIdx;
                    $sheet->setCellValueExplicit("H{$r}", (string) $ciRow['label'], DataType::TYPE_STRING);

                    foreach ($timeColumns as $colIdx => $colDef) {
                        $val = (string) ($ciRow['results'][$colDef['key']] ?? '');
                        if ($val === '') {
                            continue;
                        }
                        $colLetter = Coordinate::stringFromColumnIndex($firstTimeColIdx + $colIdx);
                        $sheet->setCellValueExplicit("{$colLetter}{$r}", $val, DataType::TYPE_STRING);

                        if ($val === 'OK') {
                            $sheet->getStyle("{$colLetter}{$r}")->applyFromArray([
                                'font' => ['bold' => true],
                                'fill' => [
                                    'fillType' => Fill::FILL_SOLID,
                                    'startColor' => ['rgb' => '92D050'],
                                ],
                            ]);
                        } elseif ($val === 'Not OK') {
                            $sheet->getStyle("{$colLetter}{$r}")->applyFromArray([
                                'font' => ['bold' => true],
                                'fill' => [
                                    'fillType' => Fill::FILL_SOLID,
                                    'startColor' => ['rgb' => 'FF9393'],
                                ],
                            ]);
                        }
                    }

                    // Dynamic row height so wrapped checklist labels (and multi-line performers) never clip when printed
                    $labelText = (string) $ciRow['label'];
                    $labelLines = max(1, (int) ceil(mb_strlen($labelText) / 26));
                    $performerLines = $rowCount === 1
                        ? max(1, substr_count((string) $asset['performers_text'], "\n") + 1)
                        : 1;
                    $neededLines = max($labelLines, $performerLines);
                    $sheet->getRowDimension($r)->setRowHeight(max(18, $neededLines * 13 + 4));
                }

                $currentRow = $endRow + 1;
            }

            $lastDataRow = $currentRow - 1;

            // Populate & merge Building (A) and Floor (B) spans
            foreach ($buildingSpans as $span) {
                $sheet->setCellValueExplicit("A{$span['start']}", $span['label'], DataType::TYPE_STRING);
                if ($span['end'] > $span['start']) {
                    $sheet->mergeCells("A{$span['start']}:A{$span['end']}");
                }
            }
            foreach ($floorSpans as $span) {
                $sheet->setCellValueExplicit("B{$span['start']}", $span['label'], DataType::TYPE_STRING);
                if ($span['end'] > $span['start']) {
                    $sheet->mergeCells("B{$span['start']}:B{$span['end']}");
                }
            }

            // Apply common borders & alignment across the data block
            $sheet->getStyle("A{$firstDataRow}:{$lastColLetter}{$lastDataRow}")->applyFromArray([
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                    'wrapText' => true,
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => '000000'],
                    ],
                ],
            ]);

            // Style Building column (A) with light blue accent matching template
            $sheet->getStyle("A{$firstDataRow}:A{$lastDataRow}")->applyFromArray([
                'font' => ['bold' => true, 'size' => 8],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'DBE5F2'],
                ],
            ]);

            // Bold performer column matching template
            $sheet->getStyle("{$lastColLetter}{$firstDataRow}:{$lastColLetter}{$lastDataRow}")
                ->getFont()->setBold(true);
        }

        // Footer Banner: Detail Maintenance
        $sheet->mergeCells("A{$currentRow}:{$lastColLetter}{$currentRow}");
        $sheet->setCellValue("A{$currentRow}", 'Detail Maintenance');
        $sheet->getStyle("A{$currentRow}:{$lastColLetter}{$currentRow}")->applyFromArray([
            'font' => ['bold' => true, 'size' => 10],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'C7DAF1'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => '000000'],
                ],
            ],
        ]);
        $sheet->getRowDimension($currentRow)->setRowHeight(20);
        $currentRow++;

        // Notes Box: Catatan
        $noteLines = !empty($notes) ? $notes : ['-'];
        $notesContent = "Catatan:\n" . implode("\n", $noteLines);
        $sheet->mergeCells("A{$currentRow}:{$lastColLetter}{$currentRow}");
        $sheet->setCellValueExplicit("A{$currentRow}", $notesContent, DataType::TYPE_STRING);
        $sheet->getStyle("A{$currentRow}:{$lastColLetter}{$currentRow}")->applyFromArray([
            'font' => ['bold' => false, 'size' => 9],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_LEFT,
                'vertical' => Alignment::VERTICAL_TOP,
                'wrapText' => true,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => '000000'],
                ],
            ],
        ]);
        $sheet->getRowDimension($currentRow)->setRowHeight(max(42, (count($noteLines) + 2) * 15));
        $currentRow += 2; // Blank row before signature block

        // Signature Block (right-aligned across last 2 columns)
        $sigStartColLetter = Coordinate::stringFromColumnIndex(max(1, $performerColIdx - 1));
        $sigLabelRow = $currentRow;
        $sigSpaceStart = $currentRow + 1;
        $sigSpaceEnd = $currentRow + 4;
        $sigNameRow = $currentRow + 5;

        $sheet->mergeCells("{$sigStartColLetter}{$sigLabelRow}:{$lastColLetter}{$sigLabelRow}");
        $sheet->setCellValue("{$sigStartColLetter}{$sigLabelRow}", 'Dibuat Oleh,');
        $sheet->getStyle("{$sigStartColLetter}{$sigLabelRow}")->applyFromArray([
            'font' => ['bold' => true, 'size' => 9],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);

        $sheet->mergeCells("{$sigStartColLetter}{$sigSpaceStart}:{$lastColLetter}{$sigSpaceEnd}");

        $sheet->mergeCells("{$sigStartColLetter}{$sigNameRow}:{$lastColLetter}{$sigNameRow}");
        $sheet->setCellValueExplicit("{$sigStartColLetter}{$sigNameRow}", $exportedBy, DataType::TYPE_STRING);
        $sheet->getStyle("{$sigStartColLetter}{$sigNameRow}")->applyFromArray([
            'font' => ['bold' => true, 'size' => 9],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);

        // Column widths matching maintenance_template_smart.xlsx proportions
        $fixedWidths = [
            'A' => 18,
            'B' => 15,
            'C' => 22,
            'D' => 20,
            'E' => 16,
            'F' => 13,
            'G' => 16,
            'H' => 28,
        ];
        foreach ($fixedWidths as $col => $width) {
            $sheet->getColumnDimension($col)->setWidth($width);
        }

        $timeColWidth = match (true) {
            $mode === 'yearly' => 12.0,
            $timeColCount > 16 => 6.5,
            $timeColCount > 6 => 8.0,
            default => 11.5,
        };
        for ($c = $firstTimeColIdx; $c <= $lastTimeColIdx; $c++) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($c))->setWidth($timeColWidth);
        }
        $sheet->getColumnDimension($lastColLetter)->setWidth(18);

        // A4 Landscape zero-setup print layout with repeating Columns A:H, headers, narrow margins, and clean breaks
        $fitToWidth = $timeColCount > 12 ? (int) ceil($timeColCount / 11) : 1;

        if ($fitToWidth > 1) {
            $chunkSize = (int) ceil($timeColCount / $fitToWidth);
            for ($breakOffset = $chunkSize; $breakOffset < $timeColCount; $breakOffset += $chunkSize) {
                $breakColLetter = Coordinate::stringFromColumnIndex($firstTimeColIdx + $breakOffset);
                $sheet->setBreak("{$breakColLetter}1", Worksheet::BREAK_COLUMN);
            }
        }

        ExcelPrintSetup::applyA4Landscape(
            $sheet,
            $lastColLetter,
            $sigNameRow,
            $fitToWidth,
            [$headerRow1, $headerRow2],
            ['A', 'H'],
        );

        return $spreadsheet;
    }

    /**
     * Stream the generated workbook as an HTTP download response.
     *
     * @param  array<string, mixed>  $report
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
