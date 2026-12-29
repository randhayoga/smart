<?php

namespace App\Services\Inventory;

use App\Enums\AssetCondition;
use App\Enums\AssetLifecycleAction;
use App\Enums\AssetStatus;
use App\Models\Inventory\Asset;
use App\Models\Inventory\AssetPreventiveMaintenance;
use App\Models\Inventory\PreventiveMaintenanceSchedule;
use App\Models\Master\Location;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * High-performance flat query service for Preventive Maintenance pages, scanner summaries, and asset history.
 */
class PreventiveMaintenanceQueryService
{
    public const PAUSED_CONDITIONS = [
        AssetCondition::RUSAK->value,
        AssetCondition::DITANDAI_RUSAK_TOTAL->value,
        AssetCondition::RUSAK_TOTAL->value,
        AssetCondition::HILANG->value,
    ];

    public const DISALLOWED_STATUSES = [
        AssetStatus::BELUM_DIVERIFIKASI->value,
        AssetStatus::VERIFIKASI_DITOLAK->value,
        AssetStatus::LISENSI_KEDALUWARSA->value,
        AssetStatus::DIHAPUS->value,
    ];

    /**
     * Resolve organizer name scope ('CFS' or 'ICT') for organizer-scoped users, or null for unrestricted roles.
     */
    public function resolveOrganizerScopeForUser(?User $user): ?string
    {
        if (!$user) {
            return null;
        }

        $role = strtolower((string) $user->role);
        if ($role === 'organizer_cfs') {
            return 'CFS';
        }
        if ($role === 'organizer_ict') {
            return 'ICT';
        }

        return null;
    }

