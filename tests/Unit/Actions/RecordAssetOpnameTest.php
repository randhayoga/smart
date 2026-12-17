<?php

namespace Tests\Unit\Actions;

use App\Actions\Inventory\RecordAssetOpname;
use App\Models\HrdOrgchart;
use App\Models\Inventory\Asset;
use App\Models\Inventory\AssetLifecycle;
use App\Models\Inventory\AssetLocationAssignment;
use App\Models\Inventory\AssetOpname;
use App\Models\Inventory\Lot;
use App\Models\Inventory\Model as InventoryModel;
use App\Models\Master\Category;
use App\Models\Master\Location;
use App\Models\Master\Organizer;
use App\Models\Master\Type;
use App\Models\Request\Request as SmartRequest;
use App\Models\Request\RequestFulfillment;
use App\Models\Request\RequestHandover;
use App\Models\Request\RequestItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * Unit tests for RecordAssetOpname covering physical updates, LT swaps, invalid assignments, and guardrails.
 */
class RecordAssetOpnameTest extends TestCase
{
    use RefreshDatabase;

    private RecordAssetOpname $action;
    private User $auditor;
    private User $userA;
    private User $userB;
    private Location $warehouse;
    private Location $floor3;
    private Organizer $organizer;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Notification::fake();

        $this->action = app(RecordAssetOpname::class);

        $org = HrdOrgchart::create([
            'org_code' => 'ORG-OP',
            'org_name' => 'Operations',
        ]);

        $this->auditor = User::factory()->create(['employee_name' => 'Admin Auditor', 'active' => 1, 'orgchart_id' => $org->id]);
        $this->userA = User::factory()->create(['employee_name' => 'Employee A', 'active' => 1, 'orgchart_id' => $org->id]);
        $this->userB = User::factory()->create(['employee_name' => 'Employee B', 'active' => 1, 'orgchart_id' => $org->id]);

