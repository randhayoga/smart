<?php

namespace Tests\Unit\Services\Export;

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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PreventiveMaintenanceExportReportServiceTest extends TestCase
{
    use RefreshDatabase;

    private PreventiveMaintenanceExportReportService $service;
    private Category $category;
    private Type $acType;
    private Lot $acLot;
    private Location $roomA;
    private User $techA;
    private User $techB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new PreventiveMaintenanceExportReportService;

        $this->techA = User::factory()->create(['employee_name' => 'Andi Teknisi']);
        $this->techB = User::factory()->create(['employee_name' => 'Budi Teknisi']);

        $building = Location::create(['name' => 'Graha RE 1', 'is_active' => true]);
        $floor = Location::create(['name' => 'Lantai 2', 'parent_id' => $building->id, 'is_active' => true]);
        $this->roomA = Location::create(['name' => 'Ruang Server', 'parent_id' => $floor->id, 'is_active' => true]);

        $organizer = Organizer::firstOrCreate(['name' => 'CFS']);
        $this->category = Category::firstOrCreate(['code' => 'ELEC'], ['name' => 'Electronic']);
        $brand = Brand::firstOrCreate(['name' => 'Daikin']);
        $uom = Uom::firstOrCreate(['name' => 'Unit']);

        $this->acType = Type::create([
            'category_id' => $this->category->id,
            'code' => 'AC-SP',
            'name' => 'AC Split',
            'is_consumable' => false,
        ]);

        $model = InventoryModel::create([
            'number' => 'MOD-AC-001',
            'type_id' => $this->acType->id,
            'brand_id' => $brand->id,
            'uom_id' => $uom->id,
            'name' => 'Daikin 1.5 PK',
            'specification' => 'Inverter R32',
        ]);

        $this->acLot = Lot::create([
            'number' => 'LOT-AC-001',
            'model_id' => $model->id,
            'organizer_id' => $organizer->id,
            'purchase_grant_date' => now()->toDateString(),
            'initial_quantity' => 5,
            'current_quantity' => 5,
        ]);
    }

    public function test_frequency_titles_handle_singular_and_multi_unit_intervals(): void
    {
        $this->assertSame('Checklist Maintenance Harian', $this->service->formatFrequencyTitle(1, 'day'));
        $this->assertSame('Checklist Maintenance per 3 Hari', $this->service->formatFrequencyTitle(3, 'day'));
        $this->assertSame('Checklist Maintenance Mingguan', $this->service->formatFrequencyTitle(1, 'week'));
        $this->assertSame('Checklist Maintenance per 2 Minggu', $this->service->formatFrequencyTitle(2, 'week'));
        $this->assertSame('Checklist Maintenance Bulanan', $this->service->formatFrequencyTitle(1, 'month'));
        $this->assertSame('Checklist Maintenance per 3 Bulan', $this->service->formatFrequencyTitle(3, 'month'));
        $this->assertSame('Checklist Maintenance per 12 Bulan', $this->service->formatFrequencyTitle(12, 'month'));
        $this->assertSame('Checklist Maintenance per 24 Bulan', $this->service->formatFrequencyTitle(24, 'month'));
    }

    public function test_dynamic_time_columns_for_daily_weekly_monthly_and_yearly_modes(): void
    {
        PreventiveMaintenanceSchedule::create([
            'type_id' => $this->acType->id,
            'interval_value' => 1,
            'interval_unit' => 'day',
            'is_active' => true,
        ]);
        PreventiveMaintenanceSchedule::create([
            'type_id' => $this->acType->id,
            'interval_value' => 1,
            'interval_unit' => 'week',
            'is_active' => true,
        ]);
        PreventiveMaintenanceSchedule::create([
            'type_id' => $this->acType->id,
            'interval_value' => 1,
            'interval_unit' => 'month',
            'due_day' => 10,
            'is_active' => true,
        ]);
        PreventiveMaintenanceSchedule::create([
            'type_id' => $this->acType->id,
            'interval_value' => 3,
            'interval_unit' => 'day',
            'is_active' => true,
        ]);
        PreventiveMaintenanceSchedule::create([
            'type_id' => $this->acType->id,
            'interval_value' => 2,
            'interval_unit' => 'week',
            'is_active' => true,
        ]);
        PreventiveMaintenanceSchedule::create([
            'type_id' => $this->acType->id,
            'interval_value' => 3,
            'interval_unit' => 'month',
            'due_day' => 10,
            'due_month' => 3,
            'is_active' => true,
        ]);
        PreventiveMaintenanceSchedule::create([
            'type_id' => $this->acType->id,
            'interval_value' => 6,
            'interval_unit' => 'month',
            'due_day' => 10,
            'due_month' => 6,
            'is_active' => true,
        ]);
        PreventiveMaintenanceSchedule::create([
            'type_id' => $this->acType->id,
            'interval_value' => 24,
            'interval_unit' => 'month',
            'due_day' => 10,
            'due_month' => 1,
            'is_active' => true,
        ]);

        // Daily: 1-day -> 28/29/31 cols; 3-day in Jan (31 days) -> ceil(31/3) = 11 cols; 3-day in Feb 2026 (28 days) -> ceil(28/3) = 10 cols
        $dailyFeb26 = $this->service->buildReport($this->acType->id, 1, 'day', 2026, 2);
        $this->assertCount(28, $dailyFeb26['time_columns']);
        $this->assertSame('Februari', $dailyFeb26['header']['month_label']);

        $dailyFeb24 = $this->service->buildReport($this->acType->id, 1, 'day', 2024, 2);
        $this->assertCount(29, $dailyFeb24['time_columns']);

        $dailyJan26 = $this->service->buildReport($this->acType->id, 1, 'day', 2026, 1);
        $this->assertCount(31, $dailyJan26['time_columns']);

        $daily3Jan26 = $this->service->buildReport($this->acType->id, 3, 'day', 2026, 1);
        $this->assertCount(11, $daily3Jan26['time_columns']);

        $daily3Feb26 = $this->service->buildReport($this->acType->id, 3, 'day', 2026, 2);
        $this->assertCount(10, $daily3Feb26['time_columns']);

        // Weekly: 1-week -> 4/5 cols; 2-week in Feb 2026 (4 weeks) -> 2 cols; 2-week in Jan 2026 (5 weeks) -> 3 cols
        $weeklyFeb26 = $this->service->buildReport($this->acType->id, 1, 'week', 2026, 2);
        $this->assertCount(4, $weeklyFeb26['time_columns']);

        $weeklyJan26 = $this->service->buildReport($this->acType->id, 1, 'week', 2026, 1);
        $this->assertCount(5, $weeklyJan26['time_columns']);

        $weekly2Feb26 = $this->service->buildReport($this->acType->id, 2, 'week', 2026, 2);
        $this->assertCount(2, $weekly2Feb26['time_columns']);

        $weekly2Jan26 = $this->service->buildReport($this->acType->id, 2, 'week', 2026, 1);
        $this->assertCount(3, $weekly2Jan26['time_columns']);

        // Monthly: 1-month -> 12 cols; 3-month -> 12/3 = 4 cols; 6-month -> 12/6 = 2 cols
        $monthly = $this->service->buildReport($this->acType->id, 1, 'month', 2026);
        $this->assertCount(12, $monthly['time_columns']);
        $this->assertNull($monthly['header']['month_label']);

        $monthly3 = $this->service->buildReport($this->acType->id, 3, 'month', 2026);
        $this->assertCount(4, $monthly3['time_columns']);
        $this->assertSame(['1', '2', '3', '4'], array_column($monthly3['time_columns'], 'label'));
        $this->assertSame('Checklist Maintenance per 3 Bulan', $monthly3['header']['table_group_title']);

        $monthly6 = $this->service->buildReport($this->acType->id, 6, 'month', 2026);
        $this->assertCount(2, $monthly6['time_columns']);
        $this->assertSame(['1', '2'], array_column($monthly6['time_columns'], 'label'));

        // Yearly (24 months): 1 column, span 2025-2026
        $yearly = $this->service->buildReport($this->acType->id, 24, 'month', 2025);
        $this->assertSame('yearly', $yearly['mode']);
        $this->assertCount(1, $yearly['time_columns']);
        $this->assertSame('2025-2026', $yearly['header']['year_label']);
        $this->assertSame('Checklist Maintenance per 24 Bulan Electronic AC Split', $yearly['header']['title']);
    }

    public function test_combines_asset_specific_schedules_with_exact_interval_and_tracks_remediation_notes(): void
    {
        [$asset1, $asset2, $asset3, $inactiveAsset] = Asset::withoutLifecycleLogging(function () {
            $a1 = Asset::create([
                'number' => 'AC-0001',
                'lot_id' => $this->acLot->id,
                'location_id' => $this->roomA->id,
                'active_status' => 'aktif',
                'status' => 'tersedia',
                'condition' => 'bagus',
            ]);
            $a2 = Asset::create([
                'number' => 'AC-0002',
                'lot_id' => $this->acLot->id,
                'location_id' => $this->roomA->id,
                'active_status' => 'aktif',
                'status' => 'tersedia',
                'condition' => 'bagus',
            ]);
            $a3 = Asset::create([
                'number' => 'AC-0003',
                'lot_id' => $this->acLot->id,
                'location_id' => $this->roomA->id,
                'active_status' => 'aktif',
                'status' => 'tersedia',
                'condition' => 'bagus',
            ]);
            $inactive = Asset::create([
                'number' => 'AC-0004',
                'lot_id' => $this->acLot->id,
                'location_id' => $this->roomA->id,
                'active_status' => 'tidak_aktif',
                'status' => 'dihapus',
                'condition' => 'rusak_total',
            ]);

            return [$a1, $a2, $a3, $inactive];
        });

        // Asset 1 & Asset 2 both have asset-specific 2-week schedules (exact match -> combined!)
        $sched1 = PreventiveMaintenanceSchedule::create([
            'asset_id' => $asset1->id,
            'interval_value' => 2,
            'interval_unit' => 'week',
            'instruction' => 'Cek suhu ruang server',
            'is_active' => true,
        ]);
        $ciSuhu = PreventiveMaintenanceChecklistItem::create([
            'schedule_id' => $sched1->id,
            'label' => 'Cek Suhu',
            'sort_order' => 0,
            'is_active' => true,
        ]);
        $ciPipa = PreventiveMaintenanceChecklistItem::create([
            'schedule_id' => $sched1->id,
            'label' => 'Cek Pipa',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        // Asset 2 has zero checklist items (must fall back to instruction!)
        $sched2 = PreventiveMaintenanceSchedule::create([
            'asset_id' => $asset2->id,
            'interval_value' => 2,
            'interval_unit' => 'week',
            'instruction' => 'Cek suhu ruang server',
            'is_active' => true,
        ]);

        // Asset 3 has 3-week schedule (different interval_value -> MUST NOT be combined!)
        PreventiveMaintenanceSchedule::create([
            'asset_id' => $asset3->id,
            'interval_value' => 3,
            'interval_unit' => 'week',
            'instruction' => 'Jadwal beda durasi',
            'is_active' => true,
        ]);

        // Inactive asset has 2-week schedule (inactive -> MUST NOT be included!)
        PreventiveMaintenanceSchedule::create([
            'asset_id' => $inactiveAsset->id,
            'interval_value' => 2,
            'interval_unit' => 'week',
            'instruction' => 'Cek suhu ruang server',
            'is_active' => true,
        ]);

        // Week 1 (day 2): Asset 1 is Not OK on Cek Pipa with both record note and item note
        $execNotOk = AssetPreventiveMaintenance::create([
            'asset_id' => $asset1->id,
            'schedule_id' => $sched1->id,
            'performed_by' => $this->techA->id,
            'performed_at' => '2026-03-02 09:00:00',
            'result' => 'not_ok',
            'note' => 'Pipa pembuangan bocor',
        ]);
        AssetPreventiveMaintenanceItem::create([
            'preventive_maintenance_id' => $execNotOk->id,
            'checklist_item_id' => $ciSuhu->id,
            'result' => 'ok',
        ]);
        AssetPreventiveMaintenanceItem::create([
            'preventive_maintenance_id' => $execNotOk->id,
            'checklist_item_id' => $ciPipa->id,
            'result' => 'not_ok',
            'note' => 'Sambungan retak',
        ]);

        // Week 1 (day 5): Asset 1 revised to OK by Tech B!
        $execFixed = AssetPreventiveMaintenance::create([
            'asset_id' => $asset1->id,
            'schedule_id' => $sched1->id,
            'performed_by' => $this->techB->id,
            'performed_at' => '2026-03-05 14:00:00',
            'result' => 'ok',
            'note' => null,
        ]);
        AssetPreventiveMaintenanceItem::create([
            'preventive_maintenance_id' => $execFixed->id,
            'checklist_item_id' => $ciSuhu->id,
            'result' => 'ok',
        ]);
        AssetPreventiveMaintenanceItem::create([
            'preventive_maintenance_id' => $execFixed->id,
            'checklist_item_id' => $ciPipa->id,
            'result' => 'ok',
        ]);

        // Week 3 (day 15 -> 2-week slot 2): Asset 1 is Not OK and NOT fixed later in slot 2
        $execUnfixed = AssetPreventiveMaintenance::create([
            'asset_id' => $asset1->id,
            'schedule_id' => $sched1->id,
            'performed_by' => $this->techA->id,
            'performed_at' => '2026-03-15 10:00:00',
            'result' => 'not_ok',
            'note' => 'Freon menipis',
        ]);
        AssetPreventiveMaintenanceItem::create([
            'preventive_maintenance_id' => $execUnfixed->id,
            'checklist_item_id' => $ciSuhu->id,
            'result' => 'not_ok',
        ]);
        AssetPreventiveMaintenanceItem::create([
            'preventive_maintenance_id' => $execUnfixed->id,
            'checklist_item_id' => $ciPipa->id,
            'result' => 'ok',
        ]);

        // Week 5 (day 30 -> 2-week slot 3): Asset 2 (no checklist items) checked OK
        AssetPreventiveMaintenance::create([
            'asset_id' => $asset2->id,
            'schedule_id' => $sched2->id,
            'performed_by' => $this->techA->id,
            'performed_at' => '2026-03-30 11:00:00',
            'result' => 'ok',
        ]);

        $report = $this->service->buildReport($this->acType->id, 2, 'week', 2026, 3, 'Admin CFS');

        $this->assertSame('Checklist Maintenance per 2 Minggu Electronic AC Split', $report['header']['title']);
        $this->assertSame('Checklist Maintenance per 2 Minggu', $report['header']['table_group_title']);
        $this->assertSame('Cek suhu ruang server', $report['header']['instruction']);
        // 5 weeks in March / 2-week interval = ceil(5/2) = 3 slots
        $this->assertCount(3, $report['time_columns']);

        // Only AC-0001 and AC-0002 included (not AC-0003 with 3-week, not AC-0004 inactive)
        $assetNumbers = array_column($report['assets'], 'number');
        $this->assertSame(['AC-0001', 'AC-0002'], $assetNumbers);

        // Asset 1 assertions
        $a1Report = $report['assets'][0];
        $this->assertSame("Andi Teknisi\nBudi Teknisi", $a1Report['performers_text']);
        // Latest execution in slot 1 (weeks 1-2) revised Cek Pipa to OK!
        $this->assertSame('OK', $a1Report['checklist_rows'][1]['results'][1]);
        // Slot 2 (weeks 3-4) Cek Suhu remains Not OK
        $this->assertSame('Not OK', $a1Report['checklist_rows'][0]['results'][2]);
        // Slot 3 (week 5) unchecked -> empty string
        $this->assertSame('', $a1Report['checklist_rows'][0]['results'][3]);

        // Asset 2 fallback checklist row uses instruction & slot 3 (day 30 / week 5) is OK
        $a2Report = $report['assets'][1];
        $this->assertCount(1, $a2Report['checklist_rows']);
        $this->assertSame('Cek suhu ruang server', $a2Report['checklist_rows'][0]['label']);
        $this->assertSame('OK', $a2Report['checklist_rows'][0]['results'][3]);

        // Audit notes assertions (preserves actual week number: minggu 1 and minggu 3)
        $this->assertSame([
            'AC-0001 pada minggu 1 : Pipa pembuangan bocor (Sudah diperbaiki pada 05/03/2026)',
            'AC-0001 pada minggu 1 (Cek Pipa) : Sambungan retak (Sudah diperbaiki pada 05/03/2026)',
            'AC-0001 pada minggu 3 : Freon menipis',
        ], $report['notes']);
    }

    public function test_caps_future_columns_and_executions_when_exporting_mid_year(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 7, 15, 10, 0, 0));

        try {
            $asset = Asset::withoutLifecycleLogging(fn () => Asset::create([
                'number' => 'AC-MID-01',
                'lot_id' => $this->acLot->id,
                'location_id' => $this->roomA->id,
                'active_status' => 'aktif',
                'status' => 'tersedia',
                'condition' => 'bagus',
            ]));

            $monthly1 = PreventiveMaintenanceSchedule::create([
                'type_id' => $this->acType->id,
                'interval_value' => 1,
                'interval_unit' => 'month',
                'due_day' => 10,
                'is_active' => true,
            ]);
            PreventiveMaintenanceSchedule::create([
                'type_id' => $this->acType->id,
                'interval_value' => 3,
                'interval_unit' => 'month',
                'due_day' => 10,
                'due_month' => 3,
                'is_active' => true,
            ]);
            PreventiveMaintenanceSchedule::create([
                'type_id' => $this->acType->id,
                'interval_value' => 1,
                'interval_unit' => 'day',
                'is_active' => true,
            ]);
            PreventiveMaintenanceSchedule::create([
                'type_id' => $this->acType->id,
                'interval_value' => 3,
                'interval_unit' => 'day',
                'is_active' => true,
            ]);
            PreventiveMaintenanceSchedule::create([
                'type_id' => $this->acType->id,
                'interval_value' => 1,
                'interval_unit' => 'week',
                'is_active' => true,
            ]);

            // Execution in July (included) and future execution in September (must be excluded)
            AssetPreventiveMaintenance::create([
                'asset_id' => $asset->id,
                'schedule_id' => $monthly1->id,
                'performed_by' => $this->techA->id,
                'performed_at' => '2026-07-10 09:00:00',
                'result' => 'ok',
            ]);
            AssetPreventiveMaintenance::create([
                'asset_id' => $asset->id,
                'schedule_id' => $monthly1->id,
                'performed_by' => $this->techA->id,
                'performed_at' => '2026-09-10 09:00:00',
                'result' => 'not_ok',
                'note' => 'Future record should not appear',
            ]);

            // Monthly 1-month in July 2026 -> capped at 7 months (Jan-Jul)
            $m1 = $this->service->buildReport($this->acType->id, 1, 'month', 2026);
            $this->assertCount(7, $m1['time_columns']);
            $this->assertSame('OK', $m1['assets'][0]['checklist_rows'][0]['results'][7]);
            $this->assertEmpty($m1['notes']);

            // Monthly 3-month in July 2026 -> ceil(7 / 3) = 3 slots (Q1, Q2, Q3)
            $m3 = $this->service->buildReport($this->acType->id, 3, 'month', 2026);
            $this->assertCount(3, $m3['time_columns']);

            // Past year 2025 monthly 1-month -> still full 12 months
            $m1Past = $this->service->buildReport($this->acType->id, 1, 'month', 2025);
            $this->assertCount(12, $m1Past['time_columns']);

            // Daily July 2026 (day 15): 1-day -> 15 cols, 3-day -> ceil(15/3) = 5 cols
            $d1July = $this->service->buildReport($this->acType->id, 1, 'day', 2026, 7);
            $this->assertCount(15, $d1July['time_columns']);
            $d3July = $this->service->buildReport($this->acType->id, 3, 'day', 2026, 7);
            $this->assertCount(5, $d3July['time_columns']);

            // Daily past month June 2026 -> full 30 cols
            $d1June = $this->service->buildReport($this->acType->id, 1, 'day', 2026, 6);
            $this->assertCount(30, $d1June['time_columns']);

            // Weekly July 2026 (day 15 -> week 3): 1-week -> 3 cols
            $w1July = $this->service->buildReport($this->acType->id, 1, 'week', 2026, 7);
            $this->assertCount(3, $w1July['time_columns']);
        } finally {
            Carbon::setTestNow();
        }
    }
}
