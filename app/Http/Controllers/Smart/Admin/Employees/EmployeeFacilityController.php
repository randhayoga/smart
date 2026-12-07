<?php

namespace App\Http\Controllers\Smart\Admin\Employees;

use App\Http\Controllers\Controller;
use App\Http\Requests\Smart\Admin\Employees\StoreEmployeeFacilityRequest;
use App\Models\EmployeeFacility;
use App\Models\HrdEmployee;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

/**
 * Nested controller managing employee key-value facility assignments.
 * Adheres strictly to Cruddy by Design principles.
 */
class EmployeeFacilityController extends Controller
{
    /**
     * List all facility assignments (active and revoked) for the given employee.
     */
    public function index(HrdEmployee $employee): JsonResponse
    {
        $facilities = EmployeeFacility::query()
            ->select([
                'id',
                'employee_id',
                'facility_type',
                'facility_value',
                'assigned_by',
                'assigned_at',
                'revoked_by',
                'revoked_at',
            ])
            ->with([
                'assignedBy:id,employee_id',
                'revokedBy:id,employee_id',
            ])
            ->where('employee_id', $employee->id)
            ->orderByRaw('CASE WHEN revoked_at IS NULL THEN 0 ELSE 1 END ASC')
            ->orderByDesc('assigned_at')
            ->get()
            ->map(fn (EmployeeFacility $facility) => $this->formatPayload($facility));

        return response()->json([
            'facilities' => $facilities,
        ]);
    }

    /**
     * Assign a new facility key-value record to the employee.
     */
    public function store(StoreEmployeeFacilityRequest $request, HrdEmployee $employee): JsonResponse
    {
        $facility = EmployeeFacility::create([
            'employee_id' => $employee->id,
            'facility_type' => $request->validated('facility_type'),
            'facility_value' => $request->validated('facility_value'),
            'assigned_by' => Auth::id(),
            'assigned_at' => now(),
        ]);

        $facility->loadMissing('assignedBy:id,employee_id');

        return response()->json([
            'facility' => $this->formatPayload($facility),
        ], 201);
    }

    /**
     * Soft-revoke an active facility assignment from the employee.
     */
    public function destroy(HrdEmployee $employee, EmployeeFacility $facility): JsonResponse
    {
        abort_if((int) $facility->employee_id !== (int) $employee->id, 404);

        if ($facility->revoked_at === null) {
            $facility->update([
                'revoked_by' => Auth::id(),
                'revoked_at' => now(),
            ]);
        }

        $facility->loadMissing([
            'assignedBy:id,employee_id',
            'revokedBy:id,employee_id',
        ]);

        return response()->json([
            'facility' => $this->formatPayload($facility),
        ]);
    }

    /**
     * Format an EmployeeFacility record for JSON responses.
     *
     * @return array<string, mixed>
     */
    private function formatPayload(EmployeeFacility $facility): array
    {
        $assignedNpk = $facility->assignedBy?->employee_id !== null
            ? trim((string) $facility->assignedBy->employee_id)
            : null;
        $revokedNpk = $facility->revokedBy?->employee_id !== null
            ? trim((string) $facility->revokedBy->employee_id)
            : null;

        return [
            'id' => $facility->id,
            'employee_id' => $facility->employee_id,
            'facility_type' => $facility->facility_type->value,
            'facility_value' => $facility->facility_value,
            'is_active' => $facility->revoked_at === null,
            'assigned_at' => $facility->assigned_at?->format('d-m-Y H:i'),
            'assigned_at_raw' => $facility->assigned_at?->toIso8601String(),
            'assigned_by_npk' => $assignedNpk,
            'revoked_at' => $facility->revoked_at?->format('d-m-Y H:i'),
            'revoked_at_raw' => $facility->revoked_at?->toIso8601String(),
            'revoked_by_npk' => $revokedNpk,
        ];
    }
}
