<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;

/**
 * Canonical facility types assignable to employees as non-asset key-value records.
 */
enum FacilityType: string
{
    use HasValues;

    case ID_CARD = 'id_card';
    case PARKING_CARD = 'parking_card';
    case EMAIL = 'email';
    case INTERNET = 'internet';

    /**
     * Validation rules for the facility_value field based on facility type.
     *
     * @return array<int, string>
     */
    public function valueValidationRules(): array
    {
        return match ($this) {
            self::EMAIL => ['nullable', 'string', 'email', 'max:255'],
            self::ID_CARD, self::PARKING_CARD, self::INTERNET => ['nullable', 'string', 'max:255'],
        };
    }

    /**
     * Normalize the input value before validation and persistence.
     */
    public function normalizeValue(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);
        if ($trimmed === '') {
            return null;
        }

        return match ($this) {
            self::EMAIL => strtolower($trimmed),
            self::PARKING_CARD => strtoupper($trimmed),
            self::ID_CARD, self::INTERNET => $trimmed,
        };
    }
}
