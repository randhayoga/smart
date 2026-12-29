<?php

namespace App\Http\Controllers\Smart\Admin\StockManagement;

use App\Actions\Inventory\ManagePreventiveMaintenanceSchedule;
use App\Http\Controllers\Controller;
use App\Models\Inventory\Asset;
use App\Models\Inventory\PreventiveMaintenanceSchedule;
use App\Services\Inventory\PreventiveMaintenanceQueryService;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Manages asset-specific preventive maintenance frequency schedules attached to individual physical Assets.
 */
class AssetPreventiveMaintenanceScheduleController extends Controller
{
    public function __construct(
        protected ManagePreventiveMaintenanceSchedule $manageSchedule
    ) {}

    /**
     * Return same-type sibling schedule templates and checklist label suggestions for consistent schedule creation.
     */
    public function suggestions(Asset $asset, PreventiveMaintenanceQueryService $queryService): JsonResponse
    {
        return response()->json($queryService->getScheduleSuggestionsForAsset($asset));
    }

    /**
     * Store a new asset-specific preventive maintenance schedule for the given physical Asset.
     */
    public function store(Request $request, Asset $asset): JsonResponse
    {
        $schedule = $this->manageSchedule->createForAsset($asset, $request->all());

        return response()->json([
            'message' => 'Jadwal preventive maintenance khusus aset berhasil ditambahkan.',
            'schedule' => $schedule,
        ], 201);
    }

    /**
     * Update an existing asset-specific preventive maintenance schedule.
     */
    public function update(Request $request, PreventiveMaintenanceSchedule $schedule): JsonResponse
    {
        abort_if($schedule->asset_id === null, 404);

        $updated = $this->manageSchedule->update($schedule, $request->all());

        return response()->json([
            'message' => 'Jadwal preventive maintenance khusus aset berhasil diperbarui.',
            'schedule' => $updated,
        ]);
    }

    /**
     * Delete an asset-specific schedule if it has no historical executions; otherwise require deactivating it.
     */
    public function destroy(PreventiveMaintenanceSchedule $schedule): JsonResponse
    {
        abort_if($schedule->asset_id === null, 404);

        try {
            if (!$this->manageSchedule->delete($schedule)) {
                return response()->json([
                    'error_code' => 'schedule_has_history',
                    'message' => $this->manageSchedule->deletionBlockedMessage(),
                ], 422);
            }
        } catch (QueryException) {
            return response()->json([
                'error_code' => 'schedule_has_history',
                'message' => $this->manageSchedule->deletionBlockedMessage(),
            ], 422);
        }

        return response()->json([
            'message' => app()->isLocale('en')
                ? 'Preventive maintenance schedule deleted.'
                : 'Jadwal perawatan preventif khusus aset berhasil dihapus.',
        ]);
    }
}
