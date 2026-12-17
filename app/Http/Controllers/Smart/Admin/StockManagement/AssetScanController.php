<?php

namespace App\Http\Controllers\Smart\Admin\StockManagement;

use App\Http\Controllers\Controller;
use App\Models\Inventory\Asset;
use App\Models\Master\Location;
use App\Models\TbProject;
use App\Services\Inventory\PreventiveMaintenanceQueryService;
use App\Services\Inventory\StockInventoryQueryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Asset Scan Controller providing mobile-optimized asset lookup and detail verification for scanned QR codes.
 */
class AssetScanController extends Controller
{
    public function __construct(
        private readonly StockInventoryQueryService $queryService,
        private readonly PreventiveMaintenanceQueryService $preventiveMaintenanceQueryService
    ) {}

    /**
     * Look up an asset by raw/alphanumeric code or legacy number and return matching asset number & clean route key.
     */
    public function lookup(string $code): JsonResponse
    {
        $asset = (new Asset())->resolveRouteBinding($code);

        if (!$asset) {
            return response()->json([
                'found' => false,
            ], 404);
        }

        $asset->loadMissing('lot.model.type.category');
        if ($asset->is_software) {
            return response()->json([
                'found' => true,
                'scannable' => false,
                'message' => __('inventory.software_not_scannable'),
            ], 422);
        }

        $cleanNumber = preg_replace('/[^a-zA-Z0-9]/', '', (string)$asset->number);

        return response()->json([
            'found' => true,
            'scannable' => true,
            'id' => $asset->id,
            'number' => $asset->number,
            'legacy_number' => $asset->legacy_number,
            'alphanumeric_code' => $cleanNumber,
            'url' => route('smart.scan', ['asset' => $cleanNumber]),
        ]);
    }

