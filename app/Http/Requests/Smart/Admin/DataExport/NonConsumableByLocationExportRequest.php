<?php

namespace App\Http\Requests\Smart\Admin\DataExport;

use App\Models\Master\Location;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates filter and output format parameters for the Non-Consumable Assets by Location export.
 */
class NonConsumableByLocationExportRequest extends FormRequest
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
        $isDownload = $this->routeIs('smart.data-export.non-consumables-by-location.download');

        return [
            'location_id' => [
                'required',
                'integer',
                'exists:locations,id',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (!Location::isTerminal((int) $value)) {
                        $fail('Selected location must be a terminal location without sub-locations.');
                    }
                },
            ],
            'organizer_id' => ['nullable', 'integer', 'exists:organizers,id'],
            'format' => $isDownload
                ? ['required', 'string', Rule::in(['xlsx', 'pdf'])]
                : ['nullable', 'string', Rule::in(['xlsx', 'pdf'])],
        ];
    }
}
