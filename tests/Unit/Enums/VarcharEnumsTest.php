<?php

namespace Tests\Unit\Enums;

use App\Enums\AssetActiveStatus;
use App\Enums\AssetApprovalStatus;
use App\Enums\AssetBorrowingType;
use App\Enums\AssetClassification;
use App\Enums\AssetCondition;
use App\Enums\AssetLifecycleAction;
use App\Enums\AssetCorrectiveMaintenanceSource;
use App\Enums\AssetStatus;
use App\Enums\InventoryBurden;
use App\Enums\LotEntryType;
use App\Enums\RequestStatus;
use PHPUnit\Framework\TestCase;

class VarcharEnumsTest extends TestCase
{
    public function test_all_varchar_enum_values_are_strict_lowercase_snake_case(): void
    {
        $enumClasses = [
            AssetActiveStatus::class,
            AssetStatus::class,
            AssetApprovalStatus::class,
            AssetCondition::class,
            AssetBorrowingType::class,
            AssetClassification::class,
            InventoryBurden::class,
            LotEntryType::class,
            AssetLifecycleAction::class,
            AssetCorrectiveMaintenanceSource::class,
            RequestStatus::class,
        ];

        foreach ($enumClasses as $enumClass) {
            $values = $enumClass::values();
            $this->assertNotEmpty($values, "{$enumClass} should define values");

            foreach ($values as $value) {
                $this->assertMatchesRegularExpression(
                    '/^[a-z0-9]+(?:_[a-z0-9]+)*$/',
                    $value,
                    "{$enumClass} value '{$value}' must be strict lowercase snake_case without spaces, colons, slashes, or hyphens"
                );
            }

            $this->assertSame(
                'in:' . implode(',', $values),
                $enumClass::inRule(),
                "{$enumClass}::inRule() should return comma-separated Laravel in validation rule"
            );
        }
    }

    public function test_request_status_enum_contains_unified_rejected_and_cancelled_values(): void
    {
        $values = RequestStatus::values();

        $this->assertContains('rejected', $values);
        $this->assertContains('cancelled', $values);
        $this->assertNotContains('reject', $values);
        $this->assertNotContains('cancel', $values);
    }

    public function test_asset_condition_and_status_provide_human_readable_labels(): void
    {
        $this->assertSame('Rusak Total', AssetCondition::RUSAK_TOTAL->label());
        $this->assertSame('Bagus', AssetCondition::BAGUS->label());
        $this->assertSame('Tersedia', AssetStatus::TERSEDIA->label());
        $this->assertSame('Di-assign (LT)', AssetStatus::DI_ASSIGN_LT->label());
    }
}
