<?php

namespace App\Services\Export;

use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Shared A4 Landscape zero-setup print layout configurator for all Excel (.xlsx) exporters.
 * Ensures Microsoft Excel and LibreOffice immediately render clean, scaled, audit-ready Print Previews.
 */
class ExcelPrintSetup
{
    /**
     * Apply standardized A4 Landscape print setup, narrow margins, print area, repeating headers/columns,
     * horizontal centering, and page-number footer to a worksheet.
     *
     * @param  array{0: int, 1: int}|null  $repeatRows  [startRow, endRow]
     * @param  array{0: string, 1: string}|null  $repeatCols  [startColLetter, endColLetter]
     */
    public static function applyA4Landscape(
        Worksheet $sheet,
        string $lastColLetter,
        int $lastRow,
        int $fitToWidth = 1,
        ?array $repeatRows = null,
        ?array $repeatCols = null,
        bool $showFooterPageNumbers = true,
    ): void {
        $pageSetup = $sheet->getPageSetup();
        $pageSetup->setPaperSize(PageSetup::PAPERSIZE_A4);
        $pageSetup->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);
        $pageSetup->setFitToPage(true);
        $pageSetup->setFitToWidth(max(1, $fitToWidth));
        $pageSetup->setFitToHeight(0);
        $pageSetup->setHorizontalCentered(true);
        $pageSetup->setVerticalCentered(false);
        $pageSetup->setPageOrder(PageSetup::PAGEORDER_DOWN_THEN_OVER);
        $pageSetup->setPrintArea("A1:{$lastColLetter}{$lastRow}");

        if ($repeatRows !== null) {
            $pageSetup->setRowsToRepeatAtTopByStartAndEnd($repeatRows[0], $repeatRows[1]);
        }

        if ($repeatCols !== null) {
            $pageSetup->setColumnsToRepeatAtLeftByStartAndEnd($repeatCols[0], $repeatCols[1]);
        }

        $margins = $sheet->getPageMargins();
        $margins->setLeft(0.35);
        $margins->setRight(0.35);
        $margins->setTop(0.45);
        $margins->setBottom(0.55);
        $margins->setHeader(0.2);
        $margins->setFooter(0.25);

        $sheet->setShowGridlines(true);
        $sheet->setPrintGridlines(false);

        if ($showFooterPageNumbers) {
            $sheet->getHeaderFooter()->setOddFooter('&RHalaman &P dari &N');
        }
    }
}
