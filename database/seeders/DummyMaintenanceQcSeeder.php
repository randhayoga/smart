<?php

namespace Database\Seeders;

use App\Enums\AssetCorrectiveMaintenanceSource;
use App\Models\Inventory\Asset;
use App\Models\Inventory\AssetCorrectiveMaintenance;
use App\Models\Inventory\AssetLifecycle;
use App\Models\Inventory\InventoryLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

/**
 * Corrective Maintenance & QC Showcase Seeder
 *
 * Seeds realistic SMART and pre-TiSu AMS corrective maintenance histories
 * and Quality Control (QC) inspection states for showcase across non-consumable assets.
 */
class DummyMaintenanceQcSeeder extends Seeder
{
    public const SHOWCASE_MAINT_CODES = [
        'SHOWCASE-MAINT-001',
        'SHOWCASE-MAINT-002',
        'SHOWCASE-MAINT-003',
    ];

    public function run(): void
    {
        $adminUser = User::where('employee_id', '255578')->first() ?? User::where('employee_id', '265656')->first() ?? User::first();
        if (! $adminUser) {
            return;
        }

        // 1. Safe Idempotent Cleanup of prior maintenance and QC records
        AssetCorrectiveMaintenance::withTrashed()
            ->whereIn('code', self::SHOWCASE_MAINT_CODES)
            ->forceDelete();
        InventoryLog::where('note', 'LIKE', '%QC%')->delete();
        InventoryLog::where('note', 'LIKE', '%SHOWCASE_QC%')->delete();

        // 2. Select eligible non-consumable assets
        $assets = Asset::with('lot.model')
            ->whereHas('lot.model.type', fn ($q) => $q->where('is_consumable', false))
            ->where('status', 'tersedia')
            ->take(4)
            ->get();

        if ($assets->count() < 3) {
            $this->command?->warn('DummyMaintenanceQcSeeder: Not enough non-consumable assets found.');
            return;
        }

        $asset1 = $assets[0];
        $asset2 = $assets[1];
        $asset3 = $assets[2];
        $asset4 = $assets[3] ?? $assets[0];

        // Clean up prior showcase QC lifecycles for these assets
        AssetLifecycle::where('action_type', 'quality_control')
            ->whereIn('asset_id', [$asset1->id, $asset2->id, $asset4->id])
            ->delete();

        // 3. Seed Asset Corrective Maintenance Records (SMART & legacy pre-TiSu AMS)
        AssetCorrectiveMaintenance::create([
            'asset_id' => $asset1->id,
            'maintained_by' => $adminUser->id,
            'user_id' => null,
            'category_id' => null,
            'category_detail_id' => null,
            'source' => AssetCorrectiveMaintenanceSource::SMART->value,
            'code' => 'SHOWCASE-MAINT-001',
            'subject_problem' => 'Kipas pendingin CPU berisik dan suhu prosesor cepat panas',
            'action_solution' => 'Pembersihan heatsink komprehensif dan penggantian thermal paste Arctic MX-4',
            'cost' => 150000,
            'maintained_at' => Carbon::create(2026, 11, 2),
            'attachment_problem_url' => null,
            'attachment_solution_url' => null,
        ]);

        AssetCorrectiveMaintenance::create([
            'asset_id' => $asset2->id,
            'maintained_by' => null, // Nullable for legacy pre-TiSu AMS ETL records
            'user_id' => null,
            'category_id' => null,
            'category_detail_id' => null,
            'source' => AssetCorrectiveMaintenanceSource::AMS->value,
            'code' => 'SHOWCASE-MAINT-002',
            'subject_problem' => 'Layar berkedip (flickering) dan muncul garis horizontal pada display',
            'action_solution' => 'Penggantian modul display panel LCD baru melalui servis resmi vendor',
            'cost' => 850000,
            'maintained_at' => Carbon::create(2023, 10, 20),
            'attachment_problem_url' => null,
            'attachment_solution_url' => null,
        ]);

        AssetCorrectiveMaintenance::create([
            'asset_id' => $asset3->id,
            'maintained_by' => null,
            'user_id' => null,
            'category_id' => null,
            'category_detail_id' => null,
            'source' => AssetCorrectiveMaintenanceSource::AMS->value,
            'code' => 'SHOWCASE-MAINT-003',
            'subject_problem' => 'Lampu proyektor telah mencapai batas umur pemakaian (hours limit) dan redup',
            'action_solution' => 'Pemasangan unit lampu bohlam OEM baru serta kalibrasi fokus optik',
            'cost' => 1450000,
            'maintained_at' => Carbon::create(2023, 11, 7),
            'attachment_problem_url' => null,
            'attachment_solution_url' => null,
        ]);

        // 4. Seed Quality Control (QC) inspection states in asset_lifecycles (NOT in inventory_logs)
        $qcDate1 = Carbon::create(2026, 11, 8, 10, 30, 0);
        Asset::withoutLifecycleLogging(function () use ($asset1, $qcDate1) {
            $asset1->update([
                'qc_pass' => true,
                'last_qc' => $qcDate1,
                'condition' => 'bagus',
            ]);
        });
        AssetLifecycle::create([
            'asset_id' => $asset1->id,
            'action_type' => 'quality_control',
            'status' => $asset1->status,
            'condition' => 'bagus',
            'location_id' => $asset1->location_id,
            'start_date' => $qcDate1,
            'end_date' => null,
            'actor_id' => $adminUser->id,
            'note' => 'QC Dilakukan, hasil: QC Pass',
            'previous_state' => ['qc_pass' => null, 'last_qc' => null],
            'new_state' => ['qc_pass' => true, 'last_qc' => $qcDate1->toISOString()],
        ]);

        $qcDate2 = Carbon::create(2026, 11, 4, 9, 15, 0);
        Asset::withoutLifecycleLogging(function () use ($asset2, $qcDate2) {
            $asset2->update([
                'qc_pass' => true,
                'last_qc' => $qcDate2,
                'condition' => 'bagus',
            ]);
        });
        AssetLifecycle::create([
            'asset_id' => $asset2->id,
            'action_type' => 'quality_control',
            'status' => $asset2->status,
            'condition' => 'bagus',
            'location_id' => $asset2->location_id,
            'start_date' => $qcDate2,
            'end_date' => null,
            'actor_id' => $adminUser->id,
            'note' => 'QC Dilakukan, hasil: QC Pass',
            'previous_state' => ['qc_pass' => null, 'last_qc' => null],
            'new_state' => ['qc_pass' => true, 'last_qc' => $qcDate2->toISOString()],
        ]);

        $qcDate3 = Carbon::create(2026, 11, 6, 14, 0, 0);
        Asset::withoutLifecycleLogging(function () use ($asset4, $qcDate3) {
            $asset4->update([
                'qc_pass' => false,
                'last_qc' => $qcDate3,
                'condition' => 'rusak',
            ]);
        });
        AssetLifecycle::create([
            'asset_id' => $asset4->id,
            'action_type' => 'quality_control',
            'status' => $asset4->status,
            'condition' => 'rusak',
            'location_id' => $asset4->location_id,
            'start_date' => $qcDate3,
            'end_date' => null,
            'actor_id' => $adminUser->id,
            'note' => 'QC Dilakukan, hasil: QC Fail',
            'previous_state' => ['qc_pass' => null, 'condition' => 'bagus'],
            'new_state' => ['qc_pass' => false, 'condition' => 'rusak', 'last_qc' => $qcDate3->toISOString()],
        ]);
    }
}
