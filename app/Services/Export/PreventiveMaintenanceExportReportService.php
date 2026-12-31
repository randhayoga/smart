<?php

namespace App\Services\Export;

use App\Models\Master\Location;
use App\Services\Inventory\PreventiveMaintenanceQueryService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * High-performance flat-SQL report service for Preventive Maintenance Audit exports (Excel & A4 PDF).
 * Combines type-level and asset-specific schedules matching an exact (type_id, interval_value, interval_unit).
 */
class PreventiveMaintenanceExportReportService
{
    private const INDONESIAN_MONTHS = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    private const UNIT_ORDER = [
        'day' => 1,
        'week' => 2,
        'month' => 3,
    ];

    /**
     * Fetch distinct types that have active PM schedules along with their available (interval_value, interval_unit) pairs.
     *
     * @return array<int, array{
     *     id: int,
     *     name: string,
     *     category_name: string,
     *     label: string,
     *     intervals: array<int, array{value: int, unit: string, key: string, mode: string}>
     * }>
     */
    public function getTypeIntervalOptions(): array
    {
        $typeLevelRows = DB::table('preventive_maintenance_schedules as pms')
            ->join('types as t', 't.id', '=', 'pms.type_id')
            ->leftJoin('categories as c', 'c.id', '=', 't.category_id')
            ->where('pms.is_active', true)
            ->whereNotNull('pms.type_id')
            ->where('t.is_consumable', false)
            ->where(function ($q) {
                $q->whereNull('c.code')->orWhere('c.code', '!=', 'SOFT');
            })
            ->select([
                't.id as type_id',
                't.name as type_name',
                'c.name as category_name',
                'pms.interval_value',
                'pms.interval_unit',
            ])
            ->distinct()
            ->get();

        $assetLevelRows = DB::table('preventive_maintenance_schedules as pms')
            ->join('assets as a', 'a.id', '=', 'pms.asset_id')
            ->join('lots as l', 'l.id', '=', 'a.lot_id')
            ->join('models as m', 'm.id', '=', 'l.model_id')
            ->join('types as t', 't.id', '=', 'm.type_id')
            ->leftJoin('categories as c', 'c.id', '=', 't.category_id')
            ->where('pms.is_active', true)
            ->whereNotNull('pms.asset_id')
            ->where('a.active_status', 'aktif')
            ->where('t.is_consumable', false)
            ->where(function ($q) {
                $q->whereNull('c.code')->orWhere('c.code', '!=', 'SOFT');
            })
            ->select([
                't.id as type_id',
                't.name as type_name',
                'c.name as category_name',
                'pms.interval_value',
                'pms.interval_unit',
            ])
            ->distinct()
            ->get();

        $grouped = [];

        foreach ($typeLevelRows->concat($assetLevelRows) as $row) {
            $typeId = (int) $row->type_id;
            $val = (int) $row->interval_value;
            $unit = (string) $row->interval_unit;
            $intervalKey = "{$val}:{$unit}";

            if (!isset($grouped[$typeId])) {
                $catName = trim((string) ($row->category_name ?? ''));
                $typeName = trim((string) ($row->type_name ?? ''));
                $label = $catName !== '' ? "{$catName} — {$typeName}" : $typeName;

                $grouped[$typeId] = [
                    'id' => $typeId,
                    'name' => $label,
                    'type_name' => $typeName,
                    'category_name' => $catName,
                    'label' => $label,
                    'intervals_map' => [],
                ];
            }

            if (!isset($grouped[$typeId]['intervals_map'][$intervalKey])) {
                $grouped[$typeId]['intervals_map'][$intervalKey] = [
                    'value' => $val,
                    'unit' => $unit,
                    'key' => $intervalKey,
                    'mode' => $this->resolveLayoutMode($val, $unit),
                ];
            }
        }

        $result = [];
        foreach ($grouped as $entry) {
            $intervals = array_values($entry['intervals_map']);
            usort($intervals, function (array $a, array $b): int {
                $unitCmp = (self::UNIT_ORDER[$a['unit']] ?? 99) <=> (self::UNIT_ORDER[$b['unit']] ?? 99);
                if ($unitCmp !== 0) {
                    return $unitCmp;
                }

                return $a['value'] <=> $b['value'];
            });

            $result[] = [
                'id' => $entry['id'],
                'name' => $entry['name'],
                'type_name' => $entry['type_name'],
                'category_name' => $entry['category_name'],
                'label' => $entry['label'],
                'intervals' => $intervals,
            ];
        }

        usort($result, fn (array $a, array $b) => strnatcasecmp($a['label'], $b['label']));

        return $result;
    }

