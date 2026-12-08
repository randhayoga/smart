<?php

namespace Tests\Unit\Migrations;

use App\Models\Inventory\Asset;
use App\Models\Inventory\Lot;
use App\Models\Inventory\Model as InventoryModel;
use App\Models\Master\Category;
use App\Models\Master\Location;
use App\Models\Master\Type;
use App\Models\Request\Request as SmartRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Verifies the varchar standardization migration converts legacy values and defaults cleanly.
 */
class StandardizeVarcharEnumValuesMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_migration_converts_legacy_varchar_values_to_lowercase_snake_case_and_reverses(): void
    {
        $user = User::factory()->create();
        $location = Location::factory()->create();
        $category = Category::factory()->create();
        $type = Type::factory()->create(['category_id' => $category->id, 'is_consumable' => false]);
        $model = InventoryModel::factory()->create(['type_id' => $type->id]);

        $lot = Lot::factory()->create([
            'model_id' => $model->id,
            'location_id' => $location->id,
            'entry_type' => 'Procurement',
            'burden' => 'Corporate',
        ]);

        $asset = Asset::factory()->create([
            'lot_id' => $lot->id,
            'location_id' => $location->id,
            'active_status' => 'Belum Aktif',
            'status' => 'Di-assign (LT)',
            'approval_status' => 'Pending:BoD/BoC',
            'condition' => 'Ditandai Rusak Total',
            'borrowing_type' => 'LT',
            'classification' => 'Aset',
            'burden' => 'Project',
        ]);

        $assetInvalidVariant = Asset::factory()->create([
            'lot_id' => $lot->id,
            'location_id' => $location->id,
            'active_status' => 'Tidak Aktif',
            'status' => 'Assignment Tidak Valid',
            'approval_status' => 'Pending:DM',
            'condition' => 'Rusak Total',
            'borrowing_type' => 'ST',
            'classification' => 'Inventaris',
            'burden' => 'Corporate',
        ]);

        $deletionId = DB::table('asset_deletion_approvals')->insertGetId([
            'asset_id' => $asset->id,
            'requester_id' => $user->id,
            'approver_id' => $user->id,
            'proposed_condition' => 'Hilang',
            'previous_condition' => 'Bagus',
            'previous_status' => 'Tersedia',
            'admin_note' => 'Legacy deletion note',
            'decision' => 'pending',
            'requested_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $lifecycleId = DB::table('asset_lifecycles')->insertGetId([
            'asset_id' => $asset->id,
            'actor_id' => $user->id,
            'action_type' => 'Perubahan Garansi',
            'status' => 'Verifikasi Ditolak',
            'condition' => 'Rusak',
            'note' => 'Warranty updated',
            'start_date' => now(),
        ]);

        $opnameId = DB::table('asset_opnames')->insertGetId([
            'asset_id' => $asset->id,
            'auditor_id' => $user->id,
            'outcome' => 'matched',
            'resolution_status' => 'done',
            'expected_status' => 'Dipinjam (ST)',
            'observed_status' => 'Dipinjam (sewa)',
            'expected_condition' => 'Bagus',
            'observed_condition' => 'Rusak',
            'audited_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $requestRejected = SmartRequest::create([
            'request_number' => 'REQ-MIG-001',
            'user_id' => $user->id,
            'utilization' => 'corporate',
            'status' => 'reject',
        ]);

        $requestCancelled = SmartRequest::create([
            'request_number' => 'REQ-MIG-002',
            'user_id' => $user->id,
            'utilization' => 'corporate',
            'status' => 'cancel',
        ]);

        $logId = DB::table('request_status_logs')->insertGetId([
            'request_id' => $requestRejected->id,
            'changed_by' => $user->id,
            'status_from' => 'cancel',
            'status_to' => 'reject',
            'note' => 'Legacy log',
            'created_at' => now(),
        ]);

        $migration = require database_path('migrations/2026_12_01_000002_standardize_varchar_enum_values_to_snake_case.php');
        $migration->up();

        $this->assertDatabaseHas('lots', [
            'id' => $lot->id,
            'entry_type' => 'procurement',
            'burden' => 'corporate',
        ]);

        $this->assertDatabaseHas('assets', [
            'id' => $asset->id,
            'active_status' => 'belum_aktif',
            'status' => 'di_assign_lt',
            'approval_status' => 'pending_bod_boc',
            'condition' => 'ditandai_rusak_total',
            'borrowing_type' => 'lt',
            'classification' => 'aset',
            'burden' => 'project',
        ]);

        $this->assertDatabaseHas('assets', [
            'id' => $assetInvalidVariant->id,
            'active_status' => 'tidak_aktif',
            'status' => 'assignment_tak_valid',
            'approval_status' => 'pending_dm',
            'condition' => 'rusak_total',
            'borrowing_type' => 'st',
            'classification' => 'inventaris',
            'burden' => 'corporate',
        ]);

        $this->assertDatabaseHas('asset_deletion_approvals', [
            'id' => $deletionId,
            'proposed_condition' => 'hilang',
            'previous_condition' => 'bagus',
            'previous_status' => 'tersedia',
        ]);

        $this->assertDatabaseHas('asset_lifecycles', [
            'id' => $lifecycleId,
            'action_type' => 'perubahan_garansi',
            'status' => 'verifikasi_ditolak',
            'condition' => 'rusak',
        ]);

        $this->assertDatabaseHas('asset_opnames', [
            'id' => $opnameId,
            'expected_status' => 'dipinjam_st',
            'observed_status' => 'dipinjam_sewa',
            'expected_condition' => 'bagus',
            'observed_condition' => 'rusak',
        ]);

        $this->assertDatabaseHas('requests', [
            'id' => $requestRejected->id,
            'status' => 'rejected',
        ]);

        $this->assertDatabaseHas('requests', [
            'id' => $requestCancelled->id,
            'status' => 'cancelled',
        ]);

        $this->assertDatabaseHas('request_status_logs', [
            'id' => $logId,
            'status_from' => 'cancelled',
            'status_to' => 'rejected',
        ]);

        $migration->down();

        $this->assertDatabaseHas('assets', [
            'id' => $asset->id,
            'active_status' => 'Belum Aktif',
            'status' => 'Di-assign (LT)',
            'approval_status' => 'Pending:BoD/BoC',
            'condition' => 'Ditandai Rusak Total',
            'borrowing_type' => 'LT',
            'classification' => 'Aset',
            'burden' => 'Project',
        ]);

        $this->assertDatabaseHas('requests', [
            'id' => $requestRejected->id,
            'status' => 'reject',
        ]);

        // Restore canonical defaults before transaction cleanup
        $migration->up();
    }
}
