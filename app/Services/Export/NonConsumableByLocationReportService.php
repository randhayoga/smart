<?php

namespace App\Services\Export;

use App\Models\Master\Location;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Single source of truth for querying and formatting the Non-Consumable Assets by Location export report.
 * Shared across the JSON preview, Excel (.xlsx) exporter, and A4 Landscape PDF renderer.
 */
class NonConsumableByLocationReportService
{
    public const TITLE = 'DAFTAR ASSET & INVENTARIS PT REKAYASA ENGINEERING';

    /**
     * Build the report header metadata for a terminal location, matching the legacy same-location print layout.
     *
     * @return array{
     *     title: string,
     *     subtitle_room: ?string,
     *     subtitle_location: ?string,
     *     subtitle_period: string,
     *     lowest_location_name: string,
     *     location_full_name: string,
     *     filename_slug: string
     * }
     */
    public function buildHeader(int $locationId, ?int $year = null): array
    {
        $year = $year ?? (int) now()->year;
        $location = Location::with('parent.parent.parent')->findOrFail($locationId);

        $chain = [];
        $current = $location;
        $visited = [];

        while ($current !== null && !isset($visited[$current->id])) {
            $visited[$current->id] = true;
            array_unshift($chain, $current);
            $current = $current->parent;
        }

        $building = isset($chain[0]) ? trim((string) $chain[0]->name) : '';
        $floor = isset($chain[1]) ? trim((string) $chain[1]->name) : '';
        $room = isset($chain[2]) ? trim((string) $chain[2]->name) : '';

        $subtitleRoom = $room !== '' ? $room : null;

        $subtitleLocation = null;
        if ($building !== '' && $floor !== '') {
            $subtitleLocation = "{$building} - {$floor}";
        } elseif ($building !== '') {
            $subtitleLocation = $building;
        } elseif ($floor !== '') {
            $subtitleLocation = $floor;
        }

        $lowestLocationName = $room !== ''
            ? $room
            : ($floor !== '' ? $floor : ($building !== '' ? $building : '-'));

        $fullName = implode(', ', array_map(fn (Location $loc) => trim((string) $loc->name), $chain));
        $slug = Str::slug($lowestLocationName) ?: 'lokasi';

        return [
            'title' => self::TITLE,
            'subtitle_room' => $subtitleRoom,
            'subtitle_location' => $subtitleLocation,
            'subtitle_period' => "Periode Januari {$year} s.d. Desember {$year}",
            'lowest_location_name' => $lowestLocationName,
            'location_full_name' => $fullName,
            'filename_slug' => $slug,
        ];
    }

    /**
     * Build a fast preview payload (total count + first N rows) without loading the full dataset.
     *
     * @return array{
     *     header: array<string, mixed>,
     *     total_count: int,
     *     preview_rows: array<int, array<string, mixed>>,
     *     truncated: bool
     * }
     */
    public function buildPreview(
        int $locationId,
        ?int $organizerId = null,
        int $limit = 25,
        ?int $year = null
    ): array {
        $header = $this->buildHeader($locationId, $year);
        $query = $this->baseQuery($locationId, $organizerId);

        $totalCount = (clone $query)->count();
        $rawRows = $query
            ->select($this->selectColumns())
            ->orderBy('a.number')
            ->orderBy('a.id')
            ->limit($limit)
            ->get();

        $previewRows = $this->formatRows($rawRows, $header['lowest_location_name']);

        return [
            'header' => $header,
            'total_count' => $totalCount,
            'preview_rows' => $previewRows,
            'truncated' => $totalCount > $limit,
        ];
    }

    /**
     * Build the complete report payload for Excel or PDF generation.
     *
     * @return array{
     *     header: array<string, mixed>,
     *     rows: array<int, array<string, mixed>>,
     *     total_count: int
     * }
     */
    public function buildReport(
        int $locationId,
        ?int $organizerId = null,
        ?int $year = null
    ): array {
        $header = $this->buildHeader($locationId, $year);
        $rawRows = $this->baseQuery($locationId, $organizerId)
            ->select($this->selectColumns())
            ->orderBy('a.number')
            ->orderBy('a.id')
            ->get();

        $rows = $this->formatRows($rawRows, $header['lowest_location_name']);

        return [
            'header' => $header,
            'rows' => $rows,
            'total_count' => count($rows),
        ];
    }