    /**
     * Check whether at least one active schedule exists for the exact (type_id, interval_value, interval_unit).
     */
    public function hasScheduleFor(int $typeId, int $intervalValue, string $intervalUnit): bool
    {
        $hasTypeSchedule = DB::table('preventive_maintenance_schedules')
            ->where('type_id', $typeId)
            ->where('interval_value', $intervalValue)
            ->where('interval_unit', $intervalUnit)
            ->where('is_active', true)
            ->exists();

        if ($hasTypeSchedule) {
            return true;
        }

        return DB::table('preventive_maintenance_schedules as pms')
            ->join('assets as a', 'a.id', '=', 'pms.asset_id')
            ->join('lots as l', 'l.id', '=', 'a.lot_id')
            ->join('models as m', 'm.id', '=', 'l.model_id')
            ->where('m.type_id', $typeId)
            ->where('a.active_status', 'aktif')
            ->where('pms.interval_value', $intervalValue)
            ->where('pms.interval_unit', $intervalUnit)
            ->where('pms.is_active', true)
            ->exists();
    }

    /**
     * Determine which template layout mode applies for the given interval.
     */
    public function resolveLayoutMode(int $intervalValue, string $intervalUnit): string
    {
        return match ($intervalUnit) {
            'day' => 'daily',
            'week' => 'weekly',
            'month' => $intervalValue >= 12 ? 'yearly' : 'monthly',
            default => 'monthly',
        };
    }

    /**
     * Build the unified Indonesian frequency title shared by both document title and table time-columns header.
     */
    public function formatFrequencyTitle(int $intervalValue, string $intervalUnit): string
    {
        return match ($intervalUnit) {
            'day' => $intervalValue === 1
                ? 'Checklist Maintenance Harian'
                : "Checklist Maintenance per {$intervalValue} Hari",
            'week' => $intervalValue === 1
                ? 'Checklist Maintenance Mingguan'
                : "Checklist Maintenance per {$intervalValue} Minggu",
            'month' => $intervalValue === 1
                ? 'Checklist Maintenance Bulanan'
                : "Checklist Maintenance per {$intervalValue} Bulan",
            default => "Checklist Maintenance per {$intervalValue} {$intervalUnit}",
        };
    }

    /**
     * Format the schedule cadence text displayed on the "Jadwal:" metadata row.
     */
    public function formatIntervalLabel(int $intervalValue, string $intervalUnit): string
    {
        $unitLabel = match ($intervalUnit) {
            'day' => 'Hari',
            'week' => 'Minggu',
            'month' => 'Bulan',
            default => $intervalUnit,
        };

        return "Setiap {$intervalValue} {$unitLabel}";
    }

