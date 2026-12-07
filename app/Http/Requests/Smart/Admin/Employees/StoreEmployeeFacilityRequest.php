<?php

namespace App\Http\Requests\Smart\Admin\Employees;

use App\Enums\FacilityType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEmployeeFacilityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $type = FacilityType::tryFrom((string) $this->input('facility_type'));

        if ($type && $this->has('facility_value')) {
            $raw = $this->input('facility_value');
            $this->merge([
                'facility_value' => is_string($raw) ? $type->normalizeValue($raw) : null,
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $type = FacilityType::tryFrom((string) $this->input('facility_type'));

        $valueRules = $type
            ? $type->valueValidationRules()
            : ['nullable', 'string', 'max:255'];

        if ($type && $this->input('facility_value') !== null) {
            $valueRules[] = Rule::unique('employee_facilities', 'facility_value')
                ->where('facility_type', $type->value)
                ->whereNull('revoked_at');
        }

        return [
            'facility_type' => [
                'required',
                'string',
                Rule::in(FacilityType::values()),
            ],
            'facility_value' => $valueRules,
        ];
    }
}
