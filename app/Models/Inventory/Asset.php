<?php

namespace App\Models\Inventory;

use App\Actions\Inventory\SyncTypePreventiveMaintenanceStatusesAction;
use App\Models\Master\Location;
use App\Models\User;
use App\Services\NotificationService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

/**
 * Asset model representing individual physical items and tracking their state/location lifecycle.
 */
class Asset extends Model
{
    use HasFactory;

    protected $table = 'assets';

    /**
     * Global flag to suppress automatic lifecycle entry creation during specific operations.
     */
    public static bool $suppressLifecycleLogging = false;

    /**
     * Execute callback without triggering automatic lifecycle logging in model events.
     *
     * @template T
     * @param callable(): T $callback
     * @return T
     */
    public static function withoutLifecycleLogging(callable $callback)
    {
        $previous = static::$suppressLifecycleLogging;
        static::$suppressLifecycleLogging = true;
        try {
            return $callback();
        } finally {
            static::$suppressLifecycleLogging = $previous;
        }
    }

    protected static function booted()
    {
        // 1. Log when an Asset is created
        static::created(function (Asset $asset) {
            if ($asset->approval_status !== 'pending_dm' && !str_starts_with($asset->status ?? '', 'pending')) {
                $note = 'Aset berhasil diregistrasi ke dalam sistem.';
                $newState = null;

                if ($asset->qc_pass !== null) {
                    $qcText = $asset->qc_pass ? 'QC Pass.' : 'QC Fail.';
                    $note .= ' QC Dilakukan, hasil: ' . $qcText;
                    $newState = [
                        'status' => $asset->status,
                        'condition' => $asset->condition,
                        'qc_pass' => $asset->qc_pass,
                        'last_qc' => $asset->last_qc,
                    ];
                }

                AssetLifecycle::create([
                    'asset_id' => $asset->id,
                    'action_type' => 'registrasi',
                    'status' => $asset->status,
                    'condition' => $asset->condition,
                    'location_id' => $asset->location_id,
                    'start_date' => now(),
                    'end_date' => null,
                    'actor_id' => Auth::id(),
                    'note' => $note,
                    'new_state' => $newState,
                ]);
            }

            app(SyncTypePreventiveMaintenanceStatusesAction::class)->syncForAsset($asset);
        });

        // 2. Log when an Asset is updated
        static::updating(function (Asset $asset) {
            if (static::$suppressLifecycleLogging) {
                return;
            }

            $dirty = $asset->getDirty();
            $tracked = ['active_status', 'status', 'approval_status', 'condition', 'location_id', 'location_pic_id', 'is_assigned_to_location', 'license_exp_date', 'last_qc', 'qc_pass', 'warranty_date'];
            $changed = array_intersect(array_keys($dirty), $tracked);

            if (!empty($changed)) {
                $isPendingStatus = ($asset->isDirty('approval_status') && $asset->approval_status === 'pending_dm');

                $isLicenseExtended = false;
                $formattedNewDate = null;
                if ($asset->is_software && $asset->isDirty('license_exp_date')) {
                    $oldExpDate = $asset->getOriginal('license_exp_date') ? Carbon::parse($asset->getOriginal('license_exp_date'))->startOfDay() : null;
                    $newExpDate = $asset->license_exp_date ? Carbon::parse($asset->license_exp_date)->startOfDay() : null;

                    if ($newExpDate && (!$oldExpDate || $newExpDate->gt($oldExpDate))) {
                        $isLicenseExtended = true;
                        $formattedNewDate = $newExpDate->format('d-m-Y');
                        $asset->status = 'tersedia';
                    }
                }

                $actions = [];

                // 1. Assignment Action (Preempts redundant status change log)
                if ($asset->isDirty('is_assigned_to_location') || ($asset->is_assigned_to_location && $asset->isDirty('location_pic_id'))) {
                    // When unassigning or assigning, the assignment event happened at the relevant location
                    $locId = $asset->is_assigned_to_location
                        ? ($asset->location_id ?? $asset->getOriginal('location_id'))
                        : ($asset->getOriginal('location_id') ?? $asset->location_id);
                    $location = $locId ? \App\Models\Master\Location::with('parent.parent')->find($locId) : null;
                    $locationName = $location?->full_name ?? $location?->name ?? '-';

                    if ($asset->is_assigned_to_location) {
                        $pic = $asset->location_pic_id
                            ? User::select('id', 'employee_id', 'employee_name')->find($asset->location_pic_id)
                            : null;
                        if ($pic) {
                            $picName = trim((string) ($pic->employee_name ?? '-'));
                            $picNpk = trim((string) ($pic->employee_id ?? ''));
                            $note = $picNpk !== ''
                                ? "Di-assign ke lokasi {$locationName}, dengan PIC {$picName} ({$picNpk})"
                                : "Di-assign ke lokasi {$locationName}, dengan PIC {$picName}";
                        } else {
                            $note = "Di-assign ke lokasi {$locationName}";
                        }
                    } else {
                        $note = "Assignment ke lokasi {$locationName} selesai.";
                    }

                    $actions[] = [
                        'action_type' => 'assignment',
                        'note' => $note,
                        'location_id' => $locId,
                        'previous_state' => [
                            'is_assigned_to_location' => $asset->getOriginal('is_assigned_to_location'),
                            'location_pic_id' => $asset->getOriginal('location_pic_id'),
                            'status' => $asset->getOriginal('status'),
                        ],
                        'new_state' => [
                            'is_assigned_to_location' => $asset->is_assigned_to_location,
                            'location_pic_id' => $asset->location_pic_id,
                            'status' => $asset->status,
                        ],
                        'approval' => null,
                    ];
                } elseif (($asset->isDirty('status') || $asset->isDirty('approval_status') || $isLicenseExtended) && !$isPendingStatus) {
                    // 2. Status Change
                    $oldStatus = $asset->getOriginal('status');
                    $newStatus = $asset->status;
                    $oldApproval = $asset->getOriginal('approval_status');

                    $approval = null;
                    $actionType = 'perubahan_status';
                    if (!empty($oldApproval) || str_starts_with((string) $oldStatus, 'pending')) {
                        $approval = AssetDeletionApproval::where('asset_id', $asset->id)
                            ->whereIn('decision', ['approved', 'rejected'])
                            ->orderBy('updated_at', 'desc')
                            ->first();

                        if ($approval) {
                            $decisionText = $approval->decision === 'approved' ? 'disetujui' : 'ditolak';
                            $actionType = $approval->decision === 'approved' ? 'persetujuan' : 'penolakan';
                            $note = $approval->dm_note ?? "Penghapusan aset dengan kondisi {$approval->proposed_condition} {$decisionText} oleh DM IFS.";
                        } else {
                            $note = "Status diubah dari '{$oldStatus}' menjadi '{$newStatus}'.";
                        }
                    } else {
                        if ($isLicenseExtended) {
                            $note = "Lisensi software telah diperpanjang hingga {$formattedNewDate}.";
                        } elseif ($newStatus === 'lisensi_kedaluwarsa') {
                            $expDate = $asset->license_exp_date ? Carbon::parse($asset->license_exp_date)->format('d-m-Y') : null;
                            $note = $expDate ? "Lisensi software telah kedaluwarsa pada {$expDate}." : "Lisensi software telah kedaluwarsa.";
                        } else {
                            $note = "Status diubah dari '{$oldStatus}' menjadi '{$newStatus}'.";
                        }
                    }

                    $actions[] = [
                        'action_type' => $actionType,
                        'note' => $note,
                        'location_id' => $asset->location_id,
                        'previous_state' => ['status' => $oldStatus],
                        'new_state' => ['status' => $newStatus],
                        'approval' => $approval,
                    ];
                }

                // 2. Condition Change (Suppressed if status change was already handled as an approval/rejection, or if software asset)
                $isHandledByApproval = isset($approval) && $approval !== null;
                if (!$asset->is_software && $asset->isDirty('condition') && !$isPendingStatus && !$isHandledByApproval) {
                    $oldCondition = $asset->getOriginal('condition');
                    $newCondition = $asset->condition;
                    $note = "Kondisi fisik diubah dari '{$oldCondition}' menjadi '{$newCondition}'.";

                    $actions[] = [
                        'action_type' => 'perubahan_kondisi',
                        'note' => $note,
                        'location_id' => $asset->location_id,
                        'previous_state' => ['condition' => $oldCondition],
                        'new_state' => ['condition' => $newCondition],
                        'approval' => null,
                    ];
                }

                // 3. Quality Control (QC execution on non-software assets)
                if (!$asset->is_software && ($asset->isDirty('last_qc') || $asset->isDirty('qc_pass')) && !$isPendingStatus) {
                    $newQcText = $asset->qc_pass ? 'QC Pass' : 'QC Fail';
                    $oldQc = $asset->getOriginal('qc_pass');

                    if ($oldQc === null) {
                        $note = "QC Dilakukan, hasil: {$newQcText}";
                    } else {
                        $oldQcText = $oldQc ? 'QC Pass' : 'QC Fail';
                        $note = "QC Dilakukan, sebelum: {$oldQcText}, sesudah: {$newQcText}";
                    }

                    $actions[] = [
                        'action_type' => 'quality_control',
                        'note' => $note,
                        'location_id' => $asset->location_id,
                        'previous_state' => [
                            'qc_pass' => $oldQc,
                            'last_qc' => $asset->getOriginal('last_qc'),
                        ],
                        'new_state' => [
                            'qc_pass' => $asset->qc_pass,
                            'last_qc' => $asset->last_qc,
                        ],
                        'approval' => null,
                    ];
                }

                // 4. Location Change (Pemindahan - suppressed for software assets)
                if (!$asset->is_software && $asset->isDirty('location_id')) {
                    $oldLoc = Location::find($asset->getOriginal('location_id'))?->full_name ?? '-';
                    $newLoc = Location::find($asset->location_id)?->full_name ?? '-';
                    $note = "Lokasi dipindahkan dari '{$oldLoc}' ke '{$newLoc}.'";

                    $actions[] = [
                        'action_type' => 'pemindahan',
                        'note' => $note,
                        'location_id' => $asset->location_id,
                        'previous_state' => [
                            'location_id' => $asset->getOriginal('location_id'),
                        ],
                        'new_state' => [
                            'location_id' => $asset->location_id,
                        ],
                        'approval' => null,
                    ];
                }

                // 5. Warranty End Date Change
                if (!$asset->is_software && $asset->isDirty('warranty_date') && !$isPendingStatus) {
                    $oldRaw = $asset->getOriginal('warranty_date');
                    $newRaw = $asset->warranty_date;

                    $oldDate = $oldRaw ? Carbon::parse($oldRaw)->format('d-m-Y') : '-';
                    $newDate = $newRaw ? Carbon::parse($newRaw)->format('d-m-Y') : '-';
                    $note = "Tanggal berakhir garansi diubah dari '{$oldDate}' menjadi '{$newDate}'.";

                    $actions[] = [
                        'action_type' => 'perubahan_garansi',
                        'note' => $note,
                        'location_id' => $asset->location_id,
                        'previous_state' => [
                            'warranty_date' => $oldRaw ? Carbon::parse($oldRaw)->toDateString() : null,
                        ],
                        'new_state' => [
                            'warranty_date' => $newRaw ? Carbon::parse($newRaw)->toDateString() : null,
                        ],
                        'approval' => null,
                    ];
                }

                if (!empty($actions)) {
                    $now = now();
                    AssetLifecycle::where('asset_id', $asset->id)
                        ->whereNull('end_date')
                        ->update(['end_date' => $now]);

                    $totalActions = count($actions);
                    foreach ($actions as $index => $act) {
                        if ($index > 0) {
                            AssetLifecycle::where('asset_id', $asset->id)
                                ->whereNull('end_date')
                                ->update(['end_date' => $now]);
                        }

                        $actorId = Auth::id() ?? ($act['approval'] ? $act['approval']->approver_id : null);
                        $isLast = ($index === $totalActions - 1);

                        AssetLifecycle::create([
                            'asset_id' => $asset->id,
                            'action_type' => $act['action_type'],
                            'status' => $asset->status,
                            'condition' => $asset->condition,
                            'location_id' => $act['location_id'] ?? $asset->location_id,
                            'start_date' => $now,
                            'end_date' => $isLast ? null : $now,
                            'actor_id' => $actorId,
                            'note' => $act['note'],
                            'previous_state' => $act['previous_state'],
                            'new_state' => $act['new_state'],
                        ]);
                    }
                }
            }

            // Sync dedicated asset_location_assignments table for O(1) Start/End Time queries
            $statusLeftAssigned = $asset->isDirty('status')
                && $asset->getOriginal('status') === 'di_assign_lt'
                && $asset->status !== 'di_assign_lt';

            if ($asset->isDirty('is_assigned_to_location') || $asset->isDirty('location_pic_id') || $statusLeftAssigned) {
                $assignmentNow = now();
                AssetLocationAssignment::where('asset_id', $asset->id)
                    ->whereNull('unassigned_at')
                    ->update(['unassigned_at' => $assignmentNow]);

                if ($asset->is_assigned_to_location && $asset->location_pic_id && !$statusLeftAssigned) {
                    AssetLocationAssignment::create([
                        'asset_id' => $asset->id,
                        'location_id' => $asset->location_id,
                        'pic_user_id' => $asset->location_pic_id,
                        'assigned_at' => $assignmentNow,
                        'unassigned_at' => null,
                    ]);
                }
            }
        });

        // 3. Clean up asset-scoped preventive maintenance schedules before deleting the asset
        static::deleting(function (Asset $asset) {
            $assetScheduleIds = PreventiveMaintenanceSchedule::where('asset_id', $asset->id)->pluck('id');

            if ($assetScheduleIds->isNotEmpty()) {
                AssetPreventiveMaintenanceStatus::where('asset_id', $asset->id)
                    ->whereIn('schedule_id', $assetScheduleIds)
                    ->delete();

                AssetPreventiveMaintenance::withTrashed()
                    ->where('asset_id', $asset->id)
                    ->whereIn('schedule_id', $assetScheduleIds)
                    ->forceDelete();

                PreventiveMaintenanceSchedule::whereIn('id', $assetScheduleIds)->delete();
            }
        });

        // 4. Close lifecycle and active location assignment on delete
        static::deleted(function (Asset $asset) {
            $now = now();
            AssetLifecycle::where('asset_id', $asset->id)
                ->whereNull('end_date')
                ->update(['end_date' => $now]);

            AssetLocationAssignment::where('asset_id', $asset->id)
                ->whereNull('unassigned_at')
                ->update(['unassigned_at' => $now]);
        });
    }

