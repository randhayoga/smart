<?php

namespace App\Http\Controllers\Smart\Admin;

use App\Actions\Inventory\RecordPreventiveMaintenance;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePreventiveMaintenanceRequest;
use App\Models\Inventory\Asset;
use App\Services\Inventory\PreventiveMaintenanceQueryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Controller for the exclusive Preventive Maintenance workspace, per-asset summary/history, and check submissions.
 */
class PreventiveMaintenanceController extends Controller
{
    public function __construct(
        protected PreventiveMaintenanceQueryService $queryService,
        protected RecordPreventiveMaintenance $recordAction
    ) {}

    /**
     * Render the exclusive Preventive Maintenance table page or return paginated JSON updates.
     */
    public function index(Request $request): Response|JsonResponse
    {
        $user = $request->user();
        $filters = [
            'search' => $request->query('search'),
            'organizer_id' => $request->query('organizer_id'),
            'type_id' => $request->query('type_id'),
            'schedule_id' => $request->query('schedule_id'),
            'due_state' => $request->query('due_state'),
            'last_result' => $request->query('last_result'),
            'page' => $request->query('page', 1),
            'per_page' => $request->query('per_page', 25),
        ];

        $data = $this->queryService->getPaginatedList($filters, $user);

        if ($request->wantsJson() && !$request->header('X-Inertia')) {
            return response()->json($data);
        }

        return Inertia::render('Smart/Admin/PreventiveMaintenance/PreventiveMaintenance', [
            'initialData' => $data,
            'filterOptions' => $this->queryService->getFilterOptions(),
            'organizerScope' => $this->queryService->resolveOrganizerScopeForUser($user),
            'initialFilters' => $filters,
        ]);
    }

    /**
     * Return active schedule summary, configured Type/Asset schedules, and/or chronological execution history for a single asset.
     */
    public function history(Request $request, Asset $asset): JsonResponse
    {
        $include = (string) $request->query('include', 'all');
        $scheduleId = $request->query('schedule_id') ? (int) $request->query('schedule_id') : null;

        if ($include === 'configurations') {
            $configurations = $this->queryService->getAssetScheduleConfigurations($asset);
            $hasActiveSchedules = collect($configurations['type_schedules'])->contains('is_active', true)
                || collect($configurations['asset_schedules'])->contains('is_active', true);

            return response()->json([
                'type_schedules' => $configurations['type_schedules'],
                'asset_schedules' => $configurations['asset_schedules'],
                'has_active_schedules' => $hasActiveSchedules,
            ]);
        }

        if ($include === 'execution') {
            return response()->json([
                'summary' => $this->queryService->getAssetPreventiveMaintenanceSummary($asset),
                'history' => $this->queryService->getHistoryForAsset($asset->id, $scheduleId),
            ]);
        }

        $configurations = $this->queryService->getAssetScheduleConfigurations($asset);
        $hasActiveSchedules = collect($configurations['type_schedules'])->contains('is_active', true)
            || collect($configurations['asset_schedules'])->contains('is_active', true);

        return response()->json([
            'summary' => $this->queryService->getAssetPreventiveMaintenanceSummary($asset),
            'history' => $this->queryService->getHistoryForAsset($asset->id, $scheduleId),
            'type_schedules' => $configurations['type_schedules'],
            'asset_schedules' => $configurations['asset_schedules'],
            'has_active_schedules' => $hasActiveSchedules,
        ]);
    }

    /**
     * Store a new preventive maintenance record for the given asset.
     */
    public function store(StorePreventiveMaintenanceRequest $request, Asset $asset): JsonResponse
    {
        $result = $this->recordAction->execute(
            $asset,
            $request->validated(),
            $request->user(),
            $request->file('attachment')
        );

        $asset->refresh();

        return response()->json([
            'message' => 'Preventive maintenance berhasil disimpan.',
            'preventive_maintenance' => $result['preventive_maintenance'],
            'asset_condition' => $result['asset_condition'],
            'prompt_corrective_maintenance' => $result['prompt_corrective_maintenance'],
            'summary' => $this->queryService->getAssetPreventiveMaintenanceSummary($asset),
            'history' => $this->queryService->getHistoryForAsset($asset->id),
        ], 201);
    }
}
