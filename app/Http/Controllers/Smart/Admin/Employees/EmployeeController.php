<?php

namespace App\Http\Controllers\Smart\Admin\Employees;

use App\Http\Controllers\Controller;
use App\Models\HrdOrgchart;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Employee Controller managing employee inventory views and active asset loan counts.
 * Adheres strictly to Cruddy by Design principles.
 */
class EmployeeController extends Controller
{
    /**
     * Display the employee inventory list page (Daftar Karyawan).
     */
    public function index(Request $request): Response
    {
        // Single grouped SQL query to calculate currently borrowed non-consumable assets per user_id
        $activeAssetCounts = DB::table('request_fulfillments as rf')
            ->join('request_items as ri', 'ri.id', '=', 'rf.request_item_id')
            ->join('requests as r', 'r.id', '=', 'ri.request_id')
            ->leftJoin('request_returns as rr', function ($join) {
                $join->on('rr.id', '=', 'rf.return_id')
                    ->orWhere(function ($q) {
                        $q->whereNull('rf.return_id')->whereColumn('rr.request_id', 'r.id');
                    });
            })
            ->whereNotNull('rf.asset_id')
            ->whereNotNull('rf.assigned_at')
            ->whereIn('r.status', ['borrow', 'return'])
            ->whereNull('rf.opname_transfer_from_at')
            ->where(function ($q) {
                $q->whereNull('rr.id')
                    ->orWhereNull('rr.completed_at');
            })
            ->groupBy('r.user_id')
            ->select('r.user_id', DB::raw('COUNT(DISTINCT rf.asset_id) as total_assets'))
            ->pluck('total_assets', 'r.user_id');

        // Single grouped SQL query to calculate active assigned facilities per employee_id
        $facilityCounts = DB::table('employee_facilities')
            ->whereNull('revoked_at')
            ->groupBy('employee_id')
            ->select('employee_id', DB::raw('COUNT(*) as total_facilities'))
            ->pluck('total_facilities', 'employee_id');

        $employees = DB::connection('user_hris')
            ->table('hrd_employee as e')
            ->leftJoin('hrd_orgchart as o', 'o.id', '=', 'e.orgchart_id')
            ->select([
                'e.id',
                'e.employee_id',
                'e.employee_name',
                'e.email',
                'e.active',
                'o.org_name',
            ])
            ->orderBy('e.employee_id', 'asc')
            ->get()
            ->map(function ($emp) use ($activeAssetCounts, $facilityCounts) {
                $userId = (int) $emp->id;
                $npk = $emp->employee_id !== null ? trim((string) $emp->employee_id) : '-';
                return [
                    'id' => $userId,
                    'user_id' => $userId,
                    'employee_id' => $npk,
                    'name' => $emp->employee_name ?? '-',
                    'email' => $emp->email ?? '-',
                    'department' => $emp->org_name ?? '-',
                    'active_assets_count' => (int) ($activeAssetCounts[$userId] ?? 0),
                    'facilities_count' => (int) ($facilityCounts[$userId] ?? 0),
                    'is_active' => (bool) $emp->active,
                ];
            });

        $departments = HrdOrgchart::whereNotNull('org_name')
            ->orderBy('org_name', 'asc')
            ->pluck('org_name')
            ->unique()
            ->values();

        return Inertia::render('Smart/Admin/Employees/EmployeeList', [
            'employees' => $employees,
            'departments' => $departments,
        ]);
    }
}
