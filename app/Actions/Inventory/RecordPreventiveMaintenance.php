<?php

namespace App\Actions\Inventory;

use App\Enums\AssetCondition;
use App\Enums\AssetLifecycleAction;
use App\Enums\PreventiveMaintenanceResult;
use App\Models\Inventory\Asset;
use App\Models\Inventory\AssetCorrectiveMaintenance;
use App\Models\Inventory\AssetLifecycle;
use App\Models\Inventory\AssetPreventiveMaintenance;
use App\Models\Inventory\AssetPreventiveMaintenanceItem;
use App\Models\Inventory\AssetPreventiveMaintenanceStatus;
use App\Models\Inventory\PreventiveMaintenanceSchedule;
use App\Models\User;
use App\Services\ImageUploadService;
use App\Services\NotificationService;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Records a preventive maintenance execution, updates O(1) schedule status,
 * updates asset condition on Not Ok findings, and writes a consolidated lifecycle log.
 */
class RecordPreventiveMaintenance
{
    public function __construct(
        protected ImageUploadService $imageUploadService,
        protected NotificationService $notificationService
    ) {}

    /**
     * Execute preventive maintenance recording inside an atomic database transaction.
     *
     * @param array<string, mixed> $validated
     * @return array{preventive_maintenance: AssetPreventiveMaintenance, asset_condition: string|null, prompt_corrective_maintenance: bool}
     */
    public function execute(Asset $asset, array $validated, User $actor, ?UploadedFile $attachment = null): array
    {
        $attachmentUrl = $attachment
            ? $this->imageUploadService->storeImageOrFile($attachment, 'inventory/preventive-maintenance')
            : null;

        $performedAt = !empty($validated['performed_at'])
            ? Carbon::parse((string) $validated['performed_at'])
            : now();

        $notifyTotalDamage = false;

        $record = DB::transaction(function () use ($asset, $validated, $actor, $attachmentUrl, $performedAt, &$notifyTotalDamage) {
            $lockedAsset = Asset::with(['lot.model.type.category'])
                ->where('id', $asset->id)
                ->lockForUpdate()
                ->firstOrFail();

            $schedule = PreventiveMaintenanceSchedule::with('activeChecklistItems')
                ->findOrFail((int) $validated['schedule_id']);

            $activeItems = $schedule->activeChecklistItems;
            $submittedItems = collect($validated['items'] ?? [])->keyBy('checklist_item_id');

            if ($activeItems->isNotEmpty()) {
                $hasNotOk = false;
                foreach ($activeItems as $activeItem) {
                    $row = $submittedItems->get($activeItem->id);
                    if (($row['result'] ?? null) === PreventiveMaintenanceResult::NOT_OK->value) {
                        $hasNotOk = true;
                        break;
                    }
                }
                $effectiveResult = $hasNotOk
                    ? PreventiveMaintenanceResult::NOT_OK->value
                    : PreventiveMaintenanceResult::OK->value;
            } else {
                $effectiveResult = (string) $validated['result'];
            }

            $previousCondition = $lockedAsset->condition;
            $conditionInput = (string) ($validated['condition'] ?? 'tidak_berubah');
            $resultingCondition = 'tidak_berubah';

            if ($effectiveResult === PreventiveMaintenanceResult::NOT_OK->value && $conditionInput !== '' && $conditionInput !== 'tidak_berubah') {
                $resultingCondition = $conditionInput;
            }

            $pmRecord = AssetPreventiveMaintenance::create([
                'asset_id' => $lockedAsset->id,
                'schedule_id' => $schedule->id,
                'performed_by' => $actor->id,
                'performed_at' => $performedAt,
                'result' => $effectiveResult,
                'note' => isset($validated['note']) && trim((string) $validated['note']) !== '' ? trim((string) $validated['note']) : null,
                'attachment_url' => $attachmentUrl,
                'resulting_condition' => $resultingCondition,
            ]);

            if ($activeItems->isNotEmpty()) {
                $itemRows = $activeItems->map(function ($activeItem) use ($submittedItems) {
                    $row = $submittedItems->get($activeItem->id);
                    $itemNote = isset($row['note']) && trim((string) $row['note']) !== ''
                        ? trim((string) $row['note'])
                        : null;

                    return [
                        'checklist_item_id' => $activeItem->id,
                        'result' => (string) $row['result'],
                        'note' => $itemNote,
                    ];
                })->all();

                $this->insertChecklistItems($pmRecord->id, $itemRows);
            }

            $statusRow = AssetPreventiveMaintenanceStatus::query()
                ->where('asset_id', $lockedAsset->id)
                ->where('schedule_id', $schedule->id)
                ->lockForUpdate()
                ->first();

            $currentNextDueAt = $statusRow?->next_due_at
                ? Carbon::parse($statusRow->next_due_at)
                : $schedule->computeInitialNextDueAt($performedAt);

            $nextDueAt = $effectiveResult === PreventiveMaintenanceResult::OK->value
                ? $schedule->computeNextDueAtAfterCompletion($performedAt, $currentNextDueAt)
                : $currentNextDueAt;

            $this->upsertScheduleStatus(
                $lockedAsset->id,
                $schedule->id,
                $pmRecord->id,
                $performedAt,
                $effectiveResult,
                $nextDueAt,
                $statusRow
            );

            $isConditionChanged = ($resultingCondition !== 'tidak_berubah' && $resultingCondition !== $previousCondition);
            if ($isConditionChanged) {
                Asset::withoutLifecycleLogging(function () use ($lockedAsset, $resultingCondition) {
                    $lockedAsset->condition = $resultingCondition;
                    $lockedAsset->save();
                });

                if ($resultingCondition === 'ditandai_rusak_total' && $this->isOrganizerActor($actor)) {
                    $notifyTotalDamage = true;
                }
            }

            $resultLabel = $effectiveResult === PreventiveMaintenanceResult::OK->value ? 'OK' : 'Not OK';
            $noteParts = ["Preventive maintenance dilakukan, hasil: {$resultLabel}"];
            if ($resultingCondition !== 'tidak_berubah') {
                $prevLabel = $previousCondition
                    ? (AssetCondition::tryFrom($previousCondition)?->label() ?? $previousCondition)
                    : '-';
                $nextLabel = AssetCondition::tryFrom($resultingCondition)?->label() ?? $resultingCondition;
                $noteParts[] = "kondisi berubah dari {$prevLabel} menjadi {$nextLabel}";
            }
            if ($pmRecord->note !== null && $pmRecord->note !== '') {
                $noteParts[] = "catatan: {$pmRecord->note}";
            }
            $logNote = implode(', ', $noteParts);

            $now = now();
            AssetLifecycle::where('asset_id', $lockedAsset->id)
                ->whereNull('end_date')
                ->update(['end_date' => $now]);

            $this->createPreventiveLifecycle(
                $lockedAsset,
                $pmRecord,
                $schedule->id,
                $actor->id,
                $now,
                null,
                $logNote,
                $previousCondition,
                $effectiveResult,
                $nextDueAt,
                $attachmentUrl
            );

            $pmRecord->setRelation('asset', $lockedAsset);

            return $pmRecord;
        });

        $finalAsset = $record->asset;
        if ($notifyTotalDamage && $finalAsset) {
            dispatch(function () use ($finalAsset, $actor) {
                $this->notificationService->notifyAdminAssetMarkedTotalDamage($finalAsset, $actor);
            })->afterResponse();
        }

        $shouldPromptCorrective = $record->result === PreventiveMaintenanceResult::NOT_OK->value
            && $finalAsset?->condition === AssetCondition::RUSAK->value;

        return [
            'preventive_maintenance' => $record,
            'asset_condition' => $finalAsset?->condition,
            'prompt_corrective_maintenance' => $shouldPromptCorrective,
        ];
    }

