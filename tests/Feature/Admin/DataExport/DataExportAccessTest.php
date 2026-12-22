<?php

namespace Tests\Feature\Admin\DataExport;

use App\Models\Master\Location;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DataExportAccessTest extends TestCase
{
    use RefreshDatabase;

    private Location $terminalLocation;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleAndPermissionSeeder::class);

        $building = Location::create(['name' => 'Graha RE 1', 'is_active' => true]);
        $floor = Location::create(['name' => 'Lantai 1', 'parent_id' => $building->id, 'is_active' => true]);
        $this->terminalLocation = Location::create(['name' => 'Ruang Rapat A', 'parent_id' => $floor->id, 'is_active' => true]);
    }

    #[DataProvider('allowedRolesProvider')]
    public function test_allowed_roles_can_access_data_export_endpoints(string $roleName): void
    {
        $user = User::factory()->create();
        $user->syncRoles([$roleName]);

        $this->actingAs($user)
            ->get(route('smart.data-export.index'))
            ->assertOk();

        $this->actingAs($user)
            ->getJson(route('smart.data-export.non-consumables-by-location.preview', [
                'location_id' => $this->terminalLocation->id,
            ]))
            ->assertOk();

        $this->actingAs($user)
            ->get(route('smart.data-export.non-consumables-by-location.download', [
                'location_id' => $this->terminalLocation->id,
                'format' => 'xlsx',
            ]))
            ->assertOk();
    }

    #[DataProvider('forbiddenRolesProvider')]
    public function test_forbidden_roles_cannot_access_data_export_endpoints(string $roleName): void
    {
        $user = User::factory()->create();
        $user->syncRoles([$roleName]);

        $this->actingAs($user)
            ->get(route('smart.data-export.index'))
            ->assertForbidden();

        $this->actingAs($user)
            ->getJson(route('smart.data-export.non-consumables-by-location.preview', [
                'location_id' => $this->terminalLocation->id,
            ]))
            ->assertForbidden();

        $this->actingAs($user)
            ->get(route('smart.data-export.non-consumables-by-location.download', [
                'location_id' => $this->terminalLocation->id,
                'format' => 'pdf',
            ]))
            ->assertForbidden();
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function allowedRolesProvider(): array
    {
        return [
            'superadmin' => ['superadmin'],
            'admin_cfs' => ['admin_cfs'],
            'admin_ict' => ['admin_ict'],
        ];
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function forbiddenRolesProvider(): array
    {
        return [
            'organizer_cfs' => ['organizer_cfs'],
            'organizer_ict' => ['organizer_ict'],
            'ifs_manager' => ['ifs_manager'],
            'manager' => ['manager'],
            'user' => ['user'],
        ];
    }
}
