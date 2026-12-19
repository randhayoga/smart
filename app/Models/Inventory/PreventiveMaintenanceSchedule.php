<?php

namespace App\Models\Inventory;

use App\Enums\PreventiveMaintenanceIntervalUnit;
use App\Models\Master\Type;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Defines a recurring preventive maintenance frequency schedule attached to a master Type or a specific Asset.
 */
class PreventiveMaintenanceSchedule extends Model
{
    use HasFactory;

    protected $table = 'preventive_maintenance_schedules';

    protected $fillable = [
        'type_id',
        'asset_id',
        'interval_value',
        'interval_unit',
        'due_day',
        'due_month',
        'instruction',
        'reminder_days_before',
        'is_active',
    ];

    protected $casts = [
        'type_id' => 'integer',
        'asset_id' => 'integer',
        'interval_value' => 'integer',
        'due_day' => 'integer',
        'due_month' => 'integer',
        'reminder_days_before' => 'integer',
        'is_active' => 'boolean',
    ];

    public function type(): BelongsTo
    {
        return $this->belongsTo(Type::class, 'type_id');
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class, 'asset_id');
    }

    public function isAssetSpecific(): bool
    {
        return $this->asset_id !== null;
    }

    public function checklistItems(): HasMany
    {
        return $this->hasMany(PreventiveMaintenanceChecklistItem::class, 'schedule_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function activeChecklistItems(): HasMany
    {
        return $this->hasMany(PreventiveMaintenanceChecklistItem::class, 'schedule_id')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function executions(): HasMany
    {
        return $this->hasMany(AssetPreventiveMaintenance::class, 'schedule_id');
    }

    public function assetStatuses(): HasMany
    {
        return $this->hasMany(AssetPreventiveMaintenanceStatus::class, 'schedule_id');
    }

    /**
     * Compute the initial next_due_at timestamp from the given reference date.
     */
    public function computeInitialNextDueAt(?Carbon $reference = null): Carbon
    {
        $unit = PreventiveMaintenanceIntervalUnit::from($this->interval_unit);

        return $unit->computeInitialNextDueAt(
            $reference ?? now(),
            (int) $this->interval_value,
            $this->due_day,
            $this->due_month
        );
    }

    /**
     * Compute the next_due_at timestamp after a preventive maintenance record is submitted.
     */
    public function computeNextDueAtAfterCompletion(Carbon $performedAt, Carbon $currentNextDueAt): Carbon
    {
        $unit = PreventiveMaintenanceIntervalUnit::from($this->interval_unit);

        return $unit->computeNextDueAtAfterCompletion(
            $performedAt,
            $currentNextDueAt,
            (int) $this->interval_value,
            (int) ($this->reminder_days_before ?? 0),
            $this->due_day
        );
    }

    /**
     * Determine whether a corrective maintenance on $maintainedAt qualifies this schedule for auto-OK.
     */
    public function isEligibleForCorrectiveAutoOk(Carbon $maintainedAt, Carbon $currentNextDueAt): bool
    {
        $unit = PreventiveMaintenanceIntervalUnit::from($this->interval_unit);

        return $unit->isEligibleForCorrectiveAutoOk(
            $maintainedAt,
            $currentNextDueAt,
            (int) $this->interval_value,
            $this->due_day
        );
    }
}
