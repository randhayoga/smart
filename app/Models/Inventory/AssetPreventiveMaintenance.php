<?php

namespace App\Models\Inventory;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Stores individual preventive maintenance inspection records per asset and schedule.
 */
class AssetPreventiveMaintenance extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'asset_preventive_maintenances';

    protected $fillable = [
        'asset_id',
        'schedule_id',
        'performed_by',
        'performed_at',
        'result',
        'note',
        'attachment_url',
        'resulting_condition',
        'corrective_maintenance_id',
        'deleted_by',
    ];

    protected $casts = [
        'asset_id' => 'integer',
        'schedule_id' => 'integer',
        'performed_by' => 'integer',
        'performed_at' => 'datetime',
        'corrective_maintenance_id' => 'integer',
        'deleted_by' => 'integer',
    ];

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class, 'asset_id');
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(PreventiveMaintenanceSchedule::class, 'schedule_id');
    }

    public function performer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(AssetPreventiveMaintenanceItem::class, 'preventive_maintenance_id');
    }

    public function correctiveMaintenance(): BelongsTo
    {
        return $this->belongsTo(AssetCorrectiveMaintenance::class, 'corrective_maintenance_id');
    }

    public function deletedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }
}
