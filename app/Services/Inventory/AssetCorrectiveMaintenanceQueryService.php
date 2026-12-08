<?php

namespace App\Services\Inventory;

use App\Enums\AssetCorrectiveMaintenanceSource;
use App\Models\Inventory\Asset;
use App\Models\Inventory\AssetCorrectiveMaintenance;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Federated query service for Asset Corrective Maintenance history and TiSu category options.
 *
 * Merges local SMART/AMS corrective records from SMART.dbo.asset_corrective_maintenances
 * with live closed ticket records from RE_TICKETING (TiSu) without duplicating TiSu rows locally.
 */
class AssetCorrectiveMaintenanceQueryService
{
    private const TISU_CLOSED_STATUS_ID = 5;

    private const MASTER_CATALOG_CACHE_KEY = 'tisu:corrective_maintenance:master_catalog';

    private const MASTER_CATALOG_TTL_SECONDS = 600;

    /**
     * Maps SMART lot organizer names to RE_TICKETING division codes.
     *
     * @var array<string, string>
     */
    private const ORGANIZER_TO_DIVISION_CODE = [
        'ICT' => 'IT',
        'CFS' => 'FCT',
    ];

    /**
     * Determine whether live RE_TICKETING integration is enabled.
     */
    public function isTicketingEnabled(): bool
    {
        return (bool) config('database.ticketing_enabled', false);
    }

    /**
     * Resolve the RE_TICKETING division code corresponding to an asset's lot organizer.
     */
    public function resolveDivisionCodeForAsset(Asset $asset): ?string
    {
        $asset->loadMissing('lot.organizer');
        $organizerName = strtoupper(trim((string) ($asset->lot?->organizer?->name ?? '')));

        return self::ORGANIZER_TO_DIVISION_CODE[$organizerName] ?? null;
    }

    /**
     * Fetch active RE_TICKETING categories and nested category_details scoped to the asset's organizer.
     *
     * @return array<int, array{id: int, name: string, details: array<int, array{id: int, category_id: int, name: string}>}>
     */
    public function getCategoriesForAsset(Asset $asset): array
    {
        if (! $this->isTicketingEnabled()) {
            return [];
        }

        $divisionCode = $this->resolveDivisionCodeForAsset($asset);
        if ($divisionCode === null) {
            return [];
        }

        $catalog = $this->getMasterCatalog();

        return $catalog['by_division'][$divisionCode] ?? [];
    }

    /**
     * Validate that a submitted category_id / category_detail_id pair belongs to the asset's organizer in RE_TICKETING.
     * Uses a single SQL JOIN query when ticketing is enabled.
     *
     * @return array{category_invalid: bool, category_detail_invalid: bool}
     */
    public function validateCategorySelection(Asset $asset, ?int $categoryId, ?int $categoryDetailId): array
    {
        $result = [
            'category_invalid' => false,
            'category_detail_invalid' => false,
        ];

        if ($categoryId === null && $categoryDetailId === null) {
            return $result;
        }

        if ($categoryDetailId !== null && $categoryId === null) {
            $result['category_detail_invalid'] = true;

            return $result;
        }

        if (! $this->isTicketingEnabled()) {
            return $result;
        }

        $divisionCode = $this->resolveDivisionCodeForAsset($asset);
        if ($divisionCode === null) {
            $result['category_invalid'] = $categoryId !== null;
            $result['category_detail_invalid'] = $categoryDetailId !== null;

            return $result;
        }

        try {
            $query = DB::connection('ticketing')
                ->table('categories as c')
                ->join('divisions as d', 'd.id', '=', 'c.division_id')
                ->where('c.id', $categoryId)
                ->where('d.code', $divisionCode)
                ->whereNull('d.deleted_at')
                ->whereNull('c.deleted_at');

            if ($categoryDetailId !== null) {
                $row = $query
                    ->leftJoin('category_details as cd', function ($join) use ($categoryDetailId) {
                        $join->on('cd.category_id', '=', 'c.id')
                            ->where('cd.id', '=', $categoryDetailId)
                            ->whereNull('cd.deleted_at');
                    })
                    ->select(['c.id as cat_id', 'cd.id as detail_id'])
                    ->first();

                if (! $row) {
                    $result['category_invalid'] = true;
                } elseif ($row->detail_id === null) {
                    $result['category_detail_invalid'] = true;
                }

                return $result;
            }

            if (! $query->exists()) {
                $result['category_invalid'] = true;
            }
        } catch (Throwable $e) {
            Log::warning('Failed to validate RE_TICKETING category selection.', [
                'asset_id' => $asset->id,
                'category_id' => $categoryId,
                'category_detail_id' => $categoryDetailId,
                'error' => $e->getMessage(),
            ]);
        }

        return $result;
    }

