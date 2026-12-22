<?php

namespace App\Http\Requests\Admin;

use App\Enums\PreventiveMaintenanceResult;
use App\Models\Inventory\Asset;
use App\Models\Inventory\PreventiveMaintenanceSchedule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates preventive maintenance submissions for a physical asset.
 */
class StorePreventiveMaintenanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('inventory.preventive_maintenance.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'schedule_id' => ['required', 'integer', 'exists:preventive_maintenance_schedules,id'],
            'performed_at' => ['nullable', 'date'],
            'result' => ['nullable', 'string', Rule::in(PreventiveMaintenanceResult::values())],
            'note' => ['nullable', 'string', 'max:4000'],
            'items' => ['nullable', 'array'],
            'items.*.checklist_item_id' => ['required', 'integer'],
            'items.*.result' => ['required', 'string', Rule::in(PreventiveMaintenanceResult::values())],
            'items.*.note' => ['nullable', 'string', 'max:500'],
            'condition' => ['nullable', 'string', Rule::in(['tidak_berubah', 'rusak', 'ditandai_rusak_total'])],
            'attachment' => ['nullable', 'file', 'mimes:jpeg,jpg,png,webp,pdf', 'max:2048'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            /** @var Asset|null $asset */
            $asset = $this->route('asset');
            if (!$asset) {
                return;
            }

            if (!$asset->allowsPreventiveMaintenance()) {
                $validator->errors()->add('asset', 'Aset ini tidak memenuhi syarat untuk preventive maintenance.');
                return;
            }

            $scheduleId = $this->input('schedule_id');
            if (!$scheduleId) {
                return;
            }

            $schedule = PreventiveMaintenanceSchedule::with('activeChecklistItems')->find((int) $scheduleId);
            if (!$schedule || !$schedule->is_active) {
                $validator->errors()->add('schedule_id', 'Jadwal preventive maintenance tidak ditemukan atau sudah nonaktif.');
                return;
            }

            $assetTypeId = $asset->lot?->model?->type_id;
            $matchesAsset = $schedule->asset_id !== null && (int) $schedule->asset_id === (int) $asset->id;
            $matchesType = $schedule->type_id !== null && (int) $schedule->type_id === (int) $assetTypeId;

            if (!$matchesAsset && !$matchesType) {
                $validator->errors()->add('schedule_id', 'Jadwal preventive maintenance tidak sesuai dengan aset atau tipe aset ini.');
                return;
            }

            $activeItems = $schedule->activeChecklistItems;
            $effectiveResult = $this->input('result');

            if ($activeItems->isNotEmpty()) {
                $submittedById = collect($this->input('items', []))->keyBy('checklist_item_id');
                $hasNotOk = false;

                foreach ($activeItems as $activeItem) {
                    $submitted = $submittedById->get($activeItem->id);
                    if (!$submitted || !in_array($submitted['result'] ?? null, PreventiveMaintenanceResult::values(), true)) {
                        $validator->errors()->add('items', 'Semua item checklist standar wajib diisi.');
                        return;
                    }
                    if ($submitted['result'] === PreventiveMaintenanceResult::NOT_OK->value) {
                        $hasNotOk = true;
                    }
                }

                $effectiveResult = $hasNotOk
                    ? PreventiveMaintenanceResult::NOT_OK->value
                    : PreventiveMaintenanceResult::OK->value;
            } else {
                if (!in_array($effectiveResult, PreventiveMaintenanceResult::values(), true)) {
                    $validator->errors()->add('result', 'Hasil preventive maintenance wajib dipilih.');
                }
                if (trim((string) $this->input('note', '')) === '') {
                    $validator->errors()->add('note', 'Catatan wajib diisi untuk menjelaskan hasil pemeriksaan.');
                }
            }

            if ($effectiveResult === PreventiveMaintenanceResult::NOT_OK->value) {
                $cond = (string) $this->input('condition', '');
                $alreadyDamaged = in_array($asset->condition, ['rusak', 'ditandai_rusak_total'], true);
                $allowed = $alreadyDamaged
                    ? ['tidak_berubah', 'rusak', 'ditandai_rusak_total']
                    : ['rusak', 'ditandai_rusak_total'];

                if (!in_array($cond, $allowed, true)) {
                    $validator->errors()->add('condition', 'Pilih dampak kondisi aset (Rusak atau Ditandai Rusak Total).');
                }
            }
        });
    }
}
