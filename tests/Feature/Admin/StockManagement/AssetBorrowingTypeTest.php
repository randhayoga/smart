<?php

namespace Tests\Feature\Admin\StockManagement;

use App\Models\Inventory\Model;
use App\Models\Inventory\Lot;
use App\Models\Inventory\Asset;
use App\Models\Master\Category;
use App\Models\Master\Location;
use App\Models\Master\Organizer;
use App\Models\Master\Type;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AssetBorrowingTypeTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Lot $lot;
    private Location $location;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Mail::fake();

        $this->user = User::factory()->create();

        $category = Category::factory()->create(['name' => 'Perangkat Kantor']);
        $type = Type::factory()->create(['category_id' => $category->id, 'code' => 'PK01', 'is_consumable' => false]);
        $model = Model::factory()->create(['type_id' => $type->id]);
        $organizer = Organizer::factory()->create(['name' => 'DIV-IT']);

        $imagePath = Storage::disk('local')->putFile('inventory', UploadedFile::fake()->image('lot.jpg'));
        $this->lot = Lot::factory()->create([
            'model_id' => $model->id,
            'organizer_id' => $organizer->id,
        ]);
        $this->location = Location::factory()->create();
    }

    public function test_can_create_asset_single_with_borrowing_type_and_classification(): void
    {
        $response = $this->actingAs($this->user)->post(route('smart.inventory.assets.store'), [
            'lot_id' => $this->lot->id,
            'location_id' => $this->location->id,
            'status' => 'tersedia',
            'condition' => 'bagus',
            'borrowing_type' => 'lt',
            'classification' => 'aset',
            'price' => 7500000,
            'use_lot_image' => '1',
            'is_non_owned' => false,
            'qc_pass' => true,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('assets', [
            'lot_id' => $this->lot->id,
            'borrowing_type' => 'lt',
            'classification' => 'aset',
            'status' => 'belum_diverifikasi',
            'condition' => 'bagus',
        ]);
    }

    public function test_can_create_asset_bulk_with_borrowing_type_and_classification(): void
    {
        $response = $this->actingAs($this->user)->post(route('smart.inventory.assets.bulk-store'), [
            'number' => '00001-PK01-IT-PTRE-26',
            'lot_id' => $this->lot->id,
            'location_id' => $this->location->id,
            'status' => 'tersedia',
            'condition' => 'bagus',
            'borrowing_type' => 'st',
            'classification' => 'inventaris',
            'price' => 3000000,
            'use_lot_image' => '1',
            'bulk_quantity' => 2,
            'is_non_owned' => false,
            'qc_pass' => true,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $assets = Asset::where('lot_id', $this->lot->id)->get();
        $this->assertCount(2, $assets);
        foreach ($assets as $asset) {
            $this->assertEquals('st', $asset->borrowing_type);
            $this->assertEquals('inventaris', $asset->classification);
        }
    }

    public function test_can_update_asset_single_borrowing_type_and_classification(): void
    {
        $asset = Asset::create([
            'number' => 'UNT-001',
            'lot_id' => $this->lot->id,
            'location_id' => $this->location->id,
            'active_status' => 'aktif', 'status' => 'tersedia',
            'condition' => 'bagus',
            'borrowing_type' => 'lt',
            'classification' => 'aset',
            'price' => 1000000,
            'image_url' => 'inventory/placeholder.jpg',
        ]);

        $response = $this->actingAs($this->user)->put(route('smart.inventory.assets.update', $asset->id), [
            'number' => 'UNT-001',
            'lot_id' => $this->lot->id,
            'location_id' => $this->location->id,
            'status' => 'tersedia',
            'condition' => 'bagus',
            'borrowing_type' => 'st',
            'classification' => 'inventaris',
            'price' => 1200000,
            'use_lot_image' => '1',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('assets', [
            'id' => $asset->id,
            'borrowing_type' => 'st',
            'classification' => 'inventaris',
            'status' => 'tersedia',
        ]);
    }

    public function test_bulk_update_assets_preserves_original_values_when_empty(): void
    {
        $asset1 = Asset::create([
            'number' => 'UNT-BULK-01',
            'lot_id' => $this->lot->id,
            'location_id' => $this->location->id,
            'active_status' => 'aktif', 'status' => 'tersedia',
            'condition' => 'bagus',
            'borrowing_type' => 'lt',
            'classification' => 'aset',
            'price' => 1000000,
            'image_url' => 'inventory/placeholder.jpg',
        ]);

        $asset2 = Asset::create([
            'number' => 'UNT-BULK-02',
            'lot_id' => $this->lot->id,
            'location_id' => $this->location->id,
            'active_status' => 'aktif', 'status' => 'tersedia',
            'condition' => 'bagus',
            'borrowing_type' => 'st',
            'classification' => 'inventaris',
            'price' => 2000000,
            'image_url' => 'inventory/placeholder.jpg',
        ]);

        $response = $this->actingAs($this->user)->post(route('smart.inventory.assets.bulk-update'), [
            'ids' => [$asset1->id, $asset2->id],
            'condition' => 'rusak',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('assets', [
            'id' => $asset1->id,
            'borrowing_type' => 'lt',
            'classification' => 'aset',
            'condition' => 'rusak',
        ]);

        $this->assertDatabaseHas('assets', [
            'id' => $asset2->id,
            'borrowing_type' => 'st',
            'classification' => 'inventaris',
            'condition' => 'rusak',
        ]);
    }

    public function test_persists_burden_and_project_id_on_single_and_bulk_create_and_update(): void
    {
        // 1. Single create with Project burden
        $response = $this->actingAs($this->user)->post(route('smart.inventory.assets.store'), [
            'lot_id' => $this->lot->id,
            'location_id' => $this->location->id,
            'condition' => 'bagus',
            'borrowing_type' => 'lt',
            'classification' => 'aset',
            'burden' => 'project',
            'project_id' => 42,
            'is_non_owned' => false,
            'qc_pass' => true,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('assets', [
            'lot_id' => $this->lot->id,
            'burden' => 'project',
            'project_id' => 42,
        ]);

        // 2. Bulk create without number input and with Corporate burden
        $bulkResponse = $this->actingAs($this->user)->post(route('smart.inventory.assets.bulk-store'), [
            'lot_id' => $this->lot->id,
            'location_id' => $this->location->id,
            'condition' => 'bagus',
            'borrowing_type' => 'st',
            'classification' => 'inventaris',
            'burden' => 'corporate',
            'bulk_quantity' => 2,
            'is_non_owned' => false,
            'qc_pass' => true,
        ]);

        $bulkResponse->assertRedirect();
        $assets = Asset::where('lot_id', $this->lot->id)->orderBy('id')->get();
        $this->assertCount(3, $assets);
        $this->assertEquals('corporate', $assets[1]->burden);
        $this->assertNull($assets[1]->project_id);

        // 3. Single update switching from Project to Corporate clears project_id
        $firstAsset = $assets[0];
        $updateResponse = $this->actingAs($this->user)->put(route('smart.inventory.assets.update', $firstAsset->id), [
            'number' => $firstAsset->number,
            'lot_id' => $this->lot->id,
            'location_id' => $this->location->id,
            'status' => $firstAsset->status,
            'condition' => 'bagus',
            'borrowing_type' => 'lt',
            'classification' => 'aset',
            'burden' => 'corporate',
        ]);
        $updateResponse->assertRedirect();
        $this->assertDatabaseHas('assets', [
            'id' => $firstAsset->id,
            'burden' => 'corporate',
            'project_id' => null,
        ]);

        // 4. Bulk update setting burden to Project and project_id
        $bulkUpdateResponse = $this->actingAs($this->user)->post(route('smart.inventory.assets.bulk-update'), [
            'ids' => [$assets[1]->id, $assets[2]->id],
            'burden' => 'project',
            'project_id' => 99,
        ]);
        $bulkUpdateResponse->assertRedirect();
        $this->assertDatabaseHas('assets', [
            'id' => $assets[1]->id,
            'burden' => 'project',
            'project_id' => 99,
        ]);
        $this->assertDatabaseHas('assets', [
            'id' => $assets[2]->id,
            'burden' => 'project',
            'project_id' => 99,
        ]);
    }

    public function test_cannot_update_borrowing_type_if_status_is_borrowed_or_assigned(): void
    {
        $borrowedAsset = Asset::create([
            'number' => 'UNT-BRW-01',
            'lot_id' => $this->lot->id,
            'location_id' => $this->location->id,
            'active_status' => 'aktif', 'status' => 'dipinjam_st',
            'condition' => 'bagus',
            'borrowing_type' => 'st',
            'classification' => 'aset',
            'price' => 5000000,
        ]);

        $response = $this->actingAs($this->user)->put(route('smart.inventory.assets.update', $borrowedAsset->id), [
            'lot_id' => $this->lot->id,
            'location_id' => $this->location->id,
            'status' => 'dipinjam_st',
            'condition' => 'bagus',
            'borrowing_type' => 'lt',
            'classification' => 'aset',
        ]);

        $response->assertSessionHasErrors(['borrowing_type']);
        $this->assertEquals('st', $borrowedAsset->fresh()->borrowing_type);

        $assignedAsset = Asset::create([
            'number' => 'UNT-ASN-01',
            'lot_id' => $this->lot->id,
            'location_id' => $this->location->id,
            'active_status' => 'aktif', 'status' => 'di_assign_lt',
            'condition' => 'bagus',
            'borrowing_type' => 'lt',
            'classification' => 'aset',
            'price' => 5000000,
        ]);

        $responseBulk = $this->actingAs($this->user)->post(route('smart.inventory.assets.bulk-update'), [
            'ids' => [$assignedAsset->id],
            'borrowing_type' => 'st',
        ]);

        $responseBulk->assertSessionHasErrors(['borrowing_type']);
        $this->assertEquals('lt', $assignedAsset->fresh()->borrowing_type);
    }
}
