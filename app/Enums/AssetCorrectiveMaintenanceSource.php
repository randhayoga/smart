<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;

/**
 * Canonical corrective maintenance source values.
 */
enum AssetCorrectiveMaintenanceSource: string
{
    use HasValues;

    case SMART = 'smart';
    case AMS = 'ams';
    case TISU = 'tisu'; // Used for live federated RE_TICKETING read responses
}
