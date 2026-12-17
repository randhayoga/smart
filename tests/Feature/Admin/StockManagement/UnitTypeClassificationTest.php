<?php

namespace Tests\Feature\Admin\StockManagement;

use App\Models\Inventory\Barang;
use App\Models\Inventory\Lot;
use App\Models\Inventory\Unit;
use App\Models\Master\Category;
use App\Models\Master\Location;
use App\Models\Master\Organizer;
use App\Models\Master\Subcategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UnitTypeClassificationTest extends TestCase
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
        $subcategory = Subcategory::factory()->create(['category_id' => $category->id, 'code' => 'PK01', 'is_consumable' => false]);
        $barang = Barang::factory()->create(['subcategory_id' => $subcategory->id]);
        $organizer = Organizer::factory()->create(['name' => 'DIV-IT']);

        $this->lot = Lot::factory()->create([
            'barang_id' => $barang->id,
            'organizer_id' => $organizer->id,
        ]);
        $this->location = Location::factory()->create();
    }

    public function test_can_create_unit_single_with_type_and_classification(): void
    {
        $response = $this->actingAs($this->user)->post(route('smart.inventory.assets.store'), [
            'lot_id' => $this->lot->id,
            'location_id' => $this->location->id,
            'status' => 'tersedia',
            'condition' => 'bagus',
            'type' => 'lt',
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

    public function test_can_create_unit_bulk_with_type_and_classification(): void
    {
        $response = $this->actingAs($this->user)->post(route('smart.inventory.assets.bulk-store'), [
            'number' => '00001-PK01-IT-PTRE-26',
            'lot_id' => $this->lot->id,
            'location_id' => $this->location->id,
            'status' => 'tersedia',
            'condition' => 'bagus',
            'type' => 'st',
            'classification' => 'inventaris',
            'price' => 3000000,
            'use_lot_image' => '1',
            'bulk_quantity' => 2,
            'is_non_owned' => false,
            'qc_pass' => true,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $units = Unit::where('lot_id', $this->lot->id)->get();
        $this->assertCount(2, $units);
        foreach ($units as $unit) {
            $this->assertEquals('st', $unit->type);
            $this->assertEquals('inventaris', $unit->classification);
        }
    }

    public function test_can_update_unit_single_type_and_classification(): void
    {
        $unit = Unit::create([
            'number' => 'UNT-001',
            'lot_id' => $this->lot->id,
            'location_id' => $this->location->id,
            'active_status' => 'aktif', 'status' => 'tersedia',
            'condition' => 'bagus',
            'type' => 'lt',
            'classification' => 'aset',
            'price' => 1000000,
            'image_url' => 'inventory/placeholder.jpg',
        ]);

        $response = $this->actingAs($this->user)->put(route('smart.inventory.assets.update', $unit->id), [
            'number' => 'UNT-001',
            'lot_id' => $this->lot->id,
            'location_id' => $this->location->id,
            'status' => 'tersedia',
            'condition' => 'bagus',
            'type' => 'st',
            'classification' => 'inventaris',
            'price' => 1200000,
            'use_lot_image' => '1',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('assets', [
            'id' => $unit->id,
            'borrowing_type' => 'st',
            'classification' => 'inventaris',
            'status' => 'tersedia',
        ]);
    }

    public function test_bulk_update_units_preserves_original_values_when_empty(): void
    {
        $unit1 = Unit::create([
            'number' => 'UNT-BULK-01',
            'lot_id' => $this->lot->id,
            'location_id' => $this->location->id,
            'active_status' => 'aktif', 'status' => 'tersedia',
            'condition' => 'bagus',
            'type' => 'lt',
            'classification' => 'aset',
            'price' => 1000000,
            'image_url' => 'inventory/placeholder.jpg',
        ]);

        $unit2 = Unit::create([
            'number' => 'UNT-BULK-02',
            'lot_id' => $this->lot->id,
            'location_id' => $this->location->id,
            'active_status' => 'aktif', 'status' => 'tersedia',
            'condition' => 'bagus',
            'type' => 'st',
            'classification' => 'inventaris',
            'price' => 2000000,
            'image_url' => 'inventory/placeholder.jpg',
        ]);

        // Bulk update condition only, leaving type and classification empty
        $response = $this->actingAs($this->user)->post(route('smart.inventory.assets.bulk-update'), [
            'ids' => [$unit1->id, $unit2->id],
            'condition' => 'rusak',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        // Unit 1 should retain LT / Aset
        $this->assertDatabaseHas('assets', [
            'id' => $unit1->id,
            'borrowing_type' => 'lt',
            'classification' => 'aset',
            'condition' => 'rusak',
        ]);

        // Unit 2 should retain ST / Inventaris
        $this->assertDatabaseHas('assets', [
            'id' => $unit2->id,
            'borrowing_type' => 'st',
            'classification' => 'inventaris',
            'condition' => 'rusak',
        ]);
    }

    public function test_bulk_update_units_updates_type_and_classification_when_provided(): void
    {
        $unit1 = Unit::create([
            'number' => 'UNT-BULK-03',
            'lot_id' => $this->lot->id,
            'location_id' => $this->location->id,
            'active_status' => 'aktif', 'status' => 'tersedia',
            'condition' => 'bagus',
            'type' => 'lt',
            'classification' => 'aset',
            'price' => 1000000,
            'image_url' => 'inventory/placeholder.jpg',
        ]);

        $unit2 = Unit::create([
            'number' => 'UNT-BULK-04',
            'lot_id' => $this->lot->id,
            'location_id' => $this->location->id,
            'active_status' => 'aktif', 'status' => 'tersedia',
            'condition' => 'bagus',
            'type' => 'lt',
            'classification' => 'aset',
            'price' => 2000000,
            'image_url' => 'inventory/placeholder.jpg',
        ]);

        $response = $this->actingAs($this->user)->post(route('smart.inventory.assets.bulk-update'), [
            'ids' => [$unit1->id, $unit2->id],
            'type' => 'st',
            'classification' => 'inventaris',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('assets', [
            'id' => $unit1->id,
            'borrowing_type' => 'st',
            'classification' => 'inventaris',
        ]);

        $this->assertDatabaseHas('assets', [
            'id' => $unit2->id,
            'borrowing_type' => 'st',
            'classification' => 'inventaris',
        ]);
    }

    public function test_validation_rejects_invalid_type_or_classification(): void
    {
        $response = $this->actingAs($this->user)->post(route('smart.inventory.assets.store'), [
            'lot_id' => $this->lot->id,
            'location_id' => $this->location->id,
            'status' => 'tersedia',
            'condition' => 'bagus',
            'type' => 'INVALID',
            'classification' => 'INVALID_CLASSIFICATION',
            'use_lot_image' => '1',
            'is_non_owned' => false,
        ]);

        $response->assertSessionHasErrors(['type', 'classification']);
    }

    public function test_cannot_create_unit_single_without_type_and_classification(): void
    {
        $response = $this->actingAs($this->user)->post(route('smart.inventory.assets.store'), [
            'lot_id' => $this->lot->id,
            'location_id' => $this->location->id,
            'status' => 'tersedia',
            'condition' => 'bagus',
            'type' => null,
            'classification' => null,
            'price' => 7500000,
            'use_lot_image' => '1',
            'is_non_owned' => false,
        ]);

        $response->assertSessionHasErrors(['type', 'classification']);
    }

    public function test_cannot_update_unit_single_without_type_and_classification(): void
    {
        $unit = Unit::create([
            'number' => 'UNT-REQ-001',
            'lot_id' => $this->lot->id,
            'location_id' => $this->location->id,
            'active_status' => 'aktif', 'status' => 'tersedia',
            'condition' => 'bagus',
            'type' => 'lt',
            'classification' => 'aset',
            'price' => 1000000,
            'image_url' => 'inventory/placeholder.jpg',
        ]);

        $response = $this->actingAs($this->user)->put(route('smart.inventory.assets.update', $unit->id), [
            'number' => 'UNT-REQ-001',
            'lot_id' => $this->lot->id,
            'location_id' => $this->location->id,
            'status' => 'tersedia',
            'condition' => 'bagus',
            'type' => null,
            'classification' => null,
            'price' => 1200000,
            'use_lot_image' => '1',
        ]);

        $response->assertSessionHasErrors(['type', 'classification']);
    }

    public function test_cannot_bulk_create_units_without_type_and_classification(): void
    {
        $response = $this->actingAs($this->user)->post(route('smart.inventory.assets.bulk-store'), [
            'number' => '00001-PK01-IT-PTRE-26',
            'lot_id' => $this->lot->id,
            'location_id' => $this->location->id,
            'status' => 'tersedia',
            'condition' => 'bagus',
            'type' => null,
            'classification' => null,
            'price' => 7500000,
            'use_lot_image' => '1',
            'bulk_quantity' => 2,
            'is_non_owned' => false,
            'qc_pass' => true,
        ]);

        $response->assertSessionHasErrors(['type', 'classification']);
    }

    public function test_bulk_create_units_saves_provided_type_and_classification(): void
    {
        $response = $this->actingAs($this->user)->post(route('smart.inventory.assets.bulk-store'), [
            'number' => '00001-PK01-IT-PTRE-26',
            'lot_id' => $this->lot->id,
            'location_id' => $this->location->id,
            'status' => 'tersedia',
            'condition' => 'bagus',
            'type' => 'lt',
            'classification' => 'inventaris',
            'price' => 7500000,
            'use_lot_image' => '1',
            'bulk_quantity' => 2,
            'is_non_owned' => false,
            'qc_pass' => true,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $units = Unit::where('lot_id', $this->lot->id)->get();
        $this->assertCount(2, $units);
        foreach ($units as $unit) {
            $this->assertEquals('lt', $unit->type);
            $this->assertEquals('inventaris', $unit->classification);
        }
    }
}