    /**
     * Fetch merged SMART/AMS and live closed TiSu corrective maintenance history for an asset.
     */
    public function getHistoryForAsset(Asset $asset): Collection
    {
        $localRecords = AssetCorrectiveMaintenance::query()
            ->with([
                'maintainer:id,employee_name,employee_id',
                'user:id,employee_name,employee_id',
            ])
            ->where('asset_id', $asset->id)
            ->orderByDesc('maintained_at')
            ->orderByDesc('id')
            ->get();

        $tisuData = $this->fetchClosedTisuData($asset);
        $tisuRows = $tisuData['rows'];
        $ticketCategories = $tisuData['ticket_categories'];
        $ticketCategoryDetails = $tisuData['ticket_category_details'];
        $ticketAttachments = $tisuData['ticket_attachments'];

        $hasCategoriesToResolve = $localRecords->contains(fn ($r) => $r->category_id !== null || $r->category_detail_id !== null)
            || $ticketCategories->isNotEmpty()
            || $ticketCategoryDetails->isNotEmpty();

        $catalog = ($hasCategoriesToResolve && $this->isTicketingEnabled())
            ? $this->getMasterCatalog()
            : ['category_names' => [], 'detail_names' => []];

        $categoryNames = $catalog['category_names'];
        $categoryDetailNames = $catalog['detail_names'];

        $usersByEmployeeId = $this->resolveUsersByEmployeeIds(
            $tisuRows->flatMap(fn ($row) => [$row->maintainer_employee_id, $row->user_employee_id])->all()
        );

        $localMapped = $localRecords->map(function (AssetCorrectiveMaintenance $item) use ($categoryNames, $categoryDetailNames) {
            return $this->formatLocalItem($item, $categoryNames, $categoryDetailNames);
        });

        $tisuMapped = $tisuRows->map(function ($row) use (
            $ticketCategories,
            $ticketCategoryDetails,
            $ticketAttachments,
            $categoryNames,
            $categoryDetailNames,
            $usersByEmployeeId,
            $asset
        ) {
            $ticketId = (int) $row->ticket_id;
            $catId = $ticketCategories->has($ticketId) ? (int) $ticketCategories->get($ticketId)->category_id : null;
            $catDetailId = $ticketCategoryDetails->has($ticketId) ? (int) $ticketCategoryDetails->get($ticketId)->category_detail_id : null;

            $maintainerEmpId = $this->normalizeOptionalString($row->maintainer_employee_id);
            $userEmpId = $this->normalizeOptionalString($row->user_employee_id);
            $maintainer = $maintainerEmpId !== null ? $usersByEmployeeId->get($maintainerEmpId) : null;
            $requester = $userEmpId !== null ? $usersByEmployeeId->get($userEmpId) : null;

            $problemAttachments = ($ticketAttachments->get($ticketId) ?? collect())
                ->map(fn ($att) => [
                    'name' => trim((string) $att->name),
                    'mime_type' => $this->normalizeOptionalString($att->mime_type),
                    'url' => $this->resolveTisuAttachmentUrl($att->url),
                ])
                ->values()
                ->all();

            $completedAt = $row->completed_at ? Carbon::parse($row->completed_at) : null;

            return [
                'id' => "tisu-{$row->td_id}",
                'asset_id' => $asset->id,
                'source' => AssetCorrectiveMaintenanceSource::TISU->value,
                'code' => $this->normalizeOptionalString($row->ticket_code),
                'category_id' => $catId,
                'category' => $catId !== null ? ($categoryNames[$catId] ?? null) : null,
                'category_detail_id' => $catDetailId,
                'category_detail' => $catDetailId !== null ? ($categoryDetailNames[$catDetailId] ?? null) : null,
                'subject_problem' => trim((string) $row->ticket_subject),
                'action_solution' => trim((string) $row->action_description),
                'cost' => (float) $row->asset_maintenance_cost,
                'maintained_at' => $completedAt ? $completedAt->format('Y-m-d') : null,
                'formatted_maintained_at' => $completedAt ? $completedAt->format('d/m/Y') : '-',
                'maintained_by' => $maintainer?->id,
                'maintainer_name' => $maintainer?->name ?? '-',
                'maintainer_employee_id' => $maintainerEmpId ?? '-',
                'user_id' => $requester?->id,
                'user_name' => $requester?->name ?? '-',
                'user_employee_id' => $userEmpId ?? '-',
                'attachment_problem_url' => $problemAttachments[0]['url'] ?? null,
                'attachment_solution_url' => null,
                'problem_attachments' => $problemAttachments,
                'solution_attachments' => [],
                'created_at' => $completedAt ? $completedAt->format('d-m-Y H:i') : null,
                '_sort_timestamp' => $completedAt ? $completedAt->timestamp : 0,
                '_sort_id' => (int) $row->td_id,
            ];
        });

        return $localMapped
            ->concat($tisuMapped)
            ->sort(function (array $a, array $b) {
                $dateCmp = strcmp((string) ($b['maintained_at'] ?? ''), (string) ($a['maintained_at'] ?? ''));
                if ($dateCmp !== 0) {
                    return $dateCmp;
                }

                $tsCmp = ($b['_sort_timestamp'] ?? 0) <=> ($a['_sort_timestamp'] ?? 0);
                if ($tsCmp !== 0) {
                    return $tsCmp;
                }

                return ($b['_sort_id'] ?? 0) <=> ($a['_sort_id'] ?? 0);
            })
            ->map(function (array $row) {
                unset($row['_sort_timestamp'], $row['_sort_id']);

                return $row;
            })
            ->values();
    }

