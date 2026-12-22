<?php

namespace App\Http\Controllers\Smart\Admin\DataExport;

use App\Http\Controllers\Controller;
use App\Http\Requests\Smart\Admin\DataExport\NonConsumableByLocationExportRequest;
use App\Services\Export\NonConsumableByLocationExcelExporter;
use App\Services\Export\NonConsumableByLocationReportService;
use App\Services\Export\PdfRenderer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * CruddyByDesign controller for Non-Consumable Assets by Location export preview (index) and download (show).
 */
class NonConsumableByLocationExportController extends Controller
{
    public function __construct(
        private readonly NonConsumableByLocationReportService $reportService,
        private readonly NonConsumableByLocationExcelExporter $excelExporter,
        private readonly PdfRenderer $pdfRenderer,
    ) {}

    /**
     * Return a fast JSON preview of matching active non-consumable assets for the selected terminal location.
     */
    public function index(NonConsumableByLocationExportRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $locationId = (int) $validated['location_id'];
        $organizerId = isset($validated['organizer_id']) ? (int) $validated['organizer_id'] : null;

        return response()->json(
            $this->reportService->buildPreview($locationId, $organizerId)
        );
    }

    /**
     * Stream the generated Excel (.xlsx) or A4 Landscape PDF (.pdf) file for download.
     */
    public function show(NonConsumableByLocationExportRequest $request): StreamedResponse|Response
    {
        $validated = $request->validated();
        $locationId = (int) $validated['location_id'];
        $organizerId = isset($validated['organizer_id']) ? (int) $validated['organizer_id'] : null;
        $format = (string) $validated['format'];

        $report = $this->reportService->buildReport($locationId, $organizerId);
        $dateSuffix = now()->format('Y-m-d');
        $baseFilename = "daftar_aset_{$report['header']['filename_slug']}_{$dateSuffix}";

        if ($format === 'xlsx') {
            return $this->excelExporter->toStreamedResponse($report, "{$baseFilename}.xlsx");
        }

        $pdfBytes = $this->pdfRenderer->renderView(
            'exports.non-consumable-by-location',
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
