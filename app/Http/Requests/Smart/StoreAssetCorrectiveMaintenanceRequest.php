<?php

namespace App\Http\Requests\Smart;

use App\Models\Inventory\Asset;
use App\Services\Inventory\AssetCorrectiveMaintenanceQueryService;
use Illuminate\Foundation\Http\FormRequest;

class StoreAssetCorrectiveMaintenanceRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('inventory.maintenance') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'code' => 'nullable|string|max:255',
            'category_id' => 'nullable|integer|min:1',
            'category_detail_id' => 'nullable|integer|min:1',
            'user_id' => 'nullable|integer',
            'maintained_at' => 'required|date',
            'cost' => 'required|numeric|min:0|max:999999999999',
            'subject_problem' => 'required|string',
            'action_solution' => 'required|string',
            'condition' => 'required|string|in:tidak_berubah,bagus,rusak,ditandai_rusak_total',
            'attachment_problem' => 'nullable|file|mimes:jpeg,jpg,png,webp,pdf|max:2048',
            'attachment_solution' => 'nullable|file|mimes:jpeg,jpg,png,webp,pdf|max:2048',
            'preventive_maintenance_id' => 'nullable|integer|exists:asset_preventive_maintenances,id',
            'auto_ok_preventive' => 'nullable|boolean',
        ];
    }

    /**
     * Configure additional validation checks.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            /** @var Asset|null $asset */
            $asset = $this->route('asset');
            if (! $asset) {
                return;
            }

            if (! $asset->allowsMaintenance()) {
                $validator->errors()->add(
                    'asset',
                    "Perawatan tidak dapat dilakukan untuk aset dengan status {$asset->status}."
                );
            }

            $categoryId = $this->filled('category_id') ? (int) $this->input('category_id') : null;
            $categoryDetailId = $this->filled('category_detail_id') ? (int) $this->input('category_detail_id') : null;

            $categoryCheck = app(AssetCorrectiveMaintenanceQueryService::class)
                ->validateCategorySelection($asset, $categoryId, $categoryDetailId);

            if ($categoryCheck['category_invalid']) {
                $validator->errors()->add(
                    'category_id',
                    'Kategori perawatan tidak valid untuk pengelola aset ini.'
                );
            }

            if ($categoryCheck['category_detail_invalid']) {
                $validator->errors()->add(
                    'category_detail_id',
                    'Detail kategori perawatan tidak valid atau tidak sesuai dengan kategori yang dipilih.'
                );
            }
        });
    }

    /**
     * Custom validation messages in Indonesian.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.max' => 'Kode referensi maksimal 255 karakter.',
            'category_id.integer' => 'Kategori perawatan tidak valid.',
            'category_detail_id.integer' => 'Detail kategori perawatan tidak valid.',
            'maintained_at.required' => 'Tanggal perawatan wajib diisi.',
            'maintained_at.date' => 'Format tanggal perawatan tidak valid.',
            'cost.required' => 'Biaya perawatan wajib diisi.',
            'cost.numeric' => 'Biaya perawatan harus berupa angka.',
            'cost.min' => 'Biaya perawatan minimal 0.',
            'subject_problem.required' => 'Permasalahan wajib diisi.',
            'action_solution.required' => 'Solusi wajib diisi.',
            'condition.required' => 'Kondisi setelah perawatan wajib dipilih.',
            'condition.in' => 'Kondisi setelah perawatan tidak valid.',
            'attachment_problem.file' => 'Lampiran sebelum perawatan harus berupa file.',
            'attachment_problem.mimes' => 'Format lampiran sebelum perawatan salah! Hanya diperbolehkan file .pdf, .jpg, .jpeg, .png, atau .webp.',
            'attachment_problem.max' => 'Ukuran file lampiran sebelum perawatan maksimal 2MB.',
            'attachment_solution.file' => 'Lampiran setelah perawatan harus berupa file.',
            'attachment_solution.mimes' => 'Format lampiran setelah perawatan salah! Hanya diperbolehkan file .pdf, .jpg, .jpeg, .png, atau .webp.',
            'attachment_solution.max' => 'Ukuran file lampiran setelah perawatan maksimal 2MB.',
        ];
    }
}