    /**
     * Format a single local AssetCorrectiveMaintenance model into the unified response structure.
     *
     * @param array<int, string> $categoryNames
     * @param array<int, string> $categoryDetailNames
     */
    public function formatLocalItem(
        AssetCorrectiveMaintenance $item,
        array $categoryNames = [],
        array $categoryDetailNames = []
    ): array {
        $problemMediaUrl = $this->resolveSmartMediaUrl($item->attachment_problem_url);
        $solutionMediaUrl = $this->resolveSmartMediaUrl($item->attachment_solution_url);

        $problemAttachments = $problemMediaUrl !== null ? [[
            'name' => basename((string) $item->attachment_problem_url),
            'mime_type' => null,
            'url' => $problemMediaUrl,
        ]] : [];

        $solutionAttachments = $solutionMediaUrl !== null ? [[
            'name' => basename((string) $item->attachment_solution_url),
            'mime_type' => null,
            'url' => $solutionMediaUrl,
        ]] : [];

        $categoryId = $item->category_id !== null ? (int) $item->category_id : null;
        $categoryDetailId = $item->category_detail_id !== null ? (int) $item->category_detail_id : null;

        return [
            'id' => $item->id,
            'asset_id' => $item->asset_id,
            'source' => $item->source,
            'code' => $item->code,
            'category_id' => $categoryId,
            'category' => $categoryId !== null ? ($categoryNames[$categoryId] ?? null) : null,
            'category_detail_id' => $categoryDetailId,
            'category_detail' => $categoryDetailId !== null ? ($categoryDetailNames[$categoryDetailId] ?? null) : null,
            'subject_problem' => $item->subject_problem,
            'action_solution' => $item->action_solution,
            'cost' => (float) $item->cost,
            'maintained_at' => $item->maintained_at ? $item->maintained_at->format('Y-m-d') : null,
            'formatted_maintained_at' => $item->maintained_at ? $item->maintained_at->format('d/m/Y') : '-',
            'maintained_by' => $item->maintained_by,
            'maintainer_name' => $item->maintainer?->name ?? '-',
            'maintainer_employee_id' => $item->maintainer?->employee_id ?? '-',
            'user_id' => $item->user_id,
            'user_name' => $item->user?->name ?? '-',
            'user_employee_id' => $item->user?->employee_id ?? '-',
            'attachment_problem_url' => $problemMediaUrl,
            'attachment_solution_url' => $solutionMediaUrl,
            'problem_attachments' => $problemAttachments,
            'solution_attachments' => $solutionAttachments,
            'created_at' => $item->created_at ? $item->created_at->format('d-m-Y H:i') : null,
            '_sort_timestamp' => $item->created_at ? $item->created_at->timestamp : 0,
            '_sort_id' => (int) $item->id,
        ];
    }