    /**
     * Build the full audit report payload for Excel (.xlsx) and A4 Landscape PDF (.pdf) generation.
     *
     * @return array{
     *     mode: string,
     *     header: array<string, mixed>,
     *     time_columns: array<int, array{key: int, label: string}>,
     *     assets: array<int, array<string, mixed>>,
     *     notes: array<int, string>,
     *     exported_by: string,
     *     filename_base: string
     * }
     */
    public function buildReport(
        int $typeId,
        int $intervalValue,
        string $intervalUnit,
        int $year,
        ?int $month = null,
        string $exportedByName = '-'
    ): array {
        $mode = $this->resolveLayoutMode($intervalValue, $intervalUnit);

        // 1. Resolve Type & Category
        $typeRow = DB::table('types as t')
            ->leftJoin('categories as c', 'c.id', '=', 't.category_id')
            ->where('t.id', $typeId)
            ->first(['t.id', 't.name as type_name', 'c.name as category_name']);

        $categoryName = trim((string) ($typeRow->category_name ?? ''));
        $typeName = trim((string) ($typeRow->type_name ?? ''));
        $subjectName = trim("{$categoryName} {$typeName}");

        // 2. Resolve period bounds and dynamic time columns
        [$periodStart, $periodEnd, $timeColumns, $monthLabel, $yearLabel, $periodSlug] =
            $this->resolvePeriodAndColumns($mode, $intervalValue, $year, $month);

        // 3. Resolve all matching active schedules for exact (type_id, interval_value, interval_unit)
        $typeSchedules = DB::table('preventive_maintenance_schedules')
            ->where('type_id', $typeId)
            ->where('interval_value', $intervalValue)
            ->where('interval_unit', $intervalUnit)
            ->where('is_active', true)
            ->get(['id', 'type_id', 'asset_id', 'instruction']);

        $assetSchedules = DB::table('preventive_maintenance_schedules as pms')
            ->join('assets as a', 'a.id', '=', 'pms.asset_id')
            ->join('lots as l', 'l.id', '=', 'a.lot_id')
            ->join('models as m', 'm.id', '=', 'l.model_id')
            ->where('m.type_id', $typeId)
            ->where('a.active_status', 'aktif')
            ->where('pms.interval_value', $intervalValue)
            ->where('pms.interval_unit', $intervalUnit)
            ->where('pms.is_active', true)
            ->get(['pms.id', 'pms.type_id', 'pms.asset_id', 'pms.instruction']);

        $allSchedules = $typeSchedules->concat($assetSchedules);
        $scheduleIds = $allSchedules->pluck('id')->map(fn ($id) => (int) $id)->unique()->values()->all();

        // Collect unique normalized instructions across matched schedules
        $instructionList = [];
        $seenInstructions = [];
        foreach ($allSchedules as $sched) {
            $raw = trim((string) ($sched->instruction ?? ''));
            if ($raw === '') {
                continue;
            }
            $norm = mb_strtolower((string) preg_replace('/\s+/', ' ', $raw));
            if (!isset($seenInstructions[$norm])) {
                $seenInstructions[$norm] = true;
                $instructionList[] = $raw;
            }
        }
        $instructionText = !empty($instructionList) ? implode('; ', $instructionList) : '-';

        // 4. Load active checklist items for all matched schedules in one query
        $checklistsBySchedule = [];
        if (!empty($scheduleIds)) {
            $checklistRows = DB::table('preventive_maintenance_checklist_items')
                ->whereIn('schedule_id', $scheduleIds)
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get(['id', 'schedule_id', 'label']);

            foreach ($checklistRows as $ci) {
                $checklistsBySchedule[(int) $ci->schedule_id][] = [
                    'id' => (int) $ci->id,
                    'label' => trim((string) $ci->label),
                ];
            }
        }

        // 5. Resolve covered active assets (type-level schedule covers all active assets of the type;
        //    asset-specific schedules cover their specific active assets)
        $typeSchedule = $typeSchedules->first();
        $assetScheduleByAssetId = [];
        foreach ($assetSchedules as $as) {
            $assetScheduleByAssetId[(int) $as->asset_id] = $as;
        }

        $assetRows = collect();
        if ($typeSchedule || !empty($assetScheduleByAssetId)) {
            $assetQuery = DB::table('assets as a')
                ->join('lots as l', 'l.id', '=', 'a.lot_id')
                ->join('models as m', 'm.id', '=', 'l.model_id')
                ->join('types as t', 't.id', '=', 'm.type_id')
                ->leftJoin('categories as c', 'c.id', '=', 't.category_id')
                ->leftJoin('brands as b', 'b.id', '=', 'm.brand_id')
                ->where('m.type_id', $typeId)
                ->where('a.active_status', 'aktif')
                ->where('t.is_consumable', false)
                ->where(function ($q) {
                    $q->whereNull('c.code')->orWhere('c.code', '!=', 'SOFT');
                })
                ->where(function ($q) {
                    $q->whereNull('a.status')
                        ->orWhereNotIn('a.status', PreventiveMaintenanceQueryService::DISALLOWED_STATUSES);
                });

            if (!$typeSchedule) {
                $assetQuery->whereIn('a.id', array_keys($assetScheduleByAssetId));
            }

            $assetRows = $assetQuery->get([
                'a.id',
                'a.number',
                'a.location_id',
                'a.specification as asset_specification',
                'm.name as model_name',
                'm.specification as model_specification',
                'b.name as brand_name',
            ]);
        }

        // Map location hierarchy in memory (single SQL query)
        $locationLevelsMap = $this->buildLocationLevelsMap();

        // Pair each asset with its schedule and location levels, then sort for contiguous building/floor merges
        $preparedAssets = [];
        $assetIds = [];
        foreach ($assetRows as $aRow) {
            $aid = (int) $aRow->id;
            $matchedSchedule = $assetScheduleByAssetId[$aid] ?? $typeSchedule;
            if (!$matchedSchedule) {
                continue;
            }

            $locId = $aRow->location_id ? (int) $aRow->location_id : null;
            $levels = ($locId && isset($locationLevelsMap[$locId]))
                ? $locationLevelsMap[$locId]
                : ['level_1' => '-', 'level_2' => '-', 'level_3' => '-'];

            $spec = trim((string) ($aRow->asset_specification ?? ''));
            if ($spec === '') {
                $spec = trim((string) ($aRow->model_specification ?? ''));
            }

            $schedId = (int) $matchedSchedule->id;
            $schedInstruction = trim((string) ($matchedSchedule->instruction ?? ''));
            $items = $checklistsBySchedule[$schedId] ?? [];
            if (empty($items)) {
                // Fallback row when schedule has zero checklist items
                $items = [
                    [
                        'id' => null,
                        'label' => $schedInstruction !== '' ? $schedInstruction : '-',
                    ],
                ];
            }

            $assetIds[] = $aid;
            $preparedAssets[] = [
                'asset_id' => $aid,
                'schedule_id' => $schedId,
                'number' => trim((string) ($aRow->number ?? '')) ?: '-',
                'type_label' => trim((string) ($aRow->model_name ?? '')) ?: ($typeName ?: '-'),
                'brand' => trim((string) ($aRow->brand_name ?? '')) ?: '-',
                'specification' => $spec !== '' ? $spec : '-',
                'level_1' => $levels['level_1'],
                'level_2' => $levels['level_2'],
                'level_3' => $levels['level_3'],
                'checklist_items' => $items,
            ];
        }

        usort($preparedAssets, function (array $a, array $b): int {
            foreach (['level_1', 'level_2', 'level_3', 'number'] as $field) {
                $cmp = strnatcasecmp($a[$field], $b[$field]);
                if ($cmp !== 0) {
                    return $cmp;
                }
            }

            return $a['asset_id'] <=> $b['asset_id'];
        });

        // 6. Fetch all executions in period (single indexed query) + checklist item results + performer names
        $executionsByAsset = [];
        $itemsByExecution = [];
        $performerNames = [];

        if (!empty($assetIds) && !empty($scheduleIds)) {
            $executions = DB::table('asset_preventive_maintenances')
                ->whereIn('asset_id', $assetIds)
                ->whereIn('schedule_id', $scheduleIds)
                ->whereNull('deleted_at')
                ->where('performed_at', '>=', $periodStart->toDateTimeString())
                ->where('performed_at', '<=', $periodEnd->toDateTimeString())
                ->orderBy('performed_at')
                ->orderBy('id')
                ->get([
                    'id',
                    'asset_id',
                    'schedule_id',
                    'performed_by',
                    'performed_at',
                    'result',
                    'note',
                ]);

            if ($executions->isNotEmpty()) {
                $executionIds = [];
                $performerIds = [];

                foreach ($executions as $exec) {
                    $eid = (int) $exec->id;
                    $aid = (int) $exec->asset_id;
                    $executionIds[] = $eid;
                    if ($exec->performed_by) {
                        $performerIds[(int) $exec->performed_by] = true;
                    }
                    $executionsByAsset[$aid][] = $exec;
                }

                // Fetch item-level results & labels in one query
                $itemRows = DB::table('asset_preventive_maintenance_items as apmi')
                    ->leftJoin('preventive_maintenance_checklist_items as pmci', 'pmci.id', '=', 'apmi.checklist_item_id')
                    ->whereIn('apmi.preventive_maintenance_id', $executionIds)
                    ->orderBy('pmci.sort_order')
                    ->orderBy('apmi.id')
                    ->get([
                        'apmi.preventive_maintenance_id',
                        'apmi.checklist_item_id',
                        'apmi.result',
                        'apmi.note',
                        'pmci.label as item_label',
                    ]);

                foreach ($itemRows as $ir) {
                    $itemsByExecution[(int) $ir->preventive_maintenance_id][] = $ir;
                }

                // Batch-resolve performer names across user_hris connection
                if (!empty($performerIds)) {
                    $performerNames = DB::connection('user_hris')
                        ->table('hrd_employee')
                        ->whereIn('id', array_keys($performerIds))
                        ->pluck('employee_name', 'id')
                        ->all();
                }
            }
        }

        // 7. Assemble final asset blocks, bucket cells (latest wins), unique performers, and audit notes
        $finalAssets = [];
        $auditNotes = [];

        foreach ($preparedAssets as $asset) {
            $aid = $asset['asset_id'];
            $schedId = $asset['schedule_id'];
            $assetExecutions = array_values(array_filter(
                $executionsByAsset[$aid] ?? [],
                fn ($exec) => (int) $exec->schedule_id === $schedId
            ));

            // Group executions by time bucket (already sorted chronologically)
            $executionsByBucket = [];
            $uniquePerformers = [];
            $seenPerformerNames = [];

            foreach ($assetExecutions as $exec) {
                $performedAt = Carbon::parse($exec->performed_at);
                $bucketKey = $this->resolveBucketKey($mode, $intervalValue, $performedAt);
                $executionsByBucket[$bucketKey][] = [
                    'exec' => $exec,
                    'performed_at' => $performedAt,
                    'items' => $itemsByExecution[(int) $exec->id] ?? [],
                ];

                if ($exec->performed_by && isset($performerNames[(int) $exec->performed_by])) {
                    $pName = trim((string) $performerNames[(int) $exec->performed_by]);
                    if ($pName !== '' && !isset($seenPerformerNames[$pName])) {
                        $seenPerformerNames[$pName] = true;
                        $uniquePerformers[] = $pName;
                    }
                }
            }

            // Build per-checklist-item results map across buckets (latest execution wins)
            $checklistRows = [];
            foreach ($asset['checklist_items'] as $ci) {
                $ciId = $ci['id'];
                $resultsByBucket = [];

                foreach ($timeColumns as $col) {
                    $bKey = $col['key'];
                    $bucketExecs = $executionsByBucket[$bKey] ?? [];
                    $cellVal = '';

                    foreach ($bucketExecs as $entry) {
                        if ($ciId === null) {
                            $cellVal = $this->formatResultLabel($entry['exec']->result);
                        } else {
                            $matchedItem = null;
                            foreach ($entry['items'] as $itemObj) {
                                if ((int) $itemObj->checklist_item_id === $ciId) {
                                    $matchedItem = $itemObj;
                                    break;
                                }
                            }
                            if ($matchedItem !== null) {
                                $cellVal = $this->formatResultLabel($matchedItem->result);
                            } elseif (empty($entry['items'])) {
                                // Execution recorded without item breakdown (e.g. corrective auto-OK)
                                $cellVal = $this->formatResultLabel($entry['exec']->result);
                            }
                        }
                    }

                    $resultsByBucket[$bKey] = $cellVal;
                }

                $checklistRows[] = [
                    'id' => $ciId,
                    'label' => $ci['label'],
                    'results' => $resultsByBucket,
                ];
            }

            // Extract audit notes for each bucket in chronological bucket order
            ksort($executionsByBucket);
            foreach ($executionsByBucket as $bucketExecs) {
                $countExecs = count($bucketExecs);

                for ($i = 0; $i < $countExecs; $i++) {
                    $entry = $bucketExecs[$i];
                    $exec = $entry['exec'];
                    $timePrefix = $this->formatNoteTimePrefix($mode, $entry['performed_at']);
                    $recordNote = trim((string) ($exec->note ?? ''));

                    // Record-level note
                    if ($recordNote !== '') {
                        $fixedSuffix = '';
                        if ($exec->result === 'not_ok') {
                            $fixDate = $this->findLaterOkDateForRecord($bucketExecs, $i);
                            if ($fixDate !== null) {
                                $fixedSuffix = " (Sudah diperbaiki pada {$fixDate})";
                            }
                        }
                        $auditNotes[] = $this->formatNoteLine(
                            $asset['number'],
                            $timePrefix,
                            null,
                            $recordNote . $fixedSuffix
                        );
                    }

                    // Checklist-item-level notes
                    foreach ($entry['items'] as $itemObj) {
                        $itemNote = trim((string) ($itemObj->note ?? ''));
                        if ($itemNote === '') {
                            continue;
                        }

                        $fixedSuffix = '';
                        if ($itemObj->result === 'not_ok') {
                            $fixDate = $this->findLaterOkDateForItem($bucketExecs, $i, (int) $itemObj->checklist_item_id);
                            if ($fixDate !== null) {
                                $fixedSuffix = " (Sudah diperbaiki pada {$fixDate})";
                            }
                        }

                        $itemLabel = trim((string) ($itemObj->item_label ?? ''));
                        $auditNotes[] = $this->formatNoteLine(
                            $asset['number'],
                            $timePrefix,
                            $itemLabel !== '' ? $itemLabel : null,
                            $itemNote . $fixedSuffix
                        );
                    }
                }
            }

            $finalAssets[] = [
                'asset_id' => $aid,
                'number' => $asset['number'],
                'type_label' => $asset['type_label'],
                'brand' => $asset['brand'],
                'specification' => $asset['specification'],
                'level_1' => $asset['level_1'],
                'level_2' => $asset['level_2'],
                'level_3' => $asset['level_3'],
                'performers_text' => !empty($uniquePerformers) ? implode("\n", $uniquePerformers) : '-',
                'checklist_rows' => $checklistRows,
            ];
        }

        $frequencyTitle = $this->formatFrequencyTitle($intervalValue, $intervalUnit);
        $title = $subjectName !== '' ? "{$frequencyTitle} {$subjectName}" : $frequencyTitle;
        $typeSlug = Str::slug($typeName ?: 'maintenance') ?: 'maintenance';

        return [
            'mode' => $mode,
            'header' => [
                'title' => $title,
                'table_group_title' => $mode === 'yearly' ? 'Checklist' : $frequencyTitle,
                'instruction' => $instructionText,
                'schedule_label' => $this->formatIntervalLabel($intervalValue, $intervalUnit),
                'month_label' => $monthLabel,
                'year_label' => $yearLabel,
            ],
            'time_columns' => $timeColumns,
            'assets' => $finalAssets,
            'notes' => $auditNotes,
            'exported_by' => trim($exportedByName) !== '' ? trim($exportedByName) : '-',
            'filename_base' => "checklist_maintenance_{$typeSlug}_{$intervalValue}{$intervalUnit}_{$periodSlug}",
        ];
    }

