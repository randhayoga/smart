<?php

namespace App\Actions\Inventory;

use App\Models\Inventory\Asset;
use App\Models\Inventory\PreventiveMaintenanceSchedule;
use Illuminate\Support\Facades\DB;

/**
 * Synchronizes O(1) asset_preventive_maintenance_statuses rows for assets matching a Type or single Asset.
 */
class SyncTypePreventiveMaintenanceStatusesAction
{
    /**
     * Backfill missing status rows for all non-deleted physical assets matching the schedule's Type or specific Asset.
     */
    public function syncForSchedule(PreventiveMaintenanceSchedule $schedule, bool $recalculateUnperformed = false): int
    {
        if (!$schedule->is_active || ($schedule->asset_id === null && $schedule->type_id === null)) {
            return 0;
        }

        $now = now();
        $nextDueAt = $schedule->computeInitialNextDueAt($now)->toDateTimeString();

        $assetIds = DB::table('assets as a')
            ->join('lots as l', 'l.id', '=', 'a.lot_id')
            ->join('models as m', 'm.id', '=', 'l.model_id')
            ->join('types as t', 't.id', '=', 'm.type_id')
            ->leftJoin('categories as c', 'c.id', '=', 't.category_id')
            ->when(
                $schedule->asset_id !== null,
                fn ($q) => $q->where('a.id', $schedule->asset_id),
                fn ($q) => $q->where('m.type_id', $schedule->type_id)
            )
            ->where('t.is_consumable', false)
            ->where(function ($q) {
                $q->whereNull('c.code')->orWhere('c.code', '!=', 'SOFT');
            })
            ->where(function ($q) {
                $q->whereNull('a.status')->orWhere('a.status', '!=', 'dihapus');
            })
            ->pluck('a.id');

        if ($assetIds->isEmpty()) {
            return 0;
        }

        $existingAssetIds = DB::table('asset_preventive_maintenance_statuses')
            ->where('schedule_id', $schedule->id)
            ->pluck('asset_id')
            ->map(fn ($id) => (int) $id)
            ->flip()
            ->all();

        $missingAssetIds = $assetIds
            ->map(fn ($id) => (int) $id)
            ->reject(fn (int $id) => isset($existingAssetIds[$id]))
            ->values();

        $inserted = 0;
        $timestamp = $now->toDateTimeString();

        foreach ($missingAssetIds->chunk(500) as $chunk) {
            $rows = $chunk->map(fn (int $assetId) => [
                'asset_id' => $assetId,
                'schedule_id' => $schedule->id,
                'last_preventive_maintenance_id' => null,
                'last_performed_at' => null,
                'last_result' => null,
                'next_due_at' => $nextDueAt,
                'last_reminded_at' => null,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ])->all();

            DB::table('asset_preventive_maintenance_statuses')->insert($rows);
            $inserted += count($rows);
        }

        if ($recalculateUnperformed) {
            DB::table('asset_preventive_maintenance_statuses')
                ->where('schedule_id', $schedule->id)
                ->whereNull('last_performed_at')
                ->update([
                    'next_due_at' => $nextDueAt,
                    'updated_at' => $timestamp,
                ]);
        }

        return $inserted;
    }

    /**
     * Initialize status rows for a newly created physical asset if its Type has active schedules.
     */
    public function syncForAsset(Asset $asset): int
    {
        $asset->loadMissing('lot.model.type.category');
        $type = $asset->lot?->model?->type;

        if (!$type || $type->is_consumable || $asset->is_software) {
            return 0;
        }

        $schedules = PreventiveMaintenanceSchedule::query()
            ->where(function ($q) use ($type, $asset) {
                $q->where('type_id', $type->id)->orWhere('asset_id', $asset->id);
            })
            ->where('is_active', true)
            ->get();

        if ($schedules->isEmpty()) {
            return 0;
        }

        $existingScheduleIds = DB::table('asset_preventive_maintenance_statuses')
            ->where('asset_id', $asset->id)
            ->pluck('schedule_id')
            ->map(fn ($id) => (int) $id)
            ->flip()
            ->all();

        $missingSchedules = $schedules->reject(
            fn (PreventiveMaintenanceSchedule $schedule) => isset($existingScheduleIds[$schedule->id])
        );

        if ($missingSchedules->isEmpty()) {
            return 0;
        }

        $reference = $asset->created_at ?? now();
        $timestamp = now()->toDateTimeString();

        $rows = $missingSchedules->map(fn (PreventiveMaintenanceSchedule $schedule) => [
            'asset_id' => $asset->id,
            'schedule_id' => $schedule->id,
            'last_preventive_maintenance_id' => null,
            'last_performed_at' => null,
            'last_result' => null,
            'next_due_at' => $schedule->computeInitialNextDueAt($reference)->toDateTimeString(),
            'last_reminded_at' => null,
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ])->values()->all();

        DB::table('asset_preventive_maintenance_statuses')->insert($rows);

        return count($rows);
    }
}