    /**
     * Fetch paginated asset preventive maintenance schedule status rows and KPI summary counts.
     *
     * @param array<string, mixed> $filters
     * @return array{rows: array<int, array<string, mixed>>, pagination: array<string, int>, kpis: array<string, int>}
     */
    public function getPaginatedList(array $filters, ?User $user = null): array
    {
        $now = now();
        $todayStartCarbon = $now->copy()->startOfDay();
        $todayEndCarbon = $now->copy()->endOfDay();
        $todayStart = $todayStartCarbon->toDateTimeString();
        $todayEnd = $todayEndCarbon->toDateTimeString();
        $maxDueAt = $todayEndCarbon->copy()->addDays(365)->toDateTimeString();
        $includeKpis = filter_var($filters['include_kpis'] ?? true, FILTER_VALIDATE_BOOLEAN);

        $baseQuery = DB::table('asset_preventive_maintenance_statuses as apms')
            ->join('preventive_maintenance_schedules as pms', 'pms.id', '=', 'apms.schedule_id')
            ->join('assets as a', 'a.id', '=', 'apms.asset_id')
            ->join('lots as l', 'l.id', '=', 'a.lot_id')
            ->join('models as m', 'm.id', '=', 'l.model_id')
            ->join('types as t', 't.id', '=', 'm.type_id')
            ->leftJoin('categories as c', 'c.id', '=', 't.category_id')
            ->leftJoin('brands as b', 'b.id', '=', 'm.brand_id')
            ->leftJoin('organizers as o', 'o.id', '=', 'l.organizer_id')
            ->where('pms.is_active', true)
            ->where('apms.next_due_at', '<=', $maxDueAt)
            ->where('t.is_consumable', false)
            ->where(function ($q) {
                $q->whereNull('c.code')->orWhere('c.code', '!=', 'SOFT');
            })
            ->where('a.active_status', 'aktif')
            ->whereNull('a.approval_status')
            ->whereNotIn('a.status', self::DISALLOWED_STATUSES);

        $defaultOrgScope = $this->resolveOrganizerScopeForUser($user);
        if (!empty($filters['organizer_id'])) {
            $baseQuery->where('l.organizer_id', (int) $filters['organizer_id']);
        } elseif ($defaultOrgScope !== null) {
            $baseQuery->whereRaw('UPPER(o.name) = ?', [$defaultOrgScope]);
        }

        if (!empty($filters['type_id'])) {
            $baseQuery->where('t.id', (int) $filters['type_id']);
        }

        if (!empty($filters['schedule_id'])) {
            $baseQuery->where('pms.id', (int) $filters['schedule_id']);
        }

        if (!empty($filters['last_result']) && in_array($filters['last_result'], ['ok', 'not_ok', 'never'], true)) {
            if ($filters['last_result'] === 'never') {
                $baseQuery->whereNull('apms.last_performed_at');
            } else {
                $baseQuery->where('apms.last_result', $filters['last_result']);
            }
        }

        if (!empty($filters['search'])) {
            $term = '%' . trim((string) $filters['search']) . '%';
            $baseQuery->where(function ($q) use ($term) {
                $q->where('a.number', 'like', $term)
                    ->orWhere('a.legacy_number', 'like', $term)
                    ->orWhere('m.name', 'like', $term)
                    ->orWhere('t.name', 'like', $term);
            });
        }

        $dateAddExpr = DB::connection()->getDriverName() === 'sqlsrv'
            ? 'DATEADD(day, pms.reminder_days_before, ?)'
            : 'DATE_ADD(?, INTERVAL pms.reminder_days_before DAY)';

        $kpiRow = $includeKpis
            ? (clone $baseQuery)->selectRaw(
                "COUNT(*) as total_count,
                SUM(CASE WHEN a.condition IN ('rusak', 'ditandai_rusak_total', 'rusak_total', 'hilang') THEN 1 ELSE 0 END) as paused_count,
                SUM(CASE WHEN a.condition NOT IN ('rusak', 'ditandai_rusak_total', 'rusak_total', 'hilang') AND apms.next_due_at < ? THEN 1 ELSE 0 END) as overdue_count,
                SUM(CASE WHEN a.condition NOT IN ('rusak', 'ditandai_rusak_total', 'rusak_total', 'hilang') AND apms.next_due_at >= ? AND apms.next_due_at <= {$dateAddExpr} THEN 1 ELSE 0 END) as due_soon_count,
                SUM(CASE WHEN apms.last_performed_at >= ? AND apms.last_performed_at <= ? THEN 1 ELSE 0 END) as completed_today_count",
                [$todayStart, $todayStart, $todayEnd, $todayStart, $todayEnd]
            )->first()
            : null;

        $dueState = $filters['due_state'] ?? null;
        if ($dueState === 'paused') {
            $baseQuery->whereIn('a.condition', self::PAUSED_CONDITIONS);
        } elseif ($dueState === 'overdue') {
            $baseQuery->whereNotIn('a.condition', self::PAUSED_CONDITIONS)
                ->where('apms.next_due_at', '<', $todayStart);
        } elseif ($dueState === 'due_soon') {
            $baseQuery->whereNotIn('a.condition', self::PAUSED_CONDITIONS)
                ->where('apms.next_due_at', '>=', $todayStart)
                ->whereRaw("apms.next_due_at <= {$dateAddExpr}", [$todayEnd]);
        } elseif ($dueState === 'up_to_date') {
            $baseQuery->whereNotIn('a.condition', self::PAUSED_CONDITIONS)
                ->whereRaw("apms.next_due_at > {$dateAddExpr}", [$todayEnd]);
        }

        $perPage = $filters['per_page'] ?? 'all';
        $isAll = $perPage === 'all';
        $perPageInt = $isAll ? 5000 : max(1, min(200, (int) $perPage));
        $page = max(1, (int) ($filters['page'] ?? 1));

        if (!$isAll) {
            $totalFiltered = (clone $baseQuery)->count();
            $lastPage = max(1, (int) ceil($totalFiltered / $perPageInt));
            if ($page > $lastPage) {
                $page = $lastPage;
            }
        } else {
            $totalFiltered = 0;
            $lastPage = 1;
        }

        $rowsQuery = (clone $baseQuery)
            ->select([
                'apms.id',
                'apms.asset_id',
                'apms.schedule_id',
                'pms.type_id as schedule_type_id',
                'pms.asset_id as schedule_asset_id',
                'apms.last_performed_at',
                'apms.last_result',
                'apms.next_due_at',
                'pms.interval_value',
                'pms.interval_unit',
                'pms.due_day',
                'pms.due_month',
                'pms.reminder_days_before',
                'a.number as asset_number',
                'a.condition as asset_condition',
                'a.status as asset_status',
                'a.active_status as asset_active_status',
                'a.location_id',
                'a.specification as asset_specification',
                'm.name as model_name',
                'm.specification as model_specification',
                'b.name as brand_name',
                'c.name as category_name',
                't.id as type_id',
                't.name as type_name',
                't.code as type_code',
                'l.organizer_id',
                'o.name as organizer_name',
            ])
            ->orderByRaw("CASE WHEN a.condition IN ('rusak', 'ditandai_rusak_total', 'rusak_total', 'hilang') THEN 2 ELSE 0 END ASC")
            ->orderBy('apms.next_due_at')
            ->orderBy('a.number');

        if (!$isAll) {
            $rowsQuery->forPage($page, $perPageInt);
        }

        $rawRows = $rowsQuery->get();
        if ($isAll) {
            $totalFiltered = $rawRows->count();
            $lastPage = max(1, (int) ceil($totalFiltered / $perPageInt));
        }

        if ($rawRows->isEmpty()) {
            $formattedRows = [];
        } else {
            $locationMap = Location::hierarchyMap();
            $pausedSet = array_flip(self::PAUSED_CONDITIONS);
            $todayStartTs = $todayStartCarbon->getTimestamp();
            $todayEndTs = $todayEndCarbon->getTimestamp();

            $formattedRows = $rawRows->map(function ($row) use ($locationMap, $pausedSet, $todayStartTs, $todayEndTs) {
                $locId = $row->location_id ? (int) $row->location_id : null;
                $locationName = ($locId && isset($locationMap[$locId])) ? $locationMap[$locId]['full_name'] : '-';
                $isPaused = isset($pausedSet[$row->asset_condition]);
                $nextDue = Carbon::parse($row->next_due_at);
                $nextDueTs = $nextDue->getTimestamp();

                if ($isPaused) {
                    $dueStateValue = 'paused';
                } elseif ($nextDueTs < $todayStartTs) {
                    $dueStateValue = 'overdue';
                } elseif ($nextDueTs <= $todayEndTs + ((int) $row->reminder_days_before * 86400)) {
                    $dueStateValue = 'due_soon';
                } else {
                    $dueStateValue = 'up_to_date';
                }

                $lastPerformed = $row->last_performed_at ? Carbon::parse($row->last_performed_at) : null;

                return [
                    'id' => (int) $row->id,
                    'asset_id' => (int) $row->asset_id,
                    'schedule_id' => (int) $row->schedule_id,
                    'schedule_type_id' => $row->schedule_type_id !== null ? (int) $row->schedule_type_id : null,
                    'schedule_asset_id' => $row->schedule_asset_id !== null ? (int) $row->schedule_asset_id : null,
                    'scope' => $row->schedule_asset_id !== null ? 'asset' : 'type',
                    'is_asset_specific' => $row->schedule_asset_id !== null,
                    'asset_number' => $row->asset_number,
                    'asset_condition' => $row->asset_condition,
                    'asset_status' => $row->asset_status,
                    'asset_active_status' => $row->asset_active_status,
                    'brand_name' => $row->brand_name ?? '-',
                    'model_name' => $row->model_name ?? '-',
                    'specification' => $row->asset_specification ?: ($row->model_specification ?: null),
                    'category_name' => $row->category_name ?? null,
                    'type_id' => (int) $row->type_id,
                    'type_name' => $row->type_name,
                    'type_code' => $row->type_code,
                    'organizer_id' => $row->organizer_id ? (int) $row->organizer_id : null,
                    'organizer_name' => $row->organizer_name ?? '-',
                    'location' => $locationName,
                    'interval_value' => (int) $row->interval_value,
                    'interval_unit' => $row->interval_unit,
                    'due_day' => $row->due_day !== null ? (int) $row->due_day : null,
                    'due_month' => $row->due_month !== null ? (int) $row->due_month : null,
                    'last_performed_at' => $lastPerformed?->toIso8601String(),
                    'last_performed_at_formatted' => $lastPerformed?->format('d-m-Y H:i:s') ?? '-',
                    'last_result' => $row->last_result,
                    'next_due_at' => $nextDue->toIso8601String(),
                    'next_due_at_formatted' => $nextDue->format('d-m-Y'),
                    'due_state' => $dueStateValue,
                ];
            })->values()->all();
        }

        return [
            'rows' => $formattedRows,
            'pagination' => [
                'current_page' => $page,
                'per_page' => $perPageInt,
                'total' => $totalFiltered,
                'last_page' => $lastPage,
            ],
            'kpis' => [
                'total_count' => (int) ($kpiRow->total_count ?? 0),
                'overdue_count' => (int) ($kpiRow->overdue_count ?? 0),
                'due_soon_count' => (int) ($kpiRow->due_soon_count ?? 0),
                'paused_count' => (int) ($kpiRow->paused_count ?? 0),
                'completed_today_count' => (int) ($kpiRow->completed_today_count ?? 0),
            ],
        ];
    }

