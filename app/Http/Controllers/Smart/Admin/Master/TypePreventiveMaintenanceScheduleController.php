<?php

namespace App\Http\Controllers\Smart\Admin\Master;

use App\Actions\Inventory\ManagePreventiveMaintenanceSchedule;
use App\Http\Controllers\Controller;
use App\Models\Inventory\PreventiveMaintenanceSchedule;
use App\Models\Master\Type;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Manages preventive maintenance frequency schedules and standardized checklist items per Master Type.
 */
class TypePreventiveMaintenanceScheduleController extends Controller
{
    public function __construct(
        protected ManagePreventiveMaintenanceSchedule $manageSchedule
    ) {}

    /**
     * Store a new preventive maintenance schedule for the given physical hardware Type.
     */
    public function store(Request $request, Type $type): JsonResponse
    {
        $schedule = $this->manageSchedule->createForType($type, $request->all());

        return response()->json([
            'message' => 'Jadwal preventive maintenance berhasil ditambahkan.',
            'schedule' => $schedule,
        ], 201);
    }

    /**
     * Update an existing Type-scoped preventive maintenance schedule.
     */
    public function update(Request $request, PreventiveMaintenanceSchedule $schedule): JsonResponse
    {
        abort_if($schedule->type_id === null, 404);

        $updated = $this->manageSchedule->update($schedule, $request->all());

        return response()->json([
            'message' => 'Jadwal preventive maintenance berhasil diperbarui.',
            'schedule' => $updated,
        ]);
    }

    /**
     * Delete a Type-scoped schedule if it has no historical executions; otherwise require deactivating it.
     */
    public function destroy(PreventiveMaintenanceSchedule $schedule): JsonResponse
    {
        abort_if($schedule->type_id === null, 404);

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
                : 'Jadwal perawatan preventif berhasil dihapus.',
        ]);
    }
}