    /**
     * Auto-OK every active preventive schedule on $lockedAsset that falls within the
     * corrective auto-OK window (at least 7 days before due or any time after, within the active cycle).
     * Must be invoked inside an active DB transaction after $lockedAsset is locked and updated.
     *
     * @return array<int, int> Auto-OK'd schedule IDs
     */
    public function autoOkEligibleSchedulesForCorrective(
        Asset $lockedAsset,
        AssetCorrectiveMaintenance $maintenance,
        Carbon $performedAt,
        User $actor
    ): array {
        if (!$lockedAsset->allowsPreventiveMaintenance()) {
            return [];
        }

        $typeId = $lockedAsset->lot?->model?->type_id;

        $schedules = PreventiveMaintenanceSchedule::with('activeChecklistItems')
            ->where(function ($q) use ($typeId, $lockedAsset) {
                if ($typeId) {
                    $q->where('type_id', $typeId)->orWhere('asset_id', $lockedAsset->id);
                } else {
                    $q->where('asset_id', $lockedAsset->id);
                }
            })
            ->where('is_active', true)
            ->orderByRaw('CASE WHEN asset_id IS NOT NULL THEN 1 ELSE 0 END ASC')
            ->orderBy('id')
            ->get();

        if ($schedules->isEmpty()) {
            return [];
        }

        $statusesBySchedule = AssetPreventiveMaintenanceStatus::query()
            ->where('asset_id', $lockedAsset->id)
            ->whereIn('schedule_id', $schedules->pluck('id')->all())
            ->lockForUpdate()
            ->get()
            ->keyBy('schedule_id');

        $eligibleEntries = [];
        foreach ($schedules as $schedule) {
            /** @var AssetPreventiveMaintenanceStatus|null $statusRow */
            $statusRow = $statusesBySchedule->get($schedule->id);
            $currentNextDueAt = $statusRow?->next_due_at
                ? Carbon::parse($statusRow->next_due_at)
                : $schedule->computeInitialNextDueAt($performedAt);

            if ($schedule->isEligibleForCorrectiveAutoOk($performedAt, $currentNextDueAt)) {
                $eligibleEntries[] = [
                    'schedule' => $schedule,
                    'status_row' => $statusRow,
                    'current_next_due_at' => $currentNextDueAt,
                ];
            }
        }

        if (empty($eligibleEntries)) {
            return [];
        }

        $lifecycleNow = now();
        AssetLifecycle::where('asset_id', $lockedAsset->id)
            ->whereNull('end_date')
            ->update(['end_date' => $lifecycleNow]);

        $autoOkScheduleIds = [];
        $lastIndex = count($eligibleEntries) - 1;

        foreach ($eligibleEntries as $index => $entry) {
            /** @var PreventiveMaintenanceSchedule $schedule */
            $schedule = $entry['schedule'];
            /** @var AssetPreventiveMaintenanceStatus|null $statusRow */
            $statusRow = $entry['status_row'];
            /** @var Carbon $currentNextDueAt */
            $currentNextDueAt = $entry['current_next_due_at'];

            $pmRecord = AssetPreventiveMaintenance::create([
                'asset_id' => $lockedAsset->id,
                'schedule_id' => $schedule->id,
                'performed_by' => $actor->id,
                'performed_at' => $performedAt,
                'result' => PreventiveMaintenanceResult::OK->value,
                'note' => 'Auto-OK dari perawatan korektif',
                'attachment_url' => null,
                'resulting_condition' => 'tidak_berubah',
                'corrective_maintenance_id' => $maintenance->id,
            ]);

            if ($schedule->activeChecklistItems->isNotEmpty()) {
                $itemRows = $schedule->activeChecklistItems->map(fn ($item) => [
                    'checklist_item_id' => $item->id,
                    'result' => PreventiveMaintenanceResult::OK->value,
                    'note' => null,
                ])->all();

                $this->insertChecklistItems($pmRecord->id, $itemRows);
            }

            $nextDueAt = $schedule->computeNextDueAtAfterCompletion($performedAt, $currentNextDueAt);

            $this->upsertScheduleStatus(
                $lockedAsset->id,
                $schedule->id,
                $pmRecord->id,
                $performedAt,
                PreventiveMaintenanceResult::OK->value,
                $nextDueAt,
                $statusRow
            );

            $this->createPreventiveLifecycle(
                $lockedAsset,
                $pmRecord,
                $schedule->id,
                $actor->id,
                $lifecycleNow,
                $index === $lastIndex ? null : $lifecycleNow,
                'Preventive maintenance (Auto-OK dari perawatan korektif), hasil: OK',
                $lockedAsset->condition,
                PreventiveMaintenanceResult::OK->value,
                $nextDueAt,
                null,
                $maintenance->id
            );

            $autoOkScheduleIds[] = $schedule->id;
        }

        return $autoOkScheduleIds;
    }