    /**
     * Fetch active schedule summaries (and checklist items) for a single asset.
     * Returns an empty array immediately if the asset is software, consumable, or its Type has no active schedules.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAssetPreventiveMaintenanceSummary(Asset $asset): array
    {
        $asset->loadMissing('lot.model.type.category');
        $type = $asset->lot?->model?->type;

        if (!$type || $type->is_consumable || $asset->is_software) {
            return [];
        }

        $schedules = PreventiveMaintenanceSchedule::with('activeChecklistItems')
            ->where(function ($q) use ($type, $asset) {
                $q->where('type_id', $type->id)->orWhere('asset_id', $asset->id);
            })
            ->where('is_active', true)
            ->orderByRaw('CASE WHEN asset_id IS NOT NULL THEN 1 ELSE 0 END ASC')
            ->orderBy('interval_unit')
            ->orderBy('interval_value')
            ->get();

        if ($schedules->isEmpty()) {
            return [];
        }

        $statusesBySchedule = DB::table('asset_preventive_maintenance_statuses')
            ->where('asset_id', $asset->id)
            ->whereIn('schedule_id', $schedules->pluck('id')->all())
            ->get()
            ->keyBy('schedule_id');

        $todayStart = now()->startOfDay();
        $todayEnd = now()->endOfDay();
        $isPaused = in_array($asset->condition, self::PAUSED_CONDITIONS, true);

        return $schedules->map(function (PreventiveMaintenanceSchedule $schedule) use ($statusesBySchedule, $todayStart, $todayEnd, $isPaused) {
            $status = $statusesBySchedule->get($schedule->id);
            $nextDue = $status?->next_due_at
                ? Carbon::parse($status->next_due_at)
                : $schedule->computeInitialNextDueAt(now());

            if ($isPaused) {
                $dueStateValue = 'paused';
            } elseif ($nextDue->lt($todayStart)) {
                $dueStateValue = 'overdue';
            } elseif ($nextDue->lte($todayEnd->copy()->addDays((int) $schedule->reminder_days_before))) {
                $dueStateValue = 'due_soon';
            } else {
                $dueStateValue = 'up_to_date';
            }

            $reminderWindowStart = $nextDue->copy()->startOfDay()->subDays((int) $schedule->reminder_days_before);
            $isRecentlyCompleted = $status?->last_performed_at !== null
                && $status->last_result === 'ok'
                && $todayStart->lt($reminderWindowStart);

            return [
                'id' => $schedule->id,
                'schedule_id' => $schedule->id,
                'type_id' => $schedule->type_id,
                'asset_id' => $schedule->asset_id,
                'scope' => $schedule->asset_id !== null ? 'asset' : 'type',
                'is_asset_specific' => $schedule->asset_id !== null,
                'interval_value' => $schedule->interval_value,
                'interval_unit' => $schedule->interval_unit,
                'due_day' => $schedule->due_day,
                'due_month' => $schedule->due_month,
                'instruction' => $schedule->instruction,
                'reminder_days_before' => $schedule->reminder_days_before,
                'is_active' => $schedule->is_active,
                'last_performed_at' => $status?->last_performed_at ? Carbon::parse($status->last_performed_at)->toIso8601String() : null,
                'last_performed_at_formatted' => $status?->last_performed_at ? Carbon::parse($status->last_performed_at)->format('d-m-Y H:i') : '-',
                'last_result' => $status?->last_result,
                'next_due_at' => $nextDue->toIso8601String(),
                'next_due_at_formatted' => $nextDue->format('d-m-Y'),
                'due_state' => $dueStateValue,
                'is_recently_completed' => $isRecentlyCompleted,
                'is_reminder_paused' => $isPaused,
                'checklist_items' => $schedule->activeChecklistItems->map(fn ($ci) => [
                    'id' => $ci->id,
                    'schedule_id' => $ci->schedule_id,
                    'label' => $ci->label,
                    'sort_order' => $ci->sort_order,
                    'is_active' => $ci->is_active,
                ])->values()->all(),
            ];
        })->values()->all();
    }

    /**
     * Fetch both inherited Type schedules and asset-specific schedules configured for a single asset.
     *
     * @return array{type_schedules: array<int, array<string, mixed>>, asset_schedules: array<int, array<string, mixed>>}
     */
    public function getAssetScheduleConfigurations(Asset $asset): array
    {
        $asset->loadMissing('lot.model.type.category');
        $type = $asset->lot?->model?->type;

        if (!$type || $type->is_consumable || $asset->is_software) {
            return [
                'type_schedules' => [],
                'asset_schedules' => [],
            ];
        }

        $mapSchedule = fn (PreventiveMaintenanceSchedule $schedule) => [
            'id' => $schedule->id,
            'type_id' => $schedule->type_id,
            'asset_id' => $schedule->asset_id,
            'scope' => $schedule->asset_id !== null ? 'asset' : 'type',
            'is_asset_specific' => $schedule->asset_id !== null,
            'interval_value' => $schedule->interval_value,
            'interval_unit' => $schedule->interval_unit,
            'due_day' => $schedule->due_day,
            'due_month' => $schedule->due_month,
            'instruction' => $schedule->instruction,
            'reminder_days_before' => $schedule->reminder_days_before,
            'is_active' => $schedule->is_active,
            'checklist_items' => $schedule->checklistItems->map(fn ($ci) => [
                'id' => $ci->id,
                'schedule_id' => $ci->schedule_id,
                'label' => $ci->label,
                'sort_order' => $ci->sort_order,
                'is_active' => $ci->is_active,
            ])->values()->all(),
        ];

        $typeSchedules = PreventiveMaintenanceSchedule::with('checklistItems')
            ->where('type_id', $type->id)
            ->orderBy('interval_unit')
            ->orderBy('interval_value')
            ->get()
            ->map($mapSchedule)
            ->values()
            ->all();

        $assetSchedules = PreventiveMaintenanceSchedule::with('checklistItems')
            ->where('asset_id', $asset->id)
            ->orderBy('interval_unit')
            ->orderBy('interval_value')
            ->get()
            ->map($mapSchedule)
            ->values()
            ->all();

        return [
            'type_schedules' => $typeSchedules,
            'asset_schedules' => $assetSchedules,
        ];
    }

