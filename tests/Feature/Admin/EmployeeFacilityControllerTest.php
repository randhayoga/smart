<?php

namespace Tests\Feature\Admin;

use App\Enums\FacilityType;
use App\Models\EmployeeFacility;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class EmployeeFacilityControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $organizerCfs;
    private User $organizerIct;
    private User $adminCfs;
    private User $superadmin;
    private User $ifsManager;
    private User $regularUser;
    private User $targetEmployee;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.disable_test_admin_bypass' => true]);
        $this->seed(RoleAndPermissionSeeder::class);

        $this->organizerCfs = User::factory()->create(['employee_id' => '140133']);
        $this->organizerCfs->assignRole('organizer_cfs');

        $this->organizerIct = User::factory()->create(['employee_id' => '999993']);
        $this->organizerIct->assignRole('organizer_ict');

        $this->adminCfs = User::factory()->create(['employee_id' => '255578']);
        $this->adminCfs->assignRole('admin_cfs');

        $this->superadmin = User::factory()->create(['employee_id' => '265656']);
        $this->superadmin->assignRole('superadmin');

        $this->ifsManager = User::factory()->create(['employee_id' => '888881']);
        $this->ifsManager->assignRole('ifs_manager');

        $this->regularUser = User::factory()->create(['employee_id' => '777771']);
        $this->regularUser->assignRole('user');

        $this->targetEmployee = User::factory()->create([
            'employee_id' => '555551',
            'employee_name' => 'Target Employee',
            'active' => true,
        ]);
    }

    protected function tearDown(): void
    {
        config(['app.disable_test_admin_bypass' => false]);
        parent::tearDown();
    }

    public function test_karyawan_view_can_list_employee_facilities_with_admin_npk_and_regular_user_cannot(): void
    {
        EmployeeFacility::create([
            'employee_id' => $this->targetEmployee->id,
            'facility_type' => FacilityType::ID_CARD,
            'facility_value' => 'Target Employee',
            'assigned_by' => $this->organizerCfs->id,
            'assigned_at' => now(),
        ]);

        $this->actingAs($this->regularUser)
            ->getJson(route('smart.employees.facilities.index', $this->targetEmployee))
            ->assertStatus(403);

        $this->actingAs($this->ifsManager)
            ->getJson(route('smart.employees.facilities.index', $this->targetEmployee))
            ->assertStatus(200)
            ->assertJsonCount(1, 'facilities')
            ->assertJsonPath('facilities.0.facility_type', 'id_card')
            ->assertJsonPath('facilities.0.facility_value', 'Target Employee')
            ->assertJsonPath('facilities.0.assigned_by_npk', '140133')
            ->assertJsonPath('facilities.0.is_active', true);
    }

    public function test_allowed_roles_can_store_multiple_same_type_and_soft_revoke_facilities(): void
    {
        // Organizer CFS stores first email
        $storeResp1 = $this->actingAs($this->organizerCfs)
            ->postJson(route('smart.employees.facilities.store', $this->targetEmployee), [
                'facility_type' => 'email',
                'facility_value' => '  Target@Company.COM ',
            ]);

        $storeResp1->assertStatus(201)
            ->assertJsonPath('facility.facility_type', 'email')
            ->assertJsonPath('facility.facility_value', 'target@company.com')
            ->assertJsonPath('facility.assigned_by_npk', '140133')
            ->assertJsonPath('facility.is_active', true);

        // Organizer ICT stores a second email for the same employee
        $this->actingAs($this->organizerIct)
            ->postJson(route('smart.employees.facilities.store', $this->targetEmployee), [
                'facility_type' => 'email',
                'facility_value' => 'target.alias@company.com',
            ])
            ->assertStatus(201);

        $facilityId = $storeResp1->json('facility.id');

        // Admin CFS soft-revokes the first email
        $this->actingAs($this->adminCfs)
            ->deleteJson(route('smart.employees.facilities.destroy', [$this->targetEmployee, $facilityId]))
            ->assertStatus(200)
            ->assertJsonPath('facility.is_active', false)
            ->assertJsonPath('facility.revoked_by_npk', '255578');

        $this->assertDatabaseHas('employee_facilities', [
            'id' => $facilityId,
            'revoked_by' => $this->adminCfs->id,
        ]);

        // Superadmin can re-assign the revoked email value
        $this->actingAs($this->superadmin)
            ->postJson(route('smart.employees.facilities.store', $this->targetEmployee), [
                'facility_type' => 'email',
                'facility_value' => 'target@company.com',
            ])
            ->assertStatus(201);
    }

    public function test_ifs_manager_and_regular_user_cannot_mutate_facilities(): void
    {
        $facility = EmployeeFacility::create([
            'employee_id' => $this->targetEmployee->id,
            'facility_type' => FacilityType::ID_CARD,
            'facility_value' => 'Target Employee',
            'assigned_by' => $this->organizerCfs->id,
            'assigned_at' => now(),
        ]);

        foreach ([$this->ifsManager, $this->regularUser] as $actor) {
            $this->actingAs($actor)
                ->postJson(route('smart.employees.facilities.store', $this->targetEmployee), [
                    'facility_type' => 'email',
                    'facility_value' => 'x@company.com',
                ])
                ->assertStatus(403);

            $this->actingAs($actor)
                ->deleteJson(route('smart.employees.facilities.destroy', [$this->targetEmployee, $facility]))
                ->assertStatus(403);
        }
    }

    public function test_validation_enforces_email_format_and_active_value_uniqueness(): void
    {
        $otherEmployee = User::factory()->create(['employee_id' => '555552', 'active' => true]);

        EmployeeFacility::create([
            'employee_id' => $otherEmployee->id,
            'facility_type' => FacilityType::PARKING_CARD,
            'facility_value' => 'B 1234 XYZ',
            'assigned_at' => now(),
        ]);

        // Invalid email format
        $this->actingAs($this->organizerCfs)
            ->postJson(route('smart.employees.facilities.store', $this->targetEmployee), [
                'facility_type' => 'email',
                'facility_value' => 'not-an-email',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['facility_value']);

        // Duplicate active (facility_type, facility_value) across employees (case-normalized)
        $this->actingAs($this->organizerCfs)
            ->postJson(route('smart.employees.facilities.store', $this->targetEmployee), [
                'facility_type' => 'parking_card',
                'facility_value' => 'b 1234 xyz',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['facility_value']);

        // Nullable facility_value is allowed for multiple employees
        $this->actingAs($this->organizerCfs)
            ->postJson(route('smart.employees.facilities.store', $this->targetEmployee), [
                'facility_type' => 'id_card',
                'facility_value' => '   ',
            ])
            ->assertStatus(201)
            ->assertJsonPath('facility.facility_value', null);

        $this->actingAs($this->organizerCfs)
            ->postJson(route('smart.employees.facilities.store', $otherEmployee), [
                'facility_type' => 'id_card',
                'facility_value' => null,
            ])
            ->assertStatus(201)
            ->assertJsonPath('facility.facility_value', null);
    }

    public function test_destroy_prevents_cross_employee_facility_access(): void
    {
        $otherEmployee = User::factory()->create(['employee_id' => '555553', 'active' => true]);
        $facility = EmployeeFacility::create([
            'employee_id' => $otherEmployee->id,
            'facility_type' => FacilityType::ID_CARD,
            'facility_value' => 'Other Employee',
            'assigned_at' => now(),
        ]);

        $this->actingAs($this->organizerCfs)
            ->deleteJson(route('smart.employees.facilities.destroy', [$this->targetEmployee, $facility]))
            ->assertStatus(404);
    }

    public function test_employee_index_counts_only_active_facilities(): void
    {
        EmployeeFacility::create([
            'employee_id' => $this->targetEmployee->id,
            'facility_type' => FacilityType::ID_CARD,
            'facility_value' => 'Target Employee',
            'assigned_at' => now(),
        ]);
        EmployeeFacility::create([
            'employee_id' => $this->targetEmployee->id,
            'facility_type' => FacilityType::EMAIL,
            'facility_value' => 'revoked@company.com',
            'assigned_at' => now()->subDay(),
            'revoked_at' => now(),
        ]);

        $this->actingAs($this->organizerCfs)
            ->get(route('smart.employees.index'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Smart/Admin/Employees/EmployeeList')
                ->where('employees', function ($employees) {
                    $target = collect($employees)->firstWhere('id', $this->targetEmployee->id);
                    return $target !== null && ($target['facilities_count'] ?? null) === 1;
                })
            );
    }
}
