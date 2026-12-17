<?php

namespace App\Models\Inventory;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Stores the recorded Ok / Not Ok outcome and optional note for a single standardized checklist item.
 */
class AssetPreventiveMaintenanceItem extends Model
{
    use HasFactory;

    protected $table = 'asset_preventive_maintenance_items';

    protected $fillable = [
        'preventive_maintenance_id',
        'checklist_item_id',
        'result',
        'note',
    ];

    protected $casts = [
        'preventive_maintenance_id' => 'integer',
        'checklist_item_id' => 'integer',
    ];

    public function preventiveMaintenance(): BelongsTo
    {
        return $this->belongsTo(AssetPreventiveMaintenance::class, 'preventive_maintenance_id');
    }

    public function checklistItem(): BelongsTo
    {
        return $this->belongsTo(PreventiveMaintenanceChecklistItem::class, 'checklist_item_id');
    }
}