    /**
     * Resolve category and category_detail names for a single local model (e.g., store response).
     *
     * @return array{categories: array<int, string>, details: array<int, string>}
     */
    public function resolveSingleItemCategoryLabels(AssetCorrectiveMaintenance $item): array
    {
        if (! $this->isTicketingEnabled() || ($item->category_id === null && $item->category_detail_id === null)) {
            return ['categories' => [], 'details' => []];
        }

        $catalog = $this->getMasterCatalog();

        return [
            'categories' => $catalog['category_names'],
            'details' => $catalog['detail_names'],
        ];
    }

    /**
     * Count total deduplicated corrective maintenance records (local SMART/AMS + closed live TiSu).
     */
    public function countForAsset(Asset $asset): int
    {
        $localCount = AssetCorrectiveMaintenance::query()
            ->where('asset_id', $asset->id)
            ->count();

        if (! $this->isTicketingEnabled() || $asset->id <= 0) {
            return $localCount;
        }

        try {
            $tisuCount = DB::connection('ticketing')
                ->table('ticket_details as td')
                ->join('tickets as t', 't.id', '=', 'td.ticket_id')
                ->where('td.asset_id', $asset->id)
                ->whereNull('td.deleted_at')
                ->whereNull('t.deleted_at')
                ->whereExists(function ($q) {
                    $q->select(DB::raw(1))
                        ->from('ticket_statuses as ts')
                        ->whereColumn('ts.ticket_id', 't.id')
                        ->where('ts.status_id', self::TISU_CLOSED_STATUS_ID)
                        ->whereNull('ts.deleted_at');
                })
                ->distinct()
                ->count('td.ticket_id');

            return $localCount + (int) $tisuCount;
        } catch (Throwable $e) {
            Log::warning('Failed to count live RE_TICKETING corrective maintenances.', [
                'asset_id' => $asset->id,
                'error' => $e->getMessage(),
            ]);

            return $localCount;
        }
    }

    /**
     * Load RE_TICKETING divisions, categories, and category_details once and cache for sqlsrv connections.
     *
     * @return array{
     *     by_division: array<string, array<int, array{id: int, name: string, details: array<int, array{id: int, category_id: int, name: string}>}>>,
     *     category_names: array<int, string>,
     *     detail_names: array<int, string>
     * }
     */
    private function getMasterCatalog(): array
    {
        $driver = (string) config('database.connections.ticketing.driver', 'sqlsrv');
        if ($driver === 'sqlite') {
            return $this->loadMasterCatalogFromDatabase();
        }

        return Cache::remember(
            self::MASTER_CATALOG_CACHE_KEY,
            self::MASTER_CATALOG_TTL_SECONDS,
            fn () => $this->loadMasterCatalogFromDatabase()
        );
    }

