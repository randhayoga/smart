<?php

namespace App\Actions\Inventory;

use App\Enums\PreventiveMaintenanceIntervalUnit;
use App\Models\Inventory\Asset;
use App\Models\Inventory\AssetPreventiveMaintenance;
use App\Models\Inventory\AssetPreventiveMaintenanceItem;
use App\Models\Inventory\AssetPreventiveMaintenanceStatus;
use App\Models\Inventory\PreventiveMaintenanceChecklistItem;
use App\Models\Inventory\PreventiveMaintenanceSchedule;
use App\Models\Master\Type;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Shared validation, persistence, checklist synchronization, and status initialization for Preventive Maintenance schedules.
 */
class ManagePreventiveMaintenanceSchedule
{
    public function __construct(
        protected SyncTypePreventiveMaintenanceStatusesAction $syncStatusesAction
    ) {}

    /**
     * Create a preventive maintenance schedule attached to a master Type.
     *
     * @param array<string, mixed> $input
     */
    public function createForType(Type $type, array $input): PreventiveMaintenanceSchedule
    {
        $type->loadMissing('category');
        $isSoft = ($type->category?->code === 'SOFT' || strtolower($type->category?->name ?? '') === 'software');

        if ($type->is_consumable || $isSoft) {
            throw ValidationException::withMessages([
                'type_id' => ['Jadwal preventive maintenance hanya dapat dikonfigurasi untuk tipe aset fisik non-habis pakai.'],
            ]);
        }

        $validated = $this->validateCreatePayload($input);

        $exists = PreventiveMaintenanceSchedule::query()
            ->where('type_id', $type->id)
            ->where('interval_value', (int) $validated['interval_value'])
            ->where('interval_unit', $validated['interval_unit'])
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'interval_value' => ['Frekuensi preventive maintenance tersebut sudah terdaftar pada tipe ini.'],
            ]);
        }

        return $this->createScheduleRecord(['type_id' => $type->id], $validated);
    }

    /**
     * Create an asset-specific preventive maintenance schedule attached to an individual physical Asset.
     *
     * @param array<string, mixed> $input
     */
    public function createForAsset(Asset $asset, array $input): PreventiveMaintenanceSchedule
    {
        $asset->loadMissing('lot.model.type.category');
        $type = $asset->lot?->model?->type;
        $isSoft = $asset->is_software
            || ($type?->category?->code === 'SOFT' || strtolower($type?->category?->name ?? '') === 'software');

        if ($type?->is_consumable || $isSoft) {
            throw ValidationException::withMessages([
                'asset_id' => ['Jadwal preventive maintenance hanya dapat dikonfigurasi untuk aset fisik non-habis pakai.'],
            ]);
        }

        if ($asset->status === 'dihapus') {
            throw ValidationException::withMessages([
                'asset_id' => ['Aset yang sudah dihapus tidak dapat memiliki jadwal preventive maintenance.'],
            ]);
        }

        $validated = $this->validateCreatePayload($input);
        $intervalValue = (int) $validated['interval_value'];
        $intervalUnit = (string) $validated['interval_unit'];

        $assetDuplicate = PreventiveMaintenanceSchedule::query()
            ->where('asset_id', $asset->id)
            ->where('interval_value', $intervalValue)
            ->where('interval_unit', $intervalUnit)
            ->exists();

        if ($assetDuplicate) {
            throw ValidationException::withMessages([
                'interval_value' => ['Frekuensi preventive maintenance tersebut sudah terdaftar khusus pada aset ini.'],
            ]);
        }

        if ($type) {
            $typeDuplicate = PreventiveMaintenanceSchedule::query()
                ->where('type_id', $type->id)
                ->where('interval_value', $intervalValue)
                ->where('interval_unit', $intervalUnit)
                ->exists();

            if ($typeDuplicate) {
                throw ValidationException::withMessages([
                    'interval_value' => ['Frekuensi preventive maintenance tersebut sudah diwarisi dari jenis aset ini.'],
                ]);
            }
        }

        return $this->createScheduleRecord(['asset_id' => $asset->id], $validated);
    }

    /**
     * Update an existing preventive maintenance schedule's anchor, instructions, checklist items, or active state.
     *
     * @param array<string, mixed> $input
     */
    public function update(PreventiveMaintenanceSchedule $schedule, array $input): PreventiveMaintenanceSchedule
    {
        $validated = Validator::make($input, [
            'due_day' => [
                $schedule->interval_unit === 'month' ? 'required' : 'nullable',
                'integer',
                'min:1',
                'max:30',
            ],
            'due_month' => ['nullable', 'integer', 'min:1', 'max:12'],
            'instruction' => ['nullable', 'string', 'max:2000'],
            'reminder_days_before' => ['required', 'integer', 'min:0', 'max:90'],
            'is_active' => ['required', 'boolean'],
            'checklist_items' => ['nullable', 'array', 'max:50'],
            'checklist_items.*.id' => ['nullable', 'integer'],
            'checklist_items.*.label' => ['required', 'string', 'max:255'],
            'checklist_items.*.is_active' => ['nullable', 'boolean'],
        ])->validate();

        $wasActive = $schedule->is_active;
        $newDueDay = $schedule->interval_unit === 'month' ? (int) $validated['due_day'] : null;
        $newDueMonth = ($schedule->interval_unit === 'month' && (int) $schedule->interval_value > 1)
            ? ($validated['due_month'] !== null ? (int) $validated['due_month'] : ($schedule->due_month ?? (int) now()->month))
            : null;

        $anchorChanged = $schedule->due_day !== $newDueDay || $schedule->due_month !== $newDueMonth;

        DB::transaction(function () use ($schedule, $validated, $newDueDay, $newDueMonth) {
            $schedule->update([
                'due_day' => $newDueDay,
                'due_month' => $newDueMonth,
                'instruction' => $validated['instruction'] ?? null,
                'reminder_days_before' => (int) $validated['reminder_days_before'],
                'is_active' => (bool) $validated['is_active'],
            ]);

            if (array_key_exists('checklist_items', $validated)) {
                $this->syncChecklistItems($schedule, $validated['checklist_items'] ?? []);
            }
        });

        $schedule->refresh();
        if ($schedule->is_active && (!$wasActive || $anchorChanged)) {
            $this->syncStatusesAction->syncForSchedule($schedule, $anchorChanged);
        }

        $schedule->load('checklistItems');

        return $schedule;
    }

    /**
     * Delete a schedule and its unperformed status rows if it has no historical executions; returns false if executions exist.
     */
    public function delete(PreventiveMaintenanceSchedule $schedule): bool
    {
        $hasHistory = AssetPreventiveMaintenance::withTrashed()
            ->where('schedule_id', $schedule->id)
            ->exists();

        if ($hasHistory) {
            return false;
        }

        DB::transaction(function () use ($schedule) {
            AssetPreventiveMaintenanceStatus::where('schedule_id', $schedule->id)->delete();
            $schedule->delete();
        });

        return true;
    }

    /**
     * Return the localized error message when a schedule cannot be deleted due to execution history.
     */
    public function deletionBlockedMessage(): string
    {
        if (app()->isLocale('en')) {
            return 'This maintenance schedule has already been performed and cannot be deleted. Deactivate the schedule if you wish to stop it.';
        }

        return 'Jadwal perawatan sudah pernah dilakukan dan tidak dapat dihapus. Nonaktifkan jadwal jika ingin dihentikan.';
    }

    /**
     * Persist the newly validated schedule record, sync checklist items, and backfill active statuses.
     *
     * @param array<string, mixed> $scopeAttributes
     * @param array<string, mixed> $validated
     */
    private function createScheduleRecord(array $scopeAttributes, array $validated): PreventiveMaintenanceSchedule
    {
        $schedule = DB::transaction(function () use ($scopeAttributes, $validated) {
            $schedule = PreventiveMaintenanceSchedule::create([
                ...$scopeAttributes,
                'interval_value' => (int) $validated['interval_value'],
                'interval_unit' => $validated['interval_unit'],
                'due_day' => $validated['interval_unit'] === 'month' ? (int) $validated['due_day'] : null,
                'due_month' => ($validated['interval_unit'] === 'month' && (int) $validated['interval_value'] > 1)
                    ? ($validated['due_month'] !== null ? (int) $validated['due_month'] : (int) now()->month)
                    : null,
                'instruction' => $validated['instruction'] ?? null,
                'reminder_days_before' => (int) ($validated['reminder_days_before'] ?? 0),
                'is_active' => (bool) ($validated['is_active'] ?? true),
            ]);

            $this->syncChecklistItems($schedule, $validated['checklist_items'] ?? []);

            return $schedule;
        });

        if ($schedule->is_active) {
            $this->syncStatusesAction->syncForSchedule($schedule);
        }

        $schedule->load('checklistItems');

        return $schedule;
    }

    /**
     * Validate schedule creation fields before scope-specific uniqueness checks.
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    private function validateCreatePayload(array $input): array
    {
        $unit = (string) ($input['interval_unit'] ?? '');
        $maxInterval = $unit === 'month' ? 12 : 365;

        return Validator::make($input, [
            'interval_unit' => ['required', 'string', Rule::in(PreventiveMaintenanceIntervalUnit::values())],
            'interval_value' => ['required', 'integer', 'min:1', "max:{$maxInterval}"],
            'due_day' => [
                Rule::requiredIf($unit === 'month'),
                'nullable',
                'integer',
                'min:1',
                'max:30',
            ],
            'due_month' => ['nullable', 'integer', 'min:1', 'max:12'],
            'instruction' => ['nullable', 'string', 'max:2000'],
            'reminder_days_before' => ['nullable', 'integer', 'min:0', 'max:90'],
            'is_active' => ['nullable', 'boolean'],
            'checklist_items' => ['nullable', 'array', 'max:50'],
            'checklist_items.*.id' => ['nullable', 'integer'],
            'checklist_items.*.label' => ['required', 'string', 'max:255'],
            'checklist_items.*.is_active' => ['nullable', 'boolean'],
        ])->validate();
    }

    /**
     * Sync standardized checklist items for a schedule while preserving historical references.
     *
     * @param array<int, array<string, mixed>> $items
     */
    private function syncChecklistItems(PreventiveMaintenanceSchedule $schedule, array $items): void
    {
        $existingItems = $schedule->checklistItems()->get()->keyBy('id');
        $keptIds = [];

        foreach (array_values($items) as $index => $itemData) {
            $label = trim((string) ($itemData['label'] ?? ''));
            if ($label === '') {
                continue;
            }

            $itemId = isset($itemData['id']) ? (int) $itemData['id'] : null;
            $isActive = array_key_exists('is_active', $itemData) ? (bool) $itemData['is_active'] : true;

            if ($itemId && $existingItems->has($itemId)) {
                $existingItems->get($itemId)->update([
                    'label' => $label,
                    'sort_order' => $index,
                    'is_active' => $isActive,
                ]);
                $keptIds[] = $itemId;
            } else {
                $created = PreventiveMaintenanceChecklistItem::create([
                    'schedule_id' => $schedule->id,
                    'label' => $label,
                    'sort_order' => $index,
                    'is_active' => $isActive,
                ]);
                $keptIds[] = $created->id;
            }
        }

        $removedIds = $existingItems->keys()->diff($keptIds)->values();
        if ($removedIds->isEmpty()) {
            return;
        }

        $referencedIds = AssetPreventiveMaintenanceItem::query()
            ->whereIn('checklist_item_id', $removedIds->all())
            ->distinct()
            ->pluck('checklist_item_id')
            ->all();

        $toDeactivate = $removedIds->intersect($referencedIds)->all();
        $toDelete = $removedIds->diff($referencedIds)->all();

        if (!empty($toDeactivate)) {
            PreventiveMaintenanceChecklistItem::whereIn('id', $toDeactivate)->update(['is_active' => false]);
        }
        if (!empty($toDelete)) {
            PreventiveMaintenanceChecklistItem::whereIn('id', $toDelete)->delete();
        }
    }
}
