<?php

namespace App\Models;

use App\Enums\FacilityType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * EmployeeFacility model representing non-asset key-value assignments (ID Card, Parking Card, Email, Internet).
 */
class EmployeeFacility extends Model
{
    use HasFactory;

    protected $table = 'employee_facilities';

    protected $fillable = [
        'employee_id',
        'facility_type',
        'facility_value',
        'assigned_by',
        'assigned_at',
        'revoked_by',
        'revoked_at',
    ];

    protected $casts = [
        'employee_id' => 'integer',
        'facility_type' => FacilityType::class,
        'assigned_by' => 'integer',
        'assigned_at' => 'datetime',
        'revoked_by' => 'integer',
        'revoked_at' => 'datetime',
    ];

    /**
     * Scope to only active (non-revoked) facility assignments.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('revoked_at');
    }

    /**
     * The employee assigned to this facility.
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'employee_id');
    }

    /**
     * The admin who assigned this facility.
     */
    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    /**
     * The admin who revoked this facility.
     */
    public function revokedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revoked_by');
    }
}