    /**
     * @return array{0: Carbon, 1: Carbon, 2: array<int, array{key: int, label: string}>, 3: ?string, 4: string, 5: string}
     */
    protected function resolvePeriodAndColumns(string $mode, int $intervalValue, int $year, ?int $month): array
    {
        $step = max(1, $intervalValue);
        $now = now();
        $todayEnd = $now->copy()->endOfDay();

        if ($mode === 'daily') {
            $m = max(1, min(12, $month ?? 1));
            $start = Carbon::create($year, $m, 1, 0, 0, 0);
            $end = $start->copy()->endOfMonth()->endOfDay();
            if ($end->gt($todayEnd)) {
                $end = $todayEnd->copy();
            }

            $daysInMonth = (int) $start->daysInMonth;
            $effectiveDays = ($year === (int) $now->year && $m === (int) $now->month)
                ? min($daysInMonth, (int) $now->day)
                : $daysInMonth;
            $slotCount = max(1, (int) ceil($effectiveDays / $step));
            $cols = [];
            for ($d = 1; $d <= $slotCount; $d++) {
                $cols[] = ['key' => $d, 'label' => (string) $d];
            }

            return [
                $start,
                $end,
                $cols,
                self::INDONESIAN_MONTHS[$m] ?? (string) $m,
                (string) $year,
                sprintf('%04d-%02d', $year, $m),
            ];
        }

        if ($mode === 'weekly') {
            $m = max(1, min(12, $month ?? 1));
            $start = Carbon::create($year, $m, 1, 0, 0, 0);
            $end = $start->copy()->endOfMonth()->endOfDay();
            if ($end->gt($todayEnd)) {
                $end = $todayEnd->copy();
            }

            $daysInMonth = (int) $start->daysInMonth;
            $effectiveDays = ($year === (int) $now->year && $m === (int) $now->month)
                ? min($daysInMonth, (int) $now->day)
                : $daysInMonth;
            $effectiveWeeks = (int) ceil($effectiveDays / 7);
            $slotCount = max(1, (int) ceil($effectiveWeeks / $step));
            $cols = [];
            for ($w = 1; $w <= $slotCount; $w++) {
                $cols[] = ['key' => $w, 'label' => (string) $w];
            }

            return [
                $start,
                $end,
                $cols,
                self::INDONESIAN_MONTHS[$m] ?? (string) $m,
                (string) $year,
                sprintf('%04d-%02d', $year, $m),
            ];
        }

        if ($mode === 'monthly') {
            $start = Carbon::create($year, 1, 1, 0, 0, 0);
            $end = Carbon::create($year, 12, 31, 23, 59, 59);
            if ($end->gt($todayEnd)) {
                $end = $todayEnd->copy();
            }

            $effectiveMonths = $year === (int) $now->year
                ? (int) $now->month
                : 12;
            $slotCount = max(1, (int) ceil($effectiveMonths / $step));
            $cols = [];
            for ($m = 1; $m <= $slotCount; $m++) {
                $cols[] = ['key' => $m, 'label' => (string) $m];
            }

            return [$start, $end, $cols, null, (string) $year, (string) $year];
        }

        // Yearly (interval_unit === 'month' && interval_value >= 12)
        $spanYears = max(1, (int) ceil($step / 12));
        $endYear = $year + $spanYears - 1;
        $start = Carbon::create($year, 1, 1, 0, 0, 0);
        $end = Carbon::create($endYear, 12, 31, 23, 59, 59);
        if ($end->gt($todayEnd)) {
            $end = $todayEnd->copy();
        }
        $yearLabel = $spanYears > 1 ? "{$year}-{$endYear}" : (string) $year;

        return [
            $start,
            $end,
            [['key' => 1, 'label' => 'Checklist']],
            null,
            $yearLabel,
            $yearLabel,
        ];
    }