    public const STATUS_INVALID_ASSIGNMENT = 'assignment_tak_valid';

    public const DISALLOWED_MAINTENANCE_STATUSES = [
        'belum_diverifikasi',
        'verifikasi_ditolak',
        'lisensi_kedaluwarsa',
        'dihapus',
    ];

    /**
     * Determine if maintenance can be performed on this asset based on its current statuses.
     */
    public function allowsMaintenance(): bool
    {
        if (in_array($this->active_status, ['tidak_aktif', 'belum_aktif'], true)) {
            return false;
        }

        $statuses = array_map('trim', explode(',', (string) $this->status));
        if ($this->approval_status) {
            $statuses[] = trim($this->approval_status);
        }

        foreach (self::DISALLOWED_MAINTENANCE_STATUSES as $disallowed) {
            if (in_array($disallowed, $statuses, true)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Determine if preventive maintenance can be performed on this asset (physical hardware only).
     */
    public function allowsPreventiveMaintenance(): bool
    {
        if (!$this->allowsMaintenance()) {
            return false;
        }

        if ($this->active_status === 'tidak_aktif' || $this->condition !== 'bagus') {
            return false;
        }

        $this->loadMissing('lot.model.type.category');
        if ($this->is_software) {
            return false;
        }

        if ($this->lot?->model?->type?->is_consumable) {
            return false;
        }

        return true;
    }

    protected $attributes = [
        'active_status' => 'belum_aktif',
        'status' => 'belum_diverifikasi',
        'borrowing_type' => 'lt',
        'classification' => 'aset',
        'burden' => 'corporate',
        'is_assigned_to_location' => false,
        'is_non_owned' => false,
    ];

    protected $fillable = [
        'number',
        'legacy_number',
        'serial_number',
        'lot_id',
        'location_id',
        'location_pic_id',
        'active_status',
        'status',
        'approval_status',
        'condition',
        'borrowing_type',
        'type',
        'classification',
        'is_non_owned',
        'price',
        'image_url',
        'vehicle_registration',
        'burden',
        'project_id',
        'legacy_vendor_id',
        'specification',
        'is_assigned_to_location',
        'license_exp_date',
        'renewal_reminder',
        'warranty_date',
        'qc_pass',
        'last_qc',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'location_pic_id' => 'integer',
        'project_id' => 'integer',
        'legacy_vendor_id' => 'integer',
        'is_assigned_to_location' => 'boolean',
        'is_non_owned' => 'boolean',
        'license_exp_date' => 'date',
        'renewal_reminder' => 'integer',
        'warranty_date' => 'date',
        'qc_pass' => 'boolean',
        'last_qc' => 'datetime',
    ];

    /**
     * The inventory lot from which this asset originated.
     */
    public function lot(): BelongsTo
    {
        return $this->belongsTo(Lot::class);
    }

    /**
     * The project associated with this asset when burden is Project.
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(\App\Models\TbProject::class, 'project_id', 'id_project');
    }

    /**
     * Current building/site location of this asset.
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    /**
     * Current employee (PIC) assigned to this asset's location assignment.
     */
    public function locationPic(): BelongsTo
    {
        return $this->belongsTo(User::class, 'location_pic_id');
    }

    /**
     * All location assignment records (active and historical) for this asset.
     */
    public function locationAssignments(): HasMany
    {
        return $this->hasMany(AssetLocationAssignment::class);
    }

    /**
     * The legacy vendor associated with this asset during migration.
     */
    public function legacyVendor(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Master\Vendor::class, 'legacy_vendor_id');
    }

    /**
     * Display name of the legacy vendor associated with this asset, if any.
     */
    public function getLegacyVendorNameAttribute(): ?string
    {
        return $this->legacyVendor?->name;
    }

    /**
     * Inventory logs recording events for this asset.
     */
    public function inventoryLogs(): HasMany
    {
        return $this->hasMany(InventoryLog::class, 'asset_id');
    }

    /**
     * Deletion approval requests for this asset.
     */
    public function deletionApprovals(): HasMany
    {
        return $this->hasMany(AssetDeletionApproval::class, 'asset_id');
    }

    /**
     * Get the array of active statuses for this asset.
     */
    public function getStatusesAttribute(): array
    {
        $statuses = [];
        if (!empty($this->status)) {
            $statuses[] = $this->status;
        }
        if (!empty($this->approval_status)) {
            $statuses[] = $this->approval_status;
        }

        return $statuses;
    }

    /**
     * Check if the asset currently has the given status or approval status.
     */
    public function hasStatus(string $status): bool
    {
        return $this->status === $status || $this->approval_status === $status;
    }

    /**
     * Scope to filter assets that match a specific status or approval status.
     */
    public function scopeWhereHasStatus($query, string $status)
    {
        return $query->where(function ($q) use ($status) {
            $q->where('status', $status)
              ->orWhere('approval_status', $status);
        });
    }

    /**
     * Scope to filter assets strictly by approval status using direct index seek.
     */
    public function scopeWhereApprovalStatus($query, ?string $approvalStatus)
    {
        return $query->where('approval_status', $approvalStatus);
    }

    /**
     * Get the primary base status of the asset.
     */
    public function getBaseStatusAttribute(): string
    {
        return $this->status ?? 'tersedia';
    }

    /**
     * Activation approval requests for this newly created asset.
     */
    public function activationApprovals(): HasMany
    {
        return $this->hasMany(AssetActivationApproval::class, 'asset_id');
    }

    public function unitActivationApprovals(): HasMany
    {
        return $this->hasMany(AssetActivationApproval::class, 'asset_id');
    }

    /**
     * Latest activation approval request for this asset.
     */
    public function latestActivationApproval(): HasOne
    {
        return $this->hasOne(AssetActivationApproval::class, 'asset_id')->latestOfMany();
    }

    public function latestUnitActivationApproval(): HasOne
    {
        return $this->hasOne(AssetActivationApproval::class, 'asset_id')->latestOfMany();
    }

    public function setTypeAttribute($value): void
    {
        $this->attributes['borrowing_type'] = $value;
    }

    public function getTypeAttribute()
    {
        return $this->attributes['borrowing_type'] ?? null;
    }

    /**
     * Complete lifecycle history records for this asset.
     */
    public function lifecycles(): HasMany
    {
        return $this->hasMany(AssetLifecycle::class, 'asset_id');
    }

    /**
     * Corrective maintenance history records for this asset.
     */
    public function correctiveMaintenances(): HasMany
    {
        return $this->hasMany(AssetCorrectiveMaintenance::class, 'asset_id')->orderByDesc('maintained_at')->orderByDesc('id');
    }

    /**
     * Preventive maintenance execution history records for this asset.
     */
    public function preventiveMaintenances(): HasMany
    {
        return $this->hasMany(AssetPreventiveMaintenance::class, 'asset_id')->orderByDesc('performed_at')->orderByDesc('id');
    }

    /**
     * Precomputed preventive maintenance status rows per configured schedule.
     */
    public function preventiveMaintenanceStatuses(): HasMany
    {
        return $this->hasMany(AssetPreventiveMaintenanceStatus::class, 'asset_id');
    }

    /**
     * Preventive maintenance schedules explicitly assigned to this individual asset.
     */
    public function preventiveMaintenanceSchedules(): HasMany
    {
        return $this->hasMany(PreventiveMaintenanceSchedule::class, 'asset_id')
            ->orderBy('interval_unit')
            ->orderBy('interval_value');
    }

    /**
     * Active preventive maintenance schedules explicitly assigned to this individual asset.
     */
    public function activePreventiveMaintenanceSchedules(): HasMany
    {
        return $this->hasMany(PreventiveMaintenanceSchedule::class, 'asset_id')
            ->where('is_active', true)
            ->orderBy('interval_unit')
            ->orderBy('interval_value');
    }

    /**
     * Asset Opname verification and discrepancy records for this asset.
     */
    public function opnames(): HasMany
    {
        return $this->hasMany(AssetOpname::class, 'asset_id')->orderByDesc('audited_at')->orderByDesc('id');
    }

    /**
     * Most recent Asset Opname record for this asset.
     */
    public function latestOpname(): HasOne
    {
        return $this->hasOne(AssetOpname::class, 'asset_id')->latestOfMany('id');
    }

    /**
     * Fulfillments associated with this asset.
     */
    public function fulfillments(): HasMany
    {
        return $this->hasMany(\App\Models\Request\RequestFulfillment::class, 'asset_id');
    }

    /**
     * Accessor to get active borrowing details if asset is currently loaned.
     */
    public function getActiveBorrowingAttribute(): ?array
    {
        if (!$this->hasStatus('dipinjam_st') && !$this->hasStatus('di_assign_lt') && !$this->hasStatus('dipinjam_sewa')) {
            return null;
        }

        if ($this->is_assigned_to_location) {
            $pic = $this->relationLoaded('locationPic')
                ? $this->locationPic
                : ($this->location_pic_id ? User::select('id', 'employee_id', 'employee_name')->find($this->location_pic_id) : null);

            return $pic ? [
                'assignment_id' => null,
                'request_id' => null,
                'request_number' => null,
                'user_id' => $pic->id,
                'user_name' => $pic->name ?? '-',
                'is_location_assignment' => true,
            ] : null;
        }

        $assignment = $this->relationLoaded('fulfillments')
            ? $this->fulfillments->filter(fn ($f) => !$f->isReturned())->sortByDesc('id')->first()
            : \App\Models\Request\RequestFulfillment::with(['requestItem.request.user'])
                ->where('asset_id', $this->id)
                ->active()
                ->latest('id')
                ->first();

        if ($assignment && $assignment->requestItem && $assignment->requestItem->request) {
            $req = $assignment->requestItem->request;

            return [
                'assignment_id' => $assignment->id,
                'request_id' => $req->id,
                'request_number' => $req->request_number,
                'user_id' => $req->user_id,
                'user_name' => $req->user?->name ?? '-',
                'utilization' => $req->utilization,
                'org_id' => $req->org_id,
                'project_id' => $req->project_id,
                'start_date' => $assignment->requestItem->start_date ? $assignment->requestItem->start_date->format('Y-m-d') : ($req->created_at ? $req->created_at->format('Y-m-d') : null),
                'note' => $req->reasoning ?? '',
            ];
        }

        // Fallback to active AssetLifecycle with request_id FK
        $activeLifecycle = $this->relationLoaded('lifecycles')
            ? $this->lifecycles->whereNull('end_date')->whereNotNull('request_id')->first()
            : AssetLifecycle::with('request.user')
                ->where('asset_id', $this->id)
                ->whereNull('end_date')
                ->whereNotNull('request_id')
                ->latest('id')
                ->first();

        if ($activeLifecycle && $activeLifecycle->request) {
            $req = $activeLifecycle->request;

            return [
                'assignment_id' => $activeLifecycle->fulfillment_id,
                'request_id' => $req->id,
                'request_number' => $req->request_number,
                'user_id' => $req->user_id,
                'user_name' => $req->user?->name ?? '-',
                'utilization' => $req->utilization,
                'org_id' => $req->org_id,
                'project_id' => $req->project_id,
                'start_date' => $activeLifecycle->start_date ? $activeLifecycle->start_date->format('Y-m-d') : null,
                'note' => $activeLifecycle->note ?? '',
            ];
        }

        // Fallback to Location Assignment PIC when assigned to a location without a request
        if ($this->is_assigned_to_location && $this->location_pic_id) {
            $pic = $this->relationLoaded('locationPic')
                ? $this->locationPic
                : $this->locationPic()->select(['id', 'employee_name'])->first();

            if ($pic) {
                return [
                    'assignment_id' => null,
                    'request_id' => null,
                    'request_number' => null,
                    'user_id' => $pic->id,
                    'user_name' => trim((string) ($pic->employee_name ?? '-')) ?: '-',
                    'is_location_assignment' => true,
                ];
            }
        }

        return null;
    }

    /**
     * Accessor to ensure number attribute is properly trimmed.
     */
    public function getNumberAttribute(?string $value): ?string
    {
        return $value !== null ? trim($value) : null;
    }

    /**
     * Accessor to determine if this asset is a vehicle based on item category.
     */
    public function getIsVehicleAttribute(): bool
    {
        $this->loadMissing('lot.model.type.category');
        $lot = $this->lot;
        if ($lot && $lot->model && $lot->model->type && $lot->model->type->category) {
            $catName = strtolower($lot->model->type->category->name);
            $typeName = strtolower($lot->model->type->name);
            return str_contains($catName, 'kendaraan') || str_contains($typeName, 'kendaraan') ||
                   str_contains($catName, 'mobil') || str_contains($typeName, 'mobil') ||
                   str_contains($catName, 'motor') || str_contains($typeName, 'motor');
        }
        return false;
    }

    /**
     * Accessor to determine if this asset belongs to the software category.
     */
    public function getIsSoftwareAttribute(): bool
    {
        $this->loadMissing('lot.model.type.category');
        $category = $this->lot?->model?->type?->category;
        return $category ? ($category->code === 'SOFT' || strtolower($category->name ?? '') === 'software') : false;
    }

    /**
     * Determine if this asset is a software asset past its license expiration date.
     */
    public function isLicenseExpired(): bool
    {
        if (!$this->is_software || !$this->license_exp_date) {
            return false;
        }

        return Carbon::parse($this->license_exp_date)->startOfDay()->lt(Carbon::today());
    }

    /**
     * Get the route key for implicit route model binding.
     */
    public function getRouteKeyName(): string
    {
        return 'number';
    }

    /**
     * Get the route key value for generating URLs (alphanumeric only).
     */
    public function getRouteKey(): mixed
    {
        $number = $this->getAttribute($this->getRouteKeyName());
        if ($number !== null) {
            $clean = preg_replace('/[^a-zA-Z0-9]/', '', (string)$number);
            if ($clean !== '') {
                return $clean;
            }
        }
        return $this->getKey();
    }

    /**
     * Retrieve the model for a bound value, supporting alphanumeric code, raw code (number),
     * legacy number, and numeric ID.
     */
    public function resolveRouteBinding($value, $field = null)
    {
        $field = $field ?? $this->getRouteKeyName();

        // 1. Direct exact match on field (number)
        $model = $this->where($field, $value)->first();
        if ($model) {
            return $model;
        }

        // 2. Direct exact match on legacy_number
        $model = $this->where('legacy_number', $value)->first();
        if ($model) {
            return $model;
        }

        // 3. Numeric ID match
        if (is_numeric($value)) {
            $model = $this->where('id', $value)->first();
            if ($model) {
                return $model;
            }
        }

        // 4. Alphanumeric normalized match
        $cleanValue = preg_replace('/[^a-zA-Z0-9]/', '', (string)$value);
        if (!empty($cleanValue)) {
            // Check number column
            $model = $this->whereRaw(
                "LOWER(REPLACE(REPLACE(REPLACE(REPLACE({$field}, '-', ''), ' ', ''), '_', ''), '/', '')) = ?",
                [strtolower($cleanValue)]
            )->first();

            if ($model) {
                return $model;
            }

            // Check legacy_number column
            $model = $this->whereRaw(
                "LOWER(REPLACE(REPLACE(REPLACE(REPLACE(legacy_number, '-', ''), ' ', ''), '_', ''), '/', '')) = ?",
                [strtolower($cleanValue)]
            )->first();

            if ($model) {
                return $model;
            }

            // Fallback in-memory check (number and legacy_number)
            return $this->all()->first(function ($item) use ($field, $cleanValue) {
                $itemClean = preg_replace('/[^a-zA-Z0-9]/', '', (string)($item->{$field} ?? ''));
                if (strcasecmp($itemClean, $cleanValue) === 0) {
                    return true;
                }
                $legacyClean = preg_replace('/[^a-zA-Z0-9]/', '', (string)($item->legacy_number ?? ''));
                return strcasecmp($legacyClean, $cleanValue) === 0;
            });
        }

        return null;
    }

    /**
     * Automatically transition software assets whose license expiration date has passed to 'Lisensi Kedaluwarsa'.
     *
     * @return int Number of assets transitioned
     */
    public static function expireOverdueLicenses(): int
    {
        $today = Carbon::today();
        $overdueAssets = static::with(['lot.model.brand', 'lot.model.type.category'])
            ->whereNotNull('license_exp_date')
            ->whereDate('license_exp_date', '<', $today)
            ->whereNotIn('status', ['dihapus', 'lisensi_kedaluwarsa', 'belum_diverifikasi'])
            ->whereHas('lot.model.type.category', function ($query) {
                $query->where('code', 'SOFT')
                    ->orWhereRaw('LOWER(name) = ?', ['software']);
            })
            ->get();

        $count = 0;
        $notificationService = app(NotificationService::class);

        foreach ($overdueAssets as $asset) {
            $asset->status = 'lisensi_kedaluwarsa';
            $asset->save();
            $count++;

            try {
                $notificationService->notifySoftwareLicenseExpired($asset);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error("Failed to notify license expiration for asset {$asset->number}: " . $e->getMessage());
            }
        }

        return $count;
    }

    /**
     * Execute overdue license expiration check cached once per calendar day to ensure 0ms DB cost on subsequent requests.
     *
     * @return int
     */
    public static function expireOverdueLicensesCached(): int
    {
        $cacheKey = 'software_licenses_overdue_checked_' . now()->toDateString();
        if (Cache::has($cacheKey)) {
            return 0;
        }

        $count = static::expireOverdueLicenses();
        Cache::put($cacheKey, true, now()->endOfDay());
        return $count;
    }
}
