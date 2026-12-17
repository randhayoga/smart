<?php

namespace App\Models\Inventory;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Precomputed O(1) snapshot tracking the latest preventive maintenance and next due date per asset and schedule.
 */
class AssetPreventiveMaintenanceStatus extends Model
{
    use HasFactory;

    protected $table = 'asset_preventive_maintenance_statuses';

    protected $fillable = [
        'asset_id',
        'schedule_id',
        'last_preventive_maintenance_id',
        'last_performed_at',
        'last_result',
        'next_due_at',
        'last_reminded_at',
    ];

    protected $casts = [
        'asset_id' => 'integer',
        'schedule_id' => 'integer',
        'last_preventive_maintenance_id' => 'integer',
        'last_performed_at' => 'datetime',
        'next_due_at' => 'datetime',
        'last_reminded_at' => 'datetime',
    ];

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class, 'asset_id');
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(PreventiveMaintenanceSchedule::class, 'schedule_id');
    }

    public function lastPreventiveMaintenance(): BelongsTo
    {
        return $this->belongsTo(AssetPreventiveMaintenance::class, 'last_preventive_maintenance_id');
    }
}