    protected function resolveBucketKey(string $mode, int $intervalValue, Carbon $performedAt): int
    {
        $step = max(1, $intervalValue);

        return match ($mode) {
            'daily' => (int) floor(($performedAt->day - 1) / $step) + 1,
            'weekly' => (int) floor(((int) ceil($performedAt->day / 7) - 1) / $step) + 1,
            'monthly' => (int) floor(($performedAt->month - 1) / $step) + 1,
            default => 1,
        };
    }

    protected function formatResultLabel(?string $result): string
    {
        return match ($result) {
            'ok' => 'OK',
            'not_ok' => 'Not OK',
            default => '',
        };
    }

    protected function formatNoteTimePrefix(string $mode, Carbon $performedAt): string
    {
        return match ($mode) {
            'daily' => 'pada hari ' . (int) $performedAt->day,
            'weekly' => 'pada minggu ' . (int) ceil($performedAt->day / 7),
            'monthly' => 'pada bulan ' . (int) $performedAt->month,
            default => '',
        };
    }

    protected function formatNoteLine(string $assetNumber, string $timePrefix, ?string $itemLabel, string $noteText): string
    {
        $prefix = $assetNumber;
        if ($timePrefix !== '') {
            $prefix .= " {$timePrefix}";
        }
        if ($itemLabel !== null && $itemLabel !== '') {
            $prefix .= " ({$itemLabel})";
        }

        return "{$prefix} : {$noteText}";
    }

