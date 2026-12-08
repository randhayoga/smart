<?php

namespace App\Models\Inventory;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * AssetCorrectiveMaintenance Model
 *
 * Stores SMART manual corrective maintenance records ('smart') and pre-TiSu legacy AMS ETL records ('ams').
 * Live TiSu records ('tisu') are queried directly from RE_TICKETING via AssetCorrectiveMaintenanceQueryService.
 *
 * @property int $id
 * @property int $asset_id
 * @property int|null $maintained_by
 * @property int|null $user_id
 * @property int|null $category_id
 * @property int|null $category_detail_id
 * @property string $source
 * @property string|null $code
 * @property string $subject_problem
 * @property string $action_solution
 * @property float $cost
 * @property \Carbon\Carbon $maintained_at
 * @property string|null $attachment_problem_url
 * @property string|null $attachment_solution_url
 * @property \Carbon\Carbon|null $created_at
 * @property \Carbon\Carbon|null $updated_at
 * @property \Carbon\Carbon|null $deleted_at
 * @property int|null $deleted_by
 */
class AssetCorrectiveMaintenance extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'asset_corrective_maintenances';

    protected $fillable = [
        'asset_id',
        'maintained_by',
        'user_id',
        'category_id',
        'category_detail_id',
        'source',
        'code',
        'subject_problem',
        'action_solution',
        'cost',
        'maintained_at',
        'attachment_problem_url',
        'attachment_solution_url',
        'deleted_by',
    ];

    protected $casts = [
        'maintained_at' => 'date:Y-m-d',
        'cost' => 'float',
        'maintained_by' => 'integer',
        'user_id' => 'integer',
        'category_id' => 'integer',
        'category_detail_id' => 'integer',
        'deleted_by' => 'integer',
    ];

    /**
     * The maintained asset.
     */
    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class, 'asset_id');
    }

    /**
     * User who performed the corrective maintenance (the admin/technician).
     */
    public function maintainer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'maintained_by');
    }

    /**
     * User who requested or was assigned to the asset.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * User who soft-deleted this record.
     */
    public function deletedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }
}
