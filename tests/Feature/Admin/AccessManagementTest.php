<?php

namespace Tests\Feature\Admin;

use App\Models\Auth\Permission;
use App\Models\Auth\Role;
use App\Models\HrdOrgchart;
use App\Models\TbAssignProject;
use App\Models\TbProject;
use App\Models\TbRbs;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AccessManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.disable_test_admin_bypass' => true]);
        $this->seed(RoleAndPermissionSeeder::class);
    }

    protected function tearDown(): void
    {
        config(['app.disable_test_admin_bypass' => false]);
        parent::tearDown();
    }

    public function test_unauthenticated_user_cannot_access_access_management(): void
    {
        $response = $this->get(route('smart.access.index'));
        $response->assertRedirectContains(route('login'));
    }

    public function test_non_superadmin_user_cannot_access_access_management(): void
    {
        $admin = User::factory()->create(['employee_id' => '255578']);
        $admin->assignRole('admin_cfs');

        $response = $this->actingAs($admin)->get(route('smart.access.index'));
        $response->assertStatus(403);

        $regularUser = User::factory()->create(['employee_id' => '123456']);
        $response = $this->actingAs($regularUser)->get(route('smart.access.index'));
        $response->assertStatus(403);
    }

    public function test_superadmin_can_access_access_management_page(): void
    {
        $org = HrdOrgchart::factory()->create([
            'org_name' => 'IT Engineering',
            'employee_id' => '265656',
        ]);

        $superadmin = User::factory()->create([
            'employee_id' => '265656',
            'orgchart_id' => $org->id,
        ]);

        $response = $this->actingAs($superadmin)->get(route('smart.access.index'));
        $response->assertStatus(200);
        $response->assertInertia(fn(Assert $page) => $page
            ->component('Smart/Superadmin/AccessManagement')
            ->has('users')
            ->has('roles')
            ->has('permissions')
            ->where('users', function ($users) {
                $user = collect($users)->firstWhere('employee_id', '265656');
                return $user !== null
                    && $user['department'] === 'IT Engineering'
                    && in_array('IT Engineering', $user['manager_of'], true);
            })
        );
    }

    public function test_superadmin_can_update_user_role(): void
    {
        $superadmin = User::factory()->create(['employee_id' => '265656']);
        $targetUser = User::factory()->create();

        $this->assertEquals('user', $targetUser->role);

        $response = $this->actingAs($superadmin)->put(route('smart.access.users.role.update', $targetUser->id), [
            'role' => 'admin_cfs',
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $targetUser->refresh();
        $this->assertTrue($targetUser->hasRole('admin_cfs'));
        $this->assertEquals('admin_cfs', $targetUser->role);
    }

    public function test_superadmin_cannot_assign_manager_or_ifs_manager_manually(): void
    {
        $superadmin = User::factory()->create(['employee_id' => '265656']);
        $targetUser = User::factory()->create();

        $response1 = $this->actingAs($superadmin)->put(route('smart.access.users.role.update', $targetUser->id), [
            'role' => 'manager',
        ]);
        $response1->assertSessionHasErrors('role');

        $response2 = $this->actingAs($superadmin)->put(route('smart.access.users.role.update', $targetUser->id), [
            'role' => 'ifs_manager',
        ]);
        $response2->assertSessionHasErrors('role');
    }

    public function test_superadmin_can_create_custom_role(): void
    {
        $superadmin = User::factory()->create(['employee_id' => '265656']);

        $response = $this->actingAs($superadmin)->post(route('smart.access.roles.store'), [
            'name' => 'warehouse_lead',
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $this->assertDatabaseHas('roles', [
            'name' => 'warehouse_lead',
        ], 'SMART');
    }

    public function test_superadmin_can_update_role_name(): void
    {
        $superadmin = User::factory()->create(['employee_id' => '265656']);
        $role = Role::create(['name' => 'temp_role', 'label' => 'Temp Role']);

        $response = $this->actingAs($superadmin)->put(route('smart.access.roles.update', $role->id), [
            'name' => 'renamed_role',
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $this->assertDatabaseHas('roles', [
            'id' => $role->id,
            'name' => 'renamed_role',
        ], 'SMART');
    }

    public function test_superadmin_cannot_delete_system_protected_role(): void
    {
        $superadmin = User::factory()->create(['employee_id' => '265656']);
        $adminRole = Role::where('name', 'admin_cfs')->firstOrFail();

        $response = $this->actingAs($superadmin)->delete(route('smart.access.roles.destroy', $adminRole->id));
        $response->assertSessionHas('error');

        $this->assertDatabaseHas('roles', ['id' => $adminRole->id], 'SMART');
    }

    public function test_superadmin_cannot_delete_role_with_assigned_users(): void
    {
        $superadmin = User::factory()->create(['employee_id' => '265656']);
        $role = Role::create(['name' => 'staff_role', 'label' => 'Staff Role']);

        $user = User::factory()->create();
        $user->assignRole($role);

        $response = $this->actingAs($superadmin)->delete(route('smart.access.roles.destroy', $role->id));
        $response->assertSessionHas('error');

        $this->assertDatabaseHas('roles', ['id' => $role->id], 'SMART');
    }

    public function test_superadmin_can_delete_unassigned_custom_role(): void
    {
        $superadmin = User::factory()->create(['employee_id' => '265656']);
        $role = Role::create(['name' => 'obsolete_role', 'label' => 'Obsolete Role']);

        $response = $this->actingAs($superadmin)->delete(route('smart.access.roles.destroy', $role->id));
        $response->assertSessionHasNoErrors();
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('roles', ['id' => $role->id], 'SMART');
    }

    public function test_superadmin_can_toggle_role_permission(): void
    {
        $superadmin = User::factory()->create(['employee_id' => '265656']);
        $role = Role::create(['name' => 'auditor', 'label' => 'Auditor']);

        $this->assertFalse($role->hasPermissionTo('log.view'));

        // Grant permission using 'enabled' (bug fix verification)
        $response = $this->actingAs($superadmin)->put(route('smart.access.roles.permissions.update', $role->id), [
            'permission' => 'log.view',
            'enabled' => true,
        ]);
        $response->assertSessionHasNoErrors();
        $this->assertTrue($role->fresh()->hasPermissionTo('log.view'));

        // Revoke permission using 'granted' => false
        $response = $this->actingAs($superadmin)->put(route('smart.access.roles.permissions.update', $role->id), [
            'permission' => 'log.view',
            'granted' => false,
        ]);
        $response->assertSessionHasNoErrors();
        $this->assertFalse($role->fresh()->hasPermissionTo('log.view'));
    }

    public function test_superadmin_can_sync_managers_and_regular_users_from_hris(): void
    {
        $superadmin = User::factory()->create(['employee_id' => '265656']);

        // 1. Dept Manager
        $deptManager = User::factory()->create();
        $deptOrg = HrdOrgchart::find($deptManager->orgchart_id);
        $deptOrg->update([
            'employee_id' => $deptManager->id,
            'org_code' => 'OPS',
        ]);

        // 2. Project Manager
        $pmRbs = TbRbs::firstOrCreate(['id' => 'P2211'], ['name' => 'Project Manager', 'showing_name' => 'Project Manager']);
        $proj = TbProject::factory()->create(['no_project' => 'PRJ-SYNC-1']);
        $pmUser = User::factory()->create();
        TbAssignProject::create([
            'npk' => $pmUser->employee_id,
            'no_project' => $proj->no_project,
            'id_rbs' => $pmRbs->id,
            'start_date' => now()->subMonth(),
        ]);

        // 3. IFS Manager
        $ifsUser = User::factory()->create();
        $ifsOrg = HrdOrgchart::find($ifsUser->orgchart_id);
        $ifsOrg->update([
            'employee_id' => $ifsUser->id,
            'org_code' => User::getIfsOrgCode(),
        ]);

        // 4. Regular Employee (should be synced to 'user')
        $regularUser = User::factory()->create(['active' => 1]);

        $response = $this->actingAs($superadmin)->post(route('smart.access.sync-managers'));
        $response->assertSessionHasNoErrors();
        $response->assertSessionHas('success', __('access.sync_success'));

        $this->assertTrue($deptManager->fresh()->hasRole('manager'));
        $this->assertTrue($pmUser->fresh()->hasRole('manager'));
        $this->assertTrue($ifsUser->fresh()->hasRole('ifs_manager'));
        $this->assertTrue($regularUser->fresh()->hasRole('user'));
    }

    public function test_admin_role_does_not_have_access_manage_permission(): void
    {
        $adminCfsRole = Role::where('name', 'admin_cfs')->first();
        $adminIctRole = Role::where('name', 'admin_ict')->first();
        $superadminRole = Role::where('name', 'superadmin')->first();

        $this->assertNotNull($adminCfsRole);
        $this->assertNotNull($adminIctRole);
        $this->assertNotNull($superadminRole);

        $this->assertTrue($superadminRole->hasPermissionTo('access.manage'));
        $this->assertFalse($adminCfsRole->hasPermissionTo('access.manage'));
        $this->assertFalse($adminIctRole->hasPermissionTo('access.manage'));

        // Preventive maintenance permissions: admins get manage, not notify by default
        $this->assertTrue($superadminRole->hasPermissionTo('inventory.preventive_maintenance.manage'));
        $this->assertTrue($superadminRole->hasPermissionTo('inventory.preventive_maintenance.notify'));
        $this->assertTrue($adminCfsRole->hasPermissionTo('inventory.preventive_maintenance.manage'));
        $this->assertTrue($adminIctRole->hasPermissionTo('inventory.preventive_maintenance.manage'));
        $this->assertFalse($adminCfsRole->hasPermissionTo('inventory.preventive_maintenance.notify'));
        $this->assertFalse($adminIctRole->hasPermissionTo('inventory.preventive_maintenance.notify'));
    }

    public function test_organizer_roles_are_seeded_with_expected_permissions_and_protected(): void
    {
        $superadmin = User::factory()->create();
        $superadmin->assignRole('superadmin');

        $allowedPermissions = [
            'dashboard.admin.view',
            'dashboard.user.view',
            'master.view',
            'inventory.view',
            'inventory.manage',
            'inventory.maintenance',
            'inventory.preventive_maintenance.manage',
            'inventory.preventive_maintenance.notify',
            'requests.create',
            'requests.view_own',
            'requests.approve',
            'karyawan.view',
            'log.view',
            'notifications.manage',
        ];

        $excludedPermissions = [
            'inventory.borrow',
            'inventory.manual_request',
            'inventory.status_approval.request',
            'master.manage',
            'requests.archive.view',
            'requests.confirm',
            'requests.fulfill',
            'requests.handover',
            'requests.inbox.view',
            'requests.returns',
            'access.manage',
            'inventory.status_approval.decide',
        ];

        foreach (['organizer_cfs', 'organizer_ict'] as $roleName) {
            $role = Role::where('name', $roleName)->first();
            $this->assertNotNull($role, "Role {$roleName} should be seeded.");

            foreach ($allowedPermissions as $perm) {
                $this->assertTrue($role->hasPermissionTo($perm), "{$roleName} should have {$perm}");
            }

            foreach ($excludedPermissions as $perm) {
                $this->assertFalse($role->hasPermissionTo($perm), "{$roleName} should NOT have {$perm}");
            }

            // Protected from deletion
            $response = $this->actingAs($superadmin)->delete(route('smart.access.roles.destroy', $role));
            $response->assertSessionHas('error');
            $this->assertDatabaseHas('roles', ['name' => $roleName], 'SMART');
        }
    }

    public function test_seeder_assigns_organizer_cfs_to_target_employees_and_hris_sync_preserves_them(): void
    {
        $superadmin = User::factory()->create();
        $superadmin->assignRole('superadmin');

        $u1 = User::factory()->create(['employee_id' => '140133', 'active' => 1]);
        $u1->assignRole('admin_cfs');
        $u2 = User::factory()->create(['employee_id' => '020036', 'active' => 1]);
        $u3 = User::factory()->create(['employee_id' => '606718', 'active' => 1]);

        $this->seed(\Database\Seeders\RoleAndPermissionSeeder::class);

        $this->assertTrue($u1->fresh()->hasRole('organizer_cfs'));
        $this->assertFalse($u1->fresh()->hasRole('admin_cfs'));
        $this->assertTrue($u2->fresh()->hasRole('organizer_cfs'));
        $this->assertTrue($u3->fresh()->hasRole('organizer_cfs'));

        // Manually assigned organizer_ict user should also be preserved by HRIS sync
        $ictOrganizer = User::factory()->create(['active' => 1]);
        $ictOrganizer->assignRole('organizer_ict');

        $response = $this->actingAs($superadmin)->post(route('smart.access.sync-managers'));
        $response->assertSessionHasNoErrors();

        $this->assertTrue($u1->fresh()->hasRole('organizer_cfs'));
        $this->assertTrue($u2->fresh()->hasRole('organizer_cfs'));
        $this->assertTrue($u3->fresh()->hasRole('organizer_cfs'));
        $this->assertTrue($ictOrganizer->fresh()->hasRole('organizer_ict'));
    }

    public function test_user_seeder_creates_dummy_organizer_in_same_department_with_organizer_cfs_role(): void
    {
        $realOrganizer = User::factory()->create(['employee_id' => '140133', 'active' => 1]);

        $this->seed(\Database\Seeders\UserSeeder::class);

        $dummyOrganizer = User::where('employee_id', '999994')->first();
        $this->assertNotNull($dummyOrganizer);
        $this->assertEquals('Organizer', $dummyOrganizer->employee_name);
        $this->assertEquals($realOrganizer->orgchart_id, $dummyOrganizer->orgchart_id);
        $this->assertTrue($dummyOrganizer->hasRole('organizer_cfs'));
    }
}
