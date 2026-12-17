<?php

namespace Tests\Feature;

use App\Models\Inventory\Asset;
use App\Models\Inventory\Lot;
use App\Models\Inventory\AssetDeletionApproval;
use App\Models\Inventory\AssetLifecycle;
use App\Models\User;
use App\Models\HrdEmployee;
use App\Models\HrdOrgchart;
use App\Models\Master\Location;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Unit Status / Deletion Approval Controller Feature Tests
 *
 * Verifies submission of asset condition change/deletion requests, duplicate prevention, and automated multi-action lifecycle splitting.
 */
class AssetDeletionApprovalControllerTest extends TestCase
{
    use RefreshDatabase;

    private function createManager(): User
    {
        $managerUser = User::factory()->create();
        $employee = HrdEmployee::where('employee_id', $managerUser->employee_id)->first();
        if (!$employee) {
            $orgchart = HrdOrgchart::factory()->create(['employee_id' => $managerUser->employee_id]);
            $employee = HrdEmployee::factory()->create([
                'employee_id' => $managerUser->employee_id,
                'orgchart_id' => $orgchart->id,
            ]);
        } else {
            $orgchart = HrdOrgchart::find($employee->orgchart_id);
            if ($orgchart) {
                $orgchart->update(['employee_id' => $managerUser->employee_id]);
            }
        }
        return $managerUser;
    }

    private function createUnit()
    {
        $location = Location::factory()->create();
        $lot = Lot::factory()->create(['location_id' => $location->id]);
        
        $tipeCode = $lot->barang->subcategory->code ?? 'SUB';
        $organizerCode = $lot->organizer->name ?? 'ORG';
        $combination = "{$tipeCode}-{$organizerCode}-PTRE";
        $yy = $lot->purchase_grant_date ? $lot->purchase_grant_date->format('y') : date('y');
        $unitNumber = "00001-{$combination}-{$yy}";
        if (strlen($unitNumber) > 25) {
            $unitNumber = substr($unitNumber, 0, 25);
        }

        return Asset::create([
            'number' => $unitNumber,
            'lot_id' => $lot->id,
            'location_id' => $location->id,
            'active_status' => 'aktif', 'status' => 'tersedia',
            'condition' => 'bagus',
            'type' => 'lt',
            'classification' => 'aset',
            'price' => $lot->unit_price,
            'image_url' => 'inventory/lots/placeholder.jpg',
        ]);
    }

