<?php

namespace App\Http\Controllers\Smart\Admin\StockManagement;

use App\Actions\Inventory\RecordPreventiveMaintenance;
use App\Enums\AssetCondition;
use App\Enums\AssetCorrectiveMaintenanceSource;
use App\Enums\AssetLifecycleAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Smart\StoreAssetCorrectiveMaintenanceRequest;
use App\Models\Inventory\Asset;
use App\Models\Inventory\AssetCorrectiveMaintenance;
use App\Models\Inventory\AssetLifecycle;
use App\Models\Inventory\AssetPreventiveMaintenance;
use App\Services\ImageUploadService;
use App\Services\Inventory\AssetCorrectiveMaintenanceQueryService;
use App\Services\Inventory\PreventiveMaintenanceQueryService;
use App\Services\Inventory\StockInventoryQueryService;
use App\Services\NotificationService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Controller managing Asset Corrective Maintenance history (local + federated TiSu),
 * SMART corrective submissions, condition updates, and lifecycle logging.
 */
class AssetCorrectiveMaintenanceController extends Controller
{
    public function __construct(
        protected ImageUploadService $imageUploadService,
        protected StockInventoryQueryService $stockQueryService,
        protected AssetCorrectiveMaintenanceQueryService $maintenanceQueryService,
        protected PreventiveMaintenanceQueryService $preventiveMaintenanceQueryService,
        protected RecordPreventiveMaintenance $recordPreventiveMaintenance
    ) {}

    /**
     * Get merged corrective maintenance history (SMART, AMS, and closed TiSu) and/or form options.
     * Supports ?scope=history | form_options | all (default) and selective includes to minimize payloads.
     */
    public function index(Request $request, Asset $asset): JsonResponse
    {
        $scope = (string) $request->query('scope', 'all');
        $includeHistory = $scope === 'all' || $scope === 'history';
        $includeFormOptions = $scope === 'all' || $scope === 'form_options';
        $includeUsers = $includeFormOptions && filter_var($request->query('include_users', true), FILTER_VALIDATE_BOOLEAN);
        $includeCategories = $includeFormOptions && filter_var($request->query('include_categories', true), FILTER_VALIDATE_BOOLEAN);
        $includePm = $includeFormOptions && filter_var($request->query('include_pm', true), FILTER_VALIDATE_BOOLEAN);

        $payload = [];
        if ($includeHistory) {
            $payload['maintenances'] = $this->maintenanceQueryService->getHistoryForAsset($asset);
        }
        if ($includeUsers) {
            $payload['users'] = $this->stockQueryService->getActiveUsersForSelection();
        }
        if ($includeCategories) {
            $payload['categories'] = $this->maintenanceQueryService->getCategoriesForAsset($asset);
        }
        if ($includePm) {
            $payload['preventive_maintenance_summaries'] = $this->preventiveMaintenanceQueryService
                ->getAssetPreventiveMaintenanceSummary($asset);
        }

        return response()->json($payload);
    }

