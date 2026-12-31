<?php

namespace Tests\Feature\Admin\DataExport;

use App\Models\Inventory\Asset;
use App\Models\Inventory\Lot;
use App\Models\Inventory\Model as InventoryModel;
use App\Models\Master\Brand;
use App\Models\Master\Category;
use App\Models\Master\Location;
use App\Models\Master\Organizer;
use App\Models\Master\Type;
use App\Models\Master\Uom;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use Tests\TestCase;

class NonConsumableByLocationExportTest extends TestCase
{
    use RefreshDatabase;

    private User $adminUser;
    private Location $building;
    private Location $floor;
    private Location $roomA;
    private Location $roomB;
    private Organizer $organizerIct;
    private Organizer $organizerCfs;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleAndPermissionSeeder::class);

        $this->adminUser = User::factory()->create();
        $this->adminUser->syncRoles(['admin_cfs']);

        $this->building = Location::create(['name' => 'Graha RE 1', 'is_active' => true]);
        $this->floor = Location::create(['name' => 'Lantai 2', 'parent_id' => $this->building->id, 'is_active' => true]);
        $this->roomA = Location::create(['name' => 'Ruang Server', 'parent_id' => $this->floor->id, 'is_active' => true]);
        $this->roomB = Location::create(['name' => 'Ruang Arsip', 'parent_id' => $this->floor->id, 'is_active' => true]);

        $this->organizerIct = Organizer::firstOrCreate(['name' => 'ICT']);
        $this->organizerCfs = Organizer::firstOrCreate(['name' => 'CFS']);

        $category = Category::firstOrCreate(['code' => 'COMP'], ['name' => 'Computer']);
        $brand = Brand::firstOrCreate(['name' => 'Lenovo']);
        $uom = Uom::firstOrCreate(['name' => 'Unit']);

        $nonConsumableType = Type::create([
            'category_id' => $category->id,
            'code' => 'LPT',
            'name' => 'Laptop',
            'is_consumable' => false,
        ]);

        $consumableType = Type::create([
            'category_id' => $category->id,
            'code' => 'ATK',
            'name' => 'Toner',
            'is_consumable' => true,
        ]);

        $laptopModel = InventoryModel::create([
            'number' => 'MOD-LPT-001',
            'type_id' => $nonConsumableType->id,
            'brand_id' => $brand->id,
            'uom_id' => $uom->id,
            'name' => 'ThinkPad T14',
        ]);

        $tonerModel = InventoryModel::create([
            'number' => 'MOD-TNR-001',
            'type_id' => $consumableType->id,
            'brand_id' => $brand->id,
            'uom_id' => $uom->id,
            'name' => 'Black Toner',
        ]);

        $lotIct = Lot::create([
            'number' => 'LOT-ICT-001',
            'model_id' => $laptopModel->id,
            'organizer_id' => $this->organizerIct->id,
            'purchase_grant_date' => now()->toDateString(),
            'initial_quantity' => 5,
            'current_quantity' => 5,
        ]);

        $lotCfs = Lot::create([
            'number' => 'LOT-CFS-001',
            'model_id' => $laptopModel->id,
            'organizer_id' => $this->organizerCfs->id,
            'purchase_grant_date' => now()->toDateString(),
            'initial_quantity' => 5,
            'current_quantity' => 5,
        ]);

        $lotConsumable = Lot::create([
            'number' => 'LOT-CONS-001',
            'model_id' => $tonerModel->id,
            'organizer_id' => $this->organizerIct->id,
            'purchase_grant_date' => now()->toDateString(),
            'initial_quantity' => 10,
            'current_quantity' => 10,
        ]);

        Asset::withoutLifecycleLogging(function () use ($lotIct, $lotCfs, $lotConsumable) {
            // Active ICT asset in Room A (INCLUDED)
            Asset::create([
                'number' => 'AST-0001',
                'lot_id' => $lotIct->id,
                'location_id' => $this->roomA->id,
                'active_status' => 'aktif',
                'status' => 'tersedia',
                'condition' => 'bagus',
            ]);

            // Active CFS asset in Room A (INCLUDED when no organizer filter, EXCLUDED when ICT filter)
            Asset::create([
                'number' => 'AST-0002',
                'lot_id' => $lotCfs->id,
                'location_id' => $this->roomA->id,
                'active_status' => 'aktif',
                'status' => 'di_assign_lt',
                'condition' => 'bagus',
            ]);

            // Inactive asset in Room A (EXCLUDED)
            Asset::create([
                'number' => 'AST-0003',
                'lot_id' => $lotIct->id,
                'location_id' => $this->roomA->id,
                'active_status' => 'tidak_aktif',
                'status' => 'dihapus',
                'condition' => 'rusak_total',
            ]);

            // Belum aktif asset in Room A (EXCLUDED)
            Asset::create([
                'number' => 'AST-0004',
                'lot_id' => $lotIct->id,
                'location_id' => $this->roomA->id,
                'active_status' => 'belum_aktif',
                'status' => 'tersedia',
                'condition' => 'bagus',
            ]);

            // Active asset in Room B (EXCLUDED when filtering Room A)
            Asset::create([
                'number' => 'AST-0005',
                'lot_id' => $lotIct->id,
                'location_id' => $this->roomB->id,
                'active_status' => 'aktif',
                'status' => 'tersedia',
                'condition' => 'bagus',
            ]);

            // Consumable asset row in Room A (EXCLUDED)
            Asset::create([
                'number' => 'AST-0006',
                'lot_id' => $lotConsumable->id,
                'location_id' => $this->roomA->id,
                'active_status' => 'aktif',
                'status' => 'tersedia',
                'condition' => 'bagus',
            ]);
        });
    }

    public function test_rejects_missing_or_non_terminal_location(): void
    {
        $this->actingAs($this->adminUser)
            ->getJson(route('smart.data-export.non-consumables-by-location.preview'))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['location_id']);

        $this->actingAs($this->adminUser)
            ->getJson(route('smart.data-export.non-consumables-by-location.preview', [
                'location_id' => $this->building->id,
            ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['location_id']);

        $this->actingAs($this->adminUser)
            ->getJson(route('smart.data-export.non-consumables-by-location.preview', [
                'location_id' => $this->floor->id,
            ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['location_id']);
    }

    public function test_preview_returns_only_active_non_consumable_assets_for_terminal_location_and_optional_organizer(): void
    {
        // Without organizer filter: returns AST-0001 and AST-0002
        $response = $this->actingAs($this->adminUser)
            ->getJson(route('smart.data-export.non-consumables-by-location.preview', [
                'location_id' => $this->roomA->id,
            ]))
            ->assertOk()
            ->assertJsonPath('total_count', 2)
            ->assertJsonPath('header.subtitle_room', 'Ruang Server')
            ->assertJsonPath('header.subtitle_location', 'Graha RE 1 - Lantai 2');

        $numbers = array_column($response->json('preview_rows'), 'number');
        $this->assertSame(['AST-0001', 'AST-0002'], $numbers);

        // With organizer filter (ICT): returns only AST-0001
        $filtered = $this->actingAs($this->adminUser)
            ->getJson(route('smart.data-export.non-consumables-by-location.preview', [
                'location_id' => $this->roomA->id,
                'organizer_id' => $this->organizerIct->id,
            ]))
            ->assertOk()
            ->assertJsonPath('total_count', 1);

        $this->assertSame(['AST-0001'], array_column($filtered->json('preview_rows'), 'number'));
        $this->assertSame('Computer: Laptop', $filtered->json('preview_rows.0.category'));
        $this->assertSame('Ruang Server', $filtered->json('preview_rows.0.location'));
        $this->assertSame('Aktif', $filtered->json('preview_rows.0.status'));
    }

    public function test_downloads_valid_styled_xlsx_without_showing_organizer_filter(): void
    {
        $response = $this->actingAs($this->adminUser)
            ->get(route('smart.data-export.non-consumables-by-location.download', [
                'location_id' => $this->roomA->id,
                'organizer_id' => $this->organizerIct->id,
                'format' => 'xlsx',
            ]))
            ->assertOk();

        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $response->headers->get('Content-Type')
        );

        $tmpFile = tempnam(sys_get_temp_dir(), 'smart_export_') . '.xlsx';
        file_put_contents($tmpFile, $response->streamedContent());

        try {
            $spreadsheet = IOFactory::load($tmpFile);
            $sheet = $spreadsheet->getActiveSheet();

            $this->assertSame(PageSetup::PAPERSIZE_A4, $sheet->getPageSetup()->getPaperSize());
            $this->assertSame(PageSetup::ORIENTATION_LANDSCAPE, $sheet->getPageSetup()->getOrientation());
            $this->assertTrue($sheet->getPageSetup()->getFitToPage());
            $this->assertTrue($sheet->getPageSetup()->getHorizontalCentered());
            $this->assertSame('A1:G7', $sheet->getPageSetup()->getPrintArea());
            $this->assertFalse($sheet->getPrintGridlines());
            $this->assertStringContainsString('Halaman &P dari &N', $sheet->getHeaderFooter()->getOddFooter());

            $this->assertSame('DAFTAR ASSET & INVENTARIS PT REKAYASA ENGINEERING', $sheet->getCell('A1')->getValue());
            $this->assertSame('Ruang Server', $sheet->getCell('A2')->getValue());
            $this->assertSame('Graha RE 1 - Lantai 2', $sheet->getCell('A3')->getValue());
            $this->assertStringContainsString('Periode Januari', (string) $sheet->getCell('A4')->getValue());

            // Row 5 is spacer, Row 6 is table header
            $this->assertSame(['No', 'Nomor Aset', 'Nama', 'Merek', 'Kategori', 'Lokasi', 'Status'], [
                $sheet->getCell('A6')->getValue(),
                $sheet->getCell('B6')->getValue(),
                $sheet->getCell('C6')->getValue(),
                $sheet->getCell('D6')->getValue(),
                $sheet->getCell('E6')->getValue(),
                $sheet->getCell('F6')->getValue(),
                $sheet->getCell('G6')->getValue(),
            ]);

            // Row 7 is the single matching ICT active asset
            $this->assertEquals(1, $sheet->getCell('A7')->getValue());
            $this->assertSame('AST-0001', $sheet->getCell('B7')->getValue());
            $this->assertSame('ThinkPad T14', $sheet->getCell('C7')->getValue());
            $this->assertSame('Lenovo', $sheet->getCell('D7')->getValue());
            $this->assertSame('Computer: Laptop', $sheet->getCell('E7')->getValue());
            $this->assertSame('Ruang Server', $sheet->getCell('F7')->getValue());
            $this->assertSame('Aktif', $sheet->getCell('G7')->getValue());
            $this->assertNull($sheet->getCell('B8')->getValue());

            // Ensure organizer name is NOT leaked anywhere in the exported sheet
            $allValues = json_encode($sheet->toArray());
            $this->assertStringNotContainsString('ICT', (string) $allValues);
        } finally {
            @unlink($tmpFile);
        }
    }

    public function test_downloads_valid_a4_landscape_pdf_without_showing_organizer_filter(): void
    {
        $response = $this->actingAs($this->adminUser)
            ->get(route('smart.data-export.non-consumables-by-location.download', [
                'location_id' => $this->roomA->id,
                'organizer_id' => $this->organizerIct->id,
                'format' => 'pdf',
            ]))
            ->assertOk();

        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $content = $response->getContent();
        $this->assertIsString($content);
        $this->assertStringStartsWith('%PDF-', $content);

        // Also assert rendered Blade HTML matches layout and omits organizer
        $report = app(\App\Services\Export\NonConsumableByLocationReportService::class)
            ->buildReport($this->roomA->id, $this->organizerIct->id);
        $html = view('exports.non-consumable-by-location', $report)->render();

        $this->assertStringContainsString('size: A4 landscape;', $html);
        $this->assertStringContainsString('DAFTAR ASSET &amp; INVENTARIS PT REKAYASA ENGINEERING', $html);
        $this->assertStringContainsString('Ruang Server', $html);
        $this->assertStringContainsString('Graha RE 1 - Lantai 2', $html);
        $this->assertStringContainsString('AST-0001', $html);
        $this->assertStringNotContainsString('AST-0002', $html);
        $this->assertStringNotContainsString('ICT', $html);
    }
}