    /**
     * @return array{
     *     by_division: array<string, array<int, array{id: int, name: string, details: array<int, array{id: int, category_id: int, name: string}>}>>,
     *     category_names: array<int, string>,
     *     detail_names: array<int, string>
     * }
     */
    private function loadMasterCatalogFromDatabase(): array
    {
        $empty = [
            'by_division' => [],
            'category_names' => [],
            'detail_names' => [],
        ];

        try {
            $ticketing = DB::connection('ticketing');

            $categories = $ticketing->table('categories as c')
                ->join('divisions as d', 'd.id', '=', 'c.division_id')
                ->whereNull('d.deleted_at')
                ->whereNull('c.deleted_at')
                ->orderBy('c.id')
                ->select(['c.id', 'c.name', 'd.code as division_code'])
                ->get();

            $details = $ticketing->table('category_details')
                ->whereNull('deleted_at')
                ->orderBy('id')
                ->get(['id', 'category_id', 'name']);

            $detailsByCategory = $details->groupBy('category_id');

            $byDivision = [];
            $categoryNames = [];
            foreach ($categories as $cat) {
                $catId = (int) $cat->id;
                $catName = trim((string) $cat->name);
                $divCode = trim((string) $cat->division_code);
                $categoryNames[$catId] = $catName;

                $catDetails = ($detailsByCategory->get($catId) ?? collect())
                    ->map(fn ($detail) => [
                        'id' => (int) $detail->id,
                        'category_id' => (int) $detail->category_id,
                        'name' => trim((string) $detail->name),
                    ])
                    ->values()
                    ->all();

                $byDivision[$divCode][] = [
                    'id' => $catId,
                    'name' => $catName,
                    'details' => $catDetails,
                ];
            }

            $detailNames = [];
            foreach ($details as $detail) {
                $detailNames[(int) $detail->id] = trim((string) $detail->name);
            }

            return [
                'by_division' => $byDivision,
                'category_names' => $categoryNames,
                'detail_names' => $detailNames,
            ];
        } catch (Throwable $e) {
            Log::warning('Failed to load RE_TICKETING master category catalog.', [
                'error' => $e->getMessage(),
            ]);

            return $empty;
        }
    }

