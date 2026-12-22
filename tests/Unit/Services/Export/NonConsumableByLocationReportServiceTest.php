<?php

namespace Tests\Unit\Services\Export;

use App\Models\Master\Location;
use App\Services\Export\NonConsumableByLocationReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NonConsumableByLocationReportServiceTest extends TestCase
{
    use RefreshDatabase;

    private NonConsumableByLocationReportService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new NonConsumableByLocationReportService;
    }

    public function test_build_header_formats_three_level_location_hierarchy(): void
    {
        $building = Location::create(['name' => 'Graha RE 1', 'is_active' => true]);
        $floor = Location::create(['name' => 'Lantai Mezzanine', 'parent_id' => $building->id, 'is_active' => true]);
        $room = Location::create(['name' => 'Ruang IFS Departemen', 'parent_id' => $floor->id, 'is_active' => true]);

        $header = $this->service->buildHeader($room->id, 2026);

        $this->assertSame(NonConsumableByLocationReportService::TITLE, $header['title']);
        $this->assertSame('Ruang IFS Departemen', $header['subtitle_room']);
        $this->assertSame('Graha RE 1 - Lantai Mezzanine', $header['subtitle_location']);
        $this->assertSame('Periode Januari 2026 s.d. Desember 2026', $header['subtitle_period']);
        $this->assertSame('Ruang IFS Departemen', $header['lowest_location_name']);
        $this->assertSame('ruang-ifs-departemen', $header['filename_slug']);
    }

    public function test_build_header_formats_two_level_and_single_level_terminal_locations(): void
    {
        $building = Location::create(['name' => 'Graha RE 2', 'is_active' => true]);
        $floor = Location::create(['name' => 'Lantai 3', 'parent_id' => $building->id, 'is_active' => true]);
        $standalone = Location::create(['name' => 'Gudang Eksternal', 'is_active' => true]);

        $twoLevel = $this->service->buildHeader($floor->id, 2026);
        $this->assertNull($twoLevel['subtitle_room']);
        $this->assertSame('Graha RE 2 - Lantai 3', $twoLevel['subtitle_location']);
        $this->assertSame('Lantai 3', $twoLevel['lowest_location_name']);

        $oneLevel = $this->service->buildHeader($standalone->id, 2026);
        $this->assertNull($oneLevel['subtitle_room']);
        $this->assertSame('Gudang Eksternal', $oneLevel['subtitle_location']);
        $this->assertSame('Gudang Eksternal', $oneLevel['lowest_location_name']);
    }

    public function test_terminal_location_helpers_return_only_leaf_locations(): void
    {
        $building = Location::create(['name' => 'Gedung A', 'is_active' => true]);
        $floor = Location::create(['name' => 'Lantai 1', 'parent_id' => $building->id, 'is_active' => true]);
        $room = Location::create(['name' => 'Ruang 101', 'parent_id' => $floor->id, 'is_active' => true]);
        $standalone = Location::create(['name' => 'Pos Satpam', 'is_active' => true]);

        $this->assertFalse(Location::isTerminal($building->id));
        $this->assertFalse(Location::isTerminal($floor->id));
        $this->assertTrue(Location::isTerminal($room->id));
        $this->assertTrue(Location::isTerminal($standalone->id));

        $terminalIds = Location::terminalWithFullName()->pluck('id')->all();
        $this->assertContains($room->id, $terminalIds);
        $this->assertContains($standalone->id, $terminalIds);
        $this->assertNotContains($building->id, $terminalIds);
        $this->assertNotContains($floor->id, $terminalIds);
    }

    public function test_category_and_status_formatters_match_legacy_layout(): void
    {
        $this->assertSame('Computer: Laptop', $this->service->formatCategoryLabel('Computer', 'Laptop'));
        $this->assertSame('Computer', $this->service->formatCategoryLabel('Computer', null));
        $this->assertSame('Laptop', $this->service->formatCategoryLabel(null, 'Laptop'));
        $this->assertSame('-', $this->service->formatCategoryLabel(null, null));

        $this->assertSame('Aktif', $this->service->formatStatusLabel('aktif', 'tersedia'));
        $this->assertSame('Belum Aktif', $this->service->formatStatusLabel('belum_aktif', 'tersedia'));
        $this->assertSame('Tidak Aktif', $this->service->formatStatusLabel('tidak_aktif', 'dihapus'));
        $this->assertSame('Tidak Aktif', $this->service->formatStatusLabel(null, 'dihapus'));
        $this->assertSame('Aktif', $this->service->formatStatusLabel(null, 'tersedia'));
    }
}
