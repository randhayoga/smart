<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;

/**
 * Canonical result values for preventive maintenance executions and checklist items.
 */
enum PreventiveMaintenanceResult: string
{
    use HasValues;

    case OK = 'ok';
    case NOT_OK = 'not_ok';

    /**
     * Return the human-readable display label for the result.
     */
    public function label(): string
    {
        return match ($this) {
            self::OK => 'OK',
            self::NOT_OK => 'Not OK',
        };
    }
}
