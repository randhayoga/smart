<?php

namespace Tests\Feature\Admin\StockManagement;

use App\Mail\PreventiveMaintenanceDigestMail;
use App\Models\Auth\Permission;
use App\Models\Auth\Role;
use App\Models\Inventory\Asset;
use App\Models\Inventory\AssetPreventiveMaintenance;
use App\Models\Inventory\AssetPreventiveMaintenanceStatus;
use App\Models\Inventory\Lot;
use App\Models\Inventory\Model as InventoryModel;
use App\Models\Inventory\PreventiveMaintenanceSchedule;
use App\Models\Master\Brand;
use App\Models\Master\Category;
use App\Models\Master\Organizer;
use App\Models\Master\Type;
use App\Models\Master\Uom;
use App\Models\User;
use App\Services\Inventory\StockInventoryQueryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AssetPreventiveMaintenanceScheduleTest extends TestCase
{
    use RefreshDatabase;

    private User $organizerUser;
    private User $viewerUser;
    private Organizer $organizer;
    private Type $hardwareType;
    private Type $consumableType;
    private Type $softwareType;
    private Asset $targetAsset;
    private Asset $siblingAsset;
    private Asset $consumableAsset;
    private Asset $softwareAsset;

    protected function setUp(): void
    {
        parent::setUp();

        $managePerm = Permission::firstOrCreate(
            ['name' => 'inventory.manage'],
            ['label' => 'Manage Inventory', 'group' => 'inventory']
        );
        $viewPerm = Permission::firstOrCreate(
            ['name' => 'inventory.view'],
            ['label' => 'View Inventory', 'group' => 'inventory']
        );
        $maintenancePerm = Permission::firstOrCreate(
            ['name' => 'inventory.maintenance'],
            ['label' => 'Maintain Inventory', 'group' => 'inventory']
        );
        $pmManagePerm = Permission::firstOrCreate(
            ['name' => 'inventory.preventive_maintenance.manage'],
            ['label' => 'Manage Preventive Maintenance Schedules and Records', 'group' => 'inventory']
        );
        $notifyPerm = Permission::firstOrCreate(
            ['name' => 'inventory.preventive_maintenance.notify'],
            ['label' => 'Receive Preventive Maintenance Reminders', 'group' => 'inventory']
        );

        $orgRole = Role::firstOrCreate(['name' => 'organizer_cfs'], ['label' => 'Organizer CFS']);
        $orgRole->permissions()->syncWithoutDetaching([
            $managePerm->id,
            $viewPerm->id,
            $maintenancePerm->id,
            $pmManagePerm->id,
            $notifyPerm->id,
        ]);

        $viewerRole = Role::firstOrCreate(['name' => 'viewer_test'], ['label' => 'Viewer Test']);
        $viewerRole->permissions()->syncWithoutDetaching([$viewPerm->id]);

        $this->organizerUser = User::factory()->create([
            'employee_id' => '307001',
            'employee_name' => 'Organizer CFS User',
            'email' => 'organizer.cfs@example.com',
        ]);
        $this->organizerUser->assignRole('organizer_cfs');

        $this->viewerUser = User::factory()->create([
            'employee_id' => '307002',
            'employee_name' => 'Viewer User',
            'email' => 'viewer@example.com',
        ]);
        $this->viewerUser->assignRole('viewer_test');

        $this->organizer = Organizer::firstOrCreate(['name' => 'CFS']);
        $brand = Brand::firstOrCreate(['name' => 'APC']);
        $uom = Uom::firstOrCreate(['name' => 'Unit']);

        $hardwareCat = Category::firstOrCreate(['code' => 'ELEC'], ['name' => 'Electronic']);
        $softwareCat = Category::firstOrCreate(['code' => 'SOFT'], ['name' => 'Software']);

        $this->hardwareType = Type::create([
            'category_id' => $hardwareCat->id,
            'code' => 'ELEC-UPS',
            'name' => 'UPS',
            'is_consumable' => false,
        ]);
        $this->consumableType = Type::create([
            'category_id' => $hardwareCat->id,
            'code' => 'ELEC-BTR',
            'name' => 'Battery Consumable',
            'is_consumable' => true,
        ]);
        $this->softwareType = Type::create([
            'category_id' => $softwareCat->id,
            'code' => 'SOFT-LIC',
            'name' => 'License',
            'is_consumable' => false,
        ]);

        $hwModel = InventoryModel::create([
            'number' => 'MDL-UPS-01',
            'name' => 'Smart UPS 1500VA',
            'type_id' => $this->hardwareType->id,
            'brand_id' => $brand->id,
            'uom_id' => $uom->id,
        ]);
        $consModel = InventoryModel::create([
            'number' => 'MDL-BTR-01',
            'name' => 'AA Battery',
            'type_id' => $this->consumableType->id,
            'brand_id' => $brand->id,
            'uom_id' => $uom->id,
        ]);
        $swModel = InventoryModel::create([
            'number' => 'MDL-LIC-01',
            'name' => 'OS License',
            'type_id' => $this->softwareType->id,
            'brand_id' => $brand->id,
            'uom_id' => $uom->id,
        ]);

        $hwLot = Lot::create([
            'number' => 'LOT-UPS-01',
            'model_id' => $hwModel->id,
            'organizer_id' => $this->organizer->id,
            'purchase_grant_date' => now(),
        ]);
        $consLot = Lot::create([
            'number' => 'LOT-BTR-01',
            'model_id' => $consModel->id,
            'organizer_id' => $this->organizer->id,
            'purchase_grant_date' => now(),
        ]);
        $swLot = Lot::create([
            'number' => 'LOT-LIC-01',
            'model_id' => $swModel->id,
            'organizer_id' => $this->organizer->id,
            'purchase_grant_date' => now(),
        ]);

        $this->targetAsset = Asset::create([
            'number' => 'AST-UPS-001',
            'lot_id' => $hwLot->id,
            'active_status' => 'aktif',
            'status' => 'tersedia',
            'condition' => 'bagus',
        ]);
        $this->siblingAsset = Asset::create([
            'number' => 'AST-UPS-002',
            'lot_id' => $hwLot->id,
            'active_status' => 'aktif',
            'status' => 'tersedia',
            'condition' => 'bagus',
        ]);
        $this->consumableAsset = Asset::create([
            'number' => 'AST-BTR-001',
            'lot_id' => $consLot->id,
            'active_status' => 'aktif',
            'status' => 'tersedia',
            'condition' => 'bagus',
        ]);
        $this->softwareAsset = Asset::create([
            'number' => 'AST-LIC-001',
            'lot_id' => $swLot->id,
            'active_status' => 'aktif',
            'status' => 'tersedia',
            'condition' => 'bagus',
        ]);
    }

    public function test_asset_specific_schedule_syncs_only_target_asset_and_updates_inventory_and_scanner(): void
    {
        $response = $this->actingAs($this->organizerUser)->postJson(
            "/smart/stock-management/assets/{$this->targetAsset->id}/preventive-maintenance-schedules",
            [
                'interval_unit' => 'week',
                'interval_value' => 1,
                'reminder_days_before' => 1,
                'instruction' => 'Cek lampu indikator dan beban baterai server room.',
                'is_active' => true,
                'checklist_items' => [
                    ['label' => 'Beban output < 80%'],
                ],
            ]
        );

        $response->assertCreated();
        $scheduleId = $response->json('schedule.id');
        $this->assertNotNull($scheduleId);
        $this->assertNull($response->json('schedule.type_id'));
        $this->assertSame($this->targetAsset->id, $response->json('schedule.asset_id'));

        // Only targetAsset gets an APMS status row; siblingAsset must NOT
        $this->assertDatabaseHas('asset_preventive_maintenance_statuses', [
            'asset_id' => $this->targetAsset->id,
            'schedule_id' => $scheduleId,
        ]);
        $this->assertDatabaseMissing('asset_preventive_maintenance_statuses', [
            'asset_id' => $this->siblingAsset->id,
            'schedule_id' => $scheduleId,
        ]);

        // StockInventoryQueryService marks targetAsset true and siblingAsset false
        $queryService = app(StockInventoryQueryService::class);
        $compact = $queryService->getCompactUnitsPayload();
        $targetRow = collect($compact['rows'])->firstWhere(0, $this->targetAsset->id);
        $siblingRow = collect($compact['rows'])->firstWhere(0, $this->siblingAsset->id);

        $this->assertSame(1, $targetRow[8]['hprev'] ?? 0);
        $this->assertArrayNotHasKey('hprev', $siblingRow[8] ?? []);

        $flatUnits = $queryService->getFlatUnits();
        $flatTarget = $flatUnits->firstWhere('id', $this->targetAsset->id);
        $flatSibling = $flatUnits->firstWhere('id', $this->siblingAsset->id);
        $this->assertTrue($flatTarget['has_preventive_maintenance_schedules']);
        $this->assertFalse($flatSibling['has_preventive_maintenance_schedules']);

        // Scanner shows summary ONLY for targetAsset
        $scanTarget = $this->actingAs($this->organizerUser)->get("/smart/scan/{$this->targetAsset->id}");
        $scanTarget->assertOk();
        $targetSummary = $scanTarget->original->getData()['page']['props']['asset']['preventive_maintenance_schedules_summary'];
        $this->assertCount(1, $targetSummary);
        $this->assertTrue($targetSummary[0]['is_asset_specific']);

        $scanSibling = $this->actingAs($this->organizerUser)->get("/smart/scan/{$this->siblingAsset->id}");
        $scanSibling->assertOk();
        $siblingSummary = $scanSibling->original->getData()['page']['props']['asset']['preventive_maintenance_schedules_summary'];
        $this->assertEmpty($siblingSummary);
    }

    public function test_blocks_duplicate_type_frequency_consumables_software_and_unauthorized_users(): void
    {
        $typeSchedule = PreventiveMaintenanceSchedule::create([
            'type_id' => $this->hardwareType->id,
            'interval_value' => 1,
            'interval_unit' => 'month',
            'due_day' => 15,
            'reminder_days_before' => 3,
            'is_active' => true,
        ]);

        // Duplicate matching parent Type (1 month) must be blocked with 422
        $dupRes = $this->actingAs($this->organizerUser)->postJson(
            "/smart/stock-management/assets/{$this->targetAsset->id}/preventive-maintenance-schedules",
            [
                'interval_unit' => 'month',
                'interval_value' => 1,
                'due_day' => 20,
                'reminder_days_before' => 2,
                'is_active' => true,
            ]
        );
        $dupRes->assertStatus(422)->assertJsonValidationErrors('interval_value');

        // Different frequency (3 months) alongside inherited 1 month succeeds
        $extraRes = $this->actingAs($this->organizerUser)->postJson(
            "/smart/stock-management/assets/{$this->targetAsset->id}/preventive-maintenance-schedules",
            [
                'interval_unit' => 'month',
                'interval_value' => 3,
                'due_day' => 10,
                'due_month' => 2,
                'reminder_days_before' => 5,
                'is_active' => true,
            ]
        );
        $extraRes->assertCreated();

        // History endpoint returns both type_schedules and asset_schedules
        $histRes = $this->actingAs($this->organizerUser)
            ->getJson("/smart/stock-management/assets/{$this->targetAsset->id}/preventive-maintenances");
        $histRes->assertOk();
        $this->assertCount(1, $histRes->json('type_schedules'));
        $this->assertCount(1, $histRes->json('asset_schedules'));
        $this->assertCount(2, $histRes->json('summary'));

        // Consumables and Software assets blocked
        $this->actingAs($this->organizerUser)->postJson(
            "/smart/stock-management/assets/{$this->consumableAsset->id}/preventive-maintenance-schedules",
            ['interval_unit' => 'day', 'interval_value' => 1, 'is_active' => true]
        )->assertStatus(422)->assertJsonValidationErrors('asset_id');

        $this->actingAs($this->organizerUser)->postJson(
            "/smart/stock-management/assets/{$this->softwareAsset->id}/preventive-maintenance-schedules",
            ['interval_unit' => 'day', 'interval_value' => 1, 'is_active' => true]
        )->assertStatus(422)->assertJsonValidationErrors('asset_id');

        // Viewer without inventory.manage gets 403
        $this->actingAs($this->viewerUser)->postJson(
            "/smart/stock-management/assets/{$this->targetAsset->id}/preventive-maintenance-schedules",
            ['interval_unit' => 'day', 'interval_value' => 1, 'is_active' => true]
        )->assertStatus(403);

        // Organizer with inventory.manage cannot tamper with Type-scoped schedule via asset endpoint (404)
        $this->actingAs($this->organizerUser)->patchJson(
            "/smart/stock-management/asset-preventive-maintenance-schedules/{$typeSchedule->id}",
            ['due_day' => 5, 'reminder_days_before' => 1, 'is_active' => false]
        )->assertStatus(404);
    }

    public function test_can_execute_and_send_digest_for_asset_specific_schedule_and_cleanly_delete_asset(): void
    {
        Mail::fake();

        $createRes = $this->actingAs($this->organizerUser)->postJson(
            "/smart/stock-management/assets/{$this->targetAsset->id}/preventive-maintenance-schedules",
            [
                'interval_unit' => 'day',
                'interval_value' => 1,
                'reminder_days_before' => 0,
                'is_active' => true,
            ]
        );
        $createRes->assertCreated();
        $scheduleId = (int) $createRes->json('schedule.id');

        // Force due date into overdue range so daily digest picks it up
        AssetPreventiveMaintenanceStatus::where('asset_id', $this->targetAsset->id)
            ->where('schedule_id', $scheduleId)
            ->update(['next_due_at' => now()->subDay()]);

        $this->artisan('preventive-maintenance:send-digest')
            ->assertExitCode(0);

        Mail::assertQueued(PreventiveMaintenanceDigestMail::class, function (PreventiveMaintenanceDigestMail $mail) {
            return $mail->hasTo('organizer.cfs@example.com')
                && collect($mail->overdueItems)->pluck('asset_number')->contains('AST-UPS-001');
        });

        // Submit execution via StorePreventiveMaintenanceRequest
        $submitRes = $this->actingAs($this->organizerUser)->postJson(
            "/smart/stock-management/assets/{$this->targetAsset->id}/preventive-maintenances",
            [
                'schedule_id' => $scheduleId,
                'result' => 'ok',
                'note' => 'Tegangan stabil, tidak ada alarm.',
            ]
        );
        $submitRes->assertCreated();

        // Exclusive index reflects is_asset_specific = true
        $indexRes = $this->actingAs($this->organizerUser)->getJson('/smart/preventive-maintenance');
        $indexRes->assertOk();
        $row = collect($indexRes->json('rows'))->firstWhere('schedule_id', $scheduleId);
        $this->assertNotNull($row);
        $this->assertTrue($row['is_asset_specific']);

        // Fast configurations include skips summary and history queries while returning has_active_schedules
        $configRes = $this->actingAs($this->organizerUser)
            ->getJson("/smart/stock-management/assets/{$this->targetAsset->id}/preventive-maintenances?include=configurations");
        $configRes->assertOk()
            ->assertJsonStructure(['type_schedules', 'asset_schedules', 'has_active_schedules'])
            ->assertJsonPath('has_active_schedules', true)
            ->assertJsonMissingPath('history')
            ->assertJsonMissingPath('summary');

        // Unperformed asset-specific schedule with active APMS status row can be deleted without SQL Server FK error
        $unperformedRes = $this->actingAs($this->organizerUser)->postJson(
            "/smart/stock-management/assets/{$this->targetAsset->id}/preventive-maintenance-schedules",
            [
                'interval_unit' => 'week',
                'interval_value' => 2,
                'reminder_days_before' => 1,
                'is_active' => true,
            ]
        )->assertCreated();
        $unperformedAssetScheduleId = (int) $unperformedRes->json('schedule.id');
        $this->assertDatabaseHas('asset_preventive_maintenance_statuses', [
            'asset_id' => $this->targetAsset->id,
            'schedule_id' => $unperformedAssetScheduleId,
        ]);
        $this->actingAs($this->organizerUser)
            ->withSession(['locale' => 'id'])
            ->deleteJson("/smart/stock-management/asset-preventive-maintenance-schedules/{$unperformedAssetScheduleId}")
            ->assertOk();
        $this->assertDatabaseMissing('preventive_maintenance_schedules', ['id' => $unperformedAssetScheduleId]);

        // Cannot delete schedule once execution history exists (localized in both EN and ID)
        $this->actingAs($this->organizerUser)
            ->withSession(['locale' => 'en'])
            ->deleteJson("/smart/stock-management/asset-preventive-maintenance-schedules/{$scheduleId}")
            ->assertStatus(422)
            ->assertJson([
                'error_code' => 'schedule_has_history',
                'message' => 'This maintenance schedule has already been performed and cannot be deleted. Deactivate the schedule if you wish to stop it.',
            ]);

        // Deleting the asset itself cleans up asset-specific schedule & history without FK constraint error
        $this->assertGreaterThan(0, AssetPreventiveMaintenance::where('asset_id', $this->targetAsset->id)->count());
        $this->targetAsset->delete();

        $this->assertDatabaseMissing('preventive_maintenance_schedules', ['id' => $scheduleId]);
        $this->assertDatabaseMissing('assets', ['id' => $this->targetAsset->id]);
    }

    public function test_inventory_manage_alone_cannot_mutate_asset_preventive_maintenance_schedules(): void
    {
        $inventoryOnlyRole = Role::firstOrCreate(['name' => 'inv_only_pm_test'], ['label' => 'Inv Only']);
        $managePerm = Permission::where('name', 'inventory.manage')->firstOrFail();
        $inventoryOnlyRole->permissions()->sync([$managePerm->id]);

        $inventoryOnlyUser = User::factory()->create(['employee_id' => '307099', 'employee_name' => 'Inv Only']);
        $inventoryOnlyUser->assignRole($inventoryOnlyRole);

        $schedule = PreventiveMaintenanceSchedule::create([
            'asset_id' => $this->targetAsset->id,
            'interval_unit' => 'month',
            'interval_value' => 1,
            'due_day' => 15,
            'is_active' => true,
        ]);

        $this->actingAs($inventoryOnlyUser)->postJson(
            "/smart/stock-management/assets/{$this->targetAsset->id}/preventive-maintenance-schedules",
            ['interval_unit' => 'week', 'interval_value' => 1, 'is_active' => true]
        )->assertForbidden();

        $this->actingAs($inventoryOnlyUser)->patchJson(
            "/smart/stock-management/asset-preventive-maintenance-schedules/{$schedule->id}",
            ['interval_unit' => 'month', 'interval_value' => 2, 'due_day' => 10, 'is_active' => true]
        )->assertForbidden();

        $this->actingAs($inventoryOnlyUser)->deleteJson(
            "/smart/stock-management/asset-preventive-maintenance-schedules/{$schedule->id}"
        )->assertForbidden();
    }
}