    public function test_can_store_unit_status_approval_request(): void
    {
        $user = User::factory()->create();
        $unit = $this->createUnit();

        $response = $this->actingAs($user)->post(route('smart.inventory.asset-deletion-approvals.store'), [
            'asset_id' => $unit->id,
            'proposed_condition' => 'rusak_total',
            'admin_note' => 'Butuh penggantian unit',
            'memo_file' => \Illuminate\Http\UploadedFile::fake()->create('memo.pdf', 100),
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success', __('requests.unit_status_change_submitted'));

        $this->assertDatabaseHas('asset_deletion_approvals', [
            'asset_id' => $unit->id,
            'requester_id' => $user->id,
            'proposed_condition' => 'rusak_total',
            'previous_condition' => 'bagus',
            'previous_status' => 'tersedia',
            'decision' => 'pending',
            'admin_note' => 'Butuh penggantian unit',
        ]);

        $unit->refresh();
        $this->assertEquals('tersedia', $unit->status);
        $this->assertEquals('pending_dm', $unit->approval_status);
        $this->assertEquals('rusak_total', $unit->condition);
    }

    public function test_cannot_store_duplicate_pending_request(): void
    {
        $user = User::factory()->create();
        $unit = $this->createUnit();

        AssetDeletionApproval::create([
            'asset_id' => $unit->id,
            'requester_id' => $user->id,
            'proposed_condition' => 'rusak_total',
            'previous_condition' => 'bagus',
            'previous_status' => 'tersedia',
            'decision' => 'pending',
            'requested_at' => now(),
            'memo_url' => 'memos/placeholder.pdf',
            'lost_doc_url' => null,
        ]);

        $response = $this->actingAs($user)->post(route('smart.inventory.asset-deletion-approvals.store'), [
            'asset_id' => $unit->id,
            'proposed_condition' => 'hilang',
            'memo_file' => \Illuminate\Http\UploadedFile::fake()->create('memo.pdf', 100),
            'lost_doc_file' => \Illuminate\Http\UploadedFile::fake()->create('lost.pdf', 100),
        ]);

        $response->assertSessionHasErrors(['asset_id']);
        $this->assertEquals(1, AssetDeletionApproval::count());
    }

    public function test_storing_unit_with_status_rusak_creates_pending_approval(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $lot = Lot::factory()->create();
        $location = \App\Models\Master\Location::factory()->create();
        $file = \Illuminate\Http\UploadedFile::fake()->image('unit.jpg');

        $tipeCode = $lot->barang->subcategory->code ?? 'SUB';
        $organizerCode = $lot->organizer->name ?? 'ORG';
        $combination = "{$tipeCode}-{$organizerCode}-PTRE";
        $yy = $lot->purchase_grant_date ? $lot->purchase_grant_date->format('y') : date('y');
        $unitNumber = "00099-{$combination}-{$yy}";
        if (strlen($unitNumber) > 25) {
            $unitNumber = substr($unitNumber, 0, 25);
        }

        $response = $this->actingAs($user)->post(route('smart.inventory.assets.store'), [
            'number' => $unitNumber,
            'lot_id' => $lot->id,
            'location_id' => $location->id,
            'status' => 'tersedia',
            'condition' => 'rusak_total',
            'admin_note' => 'Kerusakan fisik parah',
            'type' => 'lt',
            'classification' => 'aset',
            'is_non_owned' => false,
            'price' => 50000,
            'image_url' => $file,
            'use_lot_image' => false,
            'memo_file' => \Illuminate\Http\UploadedFile::fake()->create('memo.pdf', 100),
            'is_non_owned' => false,
            'qc_pass' => false,
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();
        
        $unit = Asset::where('lot_id', $lot->id)->firstOrFail();
        $this->assertEquals('tersedia', $unit->status);
        $this->assertEquals('pending_dm', $unit->approval_status);
        $this->assertEquals('rusak_total', $unit->condition);

        $this->assertDatabaseHas('asset_deletion_approvals', [
            'asset_id' => $unit->id,
            'requester_id' => $user->id,
            'proposed_condition' => 'rusak_total',
            'previous_condition' => 'bagus',
            'previous_status' => 'tersedia',
            'decision' => 'pending',
            'approver_id' => null,
            'admin_note' => 'Kerusakan fisik parah',
        ]);
    }

    public function test_updating_unit_with_status_rusak_creates_pending_approval(): void
    {
        $user = User::factory()->create();
        $unit = $this->createUnit();

        $response = $this->actingAs($user)->put(route('smart.inventory.assets.update', $unit), [
            'number' => $unit->number,
            'lot_id' => $unit->lot_id,
            'location_id' => $unit->location_id,
            'status' => 'tersedia',
            'condition' => 'rusak_total',
            'admin_note' => 'Unit rusak terbakar',
            'type' => 'lt',
            'classification' => 'aset',
            'price' => $unit->price,
            'memo_file' => \Illuminate\Http\UploadedFile::fake()->create('memo.pdf', 100),
        ]);

        $response->assertRedirect();
        
        $unit->refresh();
        $this->assertEquals('tersedia', $unit->status);
        $this->assertEquals('pending_dm', $unit->approval_status);
        $this->assertEquals('rusak_total', $unit->condition);

        $this->assertDatabaseHas('asset_deletion_approvals', [
            'asset_id' => $unit->id,
            'requester_id' => $user->id,
            'proposed_condition' => 'rusak_total',
            'previous_condition' => 'bagus',
            'previous_status' => 'tersedia',
            'decision' => 'pending',
            'approver_id' => null,
            'admin_note' => 'Unit rusak terbakar',
        ]);
    }

    public function test_multi_action_update_splits_audit_trail_entries(): void
    {
        $unit = $this->createUnit();
        $newLocation = \App\Models\Master\Location::factory()->create();

        $unit->update([
            'status' => 'dipinjam_st',
            'condition' => 'rusak',
            'location_id' => $newLocation->id,
        ]);

        $lifecycles = AssetLifecycle::where('asset_id', $unit->id)
            ->where('action_type', '!=', 'registrasi')
            ->get();

        $this->assertCount(3, $lifecycles);

        $actionTypes = $lifecycles->pluck('action_type')->toArray();
        $this->assertContains('perubahan_status', $actionTypes);
        $this->assertContains('perubahan_kondisi', $actionTypes);
        $this->assertContains('pemindahan', $actionTypes);
    }

    public function test_deletion_approval_resource_resolves_asset_specification(): void
    {
        $admin = User::factory()->create();
        $manager = $this->createManager();
        $role = \App\Models\Auth\Role::firstOrCreate(['name' => 'ifs_manager'], ['label' => 'IFS Manager']);
        $permission = \App\Models\Auth\Permission::firstOrCreate(
            ['name' => 'inventory.status_approval.decide'],
            ['label' => 'Approve or Reject Unit Status Changes', 'group' => 'inventory']
        );
        $role->permissions()->syncWithoutDetaching([$permission->id]);
        $manager->assignRole($role);
        $manager->refresh();

        $compCategory = \App\Models\Master\Category::factory()->create(['code' => 'COMP', 'name' => 'Computer']);
        $compType = \App\Models\Master\Type::factory()->create(['category_id' => $compCategory->id, 'name' => 'PC Desktop']);
        $model = \App\Models\Inventory\Model::factory()->create([
            'type_id' => $compType->id,
            'name' => 'OptiPlex 7090',
            'specification' => null,
        ]);
        $lot = Lot::factory()->create(['model_id' => $model->id]);
        $asset = Asset::factory()->create([
            'lot_id' => $lot->id,
            'status' => 'rusak',
            'approval_status' => 'pending_dm',
            'specification' => 'Intel i9-13900 64GB RAM 2TB NVMe',
        ]);

        $approval = AssetDeletionApproval::create([
            'asset_id' => $asset->id,
            'requester_id' => $admin->id,
            'decision' => 'pending',
            'previous_status' => 'tersedia',
            'proposed_status' => 'rusak',
            'previous_condition' => 'bagus',
            'proposed_condition' => 'rusak',
            'requested_at' => now(),
        ]);

        $response = $this->actingAs($manager)->get(route('smart.approve-deletion'));

        $response->assertOk();
        $response->assertInertia(fn (\Inertia\Testing\AssertableInertia $page) => $page
            ->component('Smart/Manager/PendingDeletionApprovals')
            ->where('approvals.0.id', $approval->id)
            ->where('approvals.0.specification', 'Intel i9-13900 64GB RAM 2TB NVMe')
            ->where('approvals.0.asset_details.specification', 'Intel i9-13900 64GB RAM 2TB NVMe')
        );
    }
}