    /**
     * Bulk-insert checklist item rows for a preventive maintenance record in one query.
     *
     * @param array<int, array{checklist_item_id: int, result: string, note: string|null}> $items
     */
    private function insertChecklistItems(int $preventiveMaintenanceId, array $items): void
    {
        if (empty($items)) {
            return;
        }

        $timestamp = now();
        $rows = array_map(fn (array $item) => [
            'preventive_maintenance_id' => $preventiveMaintenanceId,
            'checklist_item_id' => $item['checklist_item_id'],
            'result' => $item['result'],
            'note' => $item['note'],
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ], $items);

        AssetPreventiveMaintenanceItem::insert($rows);
    }

    private function upsertScheduleStatus(
        int $assetId,
        int $scheduleId,
        int $pmRecordId,
        Carbon $performedAt,
        string $result,
        Carbon $nextDueAt,
        ?AssetPreventiveMaintenanceStatus $existingRow = null
    ): void {
        $attributes = [
            'last_preventive_maintenance_id' => $pmRecordId,
            'last_performed_at' => $performedAt,
            'last_result' => $result,
            'next_due_at' => $nextDueAt,
            'last_reminded_at' => null,
        ];

        if ($existingRow) {
            $existingRow->update($attributes);
            return;
        }

        AssetPreventiveMaintenanceStatus::create(array_merge([
            'asset_id' => $assetId,
            'schedule_id' => $scheduleId,
        ], $attributes));
    }