    /**
     * Find the date of the first later execution in the same bucket that revised overall result to 'ok'.
     *
     * @param  array<int, array{exec: object, performed_at: Carbon, items: array<int, object>}>  $bucketExecs
     */
    protected function findLaterOkDateForRecord(array $bucketExecs, int $currentIndex): ?string
    {
        $count = count($bucketExecs);
        for ($j = $currentIndex + 1; $j < $count; $j++) {
            if (($bucketExecs[$j]['exec']->result ?? null) === 'ok') {
                return $bucketExecs[$j]['performed_at']->format('d/m/Y');
            }
        }

        return null;
    }

    /**
     * Find the date of the first later execution in the same bucket that revised a specific checklist item to 'ok'.
     *
     * @param  array<int, array{exec: object, performed_at: Carbon, items: array<int, object>}>  $bucketExecs
     */
    protected function findLaterOkDateForItem(array $bucketExecs, int $currentIndex, int $checklistItemId): ?string
    {
        $count = count($bucketExecs);
        for ($j = $currentIndex + 1; $j < $count; $j++) {
            $laterItems = $bucketExecs[$j]['items'];
            if (empty($laterItems)) {
                if (($bucketExecs[$j]['exec']->result ?? null) === 'ok') {
                    return $bucketExecs[$j]['performed_at']->format('d/m/Y');
                }
                continue;
            }

            foreach ($laterItems as $itemObj) {
                if ((int) $itemObj->checklist_item_id === $checklistItemId && $itemObj->result === 'ok') {
                    return $bucketExecs[$j]['performed_at']->format('d/m/Y');
                }
            }
        }

        return null;
    }

