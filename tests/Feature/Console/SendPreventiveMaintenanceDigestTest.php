<?php

namespace Tests\Feature\Console;

use App\Mail\PreventiveMaintenanceDigestMail;
use App\Models\Auth\Permission;
use App\Models\Auth\Role;
use App\Models\Inventory\Asset;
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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SendPreventiveMaintenanceDigestTest extends TestCase
{
    use RefreshDatabase;

    private Role $organizerCfsRole;
    private Role $adminCfsRole;
    private Permission $notifyPermission;
    private User $organizerUser;
    private User $adminUser;
    private PreventiveMaintenanceSchedule $schedule;
    private Lot $cfsLot;

    protected function setUp(): void
    {
        parent::setUp();

        $this->notifyPermission = Permission::firstOrCreate(
            ['name' => 'inventory.preventive_maintenance.notify'],
            ['label' => 'Receive Preventive Maintenance Digest Reminders', 'group' => 'inventory']
        );

        $this->organizerCfsRole = Role::firstOrCreate(['name' => 'organizer_cfs'], ['label' => 'Organizer CFS']);
        $this->organizerCfsRole->permissions()->syncWithoutDetaching([$this->notifyPermission->id]);

        $this->adminCfsRole = Role::firstOrCreate(['name' => 'admin_cfs'], ['label' => 'Admin CFS']);

        $this->organizerUser = User::factory()->create([
            'employee_id' => '500001',
            'employee_name' => 'Org CFS User',
            'email' => 'org-cfs@example.com',
            'active' => 1,
        ]);
        $this->organizerUser->assignRole('organizer_cfs');

        $this->adminUser = User::factory()->create([
            'employee_id' => '500002',
            'employee_name' => 'Admin CFS User',
            'email' => 'admin-cfs@example.com',
            'active' => 1,
        ]);
        $this->adminUser->assignRole('admin_cfs');

        $cfs = Organizer::firstOrCreate(['name' => 'CFS']);
        $category = Category::firstOrCreate(['code' => 'ELEC'], ['name' => 'Electronic']);
        $type = Type::create([
            'category_id' => $category->id,
            'code' => 'ELEC-PDGR',
            'name' => 'PDGR',
            'is_consumable' => false,
        ]);
        $brand = Brand::firstOrCreate(['name' => 'APC']);
        $uom = Uom::firstOrCreate(['name' => 'Unit']);

        $this->schedule = PreventiveMaintenanceSchedule::create([
            'type_id' => $type->id,
            'interval_unit' => 'month',
            'interval_value' => 1,
            'due_day' => 10,
            'reminder_days_before' => 3,
            'is_active' => true,
        ]);

        $model = InventoryModel::create([
            'number' => 'MDL-DIG-01',
            'name' => 'PDGR Digest',
            'type_id' => $type->id,
            'brand_id' => $brand->id,
            'uom_id' => $uom->id,
        ]);
        $this->cfsLot = Lot::create([
            'number' => 'LOT-DIG-01',
            'model_id' => $model->id,
            'organizer_id' => $cfs->id,
            'purchase_grant_date' => now(),
        ]);
    }

    public function test_digest_sends_to_organizer_with_eligible_statuses_skips_paused_and_respects_permission(): void
    {
        Mail::fake();

        $dueAsset = Asset::create([
            'number' => 'AST-DIG-01',
            'lot_id' => $this->cfsLot->id,
            'active_status' => 'aktif',
            'status' => 'di_assign_lt',
            'condition' => 'bagus',
        ]);
        $brokenAsset = Asset::create([
            'number' => 'AST-DIG-02',
            'lot_id' => $this->cfsLot->id,
            'active_status' => 'aktif',
            'status' => 'tersedia',
            'condition' => 'rusak',
        ]);
        $inactiveAsset = Asset::create([
            'number' => 'AST-DIG-03',
            'lot_id' => $this->cfsLot->id,
            'active_status' => 'tidak_aktif',
            'status' => 'dihapus',
            'condition' => 'bagus',
        ]);

        // Set all 3 overdue
        AssetPreventiveMaintenanceStatus::whereIn('asset_id', [$dueAsset->id, $brokenAsset->id, $inactiveAsset->id])
            ->update(['next_due_at' => now()->subDay()]);

        $this->artisan('preventive-maintenance:send-digest')->assertSuccessful();

        // Organizer receives 1 email containing ONLY dueAsset; Admin does not
        Mail::assertQueued(PreventiveMaintenanceDigestMail::class, function (PreventiveMaintenanceDigestMail $mail) {
            return $mail->hasTo('org-cfs@example.com')
                && count($mail->overdueItems) === 1
                && $mail->overdueItems[0]['asset_number'] === 'AST-DIG-01';
        });
        Mail::assertNotQueued(PreventiveMaintenanceDigestMail::class, fn ($m) => $m->hasTo('admin-cfs@example.com'));

        // Re-running on the same day is idempotent (last_reminded_at prevents duplicate mail)
        Mail::fake();
        $this->artisan('preventive-maintenance:send-digest')->assertSuccessful();
        Mail::assertNothingQueued();

        // Superadmin grants notification permission to admin_cfs for future-proofing
        $this->adminCfsRole->permissions()->syncWithoutDetaching([$this->notifyPermission->id]);
        AssetPreventiveMaintenanceStatus::where('asset_id', $dueAsset->id)->update(['last_reminded_at' => null]);

        Mail::fake();
        $this->artisan('preventive-maintenance:send-digest')->assertSuccessful();
        Mail::assertQueued(PreventiveMaintenanceDigestMail::class, fn ($m) => $m->hasTo('admin-cfs@example.com'));
    }
}