        $this->warehouse = Location::factory()->create(['name' => 'Gudang Pusat']);
        $this->floor3 = Location::factory()->create(['name' => 'Lantai 3']);
        $this->organizer = Organizer::factory()->create(['name' => 'CFS']);
    }

    private function createAsset(bool $allowDirectTransfer = true, string $status = 'tersedia', string $borrowingType = 'lt', ?string $catCode = null): Asset
    {
        $category = Category::factory()->create([
            'code' => $catCode ?? ($allowDirectTransfer ? 'FUR' : 'COMP'),
        ]);
        $type = Type::factory()->create(['category_id' => $category->id, 'is_consumable' => false]);
        $model = InventoryModel::factory()->create(['type_id' => $type->id]);
        $lot = Lot::factory()->create(['model_id' => $model->id, 'organizer_id' => $this->organizer->id]);

        return Asset::factory()->create([
            'lot_id' => $lot->id,
            'location_id' => $this->warehouse->id,
            'active_status' => 'aktif',
            'status' => $status,
            'condition' => 'bagus',
            'borrowing_type' => $borrowingType,
        ]);
    }

    private function createActiveLtAssignment(Asset $asset, User $holder, string $reqNum = '112026-0001'): RequestFulfillment
    {
        $req = SmartRequest::create([
            'request_number' => $reqNum,
            'user_id' => $holder->id,
            'approver_id' => $this->auditor->id,
            'utilization' => 'corporate',
            'org_id' => $holder->orgchart_id,
            'status' => 'borrow',
            'origin' => SmartRequest::ORIGIN_MANUAL,
            'form_url' => 'request_forms/dummy.pdf',
        ]);

        $item = RequestItem::create([
            'request_id' => $req->id,
            'type_id' => $asset->lot->model->type_id,
            'model_id' => $asset->lot->model_id,
            'quantity_requested' => 1,
            'start_date' => now()->subDays(10),
            'end_date' => null,
            'status' => 'fulfilled',
        ]);

        $handover = RequestHandover::create([
            'request_id' => $req->id,
            'method' => 'pickup',
            'scheduled_date' => now()->subDays(10),
            'location' => 'Gudang Pusat',
            'user_confirmed_at' => now()->subDays(10),
            'auto_confirmed' => true,
        ]);

        return RequestFulfillment::create([
            'request_item_id' => $item->id,
            'asset_id' => $asset->id,
            'handover_id' => $handover->id,
            'quantity_fulfilled' => 1,
            'assigned_at' => now()->subDays(10),
        ]);
    }

    public function test_records_match_opname_and_logs_stock_opname_lifecycle(): void
    {
        $asset = $this->createAsset(true, 'tersedia');

        $opname = $this->action->execute($asset, [
            'location_id' => $this->warehouse->id,
            'condition' => 'bagus',
            'assignment_action' => 'match',
            'note' => 'Sesuai kondisi gudang',
        ], $this->auditor);

        $this->assertEquals(AssetOpname::OUTCOME_MATCH, $opname->outcome);
        $this->assertEquals(AssetOpname::RESOLUTION_DONE, $opname->resolution_status);

        $latestLifecycle = AssetLifecycle::where('asset_id', $asset->id)->latest('id')->first();
        $this->assertNotNull($latestLifecycle);
        $this->assertEquals('stock_opname', $latestLifecycle->action_type);
        $this->assertEquals('Hasil opname: sesuai.', $latestLifecycle->note);
        $this->assertNull($latestLifecycle->end_date);
    }

    public function test_updates_physical_fields_including_ditandai_rusak_total(): void
    {
        $asset = $this->createAsset(true, 'tersedia');

        $opname = $this->action->execute($asset, [
            'location_id' => $this->floor3->id,
            'condition' => 'ditandai_rusak_total',
            'assignment_action' => 'match',
            'note' => 'Roda patah parah',
        ], $this->auditor);

        $asset->refresh();
        $this->assertEquals(AssetOpname::OUTCOME_PHYSICAL_UPDATE, $opname->outcome);
        $this->assertEquals($this->floor3->id, $asset->location_id);
        $this->assertEquals('ditandai_rusak_total', $asset->condition);

        $latestLifecycle = AssetLifecycle::where('asset_id', $asset->id)->latest('id')->first();
        $this->assertNotNull($latestLifecycle);
        $this->assertEquals('stock_opname', $latestLifecycle->action_type);
        $this->assertEquals('Hasil opname: perbedaan kondisi, lokasi.', $latestLifecycle->note);

        // Verify detailed Asset::updating logs are unsuppressed
        $actionTypes = AssetLifecycle::where('asset_id', $asset->id)->pluck('action_type')->all();
        $this->assertContains('perubahan_kondisi', $actionTypes);
        $this->assertNotContains('quality_control', $actionTypes);
        $this->assertContains('pemindahan', $actionTypes);
    }

    public function test_blocks_rusak_total_or_hilang_condition_during_opname(): void
    {
        $asset = $this->createAsset(true, 'tersedia');

        $this->expectException(ValidationException::class);

        $this->action->execute($asset, [
            'location_id' => $this->warehouse->id,
            'condition' => 'rusak_total',
            'assignment_action' => 'match',
        ], $this->auditor);
    }

    public function test_blocks_holder_transfer_on_short_term_borrowing(): void
    {
        $asset = $this->createAsset(true, 'dipinjam_st', 'st');

        $this->expectException(ValidationException::class);

        $this->action->execute($asset, [
            'location_id' => $this->floor3->id,
            'condition' => 'bagus',
            'assignment_action' => 'transfer',
            'observed_holder_id' => $this->userB->id,
        ], $this->auditor);
    }

    public function test_flags_tersedia_asset_held_by_user_as_assignment_tidak_valid(): void
    {
        $asset = $this->createAsset(true, 'tersedia');

        $opname = $this->action->execute($asset, [
            'location_id' => $this->floor3->id,
            'condition' => 'bagus',
            'assignment_action' => 'invalid_assignment',
            'observed_holder_id' => $this->userB->id,
            'note' => 'Dipakai tanpa pengajuan resmi',
        ], $this->auditor);

        $asset->refresh();
        $this->assertEquals(Asset::STATUS_INVALID_ASSIGNMENT, $asset->status);
        $this->assertEquals(AssetOpname::OUTCOME_INVALID_ASSIGNMENT, $opname->outcome);
        $this->assertEquals(AssetOpname::RESOLUTION_FOLLOW_UP, $opname->resolution_status);
        $this->assertEquals($this->userB->id, $opname->observed_holder_id);

        $lifecycles = AssetLifecycle::where('asset_id', $asset->id)->orderBy('id')->get();
        $invalidLifecycle = $lifecycles->firstWhere('action_type', 'assignment_tak_valid');
        $this->assertNotNull($invalidLifecycle);
        $this->assertEquals($this->auditor->id, $invalidLifecycle->actor_id);
        $this->assertEquals(
            "Assignment ke {$this->userB->employee_name} ({$this->userB->employee_id}) ditemukan tidak valid saat stock opname. Periksa dan tentukan apakah assignment akan disahkan atau dibatalkan.",
            $invalidLifecycle->note
        );
        $this->assertEquals('stock_opname', $lifecycles->last()?->action_type);

        Notification::assertNothingSent();
        Mail::assertNothingSent();
    }

    public function test_resolves_unrecorded_return_on_lt_asset_immediately_without_notifications(): void
    {
        $asset = $this->createAsset(true, 'di_assign_lt');
        $fulfillment = $this->createActiveLtAssignment($asset, $this->userA);

        $opname = $this->action->execute($asset, [
            'location_id' => $this->warehouse->id,
            'condition' => 'bagus',
            'assignment_action' => 'unrecorded_return',
            'note' => 'Sudah dikembalikan di gudang',
        ], $this->auditor);

        $asset->refresh();
        $fulfillment->refresh();
        $this->assertEquals('tersedia', $asset->status);
        $this->assertNotNull($fulfillment->return_id);
        $this->assertEquals('opname', $fulfillment->return->method);
        $this->assertEquals($this->auditor->id, $fulfillment->return->admin_id);
        $this->assertNull($fulfillment->return->proof_url);
        $this->assertEquals('success', $fulfillment->requestItem->request->status);
        $this->assertEquals(AssetOpname::OUTCOME_UNRECORDED_RETURN, $opname->outcome);
        $this->assertEquals(AssetOpname::RESOLUTION_DONE, $opname->resolution_status);

        Notification::assertNothingSent();
        Mail::assertNothingSent();
    }

    public function test_executes_direct_transfer_for_low_risk_category_with_different_models(): void
    {
        $category = Category::factory()->create(['code' => 'FUR']);
        $type = Type::factory()->create(['category_id' => $category->id, 'is_consumable' => false]);
        $modelA = InventoryModel::factory()->create(['type_id' => $type->id, 'name' => 'Kursi Model A']);
        $modelB = InventoryModel::factory()->create(['type_id' => $type->id, 'name' => 'Kursi Model B']);
        $lotA = Lot::factory()->create(['model_id' => $modelA->id, 'organizer_id' => $this->organizer->id]);
        $lotB = Lot::factory()->create(['model_id' => $modelB->id, 'organizer_id' => $this->organizer->id]);

        $assetA = Asset::factory()->create([
            'lot_id' => $lotA->id,
            'location_id' => $this->floor3->id,
            'active_status' => 'aktif',
            'status' => 'di_assign_lt',
            'condition' => 'bagus',
        ]);
        $assetB = Asset::factory()->create([
            'lot_id' => $lotB->id,
            'location_id' => $this->floor3->id,
            'active_status' => 'aktif',
            'status' => 'di_assign_lt',
            'condition' => 'bagus',
        ]);

        $fulfillmentA = $this->createActiveLtAssignment($assetA, $this->userA, '112026-0001');
        $fulfillmentB = $this->createActiveLtAssignment($assetB, $this->userB, '112026-0002');

        // Scan 1: assetA (modelA) found with User B
        $opname1 = $this->action->execute($assetA, [
            'location_id' => $this->floor3->id,
            'condition' => 'bagus',
            'assignment_action' => 'transfer',
            'observed_holder_id' => $this->userB->id,
        ], $this->auditor);

        // Scan 2: assetB (modelB) found with User A
        $opname2 = $this->action->execute($assetB, [
            'location_id' => $this->floor3->id,
            'condition' => 'bagus',
            'assignment_action' => 'transfer',
            'observed_holder_id' => $this->userA->id,
        ], $this->auditor);

        $fulfillmentA->refresh();
        $fulfillmentB->refresh();
        $this->assertNull($fulfillmentA->return_id);
        $this->assertNotNull($fulfillmentA->opname_transfer_from_at);
        $this->assertNull($fulfillmentB->return_id);
        $this->assertNotNull($fulfillmentB->opname_transfer_from_at);

        $newReqB = SmartRequest::find($opname1->to_request_id);
        $newReqA = SmartRequest::find($opname2->to_request_id);
        $this->assertNotNull($newReqB);
        $this->assertNotNull($newReqA);
        $this->assertDatabaseMissing('request_handovers', ['request_id' => $newReqB->id]);
        $this->assertDatabaseMissing('request_handovers', ['request_id' => $newReqA->id]);
        $newFulfillmentB = RequestFulfillment::whereHas('requestItem', fn ($q) => $q->where('request_id', $newReqB->id))->firstOrFail();
        $this->assertNull($newFulfillmentB->handover_id);
        $this->assertNotNull($newFulfillmentB->opname_transfer_to_at);
        $this->assertEquals(SmartRequest::ORIGIN_OPNAME_TRANSFER, $newReqB->origin);
        $this->assertEquals($this->userB->id, $newReqB->user_id);
        $this->assertEquals($modelA->id, $newReqB->items()->first()->model_id);
        $this->assertEquals($this->userA->id, $newReqA->user_id);
        $this->assertEquals($modelB->id, $newReqA->items()->first()->model_id);
        $this->assertTrue($newReqB->isAdminCompletable());
    }

    public function test_executes_direct_transfer_for_comp_category_without_dm_approval(): void
    {
        $asset = $this->createAsset(false, 'di_assign_lt', 'lt', 'COMP');
        $fulfillment = $this->createActiveLtAssignment($asset, $this->userA);

        $opname = $this->action->execute($asset, [
            'location_id' => $this->floor3->id,
            'condition' => 'bagus',
            'assignment_action' => 'transfer',
            'observed_holder_id' => $this->userB->id,
            'note' => 'Laptop pindah tangan tanpa memo',
        ], $this->auditor);

        $asset->refresh();
        $fulfillment->refresh();

        $this->assertEquals('di_assign_lt', $asset->status);
        $this->assertNull($asset->approval_status);
        $this->assertNull($fulfillment->return_id);
        $this->assertNotNull($fulfillment->opname_transfer_from_at);
        $this->assertEquals(AssetOpname::OUTCOME_DIRECT_TRANSFER, $opname->outcome);
        $this->assertEquals(AssetOpname::RESOLUTION_DONE, $opname->resolution_status);
        $this->assertEquals($this->userB->id, $opname->observed_holder_id);
        $this->assertNotNull($opname->to_request_id);

        $lifecycles = AssetLifecycle::where('asset_id', $asset->id)->orderBy('id')->get();
        $this->assertFalse($lifecycles->contains('action_type', 'Transfer Opname'));

        $assignmentLifecycle = $lifecycles->firstWhere('action_type', 'assignment');
        $this->assertNotNull($assignmentLifecycle);
        $this->assertStringContainsString('Transfer Assignment (LT)', $assignmentLifecycle->note);

        $latestLifecycle = $lifecycles->last();
        $this->assertNotNull($latestLifecycle);
        $this->assertEquals('stock_opname', $latestLifecycle->action_type);
        $this->assertEquals('Hasil opname: perbedaan lokasi, assignment.', $latestLifecycle->note);
    }

    public function test_updates_location_pic_directly_for_location_assigned_lt_asset(): void
    {
        $asset = $this->createAsset(false, 'di_assign_lt');
        $asset->update([
            'is_assigned_to_location' => true,
            'location_pic_id' => $this->userA->id,
        ]);

        $opname = $this->action->execute($asset, [
            'location_id' => $this->floor3->id,
            'condition' => 'bagus',
            'assignment_action' => 'location_pic_update',
            'location_pic_id' => $this->userB->id,
            'is_assigned_to_location' => true,
        ], $this->auditor);

        $asset->refresh();
        $this->assertEquals($this->userB->id, $asset->location_pic_id);
        $this->assertEquals($this->warehouse->id, $asset->location_id);
        $this->assertEquals(AssetOpname::RESOLUTION_DONE, $opname->resolution_status);
        $this->assertTrue(
            AssetLocationAssignment::where('asset_id', $asset->id)
                ->where('pic_user_id', $this->userB->id)
                ->whereNull('unassigned_at')
                ->exists()
        );
    }

    public function test_assigns_tersedia_asset_to_location_and_ignores_qc_during_opname(): void
    {
        $asset = $this->createAsset(true, 'tersedia');

        $opname = $this->action->execute($asset, [
            'location_id' => $this->floor3->id,
            'condition' => 'bagus',
            'qc_pass' => true,
            'assignment_action' => 'assign_to_location',
            'location_pic_id' => $this->userA->id,
        ], $this->auditor);

        $asset->refresh();
        $this->assertEquals('di_assign_lt', $asset->status);
        $this->assertTrue((bool) $asset->is_assigned_to_location);
        $this->assertEquals($this->userA->id, $asset->location_pic_id);
        $this->assertEquals($this->floor3->id, $asset->location_id);
        $this->assertNull($asset->qc_pass);
        $this->assertNull($asset->last_qc);
        $this->assertEquals('di_assign_lt', $opname->observed_status);
        $this->assertEquals(AssetOpname::RESOLUTION_DONE, $opname->resolution_status);
    }

    public function test_transfers_user_lt_asset_to_location_assignment_immediately(): void
    {
        $asset = $this->createAsset(false, 'di_assign_lt', 'lt', 'COMP');
        $fulfillment = $this->createActiveLtAssignment($asset, $this->userA);

        $opname = $this->action->execute($asset, [
            'location_id' => $this->floor3->id,
            'condition' => 'bagus',
            'assignment_action' => 'transfer_to_location',
            'location_pic_id' => $this->userB->id,
        ], $this->auditor);

        $asset->refresh();
        $fulfillment->refresh();
        $this->assertNotNull($fulfillment->return_id);
        $this->assertEquals('di_assign_lt', $asset->status);
        $this->assertTrue((bool) $asset->is_assigned_to_location);
        $this->assertEquals($this->userB->id, $asset->location_pic_id);
        $this->assertEquals($this->floor3->id, $asset->location_id);
        $this->assertEquals(AssetOpname::OUTCOME_DIRECT_TRANSFER, $opname->outcome);
        $this->assertEquals(AssetOpname::RESOLUTION_DONE, $opname->resolution_status);

        $activeBorrowing = $asset->active_borrowing;
        $this->assertIsArray($activeBorrowing);
        $this->assertEquals($this->userB->id, $activeBorrowing['user_id']);
        $this->assertEquals($this->userB->employee_name, $activeBorrowing['user_name']);
        $this->assertNull($activeBorrowing['request_id']);
        $this->assertTrue($activeBorrowing['is_location_assignment']);

        $lifecycles = AssetLifecycle::where('asset_id', $asset->id)->orderBy('id')->get();
        $assignmentLifecycle = $lifecycles->where('action_type', 'assignment')->last();
        $this->assertNotNull($assignmentLifecycle);
        $this->assertStringStartsWith('Transfer hasil Stock Opname dan di-assign ke lokasi ', $assignmentLifecycle->note);
        $this->assertStringContainsString("dengan PIC {$this->userB->employee_name}", $assignmentLifecycle->note);

        $latestLifecycle = $lifecycles->last();
        $this->assertNotNull($latestLifecycle);
        $this->assertEquals('stock_opname', $latestLifecycle->action_type);
        $this->assertEquals('Hasil opname: perbedaan lokasi, assignment.', $latestLifecycle->note);
    }

    public function test_transfers_location_assigned_asset_to_another_location(): void
    {
        $asset = $this->createAsset(false, 'di_assign_lt');
        $asset->update([
            'location_id' => $this->warehouse->id,
            'is_assigned_to_location' => true,
            'location_pic_id' => $this->userA->id,
        ]);

        $opname = $this->action->execute($asset, [
            'location_id' => $this->floor3->id,
            'condition' => 'bagus',
            'assignment_action' => 'transfer_to_another_location',
            'location_pic_id' => $this->userB->id,
        ], $this->auditor);

        $asset->refresh();
        $this->assertEquals($this->floor3->id, $asset->location_id);
        $this->assertEquals($this->userB->id, $asset->location_pic_id);
        $this->assertTrue((bool) $asset->is_assigned_to_location);
        $this->assertEquals(AssetOpname::OUTCOME_PHYSICAL_UPDATE, $opname->outcome);
        $this->assertEquals(AssetOpname::RESOLUTION_DONE, $opname->resolution_status);

        $latestLifecycle = AssetLifecycle::where('asset_id', $asset->id)->latest('id')->first();
        $this->assertNotNull($latestLifecycle);
        $this->assertEquals('stock_opname', $latestLifecycle->action_type);
        $this->assertEquals('Hasil opname: perbedaan lokasi, assignment.', $latestLifecycle->note);
    }

    public function test_rejects_opname_on_software_asset(): void
    {
        $softAsset = $this->createAsset(false, 'tersedia', 'lt', 'SOFT');

        $this->expectException(ValidationException::class);

        $this->action->execute($softAsset, [
            'condition' => 'bagus',
            'assignment_action' => 'match',
        ], $this->auditor);
    }
}
