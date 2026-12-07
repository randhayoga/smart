<?php

namespace Tests\Unit\Models;

use App\Enums\FacilityType;
use App\Models\EmployeeFacility;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeeFacilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_facility_type_enum_values_and_normalization(): void
    {
        $this->assertSame(['id_card', 'parking_card', 'email', 'internet'], FacilityType::values());
        $this->assertSame('budi@company.com', FacilityType::EMAIL->normalizeValue('  Budi@Company.com '));
        $this->assertSame('B 1234 XYZ', FacilityType::PARKING_CARD->normalizeValue(' b 1234 xyz '));
        $this->assertSame('Corp-WiFi, Corp-VPN', FacilityType::INTERNET->normalizeValue(' Corp-WiFi, Corp-VPN '));
        $this->assertContains('email', FacilityType::EMAIL->valueValidationRules());
    }

    public function test_employee_facility_casts_and_relationships(): void
    {
        $admin = User::factory()->create(['employee_id' => '900001']);
        $employee = User::factory()->create(['employee_name' => 'Budi Santoso']);

        $facility = EmployeeFacility::create([
            'employee_id' => $employee->id,
            'facility_type' => FacilityType::ID_CARD,
            'facility_value' => 'Budi Santoso',
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
        ]);

        $this->assertInstanceOf(FacilityType::class, $facility->facility_type);
        $this->assertSame(FacilityType::ID_CARD, $facility->facility_type);
        $this->assertSame($employee->id, $facility->employee->id);
        $this->assertSame($admin->id, $facility->assignedBy->id);
        $this->assertSame(1, EmployeeFacility::active()->count());
    }

    public function test_filtered_unique_allows_multiple_per_employee_and_reassignment_after_revoke(): void
    {
        $employeeA = User::factory()->create();
        $employeeB = User::factory()->create();

        // Same employee can have >1 active facility of the same type
        $first = EmployeeFacility::create([
            'employee_id' => $employeeA->id,
            'facility_type' => FacilityType::EMAIL,
            'facility_value' => 'primary@company.com',
            'assigned_at' => now(),
        ]);

        EmployeeFacility::create([
            'employee_id' => $employeeA->id,
            'facility_type' => FacilityType::EMAIL,
            'facility_value' => 'secondary@company.com',
            'assigned_at' => now(),
        ]);

        // Active duplicate (facility_type, facility_value) across employees is rejected
        try {
            EmployeeFacility::create([
                'employee_id' => $employeeB->id,
                'facility_type' => FacilityType::EMAIL,
                'facility_value' => 'primary@company.com',
                'assigned_at' => now(),
            ]);
            $this->fail('Expected QueryException for duplicate active (facility_type, facility_value)');
        } catch (QueryException $e) {
            $this->assertNotEmpty($e->getMessage());
        }

        // After revoking, the same value can be reassigned
        $first->update(['revoked_at' => now()]);

        $reassigned = EmployeeFacility::create([
            'employee_id' => $employeeB->id,
            'facility_type' => FacilityType::EMAIL,
            'facility_value' => 'primary@company.com',
            'assigned_at' => now(),
        ]);

        $this->assertNotNull($reassigned->id);
    }
}
