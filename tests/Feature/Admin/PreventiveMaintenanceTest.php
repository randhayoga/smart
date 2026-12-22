<?php

namespace Tests\Feature\Admin;

use App\Notifications\AppNotification;
use App\Mail\DMAssetDeletionRequest;
use App\Models\Auth\Permission;
use App\Models\Auth\Role;
use App\Models\Inventory\Asset;
use App\Models\Inventory\AssetCorrectiveMaintenance;
use App\Models\Inventory\AssetLifecycle;
use App\Models\Inventory\AssetPreventiveMaintenance;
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
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PreventiveMaintenanceTest extends TestCase
{
    use RefreshDatabase;

    private User $organizerUser;
    private User $adminUser;
    private User $regularUser;
    private Type $pdgrType;
    private Type $plainType;
    private Asset $pdgrAsset;
    private Asset $plainAsset;
    private PreventiveMaintenanceSchedule $monthlySchedule;

    protected function setUp(): void
    {
        parent::setUp();

        $maintainPerm = Permission::firstOrCreate(
            ['name' => 'inventory.maintenance'],
            ['label' => 'Record and Manage Asset Maintenance History', 'group' => 'inventory']
        );
        $pmManagePerm = Permission::firstOrCreate(
            ['name' => 'inventory.preventive_maintenance.manage'],
            ['label' => 'Manage Preventive Maintenance Schedules and Records', 'group' => 'inventory']
        );
        $viewPerm = Permission::firstOrCreate(
            ['name' => 'inventory.view'],
            ['label' => 'View Inventory', 'group' => 'inventory']
        );

        $orgRole = Role::firstOrCreate(['name' => 'organizer_cfs'], ['label' => 'Organizer CFS']);
        $orgRole->permissions()->syncWithoutDetaching([$maintainPerm->id, $pmManagePerm->id, $viewPerm->id]);

        $adminRole = Role::firstOrCreate(['name' => 'admin_cfs'], ['label' => 'Admin CFS']);
        $adminRole->permissions()->syncWithoutDetaching([$maintainPerm->id, $pmManagePerm->id, $viewPerm->id]);

        $this->organizerUser = User::factory()->create(['employee_id' => '400001', 'employee_name' => 'Org CFS']);
        $this->organizerUser->assignRole('organizer_cfs');

        $this->adminUser = User::factory()->create(['employee_id' => '400002', 'employee_name' => 'Admin CFS']);
        $this->adminUser->assignRole('admin_cfs');

        $this->regularUser = User::factory()->create(['employee_id' => '400003', 'employee_name' => 'Regular User']);
        $userRole = Role::firstOrCreate(['name' => 'user'], ['label' => 'User']);
        $this->regularUser->assignRole($userRole);

        $cfs = Organizer::firstOrCreate(['name' => 'CFS']);
        $category = Category::firstOrCreate(['code' => 'ELEC'], ['name' => 'Electronic']);
        $brand = Brand::firstOrCreate(['name' => 'Siemens']);
        $uom = Uom::firstOrCreate(['name' => 'Unit']);

        $this->pdgrType = Type::create([
            'category_id' => $category->id,
            'code' => 'ELEC-PDGR',
            'name' => 'PDGR',
            'is_consumable' => false,
        ]);
        $this->plainType = Type::create([
            'category_id' => $category->id,
            'code' => 'ELEC-CHR',
            'name' => 'Chair',
            'is_consumable' => false,
        ]);

        $this->monthlySchedule = PreventiveMaintenanceSchedule::create([
            'type_id' => $this->pdgrType->id,
            'interval_unit' => 'month',
            'interval_value' => 1,
            'due_day' => 15,
            'instruction' => 'Cek suhu dan voltase.',
            'reminder_days_before' => 3,
            'is_active' => true,
        ]);

        $pdgrModel = InventoryModel::create([
            'number' => 'MDL-PM-01',
            'name' => 'PDGR Pro',
            'type_id' => $this->pdgrType->id,
            'brand_id' => $brand->id,
            'uom_id' => $uom->id,
        ]);
        $plainModel = InventoryModel::create([
            'number' => 'MDL-PM-02',
            'name' => 'Office Chair',
            'type_id' => $this->plainType->id,
            'brand_id' => $brand->id,
            'uom_id' => $uom->id,
        ]);

        $pdgrLot = Lot::create(['number' => 'LOT-PM-01', 'model_id' => $pdgrModel->id, 'organizer_id' => $cfs->id, 'purchase_grant_date' => now()]);
        $plainLot = Lot::create(['number' => 'LOT-PM-02', 'model_id' => $plainModel->id, 'organizer_id' => $cfs->id, 'purchase_grant_date' => now()]);

        $this->pdgrAsset = Asset::create([
            'number' => 'AST-PM-001',
            'lot_id' => $pdgrLot->id,
            'active_status' => 'aktif',
            'status' => 'tersedia',
            'condition' => 'bagus',
        ]);
        $this->plainAsset = Asset::create([
            'number' => 'AST-PM-002',
            'lot_id' => $plainLot->id,
            'active_status' => 'aktif',
            'status' => 'tersedia',
            'condition' => 'bagus',
        ]);
    }

    public function test_only_authorized_users_can_access_exclusive_page_and_submit(): void
    {
        $this->actingAs($this->regularUser)
            ->get('/smart/preventive-maintenance')
            ->assertForbidden();

        $this->actingAs($this->organizerUser)
            ->getJson('/smart/preventive-maintenance')
            ->assertOk()
            ->assertJsonStructure(['rows', 'pagination', 'kpis']);

        $this->actingAs($this->adminUser)
            ->getJson('/smart/preventive-maintenance')
            ->assertOk();
    }

    public function test_records_note_only_preventive_maintenance_preserves_anchor_day_and_logs_lifecycle(): void
    {
        Storage::fake('public');
        Carbon::setTestNow(Carbon::create(2026, 12, 13, 10, 0, 0));

        // Seed status due on Dec 15 (Dec 13 is inside the 3-day reminder window)
        AssetPreventiveMaintenanceStatus::where('asset_id', $this->pdgrAsset->id)
            ->where('schedule_id', $this->monthlySchedule->id)
            ->update(['next_due_at' => Carbon::create(2026, 12, 15, 0, 0, 0)]);

        $response = $this->actingAs($this->organizerUser)->postJson(
            "/smart/stock-management/assets/{$this->pdgrAsset->id}/preventive-maintenances",
            [
                'schedule_id' => $this->monthlySchedule->id,
                'result' => 'ok',
                'note' => 'Temperatur normal: 23 derajat celcius',
                'attachment' => UploadedFile::fake()->image('proof.jpg'),
            ]
        );

        $response->assertCreated();
        $response->assertJsonPath('prompt_corrective_maintenance', false);

        $status = AssetPreventiveMaintenanceStatus::where('asset_id', $this->pdgrAsset->id)
            ->where('schedule_id', $this->monthlySchedule->id)
            ->firstOrFail();

        $this->assertEquals('ok', $status->last_result);
        // Should advance to Jan 15 (preserving due_day=15), NOT Jan 13!
        $this->assertEquals('2027-01-15', $status->next_due_at->format('Y-m-d'));

        $this->assertDatabaseHas('asset_lifecycles', [
            'asset_id' => $this->pdgrAsset->id,
            'action_type' => 'perawatan_preventif',
        ]);

        Carbon::setTestNow();
    }

    public function test_standardized_checklist_items_auto_derive_not_ok_updates_condition_and_links_corrective(): void
    {
        $item1 = PreventiveMaintenanceChecklistItem::create([
            'schedule_id' => $this->monthlySchedule->id,
            'label' => 'Voltase (DC 24 V)',
            'sort_order' => 0,
            'is_active' => true,
        ]);
        $item2 = PreventiveMaintenanceChecklistItem::create([
            'schedule_id' => $this->monthlySchedule->id,
            'label' => 'Frekuensi (50-60 Hz)',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $pmResp = $this->actingAs($this->organizerUser)->postJson(
            "/smart/stock-management/assets/{$this->pdgrAsset->id}/preventive-maintenances",
            [
                'schedule_id' => $this->monthlySchedule->id,
                'items' => [
                    ['checklist_item_id' => $item1->id, 'result' => 'ok', 'note' => '24V'],
                    ['checklist_item_id' => $item2->id, 'result' => 'not_ok', 'note' => 'Mati'],
                ],
                'condition' => 'rusak',
            ]
        );

        $pmResp->assertCreated();
        $pmResp->assertJsonPath('preventive_maintenance.result', 'not_ok');
        $pmResp->assertJsonPath('asset_condition', 'rusak');
        $pmResp->assertJsonPath('prompt_corrective_maintenance', true);

        $pmId = $pmResp->json('preventive_maintenance.id');

        $this->pdgrAsset->refresh();
        $this->assertEquals('rusak', $this->pdgrAsset->condition);

        // Optional Corrective Maintenance created afterward links back to preventive_maintenance_id
        $cmResp = $this->actingAs($this->organizerUser)->postJson(
            "/smart/stock-management/assets/{$this->pdgrAsset->id}/corrective-maintenances",
            [
                'maintained_at' => now()->format('Y-m-d'),
                'cost' => 150000,
                'subject_problem' => 'Frekuensi mati saat PM bulanan',
                'action_solution' => 'Ganti modul frekuensi dan uji ulang',
                'condition' => 'bagus',
                'preventive_maintenance_id' => $pmId,
            ]
        );
        $cmResp->assertCreated();

        $cmRecord = AssetCorrectiveMaintenance::where('asset_id', $this->pdgrAsset->id)->latest('id')->firstOrFail();
        $pmRecord = AssetPreventiveMaintenance::findOrFail($pmId);
        $this->assertEquals($cmRecord->id, $pmRecord->corrective_maintenance_id);
    }

    public function test_not_ok_ditandai_rusak_total_by_organizer_notifies_admin(): void
    {
        Notification::fake();
        $adminCfs = User::factory()->create(['employee_id' => User::ADMIN_CFS_EMPLOYEE_IDS[0], 'email' => 'admin-cfs@example.com']);

        $resp = $this->actingAs($this->organizerUser)->postJson(
            "/smart/stock-management/assets/{$this->pdgrAsset->id}/preventive-maintenances",
            [
                'schedule_id' => $this->monthlySchedule->id,
                'result' => 'not_ok',
                'note' => 'Unit terbakar total',
                'condition' => 'ditandai_rusak_total',
            ]
        );

        $resp->assertCreated();
        $resp->assertJsonPath('asset_condition', 'ditandai_rusak_total');
        $resp->assertJsonPath('prompt_corrective_maintenance', false);
        Notification::assertSentTo($adminCfs, AppNotification::class);

        $this->assertDatabaseHas('asset_lifecycles', [
            'asset_id' => $this->pdgrAsset->id,
            'action_type' => 'perawatan_preventif',
            'note' => 'Preventive maintenance dilakukan, hasil: Not OK, kondisi berubah dari Bagus menjadi Ditandai Rusak Total, catatan: Unit terbakar total',
        ]);
    }

    public function test_scanner_hides_preventive_maintenance_summary_when_type_has_no_schedules(): void
    {
        $plainClean = preg_replace('/[^a-zA-Z0-9]/', '', $this->plainAsset->number);
        $pdgrClean = preg_replace('/[^a-zA-Z0-9]/', '', $this->pdgrAsset->number);

        $this->actingAs($this->organizerUser)
            ->get("/smart/scan/{$plainClean}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('asset.has_preventive_maintenance_schedules', false)
                ->where('asset.preventive_maintenance_schedules_summary', [])
            );

        $this->actingAs($this->organizerUser)
            ->get("/smart/scan/{$pdgrClean}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('asset.has_preventive_maintenance_schedules', true)
                ->has('asset.preventive_maintenance_schedules_summary', 1)
            );
    }

    public function test_exclusive_preventive_maintenance_page_renders_inertia_with_type_and_asset_schedules(): void
    {
        $assetSchedule = PreventiveMaintenanceSchedule::create([
            'asset_id' => $this->pdgrAsset->id,
            'interval_unit' => 'day',
            'interval_value' => 1,
            'reminder_days_before' => 0,
            'is_active' => true,
        ]);

        AssetPreventiveMaintenanceStatus::create([
            'asset_id' => $this->pdgrAsset->id,
            'schedule_id' => $assetSchedule->id,
            'next_due_at' => now()->addDay(),
        ]);

        $this->actingAs($this->organizerUser)
            ->get('/smart/preventive-maintenance')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Smart/Admin/PreventiveMaintenance/PreventiveMaintenance')
                ->has('initialData.rows', 2)
                ->has('filterOptions.schedules', 2)
            );
    }

    public function test_exclusive_preventive_maintenance_page_limits_entries_to_365_days_from_today_and_supports_skipping_kpis(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 17, 10, 0, 0));

        // Put the type schedule inside the 365-day window (due in 365 days)
        AssetPreventiveMaintenanceStatus::where('asset_id', $this->pdgrAsset->id)
            ->where('schedule_id', $this->monthlySchedule->id)
            ->update(['next_due_at' => Carbon::create(2026, 12, 17, 0, 0, 0)->addDays(365)]);

        // Create an asset-specific schedule due in 366 days (beyond 365-day limit)
        $beyondSchedule = PreventiveMaintenanceSchedule::create([
            'asset_id' => $this->pdgrAsset->id,
            'interval_unit' => 'month',
            'interval_value' => 24,
            'reminder_days_before' => 7,
            'is_active' => true,
        ]);

        AssetPreventiveMaintenanceStatus::create([
            'asset_id' => $this->pdgrAsset->id,
            'schedule_id' => $beyondSchedule->id,
            'next_due_at' => Carbon::create(2026, 12, 17, 0, 0, 0)->addDays(366),
        ]);

        // Overdue schedule (in the past) must still be included
        $overdueSchedule = PreventiveMaintenanceSchedule::create([
            'asset_id' => $this->pdgrAsset->id,
            'interval_unit' => 'week',
            'interval_value' => 1,
            'reminder_days_before' => 1,
            'is_active' => true,
        ]);

        AssetPreventiveMaintenanceStatus::create([
            'asset_id' => $this->pdgrAsset->id,
            'schedule_id' => $overdueSchedule->id,
            'next_due_at' => Carbon::create(2026, 12, 10, 0, 0, 0),
        ]);

        $res = $this->actingAs($this->organizerUser)
            ->getJson('/smart/preventive-maintenance?include_kpis=0')
            ->assertOk()
            ->assertJsonStructure(['rows', 'pagination', 'kpis']);

        $scheduleIds = collect($res->json('rows'))->pluck('schedule_id')->all();
        $this->assertContains($this->monthlySchedule->id, $scheduleIds);
        $this->assertContains($overdueSchedule->id, $scheduleIds);
        $this->assertNotContains($beyondSchedule->id, $scheduleIds);

        // Inertia render delivers all rows inside the 365-day window (per_page = all)
        $this->actingAs($this->organizerUser)
            ->get('/smart/preventive-maintenance?due_state=overdue')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Smart/Admin/PreventiveMaintenance/PreventiveMaintenance')
                ->has('initialData.rows', 2)
                ->where('initialFilters.due_state', 'overdue')
            );
    }

    public function test_preventive_maintenance_history_supports_fast_summary_and_filtered_preventive_lifecycles(): void
    {
        Storage::fake('public');

        // Create a non-preventive lifecycle entry that must NOT appear in preventive lifecycles
        AssetLifecycle::create([
            'asset_id' => $this->pdgrAsset->id,
            'action_type' => 'registrasi',
            'status' => 'tersedia',
            'condition' => 'bagus',
            'start_date' => now()->subDays(5),
            'actor_id' => $this->organizerUser->id,
            'note' => 'Registrasi awal aset',
        ]);

        // Record a PM check with an attachment
        $postRes = $this->actingAs($this->organizerUser)->postJson(
            "/smart/stock-management/assets/{$this->pdgrAsset->id}/preventive-maintenances",
            [
                'schedule_id' => $this->monthlySchedule->id,
                'result' => 'ok',
                'note' => 'Semua normal',
                'attachment' => UploadedFile::fake()->image('check.jpg'),
            ]
        );

        $postRes->assertCreated()
            ->assertJsonStructure(['summary', 'lifecycles']);

        $postedLifecycles = $postRes->json('lifecycles');
        $this->assertCount(1, $postedLifecycles);
        $this->assertSame('perawatan_preventif', $postedLifecycles[0]['action_type']);
        $this->assertSame('Preventive maintenance dilakukan, hasil: OK, catatan: Semua normal', $postedLifecycles[0]['catatan']);
        $this->assertNotEmpty($postedLifecycles[0]['proof_url']);

        // ?include=summary skips lifecycles & history queries and includes due_state
        $this->actingAs($this->organizerUser)
            ->getJson("/smart/stock-management/assets/{$this->pdgrAsset->id}/preventive-maintenances?include=summary")
            ->assertOk()
            ->assertJsonStructure(['summary' => [['due_state']]])
            ->assertJsonMissingPath('lifecycles')
            ->assertJsonMissingPath('history');

        // ?include=lifecycles returns only perawatan_preventif entries
        $lifecyclesRes = $this->actingAs($this->organizerUser)
            ->getJson("/smart/stock-management/assets/{$this->pdgrAsset->id}/preventive-maintenances?include=lifecycles")
            ->assertOk()
            ->assertJsonStructure(['lifecycles'])
            ->assertJsonMissingPath('summary');

        $this->assertCount(1, $lifecyclesRes->json('lifecycles'));
        $this->assertSame('perawatan_preventif', $lifecyclesRes->json('lifecycles.0.action_type'));

        // List rows include category_name and specification for static modal details
        $listRes = $this->actingAs($this->organizerUser)
            ->getJson('/smart/preventive-maintenance?include_kpis=0')
            ->assertOk();
        $this->assertSame('Electronic', $listRes->json('rows.0.category_name'));
    }

    public function test_disables_preventive_maintenance_when_condition_not_bagus_or_active_status_tidak_aktif(): void
    {
        $this->pdgrAsset->update(['condition' => 'rusak']);
        $this->assertFalse($this->pdgrAsset->fresh()->allowsPreventiveMaintenance());

        $this->actingAs($this->organizerUser)->postJson(
            "/smart/stock-management/assets/{$this->pdgrAsset->id}/preventive-maintenances",
            [
                'schedule_id' => $this->monthlySchedule->id,
                'result' => 'ok',
                'note' => 'Should be blocked',
            ]
        )->assertUnprocessable()->assertJsonValidationErrors(['asset']);

        $pdgrClean = preg_replace('/[^a-zA-Z0-9]/', '', $this->pdgrAsset->number);
        $this->actingAs($this->organizerUser)
            ->get("/smart/scan/{$pdgrClean}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('asset.allows_preventive_maintenance', false)
            );

        $this->pdgrAsset->update(['condition' => 'bagus', 'active_status' => 'tidak_aktif']);
        $this->assertFalse($this->pdgrAsset->fresh()->allowsPreventiveMaintenance());

        $this->actingAs($this->organizerUser)->postJson(
            "/smart/stock-management/assets/{$this->pdgrAsset->id}/preventive-maintenances",
            [
                'schedule_id' => $this->monthlySchedule->id,
                'result' => 'ok',
                'note' => 'Should be blocked',
            ]
        )->assertUnprocessable()->assertJsonValidationErrors(['asset']);
    }

    public function test_ok_in_current_window_advances_due_immediately_and_second_ok_in_same_window_keeps_next_due(): void
    {
        // Window (A=2026-11-15, B=2026-12-15], next C=2027-01-15, D=2027-02-15
        AssetPreventiveMaintenanceStatus::where('asset_id', $this->pdgrAsset->id)
            ->where('schedule_id', $this->monthlySchedule->id)
            ->update(['next_due_at' => Carbon::create(2026, 12, 15, 0, 0, 0)]);

        // 1st OK on 2026-12-01 (in (A, B]) -> immediately advances B (Dec 15) -> C (Jan 15)
        Carbon::setTestNow(Carbon::create(2026, 12, 1, 10, 0, 0));
        $this->actingAs($this->organizerUser)->postJson(
            "/smart/stock-management/assets/{$this->pdgrAsset->id}/preventive-maintenances",
            [
                'schedule_id' => $this->monthlySchedule->id,
                'result' => 'ok',
                'note' => 'Early check 1',
            ]
        )->assertCreated();

        $status = AssetPreventiveMaintenanceStatus::where('asset_id', $this->pdgrAsset->id)
            ->where('schedule_id', $this->monthlySchedule->id)
            ->firstOrFail();
        $this->assertEquals('2027-01-15', $status->next_due_at->format('Y-m-d'));

        // 2nd OK on 2026-12-05 (still <= B=Dec 15) -> keeps C (Jan 15)
        Carbon::setTestNow(Carbon::create(2026, 12, 5, 10, 0, 0));
        $this->actingAs($this->organizerUser)->postJson(
            "/smart/stock-management/assets/{$this->pdgrAsset->id}/preventive-maintenances",
            [
                'schedule_id' => $this->monthlySchedule->id,
                'result' => 'ok',
                'note' => 'Early check 2',
            ]
        )->assertCreated();

        $status->refresh();
        $this->assertEquals('2027-01-15', $status->next_due_at->format('Y-m-d'));

        // 3rd OK on 2026-12-16 (in (B, C]) -> advances C (Jan 15) -> D (Feb 15)
        Carbon::setTestNow(Carbon::create(2026, 12, 16, 10, 0, 0));
        $this->actingAs($this->organizerUser)->postJson(
            "/smart/stock-management/assets/{$this->pdgrAsset->id}/preventive-maintenances",
            [
                'schedule_id' => $this->monthlySchedule->id,
                'result' => 'ok',
                'note' => 'Check in next window',
            ]
        )->assertCreated();

        $status->refresh();
        $this->assertEquals('2027-02-15', $status->next_due_at->format('Y-m-d'));

        Carbon::setTestNow();
    }

    public function test_corrective_maintenance_auto_oks_only_eligible_schedules_when_toggled_on_and_condition_is_bagus(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 10, 10, 0, 0));

        $checklistItem = PreventiveMaintenanceChecklistItem::create([
            'schedule_id' => $this->monthlySchedule->id,
            'label' => 'Cek Voltase',
            'sort_order' => 0,
            'is_active' => true,
        ]);

        // Asset is marked rusak by PM
        $this->pdgrAsset->update(['condition' => 'rusak']);

        // 1. Monthly schedule due on Dec 15 (5 days from Dec 10 -> within 7-day window -> ELIGIBLE)
        AssetPreventiveMaintenanceStatus::where('asset_id', $this->pdgrAsset->id)
            ->where('schedule_id', $this->monthlySchedule->id)
            ->update([
                'last_result' => 'not_ok',
                'next_due_at' => Carbon::create(2026, 12, 15, 0, 0, 0),
            ]);

        // 2. Yearly schedule due on Dec 30 (20 days from Dec 10 -> outside 7-day window -> NOT ELIGIBLE)
        $yearlySchedule = PreventiveMaintenanceSchedule::create([
            'type_id' => $this->pdgrType->id,
            'interval_unit' => 'month',
            'interval_value' => 12,
            'due_day' => 30,
            'due_month' => 12,
            'reminder_days_before' => 7,
            'is_active' => true,
        ]);
        AssetPreventiveMaintenanceStatus::create([
            'asset_id' => $this->pdgrAsset->id,
            'schedule_id' => $yearlySchedule->id,
            'next_due_at' => Carbon::create(2026, 12, 30, 0, 0, 0),
        ]);

        // 3. Weekly asset-specific schedule due on Dec 14 (4 days from Dec 10 -> inside 7-day & current cycle -> ELIGIBLE)
        $weeklySchedule = PreventiveMaintenanceSchedule::create([
            'asset_id' => $this->pdgrAsset->id,
            'interval_unit' => 'week',
            'interval_value' => 1,
            'reminder_days_before' => 1,
            'is_active' => true,
        ]);
        AssetPreventiveMaintenanceStatus::create([
            'asset_id' => $this->pdgrAsset->id,
            'schedule_id' => $weeklySchedule->id,
            'last_result' => 'not_ok',
            'next_due_at' => Carbon::create(2026, 12, 14, 0, 0, 0),
        ]);

        // 4. Daily asset-specific schedule due on Dec 15 (within 7 days, but previousDueStart is Dec 14 -> NOT ELIGIBLE)
        $dailyFutureSchedule = PreventiveMaintenanceSchedule::create([
            'asset_id' => $this->pdgrAsset->id,
            'interval_unit' => 'day',
            'interval_value' => 1,
            'reminder_days_before' => 0,
            'is_active' => true,
        ]);
        AssetPreventiveMaintenanceStatus::create([
            'asset_id' => $this->pdgrAsset->id,
            'schedule_id' => $dailyFutureSchedule->id,
            'next_due_at' => Carbon::create(2026, 12, 15, 0, 0, 0),
        ]);

        // Verify form_options endpoint returns PM summaries for this asset
        $this->actingAs($this->organizerUser)
            ->getJson("/smart/stock-management/assets/{$this->pdgrAsset->id}/corrective-maintenances?scope=form_options&include_users=0&include_categories=0")
            ->assertOk()
            ->assertJsonCount(4, 'preventive_maintenance_summaries');

        // Submit Corrective Maintenance with auto_ok_preventive = true and condition = bagus
        $cmRes = $this->actingAs($this->organizerUser)->postJson(
            "/smart/stock-management/assets/{$this->pdgrAsset->id}/corrective-maintenances",
            [
                'maintained_at' => '2026-12-10',
                'cost' => 250000,
                'subject_problem' => 'Modul rusak saat PM',
                'action_solution' => 'Perbaikan modul dan kalibrasi',
                'condition' => 'bagus',
                'auto_ok_preventive' => true,
            ]
        );

        $cmRes->assertCreated();
        $autoOkIds = $cmRes->json('auto_ok_schedule_ids');
        $this->assertEqualsCanonicalizing([$this->monthlySchedule->id, $weeklySchedule->id], $autoOkIds);

        $cmRecord = AssetCorrectiveMaintenance::where('asset_id', $this->pdgrAsset->id)->latest('id')->firstOrFail();

        // Monthly schedule advanced to Jan 15, recorded OK PM + checklist item + lifecycle
        $monthlyStatus = AssetPreventiveMaintenanceStatus::where('asset_id', $this->pdgrAsset->id)
            ->where('schedule_id', $this->monthlySchedule->id)
            ->firstOrFail();
        $this->assertEquals('ok', $monthlyStatus->last_result);
        $this->assertEquals('2027-01-15', $monthlyStatus->next_due_at->format('Y-m-d'));

        $monthlyPm = AssetPreventiveMaintenance::findOrFail($monthlyStatus->last_preventive_maintenance_id);
        $this->assertEquals($cmRecord->id, $monthlyPm->corrective_maintenance_id);
        $this->assertEquals('ok', $monthlyPm->result);
        $this->assertDatabaseHas('asset_preventive_maintenance_items', [
            'preventive_maintenance_id' => $monthlyPm->id,
            'checklist_item_id' => $checklistItem->id,
            'result' => 'ok',
        ]);

        // Weekly schedule advanced to Dec 21
        $weeklyStatus = AssetPreventiveMaintenanceStatus::where('asset_id', $this->pdgrAsset->id)
            ->where('schedule_id', $weeklySchedule->id)
            ->firstOrFail();
        $this->assertEquals('ok', $weeklyStatus->last_result);
        $this->assertEquals('2026-12-21', $weeklyStatus->next_due_at->format('Y-m-d'));

        // Yearly and future Daily schedules remain untouched
        $yearlyStatus = AssetPreventiveMaintenanceStatus::where('asset_id', $this->pdgrAsset->id)
            ->where('schedule_id', $yearlySchedule->id)
            ->firstOrFail();
        $this->assertNull($yearlyStatus->last_result);
        $this->assertEquals('2026-12-30', $yearlyStatus->next_due_at->format('Y-m-d'));

        $dailyStatus = AssetPreventiveMaintenanceStatus::where('asset_id', $this->pdgrAsset->id)
            ->where('schedule_id', $dailyFutureSchedule->id)
            ->firstOrFail();
        $this->assertNull($dailyStatus->last_result);
        $this->assertEquals('2026-12-15', $dailyStatus->next_due_at->format('Y-m-d'));

        Carbon::setTestNow();
    }

    public function test_corrective_maintenance_does_not_auto_ok_when_toggled_off_or_condition_remains_rusak_or_outside_window(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 20, 10, 0, 0));

        // Schedule is overdue (due Dec 15) and asset is rusak
        $this->pdgrAsset->update(['condition' => 'rusak']);
        AssetPreventiveMaintenanceStatus::where('asset_id', $this->pdgrAsset->id)
            ->where('schedule_id', $this->monthlySchedule->id)
            ->update([
                'last_result' => 'not_ok',
                'next_due_at' => Carbon::create(2026, 12, 15, 0, 0, 0),
            ]);

        // 1. Toggle OFF even though condition becomes bagus & overdue -> must NOT auto-OK
        $this->actingAs($this->organizerUser)->postJson(
            "/smart/stock-management/assets/{$this->pdgrAsset->id}/corrective-maintenances",
            [
                'maintained_at' => '2026-12-20',
                'cost' => 100000,
                'subject_problem' => 'Perbaikan',
                'action_solution' => 'Selesai',
                'condition' => 'bagus',
                'auto_ok_preventive' => false,
            ]
        )->assertCreated()->assertJsonPath('auto_ok_schedule_ids', []);

        $status = AssetPreventiveMaintenanceStatus::where('asset_id', $this->pdgrAsset->id)
            ->where('schedule_id', $this->monthlySchedule->id)
            ->firstOrFail();
        $this->assertEquals('not_ok', $status->last_result);
        $this->assertEquals('2026-12-15', $status->next_due_at->format('Y-m-d'));

        // 2. Toggle ON, but condition ends as rusak -> must NOT auto-OK
        $this->actingAs($this->organizerUser)->postJson(
            "/smart/stock-management/assets/{$this->pdgrAsset->id}/corrective-maintenances",
            [
                'maintained_at' => '2026-12-20',
                'cost' => 50000,
                'subject_problem' => 'Masih bermasalah',
                'action_solution' => 'Menunggu part',
                'condition' => 'rusak',
                'auto_ok_preventive' => true,
            ]
        )->assertCreated()->assertJsonPath('auto_ok_schedule_ids', []);

        $status->refresh();
        $this->assertEquals('not_ok', $status->last_result);
        $this->assertEquals('2026-12-15', $status->next_due_at->format('Y-m-d'));

        // 3. Toggle ON with condition bagus, but maintained_at is 8 days before due (2026-12-07 vs 2026-12-15) -> NOT eligible
        $this->actingAs($this->organizerUser)->postJson(
            "/smart/stock-management/assets/{$this->pdgrAsset->id}/corrective-maintenances",
            [
                'maintained_at' => '2026-12-07',
                'cost' => 50000,
                'subject_problem' => 'Perbaikan awal',
                'action_solution' => 'Selesai lebih awal',
                'condition' => 'bagus',
                'auto_ok_preventive' => true,
            ]
        )->assertCreated()->assertJsonPath('auto_ok_schedule_ids', []);

        $status->refresh();
        $this->assertEquals('not_ok', $status->last_result);
        $this->assertEquals('2026-12-15', $status->next_due_at->format('Y-m-d'));

        // 4. Toggle ON with condition bagus and maintained_at at exact 7-day boundary (2026-12-08) -> ELIGIBLE
        $this->actingAs($this->organizerUser)->postJson(
            "/smart/stock-management/assets/{$this->pdgrAsset->id}/corrective-maintenances",
            [
                'maintained_at' => '2026-12-08',
                'cost' => 50000,
                'subject_problem' => 'Perbaikan batas 7 hari',
                'action_solution' => 'Selesai',
                'condition' => 'bagus',
                'auto_ok_preventive' => true,
            ]
        )->assertCreated()->assertJsonPath('auto_ok_schedule_ids', [$this->monthlySchedule->id]);

        $status->refresh();
        $this->assertEquals('ok', $status->last_result);
        $this->assertEquals('2027-01-15', $status->next_due_at->format('Y-m-d'));

        Carbon::setTestNow();
    }

    public function test_corrective_maintenance_permission_alone_cannot_access_preventive_maintenance(): void
    {
        $correctiveOnlyRole = Role::firstOrCreate(['name' => 'corrective_only_test'], ['label' => 'Corrective Only']);
        $maintainPerm = Permission::where('name', 'inventory.maintenance')->firstOrFail();
        $correctiveOnlyRole->permissions()->sync([$maintainPerm->id]);

        $correctiveOnlyUser = User::factory()->create(['employee_id' => '400099', 'employee_name' => 'Corrective Only']);
        $correctiveOnlyUser->assignRole($correctiveOnlyRole);

        $this->actingAs($correctiveOnlyUser)->get('/smart/preventive-maintenance')->assertForbidden();
        $this->actingAs($correctiveOnlyUser)->getJson("/smart/stock-management/assets/{$this->pdgrAsset->id}/preventive-maintenances")->assertForbidden();
        $this->actingAs($correctiveOnlyUser)->postJson("/smart/stock-management/assets/{$this->pdgrAsset->id}/preventive-maintenances", [
            'schedule_id' => $this->monthlySchedule->id,
            'result' => 'ok',
            'note' => 'Should be forbidden',
        ])->assertForbidden();
    }
}