    /**
     * Show the standalone mobile scan page for the specified asset.
     */
    public function show(Asset $asset): Response
    {
        $asset->loadMissing('lot.model.type.category');
        if ($asset->is_software) {
            abort(403, __('inventory.software_not_scannable'));
        }

        $asset->load([
            'location.parent.parent', 'locationPic:id,employee_id,employee_name', 'deletionApprovals',
            'lot.model.type.category', 'lot.model.brand', 'lot.model.uom',
            'lot.organizer', 'lot.vendor', 'lot.legacyVendor', 'legacyVendor',
            'project',
            'fulfillments' => fn ($q) => $q->active()->with('requestItem.request.user'),
            'latestOpname.auditor:id,employee_id,employee_name',
        ]);

        $pendingApproval = $asset->deletionApprovals->firstWhere('decision', 'pending');
        $latestOpname = $asset->latestOpname;
        $approvedApproval = ($asset->active_status === 'tidak_aktif' || $asset->hasStatus('pending_bod_boc') || $asset->hasStatus('dihapus'))
            ? $asset->deletionApprovals->where('decision', 'approved')->sortByDesc('id')->first()
            : null;
        $rejectedApproval = (!$pendingApproval && !$approvedApproval)
            ? $asset->deletionApprovals->where('decision', 'rejected')->sortByDesc('id')->first()
            : null;
        $latestDisapproval = $asset->deletionApprovals->whereNotNull('bod_boc_disapproval_url')->sortByDesc('id')->first();
        $model = $asset->lot->model ?? null;
        $preventiveMaintenanceSummary = $this->preventiveMaintenanceQueryService->getAssetPreventiveMaintenanceSummary($asset);

        $mappedAsset = [
            'id' => $asset->id,
            'number' => $asset->number, // Nomor Aset
            'legacy_number' => $asset->legacy_number,
            'active_status' => $asset->active_status,
            'status' => $asset->status,
            'approval_status' => $asset->approval_status,
            'active_borrowing' => $asset->active_borrowing,
            'proposed_status' => $pendingApproval 
                ? $pendingApproval->proposed_condition 
                : ($approvedApproval ? $approvedApproval->proposed_condition : null),
            'proposed_condition' => $pendingApproval 
                ? $pendingApproval->proposed_condition 
                : ($approvedApproval ? $approvedApproval->proposed_condition : null),
            'memo_url' => $pendingApproval 
                ? $pendingApproval->memo_url 
                : ($approvedApproval ? $approvedApproval->memo_url : null),
            'lost_doc_url' => $pendingApproval 
                ? $pendingApproval->lost_doc_url 
                : ($approvedApproval ? $approvedApproval->lost_doc_url : null),
            'bod_boc_approval_url' => $pendingApproval 
                ? $pendingApproval->bod_boc_approval_url 
                : ($approvedApproval ? $approvedApproval->bod_boc_approval_url : null),
            'bod_boc_disapproval_url' => $latestDisapproval?->bod_boc_disapproval_url,
            'admin_note' => $pendingApproval ? $pendingApproval->admin_note : ($approvedApproval ? $approvedApproval->admin_note : ($rejectedApproval ? $rejectedApproval->admin_note : null)),
            'dm_note' => $pendingApproval ? $pendingApproval->dm_note : ($approvedApproval ? $approvedApproval->dm_note : ($rejectedApproval ? $rejectedApproval->dm_note : null)),
            'condition' => $asset->condition,
            'qc_pass' => $asset->qc_pass,
            'last_qc' => $asset->last_qc ? $asset->last_qc->format('Y-m-d H:i') : null,
            'burden' => $asset->burden ?? 'corporate',
            'project_id' => $asset->project_id,
            'project_no' => $asset->project?->no_project,
            'project_name' => $asset->project?->project_name,
            'license_exp_date' => $asset->license_exp_date ? $asset->license_exp_date->format('Y-m-d') : null,
            'renewal_reminder' => $asset->renewal_reminder,
            'serial_number' => $asset->serial_number,
            'warranty_date' => $asset->warranty_date ? $asset->warranty_date->format('Y-m-d') : null,
            'type' => $asset->borrowing_type,
            'borrowing_type' => $asset->borrowing_type,
            'classification' => $asset->classification,
            'is_non_owned' => (bool) $asset->is_non_owned,
            'specification' => $asset->specification,
            'price' => $asset->price,
            'image_url' => $asset->image_url,
            'vehicle_registration' => $asset->vehicle_registration,
            'is_assigned_to_location' => (bool) $asset->is_assigned_to_location,
            'location_pic_id' => $asset->location_pic_id,
            'is_opname_allowed' => !$asset->is_software
                && !in_array($asset->active_status, ['tidak_aktif', 'belum_aktif'], true)
                && !in_array($asset->status, \App\Actions\Inventory\RecordAssetOpname::DISALLOWED_ASSET_STATUSES, true)
                && empty($asset->approval_status),
            'latest_opname' => $latestOpname ? [
                'id' => $latestOpname->id,
                'outcome' => $latestOpname->outcome,
                'resolution_status' => $latestOpname->resolution_status,
                'audited_at' => $latestOpname->audited_at?->format('d-m-Y H:i'),
                'auditor_name' => $latestOpname->auditor?->name ?? '-',
                'note' => $latestOpname->note,
            ] : null,
            'updated_at' => $asset->updated_at ? $asset->updated_at->format('d-m-Y H:i') : '-',
            
            // Asset-specific legacy vendor
            'asset_vendor' => $asset->legacyVendor?->name,
            'asset_vendor_id' => $asset->legacy_vendor_id,
            'unit_vendor' => $asset->legacyVendor?->name,
            'unit_vendor_id' => $asset->legacy_vendor_id,
            'legacy_vendor_id' => $asset->legacy_vendor_id,

            // Location info
            'location' => $asset->location ? $asset->location->full_name : '-',
            'location_id' => $asset->location_id,

            // Parent lot info
            'lot_id' => $asset->lot_id,
            'lot_number' => $asset->lot->number ?? '-',
            'lot_imageUrl' => $asset->lot->image_url ?? null,
            'lot_unitPrice' => $asset->lot->unit_price ?? null,
            'organizer' => $asset->lot->organizer->name ?? '-',
            'organizer_id' => $asset->lot->organizer_id ?? null,
            'vendor' => $asset->lot?->vendor_name ?? '-',
            'vendor_id' => $asset->lot->vendor_id ?? null,
            'legacy_vendor_id' => $asset->lot->legacy_vendor_id ?? null,
            'lot_organizer' => $asset->lot->organizer->name ?? '-',
            'lot_vendor' => $asset->lot?->vendor_name ?? '-',
            'lot_vendor_id' => $asset->lot->vendor_id ?? null,
            'lot_po_number' => $asset->lot->po_number ?? '-',
            'lot_purchase_grant_date' => ($asset->lot && $asset->lot->purchase_grant_date) ? $asset->lot->purchase_grant_date->format('Y-m-d') : null,
            'lot_age' => $asset->lot ? $asset->lot->age : null,

            // Parent model info
            'model_id' => $model->id ?? null,
            'model_number' => $model->number ?? '-',
            'model_code' => $model->number ?? '-',
            'model_name' => $model->name ?? '-',
            'model_brand' => $model->brand->name ?? '-',
            'model_specification' => $model->specification ?? '-',
            'model_category' => $model->type->category->name ?? '-',
            'model_category_code' => $model->type->category->code ?? null,
            'model_type' => $model->type->name ?? '-',
            'type_name' => $model->type->name ?? '-',
            'model_uom' => $model->uom->name ?? '-',

            // Backwards compat with legacy keys
            'barang_id' => $model->id ?? null,
            'barang_code' => $model->number ?? '-',
            'barang_nama' => $model->name ?? '-',
            'barang_brand' => $model->brand->name ?? '-',
            'barang_specification' => $model->specification ?? '-',
            'barang_category' => $model->type->category->name ?? '-',
            'barang_category_code' => $model->type->category->code ?? null,
            'barang_subcategory' => $model->type->name ?? '-',
            'barang_uom' => $model->uom->name ?? '-',
            'allows_preventive_maintenance' => $asset->allowsPreventiveMaintenance(),
            'has_preventive_maintenance_schedules' => !empty($preventiveMaintenanceSummary),
            'preventive_maintenance_schedules_summary' => $preventiveMaintenanceSummary,
        ];

        $locations = Location::allWithFullName();

        return Inertia::render('Smart/MultiRoles/ScanResult', [
            'asset' => $mappedAsset,
            'locations' => $locations,
            'projects' => TbProject::optionsForSelection(),
            'users' => $this->queryService->getActiveUsersForSelection(),
        ]);
    }
}
