<?php

namespace App\Console\Commands;

use App\Mail\PreventiveMaintenanceDigestMail;
use App\Models\Master\Location;
use App\Models\User;
use App\Services\Inventory\PreventiveMaintenanceQueryService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Scheduled Artisan command that sends one daily Preventive Maintenance digest email per eligible recipient.
 */
class SendPreventiveMaintenanceDigest extends Command
{
    protected $signature = 'preventive-maintenance:send-digest {--dry-run : Simulate execution without sending emails or updating timestamps}';

    protected $description = 'Send daily preventive maintenance digest emails to users holding the notification permission matching asset organizers';

    public function handle(): int
    {
        $isDryRun = (bool) $this->option('dry-run');
        $now = now();
        $todayStart = $now->copy()->startOfDay()->toDateTimeString();
        $todayEnd = $now->copy()->endOfDay()->toDateTimeString();

        $dateAddExpr = DB::connection()->getDriverName() === 'sqlsrv'
            ? 'DATEADD(day, pms.reminder_days_before, ?)'
            : 'DATE_ADD(?, INTERVAL pms.reminder_days_before DAY)';

        $dueRows = DB::table('asset_preventive_maintenance_statuses as apms')
            ->join('preventive_maintenance_schedules as pms', 'pms.id', '=', 'apms.schedule_id')
            ->join('assets as a', 'a.id', '=', 'apms.asset_id')
            ->join('lots as l', 'l.id', '=', 'a.lot_id')
            ->join('models as m', 'm.id', '=', 'l.model_id')
            ->join('types as t', 't.id', '=', 'm.type_id')
            ->leftJoin('categories as c', 'c.id', '=', 't.category_id')
            ->leftJoin('brands as b', 'b.id', '=', 'm.brand_id')
            ->join('organizers as o', 'o.id', '=', 'l.organizer_id')
            ->where('pms.is_active', true)
            ->where('t.is_consumable', false)
            ->where(function ($q) {
                $q->whereNull('c.code')->orWhere('c.code', '!=', 'SOFT');
            })
            ->where('a.active_status', 'aktif')
            ->whereNull('a.approval_status')
            ->whereNotIn('a.status', PreventiveMaintenanceQueryService::DISALLOWED_STATUSES)
            ->whereNotIn('a.condition', PreventiveMaintenanceQueryService::PAUSED_CONDITIONS)
            ->whereRaw("apms.next_due_at <= {$dateAddExpr}", [$todayEnd])
            ->where(function ($q) use ($todayStart) {
                $q->whereNull('apms.last_reminded_at')
                    ->orWhere('apms.last_reminded_at', '<', $todayStart);
            })
            ->select([
                'apms.id as status_id',
                'apms.next_due_at',
                'pms.interval_value',
                'pms.interval_unit',
                'pms.due_day',
                'pms.due_month',
                'a.number as asset_number',
                'b.name as brand_name',
                'm.name as model_name',
                't.name as type_name',
                'a.location_id',
                'o.name as organizer_name',
            ])
            ->orderBy('apms.next_due_at')
            ->orderBy('a.number')
            ->get();

        if ($dueRows->isEmpty()) {
            $this->info('No preventive maintenance reminders due today.');
            return self::SUCCESS;
        }

        $notifiableRoleNames = DB::table('role_permissions as rp')
            ->join('roles as r', 'r.id', '=', 'rp.role_id')
            ->join('permissions as p', 'p.id', '=', 'rp.permission_id')
            ->where('p.name', 'inventory.preventive_maintenance.notify')
            ->pluck('r.name')
            ->map(fn ($name) => strtolower((string) $name))
            ->all();

        if (empty($notifiableRoleNames)) {
            $this->warn('No roles hold inventory.preventive_maintenance.notify permission.');
            return self::SUCCESS;
        }

        $locationMap = Location::hierarchyMap();
        $todayStartCarbon = $now->copy()->startOfDay();

        $itemsByOrganizerScope = [];
        $statusIdsByOrganizerScope = [];

        foreach ($dueRows as $row) {
            $orgScope = strtoupper(trim((string) $row->organizer_name));
            if ($orgScope === '') {
                continue;
            }

            $nextDue = Carbon::parse($row->next_due_at);
            $isOverdue = $nextDue->lt($todayStartCarbon);
            $cleanCode = preg_replace('/[^a-zA-Z0-9]/', '', (string) $row->asset_number);
            $locId = $row->location_id ? (int) $row->location_id : null;
            $locationName = ($locId && isset($locationMap[$locId])) ? $locationMap[$locId]['full_name'] : '-';

            $formatted = [
                'asset_number' => $row->asset_number,
                'model_name' => trim(($row->brand_name ? $row->brand_name . ' ' : '') . ($row->model_name ?? '')),
                'type_name' => $row->type_name,
                'frequency_label' => $this->formatFrequencyLabel(
                    (int) $row->interval_value,
                    (string) $row->interval_unit,
                    $row->due_day !== null ? (int) $row->due_day : null
                ),
                'due_date' => $nextDue->format('d-m-Y'),
                'location' => $locationName,
                'scan_url' => url("/smart/scan/{$cleanCode}"),
            ];

            $bucket = $isOverdue ? 'overdue' : 'due_soon';
            $itemsByOrganizerScope[$orgScope][$bucket][] = $formatted;
            $statusIdsByOrganizerScope[$orgScope][] = (int) $row->status_id;
        }

        $recipientBuckets = [];
        $notifiedStatusIds = [];

        foreach ($itemsByOrganizerScope as $orgScope => $buckets) {
            $scopeSuffix = '_' . strtolower($orgScope);
            $matchingRoles = array_values(array_filter(
                $notifiableRoleNames,
                fn (string $roleName) => str_ends_with($roleName, $scopeSuffix)
            ));

            if (empty($matchingRoles)) {
                continue;
            }

            $users = User::getUsersByRole($matchingRoles);
            if ($users->isEmpty()) {
                continue;
            }

            foreach ($users as $recipient) {
                $email = trim((string) ($recipient->email ?? ''));
                if ($email === '') {
                    continue;
                }

                $key = strtolower($email);
                if (!isset($recipientBuckets[$key])) {
                    $recipientBuckets[$key] = [
                        'name' => $recipient->employee_name ?? $recipient->name,
                        'email' => $email,
                        'overdue' => [],
                        'due_soon' => [],
                    ];
                }

                $recipientBuckets[$key]['overdue'] = array_merge($recipientBuckets[$key]['overdue'], $buckets['overdue'] ?? []);
                $recipientBuckets[$key]['due_soon'] = array_merge($recipientBuckets[$key]['due_soon'], $buckets['due_soon'] ?? []);
            }

            $notifiedStatusIds = array_merge($notifiedStatusIds, $statusIdsByOrganizerScope[$orgScope] ?? []);
        }

        $notifiedStatusIds = array_values(array_unique($notifiedStatusIds));
        $workspaceUrl = url('/smart/preventive-maintenance');
        $sentCount = 0;

        foreach ($recipientBuckets as $bucket) {
            if (empty($bucket['overdue']) && empty($bucket['due_soon'])) {
                continue;
            }

            if ($isDryRun) {
                $this->line("[DRY RUN] Would send digest to {$bucket['email']} (" . count($bucket['overdue']) . ' overdue, ' . count($bucket['due_soon']) . ' due soon).');
            } else {
                Mail::to($bucket['email'])->queue(new PreventiveMaintenanceDigestMail(
                    $bucket['name'],
                    $bucket['overdue'],
                    $bucket['due_soon'],
                    $workspaceUrl
                ));
            }
            $sentCount++;
        }

        if (!$isDryRun && !empty($notifiedStatusIds)) {
            foreach (array_chunk($notifiedStatusIds, 500) as $chunk) {
                DB::table('asset_preventive_maintenance_statuses')
                    ->whereIn('id', $chunk)
                    ->update(['last_reminded_at' => $now->toDateTimeString()]);
            }
        }

        $this->info("Processed {$sentCount} preventive maintenance digest email(s).");

        return self::SUCCESS;
    }

    private function formatFrequencyLabel(int $value, string $unit, ?int $dueDay): string
    {
        if ($unit === 'day') {
            return $value === 1 ? 'Harian' : "Setiap {$value} Hari";
        }
        if ($unit === 'week') {
            return $value === 1 ? 'Mingguan' : "Setiap {$value} Minggu";
        }

        $base = match ($value) {
            1 => 'Bulanan',
            12 => 'Tahunan',
            default => "{$value} Bulanan",
        };

        return $dueDay ? "{$base} (Tgl {$dueDay})" : $base;
    }
}
