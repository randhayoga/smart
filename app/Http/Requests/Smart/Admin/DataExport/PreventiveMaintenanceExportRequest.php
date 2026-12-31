<?php

namespace App\Http\Requests\Smart\Admin\DataExport;

use App\Services\Export\PreventiveMaintenanceExportReportService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Validates filter and output format parameters for the Preventive Maintenance Audit export.
 */
class PreventiveMaintenanceExportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $now = now();
        $currentYear = (int) $now->year;
        $currentMonth = (int) $now->month;
        $selectedYear = (int) $this->input('year', $currentYear);
        $intervalUnit = (string) $this->input('interval_unit', '');
        $requiresMonth = in_array($intervalUnit, ['day', 'week'], true);
        $maxMonth = $selectedYear === $currentYear ? $currentMonth : 12;

        return [
            'type_id' => ['required', 'integer', 'exists:types,id'],
            'interval_value' => ['required', 'integer', 'min:1', 'max:365'],
            'interval_unit' => ['required', 'string', Rule::in(['day', 'week', 'month'])],
            'year' => ['required', 'integer', Rule::in([$currentYear, $currentYear - 1])],
            'month' => $requiresMonth
                ? ['required', 'integer', "between:1,{$maxMonth}"]
                : ['nullable', 'integer', "between:1,{$maxMonth}"],
            'format' => ['required', 'string', Rule::in(['xlsx', 'pdf'])],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $typeId = (int) $this->input('type_id');
            $intervalValue = (int) $this->input('interval_value');
            $intervalUnit = (string) $this->input('interval_unit');

            /** @var PreventiveMaintenanceExportReportService $reportService */
            $reportService = app(PreventiveMaintenanceExportReportService::class);
            if (!$reportService->hasScheduleFor($typeId, $intervalValue, $intervalUnit)) {
                $validator->errors()->add(
                    'interval_value',
                    'No active preventive maintenance schedule exists for the selected type and interval.'
                );
            }
        });
    }
}