    /**
     * Format raw active_status / status values into the standard Indonesian status display label.
     */
    public function formatStatusLabel(?string $activeStatus, ?string $status): string
    {
        $activeSt = trim((string) ($activeStatus ?? ''));

        if ($activeSt === 'tidak_aktif') {
            return 'Tidak Aktif';
        }
        if ($activeSt === 'belum_aktif') {
            return 'Belum Aktif';
        }
        if ($activeSt === 'aktif') {
            return 'Aktif';
        }
        if ($activeSt !== '') {
            return $activeSt;
        }

        $st = trim((string) ($status ?? ''));

        return ($st === 'dihapus' || $st === 'verifikasi_ditolak') ? 'Tidak Aktif' : 'Aktif';
    }

    /**
     * Format category and subcategory into "Category: Subcategory" matching printManajemenStok.ts.
     */
    public function formatCategoryLabel(?string $category, ?string $subcategory): string
    {
        $cat = trim((string) ($category ?? ''));
        $subcat = trim((string) ($subcategory ?? ''));

        if ($cat !== '' && $subcat !== '') {
            return "{$cat}: {$subcat}";
        }
        if ($cat !== '') {
            return $cat;
        }
        if ($subcat !== '') {
            return $subcat;
        }

        return '-';
    }

    /**
     * Base flat SQL query targeting active non-consumable assets at a specific terminal location.
     */
    protected function baseQuery(int $locationId, ?int $organizerId = null): Builder
    {
        $query = DB::table('assets as a')
            ->join('lots as l', 'l.id', '=', 'a.lot_id')
            ->join('models as m', 'm.id', '=', 'l.model_id')
            ->join('types as t', 't.id', '=', 'm.type_id')
            ->leftJoin('categories as c', 'c.id', '=', 't.category_id')
            ->leftJoin('brands as b', 'b.id', '=', 'm.brand_id')
            ->where('a.location_id', $locationId)
            ->where('a.active_status', 'aktif')
            ->where('t.is_consumable', false)
            ->where(function (Builder $q) {
                $q->whereNull('a.status')
                    ->orWhere(function (Builder $sq) {
                        $sq->where('a.status', '!=', 'belum_diverifikasi')
                            ->where('a.status', 'not like', '%,belum_diverifikasi%')
                            ->where('a.status', 'not like', 'belum_diverifikasi,%');
                    });
            });

        if ($organizerId !== null) {
            $query->where('l.organizer_id', $organizerId);
        }

        return $query;
    }

    /**
     * @return array<int, string>
     */
    protected function selectColumns(): array
    {
        return [
            'a.id',
            'a.number',
            'a.active_status',
            'a.status',
            'm.name as model_name',
            'b.name as brand_name',
            'c.name as category_name',
            't.name as subcategory_name',
        ];
    }

    /**
     * @param  iterable<int, object>  $rawRows
     * @return array<int, array{no: int, number: string, name: string, brand: string, category: string, location: string, status: string}>
     */
    protected function formatRows(iterable $rawRows, string $lowestLocationName): array
    {
        $rows = [];
        $index = 1;

        foreach ($rawRows as $row) {
            $rows[] = [
                'no' => $index++,
                'number' => trim((string) ($row->number ?? '')) ?: '-',
                'name' => trim((string) ($row->model_name ?? '')) ?: '-',
                'brand' => trim((string) ($row->brand_name ?? '')) ?: '-',
                'category' => $this->formatCategoryLabel($row->category_name ?? null, $row->subcategory_name ?? null),
                'location' => $lowestLocationName,
                'status' => $this->formatStatusLabel($row->active_status ?? null, $row->status ?? null),
            ];
        }

        return $rows;
    }
}
