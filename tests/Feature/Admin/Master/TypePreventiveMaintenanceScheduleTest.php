<?php

namespace Tests\Feature\Admin\Master;

use App\Models\Auth\Permission;
use App\Models\Auth\Role;
use App\Models\Inventory\Asset;
use App\Models\Inventory\AssetPreventiveMaintenance;
use App\Models\Inventory\AssetPreventiveMaintenanceItem;
use App\Models\Inventory\AssetPreventiveMaintenanceStatus;
use App\Models\Inventory\Lot;
use App\Models\Inventory\Model as InventoryModel;
use App\Models\Inventory\PreventiveMaintenanceChecklistItem;
use App\Models\Inventory\PreventiveMaintenanceSchedule;
use App\Models\Master\Brand;
use App\Models\Master\Category;
use App\Models\Master\Organizer;
use App\Models\Master\Type;
use App\Models\Master\Uom;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TypePreventiveMaintenanceScheduleTest extends TestCase
{
    use RefreshDatabase;

    private User $adminUser;
    private Category $hardwareCategory;
    private Category $softwareCategory;
    private Type $hardwareType;
    private Type $consumableType;
    private Type $softwareType;

    protected function setUp(): void
    {
        parent::setUp();

        $managePerm = Permission::firstOrCreate(
            ['name' => 'master.manage'],
            ['label' => 'Manage Master Data', 'group' => 'master']
        );
        $pmManagePerm = Permission::firstOrCreate(
            ['name' => 'inventory.preventive_maintenance.manage'],
            ['label' => 'Manage Preventive Maintenance Schedules and Records', 'group' => 'inventory']
        );
        $role = Role::firstOrCreate(['name' => 'admin_cfs'], ['label' => 'Admin CFS']);
        $role->permissions()->syncWithoutDetaching([$managePerm->id, $pmManagePerm->id]);

        $this->adminUser = User::factory()->create(['employee_id' => '306117', 'employee_name' => 'Master Admin']);
        $this->adminUser->assignRole('admin_cfs');

        $this->hardwareCategory = Category::firstOrCreate(['code' => 'ELEC'], ['name' => 'Electronic']);
        $this->softwareCategory = Category::firstOrCreate(['code' => 'SOFT'], ['name' => 'Software']);

        $this->hardwareType = Type::create([
            'category_id' => $this->hardwareCategory->id,
            'code' => 'ELEC-PDGR',
            'name' => 'PDGR',
            'is_consumable' => false,
        ]);

        $this->consumableType = Type::create([
            'category_id' => $this->hardwareCategory->id,
            'code' => 'ELEC-KBL',
            'name' => 'Kabel',
            'is_consumable' => true,
        ]);

        $this->softwareType = Type::create([
            'category_id' => $this->softwareCategory->id,
            'code' => 'SOFT-OS',
            'name' => 'Operating System',
            'is_consumable' => false,
        ]);
    }

    public function test_can_create_multiple_schedules_with_checklist_items_and_backfill_asset_statuses(): void
    {
        $organizer = Organizer::firstOrCreate(['name' => 'CFS']);
        $brand = Brand::firstOrCreate(['name' => 'Schneider']);
        $uom = Uom::firstOrCreate(['name' => 'Unit']);

        $model = InventoryModel::create([
            'number' => 'MDL-PDGR-01',
            'name' => 'PDGR 24V',
            'type_id' => $this->hardwareType->id,
            'brand_id' => $brand->id,
            'uom_id' => $uom->id,
        ]);

        $lot = Lot::create([
            'number' => 'LOT-PDGR-01',
            'model_id' => $model->id,
            'organizer_id' => $organizer->id,
            'purchase_grant_date' => now(),
        ]);

        $asset = Asset::create([
            'number' => 'AST-PDGR-001',
            'lot_id' => $lot->id,
            'active_status' => 'aktif',
            'status' => 'tersedia',
            'condition' => 'bagus',
        ]);

        $dailyResp = $this->actingAs($this->adminUser)->postJson(
            "/smart/master/types/{$this->hardwareType->id}/preventive-maintenance-schedules",
            [
                'interval_unit' => 'day',
                'interval_value' => 1,
                'instruction' => 'Cek lampu indikator dan voltase.',
                'reminder_days_before' => 0,
                'checklist_items' => [
                    ['label' => 'Voltase (DC 24 V)'],
                    ['label' => 'AC (220/380)'],
                ],
            ]
        );

        $dailyResp->assertCreated();
        $dailyId = $dailyResp->json('schedule.id');
        $this->assertCount(2, $dailyResp->json('schedule.checklist_items'));

        $quarterlyResp = $this->actingAs($this->adminUser)->postJson(
            "/smart/master/types/{$this->hardwareType->id}/preventive-maintenance-schedules",
            [
                'interval_unit' => 'month',
                'interval_value' => 3,
                'due_day' => 15,
                'due_month' => 2,
                'reminder_days_before' => 5,
            ]
        );

        $quarterlyResp->assertCreated();
        $quarterlyId = $quarterlyResp->json('schedule.id');

        $this->assertDatabaseHas('asset_preventive_maintenance_statuses', [
            'asset_id' => $asset->id,
            'schedule_id' => $dailyId,
            'last_performed_at' => null,
        ]);
        $this->assertDatabaseHas('asset_preventive_maintenance_statuses', [
            'asset_id' => $asset->id,
            'schedule_id' => $quarterlyId,
            'last_performed_at' => null,
        ]);

        // Duplicate frequency on the same type must be rejected
        $dupResp = $this->actingAs($this->adminUser)->postJson(
            "/smart/master/types/{$this->hardwareType->id}/preventive-maintenance-schedules",
            [
                'interval_unit' => 'day',
                'interval_value' => 1,
            ]
        );
        $dupResp->assertStatus(422);
    }

    public function test_blocks_consumable_and_software_types_from_preventive_maintenance_schedules(): void
    {
        $this->actingAs($this->adminUser)
            ->postJson("/smart/master/types/{$this->consumableType->id}/preventive-maintenance-schedules", [
                'interval_unit' => 'day',
                'interval_value' => 1,
            ])
            ->assertStatus(422);

        $this->actingAs($this->adminUser)
            ->postJson("/smart/master/types/{$this->softwareType->id}/preventive-maintenance-schedules", [
                'interval_unit' => 'month',
                'interval_value' => 1,
                'due_day' => 10,
            ])
            ->assertStatus(422);
    }

    public function test_updating_schedule_deactivates_referenced_checklist_items_and_blocks_deleting_used_schedule(): void
    {
        $organizer = Organizer::firstOrCreate(['name' => 'CFS']);
        $brand = Brand::firstOrCreate(['name' => 'APC']);
        $uom = Uom::firstOrCreate(['name' => 'Unit']);
        $model = InventoryModel::create([
            'number' => 'MDL-PDGR-02',
            'name' => 'PDGR Smart',
            'type_id' => $this->hardwareType->id,
            'brand_id' => $brand->id,
            'uom_id' => $uom->id,
        ]);
        $lot = Lot::create([
            'number' => 'LOT-PDGR-02',
            'model_id' => $model->id,
            'organizer_id' => $organizer->id,
            'purchase_grant_date' => now(),
        ]);
        $asset = Asset::create([
            'number' => 'AST-PDGR-002',
            'lot_id' => $lot->id,
            'active_status' => 'aktif',
            'status' => 'tersedia',
            'condition' => 'bagus',
        ]);

        $schedule = PreventiveMaintenanceSchedule::create([
            'type_id' => $this->hardwareType->id,
            'interval_unit' => 'month',
            'interval_value' => 1,
            'due_day' => 15,
            'reminder_days_before' => 3,
            'is_active' => true,
        ]);

        $usedItem = PreventiveMaintenanceChecklistItem::create([
            'schedule_id' => $schedule->id,
            'label' => 'Voltase (DC 24 V)',
            'sort_order' => 0,
            'is_active' => true,
        ]);
        $unusedItem = PreventiveMaintenanceChecklistItem::create([
            'schedule_id' => $schedule->id,
            'label' => 'Unused Check',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $execution = AssetPreventiveMaintenance::create([
            'asset_id' => $asset->id,
            'schedule_id' => $schedule->id,
            'performed_by' => $this->adminUser->id,
            'performed_at' => now(),
            'result' => 'ok',
            'note' => null,
        ]);
        AssetPreventiveMaintenanceItem::create([
            'preventive_maintenance_id' => $execution->id,
            'checklist_item_id' => $usedItem->id,
            'result' => 'ok',
            'note' => '24V',
        ]);

        // Removing both items via update should soft-deactivate usedItem and delete unusedItem
        $this->actingAs($this->adminUser)->patchJson(
            "/smart/master/preventive-maintenance-schedules/{$schedule->id}",
            [
                'due_day' => 20,
                'reminder_days_before' => 2,
                'is_active' => true,
                'checklist_items' => [
                    ['label' => 'Frekuensi (50-60 Hz)', 'is_active' => true],
                ],
            ]
        )->assertOk();

        $this->assertDatabaseHas('preventive_maintenance_checklist_items', [
            'id' => $usedItem->id,
            'is_active' => false,
        ]);
        $this->assertDatabaseMissing('preventive_maintenance_checklist_items', [
            'id' => $unusedItem->id,
        ]);

        // Deleting a schedule with execution history must fail with 422 in both ID and EN locales
        $this->actingAs($this->adminUser)
            ->withSession(['locale' => 'id'])
            ->deleteJson("/smart/master/preventive-maintenance-schedules/{$schedule->id}")
            ->assertStatus(422)
            ->assertJson([
                'error_code' => 'schedule_has_history',
                'message' => 'Jadwal perawatan sudah pernah dilakukan dan tidak dapat dihapus. Nonaktifkan jadwal jika ingin dihentikan.',
            ]);

        $this->actingAs($this->adminUser)
            ->withSession(['locale' => 'en'])
            ->deleteJson("/smart/master/preventive-maintenance-schedules/{$schedule->id}")
            ->assertStatus(422)
            ->assertJson([
                'error_code' => 'schedule_has_history',
                'message' => 'This maintenance schedule has already been performed and cannot be deleted. Deactivate the schedule if you wish to stop it.',
            ]);

        $this->assertTrue(AssetPreventiveMaintenanceStatus::where('asset_id', $asset->id)->exists());

        // Creating an unperformed active schedule backfills APMS statuses, and deleting it must succeed cleanly on SQL Server
        $unperformedRes = $this->actingAs($this->adminUser)->postJson(
            "/smart/master/types/{$this->hardwareType->id}/preventive-maintenance-schedules",
            [
                'interval_unit' => 'week',
                'interval_value' => 1,
                'reminder_days_before' => 1,
                'is_active' => true,
            ]
        )->assertCreated();
        $unperformedId = (int) $unperformedRes->json('schedule.id');

        $this->assertDatabaseHas('asset_preventive_maintenance_statuses', [
            'asset_id' => $asset->id,
            'schedule_id' => $unperformedId,
        ]);

        $this->actingAs($this->adminUser)
            ->withSession(['locale' => 'en'])
            ->deleteJson("/smart/master/preventive-maintenance-schedules/{$unperformedId}")
            ->assertOk()
            ->assertJson(['message' => 'Preventive maintenance schedule deleted.']);

        $this->assertDatabaseMissing('asset_preventive_maintenance_statuses', [
            'schedule_id' => $unperformedId,
        ]);
        $this->assertDatabaseMissing('preventive_maintenance_schedules', [
            'id' => $unperformedId,
        ]);
    }

    public function test_master_data_page_renders_types_with_ordered_preventive_maintenance_schedules(): void
    {
        $viewPerm = Permission::firstOrCreate(
            ['name' => 'master.view'],
            ['label' => 'View Master Data', 'group' => 'master']
        );
        Role::where('name', 'admin_cfs')->firstOrFail()->permissions()->syncWithoutDetaching([$viewPerm->id]);

        $monthly = PreventiveMaintenanceSchedule::create([
            'type_id' => $this->hardwareType->id,
            'interval_unit' => 'month',
            'interval_value' => 1,
            'due_day' => 15,
            'is_active' => true,
        ]);
        $daily = PreventiveMaintenanceSchedule::create([
            'type_id' => $this->hardwareType->id,
            'interval_unit' => 'day',
            'interval_value' => 1,
            'is_active' => true,
        ]);
        PreventiveMaintenanceChecklistItem::create([
            'schedule_id' => $daily->id,
            'label' => 'Suhu Ruangan',
            'sort_order' => 0,
            'is_active' => true,
        ]);

        $res = $this->actingAs($this->adminUser)
            ->get('/smart/master')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Smart/Admin/MasterData/MasterData'));

        $types = collect($res->original->getData()['page']['props']['types']);
        $hardware = $types->firstWhere('id', $this->hardwareType->id);
        $this->assertNotNull($hardware);
        $this->assertCount(2, $hardware['preventive_maintenance_schedules']);
        $this->assertSame($daily->id, $hardware['preventive_maintenance_schedules'][0]['id']);
        $this->assertSame($monthly->id, $hardware['preventive_maintenance_schedules'][1]['id']);
        $this->assertCount(1, $hardware['preventive_maintenance_schedules'][0]['checklist_items']);
    }

    public function test_type_schedules_require_pm_manage_permission_not_master_manage(): void
    {
        $masterOnlyRole = Role::firstOrCreate(['name' => 'master_only_test'], ['label' => 'Master Only']);
        $masterManagePerm = Permission::where('name', 'master.manage')->firstOrFail();
        $masterOnlyRole->permissions()->sync([$masterManagePerm->id]);

        $masterOnlyUser = User::factory()->create(['employee_id' => '306198', 'employee_name' => 'Master Only']);
        $masterOnlyUser->assignRole($masterOnlyRole);

        $pmOnlyRole = Role::firstOrCreate(['name' => 'organizer_cfs_pm_test'], ['label' => 'Organizer PM Only']);
        $pmManagePerm = Permission::where('name', 'inventory.preventive_maintenance.manage')->firstOrFail();
        $pmOnlyRole->permissions()->sync([$pmManagePerm->id]);

        $pmOnlyUser = User::factory()->create(['employee_id' => '306199', 'employee_name' => 'PM Only']);
        $pmOnlyUser->assignRole($pmOnlyRole);

        // master.manage alone is forbidden
        $this->actingAs($masterOnlyUser)->postJson(
            "/smart/master/types/{$this->hardwareType->id}/preventive-maintenance-schedules",
            ['interval_unit' => 'month', 'interval_value' => 1, 'due_day' => 15, 'is_active' => true]
        )->assertForbidden();

        // inventory.preventive_maintenance.manage alone succeeds (create, update, delete)
        $createRes = $this->actingAs($pmOnlyUser)->postJson(
            "/smart/master/types/{$this->hardwareType->id}/preventive-maintenance-schedules",
            ['interval_unit' => 'month', 'interval_value' => 1, 'due_day' => 15, 'is_active' => true]
        )->assertCreated();

        $scheduleId = (int) $createRes->json('schedule.id');

        $this->actingAs($masterOnlyUser)->patchJson(
            "/smart/master/preventive-maintenance-schedules/{$scheduleId}",
            ['interval_unit' => 'month', 'interval_value' => 2, 'due_day' => 10, 'is_active' => true]
        )->assertForbidden();

        $this->actingAs($masterOnlyUser)->deleteJson(
            "/smart/master/preventive-maintenance-schedules/{$scheduleId}"
        )->assertForbidden();

        $this->actingAs($pmOnlyUser)->patchJson(
            "/smart/master/preventive-maintenance-schedules/{$scheduleId}",
            ['interval_unit' => 'month', 'interval_value' => 2, 'due_day' => 10, 'reminder_days_before' => 1, 'is_active' => true]
        )->assertOk();

        $this->actingAs($pmOnlyUser)->deleteJson(
            "/smart/master/preventive-maintenance-schedules/{$scheduleId}"
        )->assertOk();
    }
}
