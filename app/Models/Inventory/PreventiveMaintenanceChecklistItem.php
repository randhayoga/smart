<?php

namespace App\Models\Inventory;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Standardized checklist parameter belonging to a specific preventive maintenance schedule.
 */
class PreventiveMaintenanceChecklistItem extends Model
{
    use HasFactory;

    protected $table = 'preventive_maintenance_checklist_items';

    protected $fillable = [
        'schedule_id',
        'label',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'schedule_id' => 'integer',
        'sort_order' => 'integer',
        'is_active' => 'boolean',
    ];

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(PreventiveMaintenanceSchedule::class, 'schedule_id');
    }

    public function executionItems(): HasMany
    {
        return $this->hasMany(AssetPreventiveMaintenanceItem::class, 'checklist_item_id');
    }
}