    /**
     * Fetch closed TiSu ticket_details and batch-loaded category/attachment relations without Cartesian joins.
     *
     * @return array{
     *     rows: Collection,
     *     ticket_categories: Collection,
     *     ticket_category_details: Collection,
     *     ticket_attachments: Collection
     * }
     */
    private function fetchClosedTisuData(Asset $asset): array
    {
        $empty = [
            'rows' => collect(),
            'ticket_categories' => collect(),
            'ticket_category_details' => collect(),
            'ticket_attachments' => collect(),
        ];

        if (! $this->isTicketingEnabled() || $asset->id <= 0) {
            return $empty;
        }

        try {
            $ticketing = DB::connection('ticketing');

            // Collapse duplicate Close submissions per ticket_id (observed on 67 tickets in RE_TICKETING)
            $rows = $ticketing->table('ticket_details as td')
                ->join('tickets as t', 't.id', '=', 'td.ticket_id')
                ->where('td.asset_id', $asset->id)
                ->whereNull('td.deleted_at')
                ->whereNull('t.deleted_at')
                ->whereExists(function ($q) {
                    $q->select(DB::raw(1))
                        ->from('ticket_statuses as ts')
                        ->whereColumn('ts.ticket_id', 't.id')
                        ->where('ts.status_id', self::TISU_CLOSED_STATUS_ID)
                        ->whereNull('ts.deleted_at');
                })
                ->orderByDesc('td.id')
                ->select([
                    'td.id as td_id',
                    'td.ticket_id',
                    'td.action_description',
                    'td.asset_maintenance_cost',
                    'td.created_by as maintainer_employee_id',
                    'td.created_at as completed_at',
                    't.code as ticket_code',
                    't.subject as ticket_subject',
                    't.created_by as user_employee_id',
                ])
                ->get()
                ->unique('ticket_id')
                ->values();

            if ($rows->isEmpty()) {
                return $empty;
            }

            $ticketIds = $rows->pluck('ticket_id')->map(fn ($id) => (int) $id)->all();

            $ticketCategories = $ticketing->table('ticket_categories')
                ->whereIn('ticket_id', $ticketIds)
                ->whereNull('deleted_at')
                ->orderByDesc('id')
                ->get(['ticket_id', 'category_id'])
                ->unique('ticket_id')
                ->keyBy('ticket_id');

            $ticketCategoryDetails = $ticketing->table('ticket_category_details')
                ->whereIn('ticket_id', $ticketIds)
                ->whereNull('deleted_at')
                ->orderByDesc('id')
                ->get(['ticket_id', 'category_detail_id'])
                ->unique('ticket_id')
                ->keyBy('ticket_id');

            $ticketAttachments = $ticketing->table('ticket_attachments')
                ->whereIn('ticket_id', $ticketIds)
                ->whereNull('deleted_at')
                ->orderBy('id')
                ->get(['ticket_id', 'name', 'mime_type', 'url'])
                ->groupBy('ticket_id');

            return [
                'rows' => $rows,
                'ticket_categories' => $ticketCategories,
                'ticket_category_details' => $ticketCategoryDetails,
                'ticket_attachments' => $ticketAttachments,
            ];
        } catch (Throwable $e) {
            Log::warning('Failed to fetch live RE_TICKETING corrective maintenances; returning local records only.', [
                'asset_id' => $asset->id,
                'error' => $e->getMessage(),
            ]);

            return $empty;
        }
    }

    /**
     * Batch-resolve USER_HRIS employees by employee_id.
     *
     * @param array<int, string|null> $rawEmployeeIds
     */
    private function resolveUsersByEmployeeIds(array $rawEmployeeIds): Collection
    {
        $employeeIds = collect($rawEmployeeIds)
            ->map(fn ($id) => $this->normalizeOptionalString($id))
            ->filter()
            ->unique()
            ->values()
            ->all();

        if (empty($employeeIds)) {
            return collect();
        }

        return User::query()
            ->whereIn('employee_id', $employeeIds)
            ->get(['id', 'employee_id', 'employee_name'])
            ->keyBy(fn (User $user) => trim((string) $user->employee_id));
    }

    private function resolveSmartMediaUrl(?string $path): ?string
    {
        $trimmed = $this->normalizeOptionalString($path);
        if ($trimmed === null) {
            return null;
        }

        if (str_starts_with($trimmed, 'http://') || str_starts_with($trimmed, 'https://') || str_starts_with($trimmed, '/')) {
            return $trimmed;
        }

        return '/media/' . ltrim($trimmed, '/');
    }

    private function resolveTisuAttachmentUrl(?string $path): ?string
    {
        $trimmed = $this->normalizeOptionalString($path);
        if ($trimmed === null) {
            return null;
        }

        if (str_starts_with($trimmed, 'http://') || str_starts_with($trimmed, 'https://')) {
            return $trimmed;
        }

        $baseUrl = $this->normalizeOptionalString(config('services.ticketing.url'));
        if ($baseUrl === null) {
            return null;
        }

        return rtrim($baseUrl, '/') . '/' . ltrim($trimmed, '/');
    }

    private function normalizeOptionalString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim((string) $value);

        return $trimmed !== '' ? $trimmed : null;
    }
}