    /**
     * Store a new SMART corrective maintenance entry for an asset.
     */
    public function store(StoreAssetCorrectiveMaintenanceRequest $request, Asset $asset): JsonResponse|RedirectResponse
    {
        $validated = $request->validated();
        $actor = Auth::user();
        $autoOkPreventive = $request->boolean('auto_ok_preventive');

        $problemAttachmentUrl = $request->hasFile('attachment_problem')
            ? $this->imageUploadService->storeImageOrFile($request->file('attachment_problem'), 'inventory/maintenance')
            : null;

        $solutionAttachmentUrl = $request->hasFile('attachment_solution')
            ? $this->imageUploadService->storeImageOrFile($request->file('attachment_solution'), 'inventory/maintenance')
            : null;

        $autoOkScheduleIds = [];

        $newMaintenance = DB::transaction(function () use (
            $validated,
            $asset,
            $actor,
            $autoOkPreventive,
            $problemAttachmentUrl,
            $solutionAttachmentUrl,
            &$autoOkScheduleIds
        ) {
            $lockedAsset = Asset::with('lot.model.type.category')
                ->where('id', $asset->id)
                ->lockForUpdate()
                ->firstOrFail();

            $sourceValue = AssetCorrectiveMaintenanceSource::SMART->value;
            $codeValue = isset($validated['code']) && trim((string) $validated['code']) !== ''
                ? trim((string) $validated['code'])
                : null;

            // 1. Create Corrective Maintenance record
            $maintenance = AssetCorrectiveMaintenance::create([
                'asset_id' => $lockedAsset->id,
                'maintained_by' => $actor->id,
                'user_id' => $validated['user_id'] ?? null,
                'category_id' => $validated['category_id'] ?? null,
                'category_detail_id' => $validated['category_detail_id'] ?? null,
                'source' => $sourceValue,
                'code' => $codeValue,
                'subject_problem' => $validated['subject_problem'],
                'action_solution' => $validated['action_solution'],
                'cost' => $validated['cost'],
                'maintained_at' => $validated['maintained_at'],
                'attachment_problem_url' => $problemAttachmentUrl,
                'attachment_solution_url' => $solutionAttachmentUrl,
            ]);

            if (!empty($validated['preventive_maintenance_id'])) {
                AssetPreventiveMaintenance::where('id', (int) $validated['preventive_maintenance_id'])
                    ->where('asset_id', $lockedAsset->id)
                    ->whereNull('corrective_maintenance_id')
                    ->update(['corrective_maintenance_id' => $maintenance->id]);
            }

            // 2. Handle Condition Change:
            // "if the condition after maintenance is the same as the condition before it
            // make sure nothing is done (including no logging of change of condition)."
            $conditionInput = $validated['condition'];
            $previousCondition = $lockedAsset->condition;
            $isConditionChanged = ($conditionInput !== 'tidak_berubah' && $conditionInput !== $previousCondition);

            if ($isConditionChanged) {
                // Suppress separate 'perubahan_kondisi' log; condition change is consolidated into the 'pemeliharaan' note below
                Asset::withoutLifecycleLogging(function () use ($lockedAsset, $conditionInput) {
                    $lockedAsset->condition = $conditionInput;
                    $lockedAsset->save();
                });
            }

            // 3. Log the Corrective Maintenance event in AssetLifecycle (condition change only, no redundant summary or proof link)
            $logNote = null;
            if ($isConditionChanged) {
                $prevCondLabel = $previousCondition
                    ? (AssetCondition::tryFrom($previousCondition)?->label() ?? $previousCondition)
                    : '-';
                $nextCondLabel = AssetCondition::tryFrom($conditionInput)?->label() ?? $conditionInput;
                $logNote = "Kondisi setelah perawatan berubah dari {$prevCondLabel} menjadi {$nextCondLabel}.";
            }

            AssetLifecycle::where('asset_id', $lockedAsset->id)
                ->whereNull('end_date')
                ->update(['end_date' => now()]);

            AssetLifecycle::create([
                'asset_id' => $lockedAsset->id,
                'action_type' => AssetLifecycleAction::PERAWATAN_KOREKTIF->value,
                'status' => $lockedAsset->status,
                'condition' => $lockedAsset->condition,
                'location_id' => $lockedAsset->location_id,
                'start_date' => now(),
                'end_date' => null,
                'actor_id' => $actor->id,
                'note' => $logNote,
                'previous_state' => [
                    'maintenance_id' => $maintenance->id,
                    'cost' => $validated['cost'],
                ],
                'new_state' => [
                    'condition' => $lockedAsset->condition,
                ],
            ]);

            // 4. Optional Auto-OK for eligible Preventive Maintenance schedules when asset ends in 'bagus'
            if ($autoOkPreventive && $lockedAsset->condition === AssetCondition::BAGUS->value) {
                $maintainedAtDate = Carbon::parse((string) $validated['maintained_at']);
                $pmPerformedAt = $maintainedAtDate->isToday()
                    ? now()
                    : $maintainedAtDate->copy()->setTimeFrom(now());

                $autoOkScheduleIds = $this->recordPreventiveMaintenance->autoOkEligibleSchedulesForCorrective(
                    $lockedAsset,
                    $maintenance,
                    $pmPerformedAt,
                    $actor
                );
            }

            $maintenance->setRelation('asset', $lockedAsset);

            return $maintenance;
        });

        $finalAsset = $newMaintenance->asset ?? $asset->fresh();
        $newMaintenance->load(['maintainer:id,employee_name,employee_id', 'user:id,employee_name,employee_id']);

        $conditionInput = $validated['condition'];
        $isMarkedTotalDamage = $conditionInput === 'ditandai_rusak_total';
        $isOrganizerActor = $actor && (
            str_starts_with(strtolower((string) $actor->role), 'organizer_')
            || $actor->hasRole('organizer_cfs')
            || $actor->hasRole('organizer_ict')
        );

        if ($isMarkedTotalDamage && $isOrganizerActor) {
            dispatch(function () use ($finalAsset, $actor) {
                app(NotificationService::class)->notifyAdminAssetMarkedTotalDamage($finalAsset, $actor);
            })->afterResponse();
        }

        if (! $request->wantsJson()) {
            return back();
        }

        $labels = $this->maintenanceQueryService->resolveSingleItemCategoryLabels($newMaintenance);

        return response()->json([
            'message' => 'Riwayat perawatan berhasil disimpan.',
            'maintenance' => $this->maintenanceQueryService->formatLocalItem(
                $newMaintenance,
                $labels['categories'],
                $labels['details']
            ),
            'asset_condition' => $finalAsset->condition,
            'auto_ok_schedule_ids' => $autoOkScheduleIds,
        ], 201);
    }
}