    /**
     * Fetch lightweight same-type schedule templates (from sibling assets) and unique checklist item labels
     * to help admins copy consistent asset-specific schedules without typos or formatting drift.
     *
     * @return array{
     *     templates: array<int, array<string, mixed>>,
     *     checklist_labels: array<int, string>
     * }
     */
    public function getScheduleSuggestionsForAsset(Asset $asset): array
    {
        $asset->loadMissing('lot.model.type');
        $typeId = $asset->lot?->model?->type_id;

        if (!$typeId) {
            return [
                'templates' => [],
                'checklist_labels' => [],
            ];
        }

        // Intervals already configured on the Type or on this specific Asset cannot be duplicated
        $occupiedIntervals = [];
        $existingOwnAndType = DB::table('preventive_maintenance_schedules')
            ->where(function ($q) use ($typeId, $asset) {
                $q->where('type_id', $typeId)->orWhere('asset_id', $asset->id);
            })
            ->get(['id', 'interval_value', 'interval_unit']);

        $allTypeScopeScheduleIds = [];
        foreach ($existingOwnAndType as $row) {
            $occupiedIntervals["{$row->interval_value}:{$row->interval_unit}"] = true;
            $allTypeScopeScheduleIds[] = (int) $row->id;
        }

        // Sibling asset-specific schedules under the same Type
        $siblingSchedules = DB::table('preventive_maintenance_schedules as pms')
            ->join('assets as a', 'a.id', '=', 'pms.asset_id')
            ->join('lots as l', 'l.id', '=', 'a.lot_id')
            ->join('models as m', 'm.id', '=', 'l.model_id')
            ->where('m.type_id', $typeId)
            ->where('pms.asset_id', '!=', $asset->id)
            ->where('pms.is_active', true)
            ->orderBy('pms.interval_unit')
            ->orderBy('pms.interval_value')
            ->orderBy('pms.id')
            ->get([
                'pms.id',
                'pms.interval_value',
                'pms.interval_unit',
                'pms.due_day',
                'pms.due_month',
                'pms.reminder_days_before',
                'pms.instruction',
            ]);

        foreach ($siblingSchedules as $row) {
            $allTypeScopeScheduleIds[] = (int) $row->id;
        }
        $allTypeScopeScheduleIds = array_values(array_unique($allTypeScopeScheduleIds));

        $itemsBySchedule = [];
        $uniqueLabels = [];
        $seenLabels = [];

        if (!empty($allTypeScopeScheduleIds)) {
            $checklistRows = DB::table('preventive_maintenance_checklist_items')
                ->whereIn('schedule_id', $allTypeScopeScheduleIds)
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get(['schedule_id', 'label']);

            foreach ($checklistRows as $ci) {
                $label = trim((string) ($ci->label ?? ''));
                if ($label === '') {
                    continue;
                }
                $itemsBySchedule[(int) $ci->schedule_id][] = $label;

                $normLabel = mb_strtolower((string) preg_replace('/\s+/', ' ', $label));
                if (!isset($seenLabels[$normLabel])) {
                    $seenLabels[$normLabel] = true;
                    $uniqueLabels[] = $label;
                }
            }
        }

        // Deduplicate sibling templates by (interval, normalized instruction, normalized checklist labels)
        $templatesMap = [];
        foreach ($siblingSchedules as $sched) {
            $intervalKey = "{$sched->interval_value}:{$sched->interval_unit}";
            if (isset($occupiedIntervals[$intervalKey])) {
                continue;
            }

            $labels = $itemsBySchedule[(int) $sched->id] ?? [];
            $normInstruction = mb_strtolower(trim((string) preg_replace('/\s+/', ' ', (string) ($sched->instruction ?? ''))));
            $normLabels = array_map(
                fn (string $lbl) => mb_strtolower(trim((string) preg_replace('/\s+/', ' ', $lbl))),
                $labels
            );
            $sig = $intervalKey . '|' . $normInstruction . '|' . implode('|', $normLabels);

            if (!isset($templatesMap[$sig])) {
                $templatesMap[$sig] = [
                    'signature' => md5($sig),
                    'interval_value' => (int) $sched->interval_value,
                    'interval_unit' => (string) $sched->interval_unit,
                    'due_day' => $sched->due_day !== null ? (int) $sched->due_day : null,
                    'due_month' => $sched->due_month !== null ? (int) $sched->due_month : null,
                    'reminder_days_before' => (int) ($sched->reminder_days_before ?? 0),
                    'instruction' => trim((string) ($sched->instruction ?? '')),
                    'checklist_items' => $labels,
                    'asset_count' => 1,
                ];
            } else {
                $templatesMap[$sig]['asset_count']++;
            }
        }

        $templates = array_values($templatesMap);
        usort($templates, fn (array $a, array $b) => $b['asset_count'] <=> $a['asset_count']);
        natcasesort($uniqueLabels);

        return [
            'templates' => $templates,
            'checklist_labels' => array_values($uniqueLabels),
        ];
    }

