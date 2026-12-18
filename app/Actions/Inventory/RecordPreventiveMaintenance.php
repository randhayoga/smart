<?php

namespace App\Actions\Inventory;

use App\Enums\AssetCondition;
use App\Enums\AssetLifecycleAction;
use App\Enums\PreventiveMaintenanceResult;
use App\Models\Inventory\Asset;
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
                foreach ($activeItems as $activeItem) {
                    $row = $submittedItems->get($activeItem->id);
                    AssetPreventiveMaintenanceItem::create([
                        'preventive_maintenance_id' => $pmRecord->id,
                        'checklist_item_id' => $activeItem->id,
                        'result' => (string) $row['result'],
                        'note' => isset($row['note']) && trim((string) $row['note']) !== '' ? trim((string) $row['note']) : null,
                    ]);
                }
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

            AssetPreventiveMaintenanceStatus::updateOrCreate(
                [
                    'asset_id' => $lockedAsset->id,
                    'schedule_id' => $schedule->id,
                ],
                [
                    'last_preventive_maintenance_id' => $pmRecord->id,
                    'last_performed_at' => $performedAt,
                    'last_result' => $effectiveResult,
                    'next_due_at' => $nextDueAt,
                    'last_reminded_at' => null,
                ]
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

            AssetLifecycle::create([
                'asset_id' => $lockedAsset->id,
                'action_type' => AssetLifecycleAction::PERAWATAN_PREVENTIF->value,
                'status' => $lockedAsset->status,
                'condition' => $lockedAsset->condition,
                'location_id' => $lockedAsset->location_id,
                'start_date' => $now,
                'end_date' => null,
                'actor_id' => $actor->id,
                'note' => $logNote,
                'previous_state' => array_filter([
                    'preventive_maintenance_id' => $pmRecord->id,
                    'schedule_id' => $schedule->id,
                    'condition' => $previousCondition,
                    'proof_url' => $attachmentUrl,
                ], fn ($v) => $v !== null),
                'new_state' => [
                    'result' => $effectiveResult,
                    'condition' => $lockedAsset->condition,
                    'next_due_at' => $nextDueAt->toDateTimeString(),
                ],
            ]);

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

    private function isOrganizerActor(User $actor): bool
    {
        return str_starts_with(strtolower((string) $actor->role), 'organizer_')
            || $actor->hasRole('organizer_cfs')
            || $actor->hasRole('organizer_ict');
    }
}
