<?php

namespace App\Http\Controllers\Smart\Admin\StockManagement;

use App\Enums\AssetCondition;
use App\Http\Controllers\Controller;
use App\Models\Inventory\Model as InventoryModel;
use App\Models\Inventory\Lot;
use App\Models\Inventory\Asset;
use App\Models\Inventory\AssetDeletionApproval;
use App\Models\Inventory\AssetActivationApproval;
use App\Models\Inventory\AssetLifecycle;
use App\Services\Inventory\AssetNumberService;
use App\Models\TbProject;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Bulk Asset Controller managing automated multi-asset code generation, mass creation, and batch status updates.
 */
class BulkAssetController extends Controller
{
    /**
     * Store newly created asset units in bulk in storage.
     */
    public function store(Request $request)
    {
        $borrowingType = $request->input('borrowing_type', $request->input('type'));
        if ($borrowingType !== null) {
            $request->merge(['borrowing_type' => $borrowingType]);
        }

        $lot = Lot::with('model.type.category')->findOrFail($request->input('lot_id'));
        $isComp = ($lot->model?->type?->category?->code === 'COMP' || strtolower($lot->model?->type?->category?->name ?? '') === 'computer');

        $rules = [
            'number' => 'nullable|string|max:50',
            'lot_id' => 'required|exists:lots,id',
            'location_id' => 'nullable|exists:locations,id',
            'status' => 'nullable|string|max:255',
            'condition' => 'required|string|max:255',
            'borrowing_type' => 'required|string|in:lt,st',
            'classification' => 'required|string|in:aset,inventaris',
            'is_non_owned' => 'required|boolean',
            'specification' => $isComp ? 'required|string|max:255' : 'nullable|string|max:255',
            'price' => 'nullable|numeric|min:0|max:999999999.99',
            'image_url' => 'nullable|image|mimes:jpeg,jpg,png,webp|max:1024',
            'use_lot_image' => 'nullable',
            'bulk_quantity' => 'required|integer|min:1|max:999',
            'burden' => 'nullable|string|in:corporate,project',
            'project_id' => 'required_if:burden,project|nullable|integer',
            'qc_pass' => 'required|boolean',
            'serial_number' => 'nullable|string|max:255',
            'warranty_date' => 'nullable|date',
        ];

        $isSoft = ($lot->model?->type?->category?->code === 'SOFT' || strtolower($lot->model?->type?->category?->name ?? '') === 'software');
        if ($isSoft) {
            $rules['license_exp_date'] = 'nullable|date';
            $rules['renewal_reminder'] = 'nullable|integer|min:0';
            $rules['location_id'] = 'nullable|exists:locations,id';
            $rules['condition'] = 'nullable|string|max:255';
            $rules['qc_pass'] = 'nullable|boolean';
        }
        $isVehicle = false;
        if ($lot->model && $lot->model->type && $lot->model->type->category) {
            $catName = strtolower($lot->model->type->category->name);
            $typeName = strtolower($lot->model->type->name);
            $isVehicle = str_contains($catName, 'kendaraan') || str_contains($typeName, 'kendaraan') ||
                         str_contains($catName, 'mobil') || str_contains($typeName, 'mobil') ||
                         str_contains($catName, 'motor') || str_contains($typeName, 'motor');
        }

        if ($isVehicle) {
            $rules['vehicle_registration'] = 'required|string|max:15';
        } else {
            $rules['vehicle_registration'] = 'nullable|string|max:15';
        }

        $arrNeedApproval = ['rusak_total', 'hilang'];
        $proposedCondition = $request->input('condition');
        $needApproval = in_array($proposedCondition, $arrNeedApproval);

        if ($needApproval) {
            $rules['memo_file'] = 'required|file|mimes:pdf,jpeg,jpg,png,webp|max:2048';
            $rules['admin_note'] = 'nullable|string';
            if ($proposedCondition === 'hilang') {
                $rules['lost_doc_file'] = 'required|file|mimes:pdf,jpeg,jpg,png,webp|max:2048';
            }
        }

        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), $rules, [
            'bulk_quantity.integer' => 'Tidak boleh desimal.',
        ]);
        if ($validator->fails()) {
            if ($validator->errors()->has('borrowing_type')) {
                $validator->errors()->add('type', $validator->errors()->first('borrowing_type'));
            }
            throw new \Illuminate\Validation\ValidationException($validator);
        }
        $validated = $validator->validated();

        $finalSpec = ($validated['specification'] ?? null) ?: null;

        if ($needApproval) {
            $validated['active_status'] = 'aktif';
            $validated['status'] = 'tersedia';
            $validated['approval_status'] = 'pending_dm';
        } else {
            $validated['active_status'] = 'belum_aktif';
            $validated['status'] = 'belum_diverifikasi';
            $validated['approval_status'] = null;
        }

        $quantity = (int)$validated['bulk_quantity'];
        $generatedNumbers = app(AssetNumberService::class)->generateBulkAssetNumbers(
            $lot,
            $quantity,
            $validated['number'] ?? null
        );

        $existing = Asset::whereIn('number', $generatedNumbers)->pluck('number')->toArray();
        if (!empty($existing)) {
            return redirect()->back()->withErrors(['number' => 'Beberapa Nomor Aset sudah terpakai: ' . implode(', ', $existing)]);
        }

        $imageUploadService = app(\App\Services\ImageUploadService::class);

        $finalImagePath = null;
        if ($request->boolean('use_lot_image')) {
            if ($lot->image_url && Storage::disk('local')->exists($lot->image_url)) {
                $finalImagePath = $lot->image_url;
            } else {
                $finalImagePath = null;
            }
        } else if ($request->hasFile('image_url')) {
            $finalImagePath = $imageUploadService->storeAsWebp($request->file('image_url'), 'inventory');
        }

        $classification = $validated['classification'];
        $burden = $validated['burden'] ?? 'corporate';
        $projectId = $burden === 'project' ? ($validated['project_id'] ?? null) : null;
        $assetQcPass = null;
        $assetLastQc = null;
        if ($request->has('qc_pass') && $request->input('qc_pass') !== null && $request->input('qc_pass') !== '') {
            $assetQcPass = $request->boolean('qc_pass');
            $assetLastQc = now();
        }

        $createdAssets = DB::transaction(function () use (
            $generatedNumbers,
            $validated,
            $borrowingType,
            $classification,
            $finalSpec,
            $finalImagePath,
            $burden,
            $projectId,
            $needApproval,
            $proposedCondition,
            $isSoft,
            $request,
            $imageUploadService,
            $assetQcPass,
            $assetLastQc
        ) {
            $memoUrl = null;
            $lostDocUrl = null;
            if ($needApproval) {
                $memoUrl = 'memos/placeholder.pdf';
                if ($request->hasFile('memo_file')) {
                    $memoUrl = $imageUploadService->storeImageOrFile($request->file('memo_file'), 'memos');
                }
                if ($proposedCondition === 'hilang' && $request->hasFile('lost_doc_file')) {
                    $lostDocUrl = $imageUploadService->storeImageOrFile($request->file('lost_doc_file'), 'lost_docs');
                }
            }

            $assets = [];
            $serialNumber = (count($generatedNumbers) === 1) ? ($request->input('serial_number') ?: null) : null;
            $warrantyDate = $request->input('warranty_date') ?: null;
            foreach ($generatedNumbers as $num) {
                $asset = Asset::create([
                    'number' => $num,
                    'serial_number' => $serialNumber,
                    'lot_id' => $validated['lot_id'],
                    'location_id' => $isSoft ? null : ($validated['location_id'] ?? null),
                    'active_status' => $validated['active_status'],
                    'status' => $validated['status'],
                    'approval_status' => $validated['approval_status'],
                    'condition' => $isSoft ? null : ($validated['condition'] ?? null),
                    'borrowing_type' => $borrowingType,
                    'classification' => $classification,
                    'is_non_owned' => $request->boolean('is_non_owned'),
                    'specification' => $finalSpec,
                    'price' => $validated['price'] ?? null,
                    'image_url' => $finalImagePath,
                    'vehicle_registration' => $validated['vehicle_registration'] ?? null,
                    'burden' => $burden,
                    'project_id' => $projectId,
                    'license_exp_date' => $isSoft ? ($request->input('license_exp_date') ?: null) : null,
                    'renewal_reminder' => $isSoft ? ($request->input('renewal_reminder') !== null && $request->input('renewal_reminder') !== '' ? (int)$request->input('renewal_reminder') : null) : null,
                    'warranty_date' => $warrantyDate,
                    'qc_pass' => $assetQcPass,
                    'last_qc' => $assetLastQc,
                ]);

                if ($needApproval) {
                    AssetDeletionApproval::create([
                        'asset_id' => $asset->id,
                        'requester_id' => $request->user()->id,
                        'proposed_condition' => $proposedCondition,
                        'previous_condition' => 'bagus',
                        'previous_status' => 'tersedia',
                        'decision' => 'pending',
                        'admin_note' => $request->input('admin_note'),
                        'dm_note' => null,
                        'approver_id' => null,
                        'requested_at' => now(),
                        'memo_url' => $memoUrl,
                        'lost_doc_url' => $lostDocUrl,
                    ]);
                } elseif ($asset->status === 'belum_diverifikasi') {
                    AssetActivationApproval::create([
                        'asset_id' => $asset->id,
                        'requester_id' => $request->user()->id,
                        'decision' => 'pending',
                        'requested_at' => now(),
                    ]);
                }

                $assets[] = $asset;
            }

            return $assets;
        });

        if (!empty($createdAssets)) {
            if ($needApproval) {
                $user = $request->user();
                $proposedCondition = $validated['condition'] ?? 'rusak_total';
                dispatch(function () use ($createdAssets, $proposedCondition, $user) {
                    $notificationService = app(\App\Services\NotificationService::class);
                    if (count($createdAssets) === 1) {
                        $notificationService->notifyManagerAssetDeletionChange($createdAssets[0]);
                    } else {
                        $notificationService->notifyManagerBulkAssetDeletionChange($createdAssets, $proposedCondition, $user);
                    }
                })->afterResponse();
            } elseif ($validated['status'] === 'belum_diverifikasi') {
                $user = $request->user();
                dispatch(function () use ($createdAssets, $lot, $user) {
                    app(\App\Services\NotificationService::class)->notifyManagerBulkAssetActivation($createdAssets, $lot, $user);
                })->afterResponse();
            }
        }

        return redirect()->back()->with('success', __('inventory.bulk_create_success', ['count' => $quantity]));
    }

    /**
     * Bulk update attributes and condition/status of multiple asset units in storage.
     */
    public function update(Request $request)
    {
        $messages = [
            'ids.required' => 'Aset belum dipilih.',
            'status.in' => 'Status yang dipilih tidak valid.',
            'condition.in' => 'Kondisi yang dipilih tidak valid.',
            'location_id.exists' => 'Lokasi tidak ditemukan.',
            'price.numeric' => 'Harga Satuan harus berupa angka.',
            'price.min' => 'Harga Satuan minimal 0.',
            'price.max' => 'Harga Satuan terlalu besar.',
            'image_url.image' => 'Format foto salah! Hanya diperbolehkan file .jpg, .jpeg, atau .png.',
            'image_url.mimes' => 'Format foto salah! Hanya diperbolehkan file .jpg, .jpeg, atau .png.',
            'image_url.max' => 'Gagal! Ukuran foto maksimal 1MB.',
        ];

        if ($request->filled('type') && !$request->filled('borrowing_type')) {
            $request->merge(['borrowing_type' => $request->input('type')]);
        }

        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'ids' => 'required|array',
            'ids.*' => 'exists:assets,id',
            'status' => [
                'nullable',
                'string',
                Rule::in([
                    'tersedia',
                    'dipinjam_st',
                    'dipinjam_sewa',
                    'dihapus',
                    'pending',
                    'pending_dm',
                    'pending_bod_boc',
                    'di_assign_lt',
                    'lisensi_kedaluwarsa',
                ]),
            ],
            'condition' => ['nullable', 'string', 'in:bagus,rusak,ditandai_rusak_total,rusak_total,hilang'],
            'borrowing_type' => ['nullable', 'string', 'in:lt,st'],
            'type' => ['nullable', 'string', 'in:lt,st'],
            'classification' => ['nullable', 'string', 'in:aset,inventaris'],
            'is_non_owned' => ['nullable', 'boolean'],
            'specification' => 'nullable|string|max:255',
            'location_id' => 'nullable|exists:locations,id',
            'price' => 'nullable|numeric|min:0|max:999999999.99',
            'use_lot_image' => 'nullable',
            'image_url' => 'nullable|image|mimes:jpeg,jpg,png,webp|max:1024',
            'burden' => 'nullable|string|in:corporate,project',
            'project_id' => 'required_if:burden,project|nullable|integer',
            'is_assigned_to_location' => ['nullable', 'boolean'],
            'location_pic_id' => [
                'nullable',
                'integer',
                function ($attribute, $value, $fail) {
                    if ($value !== null && !User::where('id', $value)->where('active', 1)->exists()) {
                        $fail('PIC yang dipilih tidak ditemukan atau tidak aktif.');
                    }
                },
            ],
            'license_exp_date' => ['nullable', 'date'],
            'renewal_reminder' => ['nullable', 'integer', 'min:0'],
            'warranty_date' => ['nullable', 'date'],
        ], $messages);
        if ($validator->fails()) {
            if ($validator->errors()->has('borrowing_type')) {
                $validator->errors()->add('type', $validator->errors()->first('borrowing_type'));
            }
            throw new \Illuminate\Validation\ValidationException($validator);
        }
        $validated = $validator->validated();

        $ids = $validated['ids'];
        $assets = Asset::whereIn('id', $ids)->get();
        if ($assets->isEmpty()) {
            return redirect()->back()->withErrors(['ids' => 'Tidak ada aset yang ditemukan.']);
        }

        $allPendingBodBoc = $assets->every(fn($u) => $u->hasStatus('pending_bod_boc'));
        if ($allPendingBodBoc && ($request->hasFile('bod_boc_approval_file') || $request->hasFile('bod_boc_disapproval_file'))) {
            if ($request->hasFile('bod_boc_approval_file') && $request->hasFile('bod_boc_disapproval_file')) {
                return redirect()->back()->withErrors([
                    'bod_boc_approval_file' => 'Tidak dapat mengunggah dokumen approval dan disapproval secara bersamaan.',
                    'bod_boc_disapproval_file' => 'Tidak dapat mengunggah dokumen approval dan disapproval secara bersamaan.',
                ]);
            }

            $isDisapproval = $request->hasFile('bod_boc_disapproval_file');
            $fieldName = $isDisapproval ? 'bod_boc_disapproval_file' : 'bod_boc_approval_file';
            $fileLabel = $isDisapproval ? 'Formulir Penolakan BoD/BoC' : 'Formulir Approval BoD/BoC';

            $request->validate([
                $fieldName => 'required|file|mimes:pdf,jpeg,jpg,png,webp|max:2048',
            ], [
                "{$fieldName}.required" => "{$fileLabel} belum dipilih.",
                "{$fieldName}.mimes" => "Format {$fileLabel} salah! Hanya diperbolehkan file .pdf, .jpg, .jpeg, .png, atau .webp.",
                "{$fieldName}.max" => "Gagal! Ukuran {$fileLabel} maksimal 2MB.",
            ]);

            DB::transaction(function () use ($assets, $ids, $request, $isDisapproval, $fieldName) {
                $folder = $isDisapproval ? 'bod_boc_disapprovals' : 'bod_boc_approvals';
                $bodBocUrl = app(\App\Services\ImageUploadService::class)->storeImageOrFile($request->file($fieldName), $folder);

                $approvalsByAsset = AssetDeletionApproval::whereIn('asset_id', $ids)
                    ->where('decision', 'approved')
                    ->orderBy('id', 'desc')
                    ->get()
                    ->unique('asset_id')
                    ->keyBy('asset_id');

                if ($isDisapproval) {
                    $pastDisapprovals = AssetDeletionApproval::whereIn('asset_id', $ids)
                        ->whereNotNull('bod_boc_disapproval_url')
                        ->get();
                    $activeApprovalIds = $approvalsByAsset->pluck('id')->all();
                    foreach ($pastDisapprovals as $past) {
                        if ($past->bod_boc_disapproval_url && Storage::disk('local')->exists($past->bod_boc_disapproval_url)) {
                            Storage::disk('local')->delete($past->bod_boc_disapproval_url);
                        }
                        if (!in_array($past->id, $activeApprovalIds, true)) {
                            $past->update(['bod_boc_disapproval_url' => null]);
                        }
                    }
                } else {
                    $pastApprovals = AssetDeletionApproval::whereIn('asset_id', $ids)
                        ->whereNotNull('bod_boc_approval_url')
                        ->get();
                    $activeApprovalIds = $approvalsByAsset->pluck('id')->all();
                    foreach ($pastApprovals as $past) {
                        if ($past->bod_boc_approval_url && Storage::disk('local')->exists($past->bod_boc_approval_url)) {
                            Storage::disk('local')->delete($past->bod_boc_approval_url);
                        }
                        if (!in_array($past->id, $activeApprovalIds, true)) {
                            $past->update(['bod_boc_approval_url' => null]);
                        }
                    }
                }

                if ($approvalsByAsset->isNotEmpty()) {
                    $updatePayload = $isDisapproval
                        ? ['bod_boc_disapproval_url' => $bodBocUrl, 'decision' => 'rejected']
                        : ['bod_boc_approval_url' => $bodBocUrl];

                    AssetDeletionApproval::whereIn('id', $approvalsByAsset->pluck('id')->all())
                        ->update($updatePayload);
                }

                $now = now();
                $actorId = $request->user()->id;

                if ($isDisapproval) {
                    foreach ($assets as $asset) {
                        $approval = $approvalsByAsset->get($asset->id);
                        $targetStatus = $approval?->previous_status ?? 'tersedia';
                        $targetCondition = $approval?->previous_condition ?? 'bagus';
                        $proposedCondition = $approval?->proposed_condition ?? $asset->condition;
                        $proposedConditionLabel = AssetCondition::tryFrom((string) $proposedCondition)?->label() ?? $proposedCondition;

                        Asset::where('id', $asset->id)->update([
                            'status' => $targetStatus,
                            'condition' => $targetCondition,
                            'approval_status' => null,
                        ]);

                        AssetLifecycle::where('asset_id', $asset->id)
                            ->whereNull('end_date')
                            ->update(['end_date' => $now]);

                        AssetLifecycle::create([
                            'asset_id' => $asset->id,
                            'action_type' => 'penolakan',
                            'status' => $targetStatus,
                            'condition' => $targetCondition,
                            'location_id' => $asset->location_id,
                            'start_date' => $now,
                            'end_date' => null,
                            'actor_id' => $actorId,
                            'note' => "BoD/BoC menolak penghapusan asset dengan kondisi {$proposedConditionLabel}",
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]);
                    }
                } else {
                    Asset::whereIn('id', $ids)->update([
                        'active_status' => 'tidak_aktif',
                        'status' => 'dihapus',
                        'approval_status' => null,
                    ]);

                    AssetLifecycle::whereIn('asset_id', $ids)
                        ->whereNull('end_date')
                        ->update(['end_date' => $now]);

                    $lifecycleRows = $assets->map(function (Asset $asset) use ($approvalsByAsset, $now, $actorId) {
                        $approval = $approvalsByAsset->get($asset->id);
                        $proposedCondition = $approval?->proposed_condition ?? $asset->condition;
                        $proposedConditionLabel = AssetCondition::tryFrom((string) $proposedCondition)?->label() ?? $proposedCondition;

                        return [
                            'asset_id' => $asset->id,
                            'action_type' => 'persetujuan',
                            'status' => 'dihapus',
                            'condition' => $asset->condition,
                            'location_id' => $asset->location_id,
                            'start_date' => $now,
                            'end_date' => null,
                            'actor_id' => $actorId,
                            'note' => "BoD/BoC menyetujui penghapusan asset dengan kondisi {$proposedConditionLabel}",
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    })->all();

                    AssetLifecycle::insert($lifecycleRows);
                }
            });

            $successMsg = $isDisapproval
                ? __('inventory.bulk_bod_boc_disapproved', ['count' => count($assets)])
                : __('inventory.bulk_bod_boc_approved', ['count' => count($assets)]);

            return redirect()->back()->with('success', $successMsg);
        }

        $arrInactiveConditions = ['rusak_total', 'hilang'];
        $hasRestrictedAssets = $assets->contains(function (Asset $u) use ($arrInactiveConditions) {
            return in_array($u->active_status, ['tidak_aktif', 'belum_aktif'], true)
                || collect($u->statuses)->contains(fn ($s) => in_array(strtolower($s), ['dihapus', 'pending', 'pending_dm', 'pending_bod_boc']) || str_starts_with(strtolower($s), 'pending'))
                || in_array($u->condition, $arrInactiveConditions);
        });

        if ($hasRestrictedAssets) {
            if ($request->filled('status') || $request->filled('condition')) {
                return redirect()->back()->withErrors(['status' => 'Terdapat aset dengan status Tidak Aktif atau Pending. Status dan kondisi aset tersebut tidak dapat diubah.']);
            }
        } else {
            if ($request->filled('status')) {
                $hasDisallowedStatusAssets = $assets->contains(function ($u) {
                    $s = strtolower(trim($u->status ?? ''));
                    return $s !== 'tersedia' && $s !== 'di_assign_lt' && $s !== 'lisensi_kedaluwarsa';
                });
                if ($hasDisallowedStatusAssets) {
                    return redirect()->back()->withErrors(['status' => 'Status hanya dapat diubah jika semua aset yang dipilih berstatus Tersedia.']);
                }
            }
        }

        $arrNeedApproval = ['rusak_total', 'hilang'];
        $proposedCondition = $request->input('condition');
        if ($proposedCondition === 'ditandai_rusak_total' && $assets->contains(fn (Asset $u) => $u->condition !== 'ditandai_rusak_total')) {
            return redirect()->back()->withErrors(['condition' => 'Kondisi Ditandai Rusak Total hanya dapat dipilih melalui menu Perawatan.']);
        }
        $needApproval = $request->filled('condition') && in_array($proposedCondition, $arrNeedApproval);

        if ($needApproval && !$hasRestrictedAssets) {
            $rulesForApproval = [
                'memo_file' => 'required|file|mimes:pdf,jpeg,jpg,png,webp|max:2048',
                'admin_note' => 'nullable|string',
            ];
            $messagesForApproval = [
                'memo_file.required' => 'Berita Acara / Memo wajib diisi jika kondisi Hilang atau Rusak Total.',
                'memo_file.mimes' => 'Format Berita Acara / Memo salah! Hanya diperbolehkan file .pdf, .jpg, .jpeg, .png, atau .webp.',
                'memo_file.max' => 'Gagal! Ukuran Berita Acara / Memo maksimal 2MB.',
            ];
            if ($proposedCondition === 'hilang') {
                $rulesForApproval['lost_doc_file'] = 'required|file|mimes:pdf,jpeg,jpg,png,webp|max:2048';
                $messagesForApproval['lost_doc_file.required'] = 'Surat Keterangan Kehilangan wajib diisi jika kondisi Hilang.';
                $messagesForApproval['lost_doc_file.mimes'] = 'Format Surat Keterangan Kehilangan salah! Hanya diperbolehkan file .pdf, .jpg, .jpeg, .png, atau .webp.';
                $messagesForApproval['lost_doc_file.max'] = 'Gagal! Ukuran Surat Keterangan Kehilangan maksimal 2MB.';
            }
            $request->validate($rulesForApproval, $messagesForApproval);
        }

        $updateData = [];

        // 1. Status & Condition
        if ($needApproval) {
            $updateData['approval_status'] = 'pending_dm';
        } else if ($request->filled('status')) {
            $updateData['status'] = $request->input('status');
        }

        if ($request->filled('condition')) {
            $updateData['condition'] = $request->input('condition');
        }

        // 2. Location
        if ($request->filled('location_id')) {
            $updateData['location_id'] = $request->input('location_id');
        }

        // 3. Price
        if ($request->has('price')) {
            $updateData['price'] = $request->input('price') !== null ? (float)$request->input('price') : null;
        }

        // 4. Borrowing Type & Classification
        $bType = $request->input('borrowing_type', $request->input('type'));
        if (!empty($bType)) {
            $hasBorrowedOrAssigned = $assets->contains(function ($u) {
                $s = strtolower(trim($u->status ?? ''));
                return in_array($s, ['dipinjam_st', 'dipinjam_sewa', 'di_assign_lt', 'assignment_tak_valid'], true);
            });
            if ($hasBorrowedOrAssigned) {
                return redirect()->back()->withErrors(['borrowing_type' => 'Tipe peminjaman tidak dapat diubah pada aset yang sedang dipinjam atau di-assign.']);
            }
            $updateData['borrowing_type'] = $bType;
        }
        if ($request->filled('classification')) {
            $updateData['classification'] = $request->input('classification');
        }
        if ($request->filled('burden')) {
            $updateData['burden'] = $request->input('burden');
            $updateData['project_id'] = $request->input('burden') === 'project' ? $request->input('project_id') : null;
        }

        // 5. Image URL / Use LOT Image
        $finalImagePath = null;
        $hasNewImage = false;

        if ($request->boolean('use_lot_image')) {
            $lot = Lot::findOrFail($assets->first()->lot_id);
            if ($lot->image_url && Storage::disk('local')->exists($lot->image_url)) {
                $finalImagePath = $lot->image_url;
                $hasNewImage = true;
            } else {
                return redirect()->back()->withErrors(['image_url' => 'Foto LOT tidak ditemukan di storage.']);
            }
        } else if ($request->hasFile('image_url')) {
            $finalImagePath = app(\App\Services\ImageUploadService::class)->storeAsWebp($request->file('image_url'), 'inventory');
            $hasNewImage = true;
        }

        if ($hasNewImage) {
            $updateData['image_url'] = $finalImagePath;

            // Delete old images for each asset if not shared
            $oldImages = $assets->pluck('image_url')->filter()->unique();
            foreach ($oldImages as $oldImg) {
                if (Storage::disk('local')->exists($oldImg)) {
                    $isShared = Asset::where('image_url', $oldImg)->whereNotIn('id', $ids)->exists();
                    if (!$isShared) {
                        Storage::disk('local')->delete($oldImg);
                    }
                }
            }
        }

        if ($request->filled('specification')) {
            $updateData['specification'] = $request->input('specification');
        }

        $firstLot = Lot::with('model.type.category')->find($assets->first()?->lot_id);
        $isSoft = ($firstLot?->model?->type?->category?->code === 'SOFT' || strtolower($firstLot?->model?->type?->category?->name ?? '') === 'software');
        if ($isSoft) {
            $updateData['location_id'] = null;
            $updateData['condition'] = null;
        }

        if ($request->has('license_exp_date')) {
            $updateData['license_exp_date'] = $isSoft ? ($request->input('license_exp_date') ?: null) : null;
        }
        if ($request->has('renewal_reminder')) {
            $updateData['renewal_reminder'] = $isSoft ? (($request->input('renewal_reminder') !== null && $request->input('renewal_reminder') !== '') ? (int)$request->input('renewal_reminder') : null) : null;
        }
        if ($request->has('warranty_date') && $request->input('warranty_date') !== null && $request->input('warranty_date') !== '') {
            $updateData['warranty_date'] = $request->input('warranty_date');
        }
        if ($request->has('is_non_owned') && $request->input('is_non_owned') !== null && $request->input('is_non_owned') !== '') {
            $updateData['is_non_owned'] = $request->boolean('is_non_owned');
        }

        if ($request->has('is_assigned_to_location') && $request->input('is_assigned_to_location') !== null) {
            $isAssigned = $request->boolean('is_assigned_to_location');
            if ($isAssigned && !$isSoft) {
                $hasInvalid = $assets->contains(function ($u) {
                    $s = strtolower(trim($u->status ?? ''));
                    return $s !== 'tersedia' && $s !== 'di_assign_lt' && $s !== 'lisensi_kedaluwarsa';
                });
                if ($hasInvalid) {
                    return redirect()->back()->withErrors(['is_assigned_to_location' => 'Semua aset yang dipilih harus berstatus Tersedia untuk di-assign ke lokasi.']);
                }
                if (!$request->filled('location_pic_id')) {
                    return redirect()->back()->withErrors(['location_pic_id' => 'PIC Assignment Lokasi wajib dipilih.']);
                }
                $updateData['is_assigned_to_location'] = true;
                $updateData['location_pic_id'] = (int) $request->input('location_pic_id');
                $updateData['status'] = 'di_assign_lt';
            } else {
                $updateData['is_assigned_to_location'] = false;
                $updateData['location_pic_id'] = null;
            }
        }

        if (!empty($updateData)) {
            foreach ($assets as $asset) {
                $assetData = $updateData;

                $targetBaseStatus = $asset->base_status;
                if (isset($updateData['is_assigned_to_location'])) {
                    if ($updateData['is_assigned_to_location']) {
                        $targetBaseStatus = 'di_assign_lt';
                        $assetData['status'] = 'di_assign_lt';
                    } else {
                        if ($asset->is_assigned_to_location || $asset->status === 'di_assign_lt') {
                            $targetBaseStatus = 'tersedia';
                            $assetData['status'] = 'tersedia';
                        }
                    }
                }

                if ($isSoft && !empty($assetData['license_exp_date'])) {
                    $newExp = Carbon::parse($assetData['license_exp_date'])->startOfDay();
                    $oldExp = $asset->license_exp_date ? Carbon::parse($asset->license_exp_date)->startOfDay() : null;

                    if ($oldExp && $newExp->gt($oldExp)) {
                        $assetData['status'] = 'tersedia';
                        $targetBaseStatus = 'tersedia';
                    } elseif (!$oldExp && $newExp->gte(Carbon::today())) {
                        $assetData['status'] = 'tersedia';
                        $targetBaseStatus = 'tersedia';
                    } elseif ($newExp->lt(Carbon::today()) && $asset->status === 'tersedia') {
                        $assetData['status'] = 'lisensi_kedaluwarsa';
                        $targetBaseStatus = 'lisensi_kedaluwarsa';
                    }
                }

                if ($needApproval) {
                    $assetData['status'] = $targetBaseStatus;
                }
                $asset->update($assetData);
            }
        }

        if ($needApproval) {
            $memoUrl = 'memos/placeholder.pdf';
            if ($request->hasFile('memo_file')) {
                $memoUrl = app(\App\Services\ImageUploadService::class)->storeImageOrFile($request->file('memo_file'), 'memos');
            }
            $lostDocUrl = null;
            if ($proposedCondition === 'hilang' && $request->hasFile('lost_doc_file')) {
                $lostDocUrl = app(\App\Services\ImageUploadService::class)->storeImageOrFile($request->file('lost_doc_file'), 'lost_docs');
            }
            $existingPendingAssetIds = AssetDeletionApproval::whereIn('asset_id', $ids)
                ->where('decision', 'pending')
                ->pluck('asset_id')
                ->flip();

            $pendingDmAssets = [];
            foreach ($assets as $asset) {
                if (!$existingPendingAssetIds->has($asset->id)) {
                    $previousStatus = $asset->status;
                    $asset->approval_status = 'pending_dm';
                    AssetDeletionApproval::create([
                        'asset_id' => $asset->id,
                        'requester_id' => $request->user()->id,
                        'proposed_condition' => $proposedCondition,
                        'previous_condition' => $asset->condition,
                        'previous_status' => $previousStatus,
                        'decision' => 'pending',
                        'admin_note' => $request->input('admin_note'),
                        'dm_note' => null,
                        'approver_id' => null,
                        'requested_at' => now(),
                        'memo_url' => $memoUrl,
                        'lost_doc_url' => $lostDocUrl,
                    ]);

                    $pendingDmAssets[] = $asset;
                }
            }

            if (!empty($pendingDmAssets)) {
                $user = $request->user();
                dispatch(function () use ($pendingDmAssets, $proposedCondition, $user) {
                    $notificationService = app(\App\Services\NotificationService::class);
                    if (count($pendingDmAssets) === 1) {
                        $notificationService->notifyManagerAssetDeletionChange($pendingDmAssets[0]);
                    } else {
                        $notificationService->notifyManagerBulkAssetDeletionChange($pendingDmAssets, $proposedCondition, $user);
                    }
                })->afterResponse();
            }
        }

        $count = count($ids);
        return redirect()->back()->with('success', __('inventory.bulk_unit_updated', ['count' => $count]));
    }
}