    /**
     * Fetch flattened AssetLifecycle rows filtered to preventive maintenance events for a single asset.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getPreventiveLifecyclesForAsset(int $assetId): array
    {
        $rows = DB::table('asset_lifecycles as al')
            ->leftJoin('requests as r', 'r.id', '=', 'al.request_id')
            ->where('al.asset_id', $assetId)
            ->where('al.action_type', AssetLifecycleAction::PERAWATAN_PREVENTIF->value)
            ->orderByDesc('al.start_date')
            ->orderByDesc('al.id')
            ->get([
                'al.id',
                'al.status',
                'al.condition',
                'al.action_type',
                'al.start_date',
                'al.actor_id',
                'al.note',
                'al.previous_state',
                'al.request_id',
                'r.request_number',
            ]);

        if ($rows->isEmpty()) {
            return [];
        }

        $actorIds = $rows->pluck('actor_id')->filter()->unique()->values()->all();
        $actorNames = !empty($actorIds)
            ? DB::connection('user_hris')
                ->table('hrd_employee')
                ->whereIn('id', $actorIds)
                ->pluck('employee_name', 'id')
                ->all()
            : [];

        return $rows->map(function ($row) use ($actorNames) {
            $previousState = is_string($row->previous_state)
                ? json_decode($row->previous_state, true)
                : (is_array($row->previous_state) ? $row->previous_state : null);

            return [
                'id' => (int) $row->id,
                'waktu' => $row->start_date ? Carbon::parse($row->start_date)->format('d-m-Y H:i:s') : '-',
                'status' => $row->status ?? '-',
                'condition' => $row->condition ?? '-',
                'action_type' => $row->action_type ?? '-',
                'aktor' => $row->actor_id && isset($actorNames[(int) $row->actor_id]) ? $actorNames[(int) $row->actor_id] : '-',
                'catatan' => $row->note ?? '-',
                'proof_url' => is_array($previousState) ? ($previousState['proof_url'] ?? null) : null,
                'request_id' => $row->request_id ? (int) $row->request_id : null,
                'request_number' => $row->request_number,
            ];
        })->values()->all();
    }

    /**
     * Fetch chronological preventive maintenance execution history for an asset.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getHistoryForAsset(int $assetId, ?int $scheduleId = null): array
    {
        $query = AssetPreventiveMaintenance::with([
            'schedule',
            'performer:id,employee_id,employee_name',
            'items.checklistItem:id,label',
        ])
            ->where('asset_id', $assetId)
            ->orderByDesc('performed_at')
            ->orderByDesc('id');

        if ($scheduleId !== null) {
            $query->where('schedule_id', $scheduleId);
        }

        return $query->get()->map(function (AssetPreventiveMaintenance $pmRecord) {
            return [
                'id' => $pmRecord->id,
                'asset_id' => $pmRecord->asset_id,
                'schedule_id' => $pmRecord->schedule_id,
                'scope' => $pmRecord->schedule?->asset_id !== null ? 'asset' : 'type',
                'is_asset_specific' => $pmRecord->schedule?->asset_id !== null,
                'interval_value' => $pmRecord->schedule?->interval_value,
                'interval_unit' => $pmRecord->schedule?->interval_unit,
                'due_day' => $pmRecord->schedule?->due_day,
                'due_month' => $pmRecord->schedule?->due_month,
                'performed_by' => $pmRecord->performed_by,
                'performer_name' => $pmRecord->performer?->employee_name ?? '-',
                'performer_npk' => $pmRecord->performer?->employee_id ?? null,
                'performed_at' => $pmRecord->performed_at?->toIso8601String(),
                'performed_at_formatted' => $pmRecord->performed_at?->format('d-m-Y H:i') ?? '-',
                'result' => $pmRecord->result,
                'note' => $pmRecord->note,
                'attachment_url' => $pmRecord->attachment_url,
                'resulting_condition' => $pmRecord->resulting_condition,
                'corrective_maintenance_id' => $pmRecord->corrective_maintenance_id,
                'items' => $pmRecord->items->map(fn ($item) => [
                    'id' => $item->id,
                    'checklist_item_id' => $item->checklist_item_id,
                    'label' => $item->checklistItem?->label ?? '-',
                    'result' => $item->result,
                    'note' => $item->note,
                ])->values()->all(),
            ];
        })->values()->all();
    }

    /**
     * Fetch filter dropdown options (organizers, types with schedules, and schedules) for the exclusive page.
     *
     * @return array{organizers: array<int, array<string, mixed>>, types: array<int, array<string, mixed>>, schedules: array<int, array<string, mixed>>}
     */
    public function getFilterOptions(): array
    {
        $organizers = DB::table('organizers')
            ->select('id', 'name')
            ->orderBy('name')
            ->get()
            ->map(fn ($o) => ['id' => (int) $o->id, 'name' => $o->name])
            ->all();

        $schedules = DB::table('preventive_maintenance_schedules as pms')
            ->leftJoin('types as pt', 'pt.id', '=', 'pms.type_id')
            ->leftJoin('assets as a', 'a.id', '=', 'pms.asset_id')
            ->leftJoin('lots as l', 'l.id', '=', 'a.lot_id')
            ->leftJoin('models as m', 'm.id', '=', 'l.model_id')
            ->leftJoin('types as at', 'at.id', '=', 'm.type_id')
            ->where('pms.is_active', true)
            ->select([
                'pms.id',
                'pms.type_id',
                'pms.asset_id',
                'pms.interval_value',
                'pms.interval_unit',
                'pms.due_day',
                'pms.due_month',
                'a.number as asset_number',
                DB::raw('COALESCE(pms.type_id, at.id) as effective_type_id'),
                DB::raw('COALESCE(pt.name, at.name) as type_name'),
                DB::raw('COALESCE(pt.code, at.code) as type_code'),
            ])
            ->orderByRaw('COALESCE(pt.name, at.name) ASC')
            ->orderBy('pms.interval_unit')
            ->orderBy('pms.interval_value')
            ->get()
            ->filter(fn ($s) => $s->effective_type_id !== null);

        $types = $schedules
            ->unique('effective_type_id')
            ->map(fn ($s) => [
                'id' => (int) $s->effective_type_id,
                'name' => $s->type_name,
                'code' => $s->type_code,
            ])
            ->sortBy('name')
            ->values()
            ->all();

        return [
            'organizers' => $organizers,
            'types' => $types,
            'schedules' => $schedules->map(fn ($s) => [
                'id' => (int) $s->id,
                'type_id' => (int) $s->effective_type_id,
                'asset_id' => $s->asset_id !== null ? (int) $s->asset_id : null,
                'asset_number' => $s->asset_number,
                'is_asset_specific' => $s->asset_id !== null,
                'interval_value' => (int) $s->interval_value,
                'interval_unit' => $s->interval_unit,
                'due_day' => $s->due_day !== null ? (int) $s->due_day : null,
                'due_month' => $s->due_month !== null ? (int) $s->due_month : null,
                'type_name' => $s->type_name,
            ])->values()->all(),
        ];
    }

}