    /**
     * Build an O(1) lookup of [location_id => ['level_1' => ..., 'level_2' => ..., 'level_3' => ...]].
     *
     * @return array<int, array{level_1: string, level_2: string, level_3: string}>
     */
    protected function buildLocationLevelsMap(): array
    {
        $locations = Location::query()->toBase()->get(['id', 'name', 'parent_id']);
        $byId = [];
        foreach ($locations as $loc) {
            $byId[(int) $loc->id] = [
                'id' => (int) $loc->id,
                'name' => trim((string) ($loc->name ?? '')),
                'parent_id' => $loc->parent_id !== null ? (int) $loc->parent_id : null,
            ];
        }

        $map = [];
        foreach ($byId as $id => $node) {
            $chain = [$node['name']];
            $curr = $node;
            $visited = [$id => true];

            while ($curr['parent_id'] !== null && isset($byId[$curr['parent_id']])) {
                $pid = $curr['parent_id'];
                if (isset($visited[$pid])) {
                    break;
                }
                $visited[$pid] = true;
                $parent = $byId[$pid];
                array_unshift($chain, $parent['name']);
                $curr = $parent;
            }

            $level1 = $chain[0] ?? '';
            $level2 = $chain[1] ?? '';
            $level3 = count($chain) >= 3 ? implode(', ', array_slice($chain, 2)) : '';

            $map[$id] = [
                'level_1' => $level1 !== '' ? $level1 : '-',
                'level_2' => $level2 !== '' ? $level2 : '-',
                'level_3' => $level3 !== '' ? $level3 : '-',
            ];
        }

        return $map;
    }
}
