<?php

namespace Tests\Feature;

use App\Models\Auth\Permission;
use App\Models\Auth\Role;
use App\Models\HrdEmployee;
use App\Models\HrdOrgchart;
use App\Models\Inventory\Lot;
use App\Models\Inventory\Unit;
use App\Models\Inventory\UnitActivationApproval;
use App\Models\Inventory\UnitLifecycle;
use App\Models\Inventory\AssetLifecycle;
use App\Models\Master\Location;
use App\Models\User;
use App\Mail\DMUnitActivationRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Unit Activation Approval Controller Feature Tests
 *
 * Verifies newly registered asset units default to inactive/unverified condition, trigger
 * manager notifications and pending activation approvals, support admin pending listing,
 * manager approval/rejection workflows, and audit lifecycle records.
 */
class UnitActivationApprovalControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.disable_test_admin_bypass' => true]);
    }

    protected function tearDown(): void
    {
        config(['app.disable_test_admin_bypass' => false]);
        parent::tearDown();
    }

    private function createAdmin(): User
    {
        $admin = User::factory()->create([
            'employee_id' => '255578',
            'username' => '255578',
        ]);

        $adminRole = Role::firstOrCreate(['name' => 'admin_cfs'], ['label' => 'Admin CFS']);
        $permissions = [
            'inventory.view',
            'inventory.manage',
            'inventory.status_approval.request',
        ];

        foreach ($permissions as $permName) {
            $perm = Permission::firstOrCreate(['name' => $permName], ['label' => $permName, 'group' => 'inventory']);
            $adminRole->permissions()->syncWithoutDetaching([$perm->id]);
        }

        $admin->assignRole($adminRole);
        return $admin;
    }

    private function createIfsManager(): User
    {
        $ifsManager = User::factory()->create();

        $ifsEmployee = HrdEmployee::where('employee_id', $ifsManager->employee_id)->first();
        if (!$ifsEmployee) {
            $ifsOrg = HrdOrgchart::factory()->create([
                'employee_id' => $ifsManager->employee_id,
                'org_code' => User::getIfsOrgCode(),
            ]);
            $ifsEmployee = HrdEmployee::factory()->create([
                'employee_id' => $ifsManager->employee_id,
                'orgchart_id' => $ifsOrg->id,
            ]);
        } else {
            $ifsOrg = HrdOrgchart::find($ifsEmployee->orgchart_id);
            if ($ifsOrg) {
                $ifsOrg->update([
                    'employee_id' => $ifsManager->employee_id,
                    'org_code' => User::getIfsOrgCode(),
                ]);
            }
        }

        $role = Role::firstOrCreate(['name' => 'ifs_manager'], ['label' => 'IFS Manager']);
        $permission = Permission::firstOrCreate(
            ['name' => 'inventory.status_approval.decide'],
            ['label' => 'Approve or Reject Unit Status Changes', 'group' => 'inventory']
        );
        $role->permissions()->syncWithoutDetaching([$permission->id]);
        $ifsManager->assignRole($role);
        $ifsManager->refresh();

        return $ifsManager;
    }

    private function createStandardUser(): User
    {
        $user = User::factory()->create();
        $userRole = Role::firstOrCreate(['name' => 'user'], ['label' => 'Employee']);
        $user->assignRole($userRole);
        return $user;
    }

    private function createDepartmentManager(): User
    {
        $managerUser = User::factory()->create();
        $employee = HrdEmployee::where('employee_id', $managerUser->employee_id)->first();
        if (!$employee) {
            $org = HrdOrgchart::factory()->create(['employee_id' => $managerUser->employee_id]);
            $employee = HrdEmployee::factory()->create([
                'employee_id' => $managerUser->employee_id,
                'orgchart_id' => $org->id,
            ]);
        } else {
            $org = HrdOrgchart::find($employee->orgchart_id);
            if ($org) {
                $org->update(['employee_id' => $managerUser->employee_id]);
            }
        }

        $role = Role::firstOrCreate(['name' => 'manager'], ['label' => 'Department / Project Manager']);
        $permission = Permission::firstOrCreate(
            ['name' => 'requests.approve'],
            ['label' => 'Approve or Reject Subordinate Requisitions', 'group' => 'requests']
        );
        $role->permissions()->syncWithoutDetaching([$permission->id]);
        $managerUser->assignRole($role);
        $managerUser->refresh();

        return $managerUser;
    }

    private function createLot(): Lot
    {
        Storage::fake('local');
        $lot = Lot::factory()->create([
            'image_url' => 'lots/sample.jpg',
        ]);
        Storage::disk('local')->put('lots/sample.jpg', 'fake-image-bytes');
        return $lot;
    }

    public function test_creating_unit_forces_unverified_status_and_selectable_condition_and_creates_approval(): void
    {
        $admin = $this->createAdmin();
        $ifsManager = $this->createIfsManager();
        $lot = $this->createLot();
        $location = Location::factory()->create();

        $response = $this->actingAs($admin)->post(route('smart.inventory.assets.store'), [
            'lot_id' => $lot->id,
            'location_id' => $location->id,
            'status' => 'belum_diverifikasi',
            'condition' => 'bagus',
            'type' => 'lt',
            'classification' => 'aset',
            'price' => 150000,
            'use_lot_image' => true,
            'is_non_owned' => false,
            'qc_pass' => true,
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $unit = Unit::where('lot_id', $lot->id)->firstOrFail();
        $this->assertEquals('belum_diverifikasi', $unit->status);
        $this->assertEquals('bagus', $unit->condition);

        $this->assertDatabaseHas('asset_activation_approvals', [
            'asset_id' => $unit->id,
            'requester_id' => $admin->id,
            'decision' => 'pending',
            'approver_id' => null,
            'note' => null,
        ]);

        $this->assertDatabaseHas('asset_lifecycles', [
            'asset_id' => $unit->id,
            'action_type' => 'registrasi',
            'status' => 'belum_diverifikasi',
            'condition' => 'bagus',
        ]);
    }

    public function test_creating_unit_sends_in_app_notification_to_ifs_manager(): void
    {
        $admin = $this->createAdmin();
        $ifsManager = $this->createIfsManager();
        $lot = $this->createLot();
        $location = Location::factory()->create();

        $this->actingAs($admin)->post(route('smart.inventory.assets.store'), [
            'lot_id' => $lot->id,
            'location_id' => $location->id,
            'status' => 'belum_diverifikasi',
            'condition' => 'bagus',
            'type' => 'lt',
            'classification' => 'aset',
            'price' => 150000,
            'use_lot_image' => true,
            'is_non_owned' => false,
            'qc_pass' => true,
        ]);

        $unit = Unit::where('lot_id', $lot->id)->firstOrFail();

        $ifsManager->refresh();
        $this->assertNotEmpty($ifsManager->notifications);

        $notification = $ifsManager->notifications->first();
        $this->assertStringContainsString('Approval Aktivasi Aset Baru', $notification->data['title']);
        $this->assertStringContainsString($unit->number, $notification->data['message']);
        $this->assertEquals('warning', $notification->data['type']);
    }

    public function test_creating_unit_sends_email_notification_to_ifs_manager(): void
    {
        Mail::fake();

        $admin = $this->createAdmin();
        $ifsManager = $this->createIfsManager();
        $ifsManager->update(['email' => 'ifs.manager@example.com']);
        $lot = $this->createLot();
        $location = Location::factory()->create();

        $this->actingAs($admin)->post(route('smart.inventory.assets.store'), [
            'lot_id' => $lot->id,
            'location_id' => $location->id,
            'status' => 'belum_diverifikasi',
            'condition' => 'bagus',
            'type' => 'lt',
            'classification' => 'aset',
            'price' => 150000,
            'use_lot_image' => true,
            'is_non_owned' => false,
            'qc_pass' => true,
        ]);

        $unit = Unit::where('lot_id', $lot->id)->firstOrFail();

        Mail::assertSent(DMUnitActivationRequest::class, function ($mail) use ($unit) {
            return $mail->hasTo('ifs.manager@example.com')
                && $mail->unit->id === $unit->id
                && str_contains($mail->envelope()->subject, $unit->number);
        });
    }

    public function test_bulk_creating_units_sets_unverified_status_and_creates_approvals(): void
    {
        $admin = $this->createAdmin();
        $ifsManager = $this->createIfsManager();
        $lot = $this->createLot();
        $location = Location::factory()->create();

        $response = $this->actingAs($admin)->post(route('smart.inventory.assets.bulk-store'), [
            'number' => '00001-BULK-ORG-PTRE-26',
            'lot_id' => $lot->id,
            'location_id' => $location->id,
            'bulk_quantity' => 3,
            'status' => 'belum_diverifikasi',
            'condition' => 'bagus',
            'type' => 'lt',
            'classification' => 'aset',
            'price' => 100000,
            'use_lot_image' => true,
            'is_non_owned' => false,
            'qc_pass' => true,
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $units = Unit::where('lot_id', $lot->id)->get();
        $this->assertCount(3, $units);

        foreach ($units as $unit) {
            $this->assertEquals('belum_diverifikasi', $unit->status);
            $this->assertEquals('bagus', $unit->condition);

            $this->assertDatabaseHas('asset_activation_approvals', [
                'asset_id' => $unit->id,
                'requester_id' => $admin->id,
                'decision' => 'pending',
            ]);
        }

        $ifsManager->refresh();
        $this->assertGreaterThanOrEqual(1, $ifsManager->notifications->count());
    }

    public function test_admin_can_view_pending_activation_list(): void
    {
        $admin = $this->createAdmin();
        $lot = $this->createLot();
        $unit = Unit::factory()->create([
            'lot_id' => $lot->id,
            'status' => 'belum_diverifikasi',
            'condition' => 'bagus',
        ]);

        UnitActivationApproval::create([
            'unit_id' => $unit->id,
            'requester_id' => $admin->id,
            'decision' => 'pending',
            'requested_at' => now(),
        ]);

        $response = $this->actingAs($admin)->get(route('smart.inventory.pending-activation'));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Smart/Admin/StockManagement/PendingActivationList')
            ->has('units')
            ->where('units.0.id', $unit->id)
            ->where('units.0.status', 'belum_diverifikasi')
            ->where('units.0.condition', 'bagus')
        );
    }

    public function test_ifs_manager_can_view_perlu_approval_activation(): void
    {
        $admin = $this->createAdmin();
        $ifsManager = $this->createIfsManager();
        $lot = $this->createLot();
        $unit = Unit::factory()->create([
            'lot_id' => $lot->id,
            'status' => 'belum_diverifikasi',
            'condition' => 'bagus',
        ]);

        $approval = UnitActivationApproval::create([
            'unit_id' => $unit->id,
            'requester_id' => $admin->id,
            'decision' => 'pending',
            'requested_at' => now(),
        ]);

        $response = $this->actingAs($ifsManager)->get(route('smart.approve-activation'));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Smart/Manager/PendingActivationApprovals')
            ->has('approvals')
            ->where('approvals.0.id', $approval->id)
            ->where('approvals.0.decision', 'pending')
        );
    }

    public function test_activation_approval_resource_resolves_asset_specification(): void
    {
        $admin = $this->createAdmin();
        $ifsManager = $this->createIfsManager();

        $compCategory = \App\Models\Master\Category::factory()->create(['code' => 'COMP', 'name' => 'Computer']);
        $compType = \App\Models\Master\Type::factory()->create(['category_id' => $compCategory->id, 'name' => 'Laptop']);
        $model = \App\Models\Inventory\Model::factory()->create([
            'type_id' => $compType->id,
            'name' => 'ThinkPad T14',
            'specification' => null,
        ]);
        $lot = Lot::factory()->create(['model_id' => $model->id]);
        $unit = Unit::factory()->create([
            'lot_id' => $lot->id,
            'status' => 'belum_diverifikasi',
            'condition' => 'bagus',
            'specification' => 'Intel Core i7 32GB 1TB SSD Custom',
        ]);

        $approval = UnitActivationApproval::create([
            'unit_id' => $unit->id,
            'requester_id' => $admin->id,
            'decision' => 'pending',
            'requested_at' => now(),
        ]);

        $response = $this->actingAs($ifsManager)->get(route('smart.approve-activation'));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Smart/Manager/PendingActivationApprovals')
            ->where('approvals.0.id', $approval->id)
            ->where('approvals.0.specification', 'Intel Core i7 32GB 1TB SSD Custom')
            ->where('approvals.0.unit_details.specification', 'Intel Core i7 32GB 1TB SSD Custom')
        );
    }

    public function test_ifs_manager_can_view_sudah_diproses_activation(): void
    {
        $admin = $this->createAdmin();
        $ifsManager = $this->createIfsManager();
        $lot = $this->createLot();
        $unit = Unit::factory()->create([
            'lot_id' => $lot->id,
            'active_status' => 'aktif', 'status' => 'tersedia',
            'condition' => 'bagus',
        ]);

        $approval = UnitActivationApproval::create([
            'unit_id' => $unit->id,
            'requester_id' => $admin->id,
            'approver_id' => $ifsManager->id,
            'decision' => 'approved',
            'requested_at' => now()->subDay(),
            'decided_at' => now(),
        ]);

        $response = $this->actingAs($ifsManager)->get(route('smart.approve-activation', ['history' => true]));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Smart/Manager/ProcessedActivationApprovals')
            ->has('approvals')
            ->where('approvals.0.id', $approval->id)
            ->where('approvals.0.decision', 'approved')
        );
    }

    public function test_non_manager_cannot_access_activation_approval_page(): void
    {
        $standardUser = $this->createStandardUser();
        $admin = $this->createAdmin();
        $deptManager = $this->createDepartmentManager();

        // Standard user forbidden
        $this->actingAs($standardUser)->get(route('smart.approve-activation'))->assertForbidden();
        $this->actingAs($standardUser)->post(route('smart.approve-activation.bulk-store'), [
            'ids' => [1],
            'decision' => 'approved',
        ])->assertForbidden();

        // Admin forbidden (Admin cannot approve activation)
        $this->actingAs($admin)->get(route('smart.approve-activation'))->assertForbidden();
        $this->actingAs($admin)->post(route('smart.approve-activation.bulk-store'), [
            'ids' => [1],
            'decision' => 'approved',
        ])->assertForbidden();

        // Department Manager forbidden (General department manager cannot approve IFS activation)
        $this->actingAs($deptManager)->get(route('smart.approve-activation'))->assertForbidden();
        $this->actingAs($deptManager)->post(route('smart.approve-activation.bulk-store'), [
            'ids' => [1],
            'decision' => 'approved',
        ])->assertForbidden();
    }

    public function test_ifs_manager_can_bulk_approve_activations_and_updates_unit_to_tersedia_preserving_condition(): void
    {
        $admin = $this->createAdmin();
        $ifsManager = $this->createIfsManager();
        $lot = $this->createLot();
        $unit = Unit::factory()->create([
            'lot_id' => $lot->id,
            'status' => 'belum_diverifikasi',
            'condition' => 'bagus',
        ]);

        $approval = UnitActivationApproval::create([
            'unit_id' => $unit->id,
            'requester_id' => $admin->id,
            'decision' => 'pending',
            'requested_at' => now(),
        ]);

        $response = $this->actingAs($ifsManager)->post(route('smart.approve-activation.bulk-store'), [
            'ids' => [$approval->id],
            'decision' => 'approved',
            'note' => 'Dokumen lengkap dan aset telah diverifikasi.',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $approval->refresh();
        $this->assertEquals('approved', $approval->decision);
        $this->assertEquals($ifsManager->id, $approval->approver_id);
        $this->assertNotNull($approval->decided_at);

        $unit->refresh();
        $this->assertEquals('aktif', $unit->active_status);
        $this->assertEquals('tersedia', $unit->status);
        $this->assertNull($unit->approval_status);
        $this->assertEquals('bagus', $unit->condition);

        $this->assertDatabaseHas('asset_lifecycles', [
            'asset_id' => $unit->id,
            'action_type' => 'approval',
            'status' => 'tersedia',
            'condition' => 'bagus',
            'actor_id' => $ifsManager->id,
        ]);
        $this->assertDatabaseMissing('asset_lifecycles', [
            'asset_id' => $unit->id,
            'action_type' => 'perubahan_status',
        ]);
        $this->assertEquals(1, AssetLifecycle::where('asset_id', $unit->id)->where('action_type', 'approval')->count());

        $admin->refresh();
        $adminNotif = $admin->notifications->first();
        $this->assertNotNull($adminNotif);
        $this->assertStringContainsString('Disetujui', $adminNotif->data['title']);
        $this->assertEquals('success', $adminNotif->data['type']);
    }

    public function test_ifs_manager_can_bulk_reject_activations_and_updates_unit_to_verifikasi_ditolak(): void
    {
        $admin = $this->createAdmin();
        $ifsManager = $this->createIfsManager();
        $lot = $this->createLot();
        $unit = Unit::factory()->create([
            'lot_id' => $lot->id,
            'status' => 'belum_diverifikasi',
            'condition' => 'rusak',
        ]);

        $approval = UnitActivationApproval::create([
            'unit_id' => $unit->id,
            'requester_id' => $admin->id,
            'decision' => 'pending',
            'requested_at' => now(),
        ]);

        $response = $this->actingAs($ifsManager)->post(route('smart.approve-activation.bulk-store'), [
            'ids' => [$approval->id],
            'decision' => 'rejected',
            'note' => 'Serial number fisik tidak sesuai data LOT.',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $approval->refresh();
        $this->assertEquals('rejected', $approval->decision);
        $this->assertEquals($ifsManager->id, $approval->approver_id);
        $this->assertNotNull($approval->decided_at);

        $unit->refresh();
        $this->assertEquals('tidak_aktif', $unit->active_status);
        $this->assertEquals('verifikasi_ditolak', $unit->status);
        $this->assertNull($unit->approval_status);
        $this->assertEquals('rusak', $unit->condition);

        // Verify ManagerAssetActivationApprovalResource does not emit lingering 'pending_dm' on rejected history
        $historyResponse = $this->actingAs($ifsManager)->get(route('smart.approve-activation', ['history' => 1]));
        $historyResponse->assertOk();
        $historyResponse->assertInertia(fn ($page) => $page
            ->where('approvals.0.unit_details.active_status', 'tidak_aktif')
            ->where('approvals.0.unit_details.status', 'verifikasi_ditolak')
            ->where('approvals.0.unit_details.approval_status', null)
        );

        $this->assertDatabaseHas('asset_lifecycles', [
            'asset_id' => $unit->id,
            'action_type' => 'approval',
            'status' => 'verifikasi_ditolak',
            'condition' => 'rusak',
            'actor_id' => $ifsManager->id,
        ]);
        $this->assertDatabaseMissing('asset_lifecycles', [
            'asset_id' => $unit->id,
            'action_type' => 'perubahan_status',
        ]);
        $this->assertEquals(1, AssetLifecycle::where('asset_id', $unit->id)->where('action_type', 'approval')->count());

        $admin->refresh();
        $adminNotif = $admin->notifications->first();
        $this->assertNotNull($adminNotif);
        $this->assertStringContainsString('Ditolak', $adminNotif->data['title']);
        $this->assertEquals('error', $adminNotif->data['type']);
    }
}