    private function createPreventiveLifecycle(
        Asset $asset,
        AssetPreventiveMaintenance $pmRecord,
        int $scheduleId,
        int $actorId,
        Carbon $startDate,
        ?Carbon $endDate,
        string $note,
        ?string $previousCondition,
        string $result,
        Carbon $nextDueAt,
        ?string $attachmentUrl = null,
        ?int $correctiveMaintenanceId = null
    ): void {
        AssetLifecycle::create([
            'asset_id' => $asset->id,
            'action_type' => AssetLifecycleAction::PERAWATAN_PREVENTIF->value,
            'status' => $asset->status,
            'condition' => $asset->condition,
            'location_id' => $asset->location_id,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'actor_id' => $actorId,
            'note' => $note,
            'previous_state' => array_filter([
                'preventive_maintenance_id' => $pmRecord->id,
                'schedule_id' => $scheduleId,
                'corrective_maintenance_id' => $correctiveMaintenanceId,
                'condition' => $previousCondition,
                'proof_url' => $attachmentUrl,
            ], fn ($v) => $v !== null),
            'new_state' => [
                'result' => $result,
                'condition' => $asset->condition,
                'next_due_at' => $nextDueAt->toDateTimeString(),
            ],
        ]);
    }

    private function isOrganizerActor(User $actor): bool
    {
        return str_starts_with(strtolower((string) $actor->role), 'organizer_')
            || $actor->hasRole('organizer_cfs')
            || $actor->hasRole('organizer_ict');
    }
}
