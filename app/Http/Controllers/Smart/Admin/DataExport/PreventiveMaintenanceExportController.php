<?php

namespace App\Http\Controllers\Smart\Admin\DataExport;

use App\Http\Controllers\Controller;
use App\Http\Requests\Smart\Admin\DataExport\PreventiveMaintenanceExportRequest;
use App\Services\Export\PdfRenderer;
use App\Services\Export\PreventiveMaintenanceExcelExporter;
use App\Services\Export\PreventiveMaintenanceExportReportService;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * CruddyByDesign controller streaming Preventive Maintenance Audit exports in Excel (.xlsx) or A4 Landscape PDF.
 */
class PreventiveMaintenanceExportController extends Controller
{
    public function __construct(
        private readonly PreventiveMaintenanceExportReportService $reportService,
        private readonly PreventiveMaintenanceExcelExporter $excelExporter,
        private readonly PdfRenderer $pdfRenderer,
    ) {}

    /**
     * Stream the generated Excel (.xlsx) or A4 Landscape PDF (.pdf) audit report.
     */
    public function show(PreventiveMaintenanceExportRequest $request): StreamedResponse|Response
    {
        $validated = $request->validated();
        $user = $request->user();
        $exportedByName = trim((string) ($user?->employee_name ?: ($user?->name ?: '-')));

        $report = $this->reportService->buildReport(
            (int) $validated['type_id'],
            (int) $validated['interval_value'],
            (string) $validated['interval_unit'],
            (int) $validated['year'],
            isset($validated['month']) ? (int) $validated['month'] : null,
            $exportedByName
        );

        $format = (string) $validated['format'];
        $baseFilename = $report['filename_base'];

        if ($format === 'xlsx') {
            return $this->excelExporter->toStreamedResponse($report, "{$baseFilename}.xlsx");
        }

        $pdfBytes = $this->pdfRenderer->renderView(
            'exports.preventive-maintenance',
            $report,
            'a4',
            'landscape'
        );

        return response($pdfBytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"{$baseFilename}.pdf\"",
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }
}
