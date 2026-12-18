<?php

namespace Database\Seeders;

use App\Actions\Inventory\SyncTypePreventiveMaintenanceStatusesAction;
use App\Models\Inventory\Asset;
use App\Models\Inventory\AssetPreventiveMaintenanceStatus;
use App\Models\Inventory\PreventiveMaintenanceChecklistItem;
use App\Models\Inventory\PreventiveMaintenanceSchedule;
use App\Models\Master\Type;
use Illuminate\Database\Seeder;

/**
 * Dummy Preventive Maintenance Seeder
 *
 * Seeds baseline preventive maintenance schedules, standardized checklist items,
 * and unperformed O(1) asset status rows for development/showcase testing.
 */
class DummyPreventiveMaintenance extends Seeder
{
    public function run(): void
    {
        $acSplitType = Type::where('code', 'PDGR-ACSP')->first() ?? Type::find(103);
        $targetAsset = Asset::where('number', '04641-PDGR-ACSP-CFS-PTRE-25')->first() ?? Asset::find(9441);

        $syncStatuses = app(SyncTypePreventiveMaintenanceStatusesAction::class);
        $seededSchedules = [];

        if ($acSplitType) {
            $schedule1 = PreventiveMaintenanceSchedule::updateOrCreate(
                [
                    'type_id' => $acSplitType->id,
                    'asset_id' => null,
                    'interval_value' => 3,
                    'interval_unit' => 'month',
                    'due_day' => 20,
                    'due_month' => 12,
                ],
                [
                    'instruction' => 'Servis rutin',
                    'reminder_days_before' => 1,
                    'is_active' => true,
                ]
            );
            $seededSchedules[] = $schedule1;

            $schedule2 = PreventiveMaintenanceSchedule::updateOrCreate(
                [
                    'type_id' => $acSplitType->id,
                    'asset_id' => null,
                    'interval_value' => 1,
                    'interval_unit' => 'month',
                    'due_day' => 10,
                    'due_month' => null,
                ],
                [
                    'instruction' => 'Cek temperatur dan freon',
                    'reminder_days_before' => 1,
                    'is_active' => true,
                ]
            );

            PreventiveMaintenanceChecklistItem::updateOrCreate(
                [
                    'schedule_id' => $schedule2->id,
                    'sort_order' => 0,
                ],
                [
                    'label' => 'Temperatur (20-24 derajat Celcius)',
                    'is_active' => true,
                ]
            );

            PreventiveMaintenanceChecklistItem::updateOrCreate(
                [
                    'schedule_id' => $schedule2->id,
                    'sort_order' => 1,
                ],
                [
                    'label' => 'Freon',
                    'is_active' => true,
                ]
            );

            $seededSchedules[] = $schedule2;
        }

        if ($targetAsset) {
            $schedule3 = PreventiveMaintenanceSchedule::updateOrCreate(
                [
                    'type_id' => null,
                    'asset_id' => $targetAsset->id,
                    'interval_value' => 1,
                    'interval_unit' => 'day',
                    'due_day' => null,
                    'due_month' => null,
                ],
                [
                    'instruction' => 'Cek hidup atau mati',
                    'reminder_days_before' => 1,
                    'is_active' => true,
                ]
            );
            $seededSchedules[] = $schedule3;
        }

        foreach ($seededSchedules as $schedule) {
            $syncStatuses->syncForSchedule($schedule, true);

            AssetPreventiveMaintenanceStatus::where('schedule_id', $schedule->id)->update([
                'last_preventive_maintenance_id' => null,
                'last_performed_at' => null,
                'last_result' => null,
                'last_reminded_at' => null,
            ]);
        }
    }
}
