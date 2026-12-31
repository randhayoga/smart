<?php

namespace Tests\Feature\Admin\DataExport;

use App\Models\Inventory\Asset;
use App\Models\Inventory\AssetPreventiveMaintenance;
use App\Models\Inventory\AssetPreventiveMaintenanceItem;
use App\Models\Inventory\Lot;
use App\Models\Inventory\Model as InventoryModel;
use App\Models\Inventory\PreventiveMaintenanceChecklistItem;
use App\Models\Inventory\PreventiveMaintenanceSchedule;
use App\Models\Master\Brand;
use App\Models\Master\Category;
use App\Models\Master\Location;
use App\Models\Master\Organizer;
use App\Models\Master\Type;
use App\Models\Master\Uom;
use App\Models\User;
use App\Services\Export\PreventiveMaintenanceExportReportService;
use Carbon\Carbon;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PreventiveMaintenanceExportTest extends TestCase
{
    use RefreshDatabase;

    private User $adminUser;
    private Type $acType;
    private Asset $asset;
    private PreventiveMaintenanceSchedule $dailySchedule;
    private PreventiveMaintenanceChecklistItem $dailyItem;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleAndPermissionSeeder::class);

        $this->adminUser = User::factory()->create(['employee_name' => 'Admin Audit']);
        $this->adminUser->syncRoles(['admin_cfs']);

        $building = Location::create(['name' => 'Graha RE 1', 'is_active' => true]);
        $floor = Location::create(['name' => 'Lantai 1', 'parent_id' => $building->id, 'is_active' => true]);
        $room = Location::create(['name' => 'Ruang Panel', 'parent_id' => $floor->id, 'is_active' => true]);

        $organizer = Organizer::firstOrCreate(['name' => 'CFS']);
        $category = Category::firstOrCreate(['code' => 'ELEC'], ['name' => 'Electronic']);
        $brand = Brand::firstOrCreate(['name' => 'Schneider']);
        $uom = Uom::firstOrCreate(['name' => 'Unit']);

        $this->acType = Type::create([
            'category_id' => $category->id,
            'code' => 'PNL',
            'name' => 'Panel Listrik',
            'is_consumable' => false,
        ]);

        $model = InventoryModel::create([
            'number' => 'MOD-PNL-01',
            'type_id' => $this->acType->id,
            'brand_id' => $brand->id,
            'uom_id' => $uom->id,
            'name' => 'MDB 400V',
            'specification' => '3 Phase',
        ]);

        $lot = Lot::create([
            'number' => 'LOT-PNL-01',
            'model_id' => $model->id,
            'organizer_id' => $organizer->id,
            'purchase_grant_date' => now()->toDateString(),
            'initial_quantity' => 2,
            'current_quantity' => 2,
        ]);

        $this->asset = Asset::withoutLifecycleLogging(fn () => Asset::create([
            'number' => 'PNL-0001',
            'lot_id' => $lot->id,
            'location_id' => $room->id,
            'active_status' => 'aktif',
            'status' => 'tersedia',
            'condition' => 'bagus',
        ]));

        $this->dailySchedule = PreventiveMaintenanceSchedule::create([
            'type_id' => $this->acType->id,
            'interval_value' => 3,
            'interval_unit' => 'day',
            'instruction' => 'Pengecekan tegangan panel',
            'is_active' => true,
        ]);

        $this->dailyItem = PreventiveMaintenanceChecklistItem::create([
            'schedule_id' => $this->dailySchedule->id,
            'label' => 'Tegangan R-S-T',
            'sort_order' => 0,
            'is_active' => true,
        ]);

        $year = (int) now()->year;
        $exec1 = AssetPreventiveMaintenance::create([
            'asset_id' => $this->asset->id,
            'schedule_id' => $this->dailySchedule->id,
            'performed_by' => $this->adminUser->id,
            'performed_at' => sprintf('%04d-01-03 08:00:00', $year),
            'result' => 'not_ok',
            'note' => 'Tegangan drop',
        ]);
        AssetPreventiveMaintenanceItem::create([
            'preventive_maintenance_id' => $exec1->id,
            'checklist_item_id' => $this->dailyItem->id,
            'result' => 'not_ok',
        ]);

        $exec2 = AssetPreventiveMaintenance::create([
            'asset_id' => $this->asset->id,
            'schedule_id' => $this->dailySchedule->id,
            'performed_by' => $this->adminUser->id,
            'performed_at' => sprintf('%04d-01-03 15:00:00', $year),
            'result' => 'ok',
        ]);
        AssetPreventiveMaintenanceItem::create([
            'preventive_maintenance_id' => $exec2->id,
            'checklist_item_id' => $this->dailyItem->id,
            'result' => 'ok',
        ]);
    }

    #[DataProvider('forbiddenRolesProvider')]
    public function test_forbidden_roles_cannot_download_preventive_maintenance_export(string $roleName): void
    {
        $user = User::factory()->create();
        $user->syncRoles([$roleName]);

        $this->actingAs($user)
            ->get(route('smart.data-export.preventive-maintenance.download', [
                'type_id' => $this->acType->id,
                'interval_value' => 3,
                'interval_unit' => 'day',
                'year' => now()->year,
                'month' => 1,
                'format' => 'xlsx',
            ]))
            ->assertForbidden();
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

    public function test_validates_year_range_month_requirement_and_existing_schedule(): void
    {
        $currentYear = (int) now()->year;

        // Year older than previous year rejected
        $this->actingAs($this->adminUser)
            ->getJson(route('smart.data-export.preventive-maintenance.download', [
                'type_id' => $this->acType->id,
                'interval_value' => 3,
                'interval_unit' => 'day',
                'year' => $currentYear - 2,
                'month' => 1,
                'format' => 'xlsx',
            ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['year']);

        // Missing month for daily schedule rejected
        $this->actingAs($this->adminUser)
            ->getJson(route('smart.data-export.preventive-maintenance.download', [
                'type_id' => $this->acType->id,
                'interval_value' => 3,
                'interval_unit' => 'day',
                'year' => $currentYear,
                'format' => 'xlsx',
            ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['month']);

        // Unconfigured interval (1 day instead of 3 day) rejected
        $this->actingAs($this->adminUser)
            ->getJson(route('smart.data-export.preventive-maintenance.download', [
                'type_id' => $this->acType->id,
                'interval_value' => 1,
                'interval_unit' => 'day',
                'year' => $currentYear,
                'month' => 1,
                'format' => 'xlsx',
            ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['interval_value']);
    }

    public function test_downloads_styled_a4_landscape_xlsx_with_repeat_columns_and_remediation_note(): void
    {
        $year = (int) now()->year;
        $response = $this->actingAs($this->adminUser)
            ->get(route('smart.data-export.preventive-maintenance.download', [
                'type_id' => $this->acType->id,
                'interval_value' => 3,
                'interval_unit' => 'day',
                'year' => $year,
                'month' => 1,
                'format' => 'xlsx',
            ]))
            ->assertOk();

        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $response->headers->get('Content-Type')
        );

        $tmpFile = tempnam(sys_get_temp_dir(), 'pm_export_') . '.xlsx';
        file_put_contents($tmpFile, $response->streamedContent());

        try {
            $spreadsheet = IOFactory::load($tmpFile);
            $sheet = $spreadsheet->getActiveSheet();

            $this->assertSame(PageSetup::PAPERSIZE_A4, $sheet->getPageSetup()->getPaperSize());
            $this->assertSame(PageSetup::ORIENTATION_LANDSCAPE, $sheet->getPageSetup()->getOrientation());
            $this->assertTrue($sheet->getPageSetup()->getFitToPage());
            $this->assertTrue($sheet->getPageSetup()->getHorizontalCentered());
            $this->assertFalse($sheet->getPrintGridlines());
            $this->assertStringContainsString('Halaman &P dari &N', $sheet->getHeaderFooter()->getOddFooter());
            $this->assertSame(['A', 'H'], $sheet->getPageSetup()->getColumnsToRepeatAtLeft());
            // 3-day interval in Jan (31 days) -> ceil(31/3) = 11 time cols -> fits 1 page wide
            $this->assertSame(1, $sheet->getPageSetup()->getFitToWidth());
            $this->assertNotEmpty($sheet->getPageSetup()->getPrintArea());

            $this->assertSame('Checklist Maintenance per 3 Hari Electronic Panel Listrik', $sheet->getCell('A1')->getValue());
            $this->assertSame('Pekerjaan: Pengecekan tegangan panel', $sheet->getCell('A2')->getValue());
            $this->assertSame('Jadwal: Setiap 3 Hari', $sheet->getCell('A3')->getValue());
            $this->assertSame('Bulan: Januari', $sheet->getCell('A4')->getValue());
            $this->assertSame("Tahun: {$year}", $sheet->getCell('A5')->getValue());
            $this->assertSame('Checklist Maintenance per 3 Hari', $sheet->getCell('I6')->getValue());

            // 11 slots (cols I..S), performer is col T; Day 3 falls in slot 1 (col I), revised to OK (green 92D050)
            $this->assertSame('11', $sheet->getCell('S7')->getValue());
            $this->assertSame('OK', $sheet->getCell('I8')->getValue());
            $this->assertSame('92D050', $sheet->getStyle('I8')->getFill()->getStartColor()->getRGB());
            $this->assertSame('Admin Audit', $sheet->getCell('T8')->getValue());

            // Row 9 = Detail Maintenance, Row 10 = Catatan
            $this->assertSame('Detail Maintenance', $sheet->getCell('A9')->getValue());
            $expectedDate = sprintf('03/01/%04d', $year);
            $this->assertStringContainsString(
                "PNL-0001 pada hari 3 : Tegangan drop (Sudah diperbaiki pada {$expectedDate})",
                (string) $sheet->getCell('A10')->getValue()
            );

            // Signature block contains Dibuat Oleh & Admin Audit
            $allText = json_encode($sheet->toArray());
            $this->assertStringContainsString('Dibuat Oleh,', (string) $allText);
            $this->assertStringContainsString('Admin Audit', (string) $allText);
        } finally {
            @unlink($tmpFile);
        }
    }

    public function test_downloads_valid_a4_landscape_pdf_with_horizontal_split_for_1_day_daily_and_single_width_for_3_month(): void
    {
        $year = (int) now()->year;

        // Add a 1-day schedule (31 cols -> triggers 2-part horizontal PDF split) and 3-month schedule (4 cols)
        PreventiveMaintenanceSchedule::create([
            'type_id' => $this->acType->id,
            'interval_value' => 1,
            'interval_unit' => 'day',
            'instruction' => 'Pengecekan harian panel',
            'is_active' => true,
        ]);
        PreventiveMaintenanceSchedule::create([
            'type_id' => $this->acType->id,
            'interval_value' => 3,
            'interval_unit' => 'month',
            'due_day' => 15,
            'due_month' => 3,
            'instruction' => 'Servis triwulan panel',
            'is_active' => true,
        ]);

        // 1-day daily PDF splits horizontally into 2 sections repeating Columns A-H
        $response = $this->actingAs($this->adminUser)
            ->get(route('smart.data-export.preventive-maintenance.download', [
                'type_id' => $this->acType->id,
                'interval_value' => 1,
                'interval_unit' => 'day',
                'year' => $year,
                'month' => 1,
                'format' => 'pdf',
            ]))
            ->assertOk();

        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $content = $response->getContent();
        $this->assertIsString($content);
        $this->assertStringStartsWith('%PDF-', $content);

        $dailyReport = app(PreventiveMaintenanceExportReportService::class)
            ->buildReport($this->acType->id, 1, 'day', $year, 1, 'Admin Audit');
        $dailyHtml = view('exports.preventive-maintenance', $dailyReport)->render();

        // 31 days capped at max 5 cols/page -> 7 balanced horizontal sections (ceil(31/5)=7, 5 days each + 1)
        $this->assertStringContainsString('size: A4 landscape;', $dailyHtml);
        $this->assertStringContainsString('Bagian 1/7 (Tanggal 1–5)', $dailyHtml);
        $this->assertStringContainsString('Bagian 7/7 (Tanggal 31)', $dailyHtml);
        $this->assertSame(7, substr_count($dailyHtml, 'Lokasi (Gedung)'));
        $this->assertSame(7, substr_count($dailyHtml, 'Detail Checklist'));
        $this->assertSame(7, substr_count($dailyHtml, 'Nama<br>Petugas'));

        // 1-month (12 cols) also splits cleanly into 3 balanced sections of 4 months (zero overflow)
        PreventiveMaintenanceSchedule::create([
            'type_id' => $this->acType->id,
            'interval_value' => 1,
            'interval_unit' => 'month',
            'due_day' => 10,
            'instruction' => 'Servis bulanan panel',
            'is_active' => true,
        ]);
        $monthly1Report = app(PreventiveMaintenanceExportReportService::class)
            ->buildReport($this->acType->id, 1, 'month', $year, null, 'Admin Audit');
        $monthly1Html = view('exports.preventive-maintenance', $monthly1Report)->render();
        $this->assertStringContainsString('Bagian 1/3 (Bulan 1–4)', $monthly1Html);
        $this->assertStringContainsString('Bagian 2/3 (Bulan 5–8)', $monthly1Html);
        $this->assertStringContainsString('Bagian 3/3 (Bulan 9–12)', $monthly1Html);
        $this->assertSame(3, substr_count($monthly1Html, 'Lokasi (Gedung)'));

        // 3-month Excel produces exactly 4 time columns (12 / 3 = 4)
        $monthly3Response = $this->actingAs($this->adminUser)
            ->get(route('smart.data-export.preventive-maintenance.download', [
                'type_id' => $this->acType->id,
                'interval_value' => 3,
                'interval_unit' => 'month',
                'year' => $year,
                'format' => 'xlsx',
            ]))
            ->assertOk();

        $tmpFile = tempnam(sys_get_temp_dir(), 'pm_3m_') . '.xlsx';
        file_put_contents($tmpFile, $monthly3Response->streamedContent());
        try {
            $spreadsheet = IOFactory::load($tmpFile);
            $sheet = $spreadsheet->getActiveSheet();
            // Columns I, J, K, L = slots 1, 2, 3, 4; Column M = Nama Petugas
            $this->assertSame('Checklist Maintenance per 3 Bulan', $sheet->getCell('I5')->getValue());
            $this->assertSame(['1', '2', '3', '4'], [
                $sheet->getCell('I6')->getValue(),
                $sheet->getCell('J6')->getValue(),
                $sheet->getCell('K6')->getValue(),
                $sheet->getCell('L6')->getValue(),
            ]);
            $this->assertSame("Nama\nPetugas", $sheet->getCell('M5')->getValue());
        } finally {
            @unlink($tmpFile);
        }
    }

    public function test_rejects_future_month_and_caps_mid_year_monthly_pdf_and_xlsx(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 7, 15, 10, 0, 0));

        try {
            PreventiveMaintenanceSchedule::create([
                'type_id' => $this->acType->id,
                'interval_value' => 1,
                'interval_unit' => 'month',
                'due_day' => 10,
                'instruction' => 'Servis bulanan',
                'is_active' => true,
            ]);

            // Future month (August 2026) rejected for daily schedule
            $this->actingAs($this->adminUser)
                ->getJson(route('smart.data-export.preventive-maintenance.download', [
                    'type_id' => $this->acType->id,
                    'interval_value' => 3,
                    'interval_unit' => 'day',
                    'year' => 2026,
                    'month' => 8,
                    'format' => 'pdf',
                ]))
                ->assertStatus(422)
                ->assertJsonValidationErrors(['month']);

            // Mid-year monthly PDF splits 7 months cleanly into 4 + 3 (no Aug-Dec)
            $report = app(PreventiveMaintenanceExportReportService::class)
                ->buildReport($this->acType->id, 1, 'month', 2026, null, 'Admin Audit');
            $html = view('exports.preventive-maintenance', $report)->render();

            $this->assertStringContainsString('Bagian 1/2 (Bulan 1–4)', $html);
            $this->assertStringContainsString('Bagian 2/2 (Bulan 5–7)', $html);
            $this->assertStringNotContainsString('Bulan 9–12', $html);

            // Mid-year monthly Excel has exactly 7 month columns (I..O) and Nama Petugas in P
            $xlsxRes = $this->actingAs($this->adminUser)
                ->get(route('smart.data-export.preventive-maintenance.download', [
                    'type_id' => $this->acType->id,
                    'interval_value' => 1,
                    'interval_unit' => 'month',
                    'year' => 2026,
                    'format' => 'xlsx',
                ]))
                ->assertOk();

            $tmpFile = tempnam(sys_get_temp_dir(), 'pm_midyear_') . '.xlsx';
            file_put_contents($tmpFile, $xlsxRes->streamedContent());
            try {
                $sheet = IOFactory::load($tmpFile)->getActiveSheet();
                $this->assertSame('7', $sheet->getCell('O6')->getValue());
                $this->assertSame("Nama\nPetugas", $sheet->getCell('P5')->getValue());
                $this->assertTrue($sheet->getPageSetup()->getFitToPage());
            } finally {
                @unlink($tmpFile);
            }

            // Wide 31-day Daily Excel (Jan 2026) sets fitToWidth = 3 with explicit column breaks & repeating A:H
            PreventiveMaintenanceSchedule::create([
                'type_id' => $this->acType->id,
                'interval_value' => 1,
                'interval_unit' => 'day',
                'instruction' => 'Cek harian',
                'is_active' => true,
            ]);
            $dailyXlsxRes = $this->actingAs($this->adminUser)
                ->get(route('smart.data-export.preventive-maintenance.download', [
                    'type_id' => $this->acType->id,
                    'interval_value' => 1,
                    'interval_unit' => 'day',
                    'year' => 2026,
                    'month' => 1,
                    'format' => 'xlsx',
                ]))
                ->assertOk();

            $tmpDaily = tempnam(sys_get_temp_dir(), 'pm_daily31_') . '.xlsx';
            file_put_contents($tmpDaily, $dailyXlsxRes->streamedContent());
            try {
                $dailySheet = IOFactory::load($tmpDaily)->getActiveSheet();
                $this->assertTrue($dailySheet->getPageSetup()->getFitToPage());
                $this->assertSame(3, $dailySheet->getPageSetup()->getFitToWidth());
                $this->assertSame(['A', 'H'], $dailySheet->getPageSetup()->getColumnsToRepeatAtLeft());
                $this->assertNotEmpty($dailySheet->getColumnBreaks());
            } finally {
                @unlink($tmpDaily);
            }
        } finally {
            Carbon::setTestNow();
        }
    }
}
