<?php

namespace Tests\Feature\Admin\StockManagement;

use App\Models\Inventory\Asset;
use App\Models\Inventory\Lot;
use App\Models\Inventory\Model as InventoryModel;
use App\Models\Inventory\PreventiveMaintenanceChecklistItem;
use App\Models\Inventory\PreventiveMaintenanceSchedule;
use App\Models\Master\Brand;
use App\Models\Master\Category;
use App\Models\Master\Organizer;
use App\Models\Master\Type;
use App\Models\Master\Uom;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssetPreventiveMaintenanceScheduleSuggestionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_deduplicated_sibling_templates_and_checklist_labels_for_same_type(): void
    {
        $this->seed(RoleAndPermissionSeeder::class);
        $admin = User::factory()->create();
        $admin->syncRoles(['admin_cfs']);

        $organizer = Organizer::firstOrCreate(['name' => 'CFS']);
        $category = Category::firstOrCreate(['code' => 'ELEC'], ['name' => 'Electronic']);
        $brand = Brand::firstOrCreate(['name' => 'Daikin']);
        $uom = Uom::firstOrCreate(['name' => 'Unit']);

        $type = Type::create([
            'category_id' => $category->id,
            'code' => 'AC-SP',
            'name' => 'AC Split',
            'is_consumable' => false,
        ]);

        $model = InventoryModel::create([
            'number' => 'MOD-AC-01',
            'type_id' => $type->id,
            'brand_id' => $brand->id,
            'uom_id' => $uom->id,
            'name' => 'Daikin 1 PK',
        ]);

        $lot = Lot::create([
            'number' => 'LOT-AC-01',
            'model_id' => $model->id,
            'organizer_id' => $organizer->id,
            'purchase_grant_date' => now()->toDateString(),
            'initial_quantity' => 3,
            'current_quantity' => 3,
        ]);

        [$targetAsset, $sibling1, $sibling2] = Asset::withoutLifecycleLogging(function () use ($lot) {
            return [
                Asset::create(['number' => 'AC-01', 'lot_id' => $lot->id, 'active_status' => 'aktif', 'status' => 'tersedia', 'condition' => 'bagus']),
                Asset::create(['number' => 'AC-02', 'lot_id' => $lot->id, 'active_status' => 'aktif', 'status' => 'tersedia', 'condition' => 'bagus']),
                Asset::create(['number' => 'AC-03', 'lot_id' => $lot->id, 'active_status' => 'aktif', 'status' => 'tersedia', 'condition' => 'bagus']),
            ];
        });

        // Type-level monthly schedule (should NOT appear as copyable template, but its checklist label SHOULD appear in autocomplete)
        $typeSched = PreventiveMaintenanceSchedule::create([
            'type_id' => $type->id,
            'interval_value' => 1,
            'interval_unit' => 'month',
            'due_day' => 10,
            'instruction' => 'Servis bulanan',
            'is_active' => true,
        ]);
        PreventiveMaintenanceChecklistItem::create([
            'schedule_id' => $typeSched->id,
            'label' => 'Filter Udara',
            'sort_order' => 0,
            'is_active' => true,
        ]);

        // Sibling 1 & Sibling 2 both have identical weekly schedule (varying only in case/whitespace -> deduplicated with asset_count = 2)
        $sib1Sched = PreventiveMaintenanceSchedule::create([
            'asset_id' => $sibling1->id,
            'interval_value' => 1,
            'interval_unit' => 'week',
            'instruction' => 'Cek Suhu Server',
            'reminder_days_before' => 1,
            'is_active' => true,
        ]);
        PreventiveMaintenanceChecklistItem::create([
            'schedule_id' => $sib1Sched->id,
            'label' => 'Cek Suhu',
            'sort_order' => 0,
            'is_active' => true,
        ]);

        $sib2Sched = PreventiveMaintenanceSchedule::create([
            'asset_id' => $sibling2->id,
            'interval_value' => 1,
            'interval_unit' => 'week',
            'instruction' => '  cek suhu server ',
            'reminder_days_before' => 1,
            'is_active' => true,
        ]);
        PreventiveMaintenanceChecklistItem::create([
            'schedule_id' => $sib2Sched->id,
            'label' => 'cek suhu',
            'sort_order' => 0,
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)
            ->getJson(route('smart.inventory.assets.preventive-maintenance-schedules.suggestions', $targetAsset))
            ->assertOk();

        $templates = $response->json('templates');
        $this->assertCount(1, $templates);
        $this->assertSame(1, $templates[0]['interval_value']);
        $this->assertSame('week', $templates[0]['interval_unit']);
        $this->assertSame(2, $templates[0]['asset_count']);
        $this->assertSame(['Cek Suhu'], $templates[0]['checklist_items']);

        $labels = $response->json('checklist_labels');
        $this->assertSame(['Cek Suhu', 'Filter Udara'], $labels);
    }
}
