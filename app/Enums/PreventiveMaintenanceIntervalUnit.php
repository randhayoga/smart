<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;
use Carbon\Carbon;

/**
 * Canonical interval unit values for preventive maintenance schedules.
 */
enum PreventiveMaintenanceIntervalUnit: string
{
    use HasValues;

    case DAY = 'day';
    case WEEK = 'week';
    case MONTH = 'month';

    /**
     * Compute the initial next due timestamp from a reference time (schedule creation or asset registration).
     */
    public function computeInitialNextDueAt(
        Carbon $reference,
        int $intervalValue,
        ?int $dueDay = null,
        ?int $dueMonth = null
    ): Carbon {
        $refDay = $reference->copy()->startOfDay();

        return match ($this) {
            self::DAY => $refDay->copy()->addDays($intervalValue),
            self::WEEK => $refDay->copy()->addWeeks($intervalValue),
            self::MONTH => $this->computeInitialMonthAnchor($refDay, $intervalValue, $dueDay, $dueMonth),
        };
    }

    /**
     * Compute the next due timestamp after a preventive maintenance check is performed.
     */
    public function computeNextDueAtAfterCompletion(
        Carbon $performedAt,
        Carbon $currentNextDueAt,
        int $intervalValue,
        int $reminderDaysBefore,
        ?int $dueDay = null
    ): Carbon {
        $performedDay = $performedAt->copy()->startOfDay();
        $dueDayStart = $currentNextDueAt->copy()->startOfDay();

        if ($this !== self::MONTH) {
            $previousDueStart = match ($this) {
                self::DAY => $dueDayStart->copy()->subDays($intervalValue),
                self::WEEK => $dueDayStart->copy()->subWeeks($intervalValue),
            };

            if ($performedDay->lte($previousDueStart)) {
                return $dueDayStart;
            }

            $candidate = match ($this) {
                self::DAY => $dueDayStart->copy()->addDays($intervalValue),
                self::WEEK => $dueDayStart->copy()->addWeeks($intervalValue),
            };

            while ($candidate->lte($performedDay)) {
                $candidate = match ($this) {
                    self::DAY => $candidate->copy()->addDays($intervalValue),
                    self::WEEK => $candidate->copy()->addWeeks($intervalValue),
                };
            }

            return $candidate;
        }

        $targetDay = max(1, min(30, $dueDay ?? (int) $dueDayStart->day));
        $previousDueStart = $this->advanceMonthAnchor($dueDayStart, -$intervalValue, $targetDay);

        if ($performedDay->lte($previousDueStart)) {
            return $dueDayStart;
        }

        $candidate = $this->advanceMonthAnchor($dueDayStart, $intervalValue, $targetDay);

        while ($candidate->lte($performedDay)) {
            $candidate = $this->advanceMonthAnchor($candidate, $intervalValue, $targetDay);
        }

        return $candidate;
    }

    private function computeInitialMonthAnchor(
        Carbon $refDay,
        int $intervalValue,
        ?int $dueDay,
        ?int $dueMonth
    ): Carbon {
        $targetDay = max(1, min(30, $dueDay ?? (int) $refDay->day));

        if ($intervalValue <= 1) {
            $candidate = $this->buildClampedMonthDate($refDay->year, $refDay->month, $targetDay);
            if ($candidate->lt($refDay)) {
                $candidate = $this->advanceMonthAnchor($candidate, 1, $targetDay);
            }

            return $candidate;
        }

        $anchorMonth = max(1, min(12, $dueMonth ?? (int) $refDay->month));
        $candidate = $this->buildClampedMonthDate($refDay->year, $anchorMonth, $targetDay);

        while ($candidate->lt($refDay)) {
            $candidate = $this->advanceMonthAnchor($candidate, $intervalValue, $targetDay);
        }

        return $candidate;
    }

    private function advanceMonthAnchor(Carbon $anchor, int $monthsToAdd, int $targetDay): Carbon
    {
        $shifted = $anchor->copy()->startOfMonth()->addMonthsNoOverflow($monthsToAdd);

        return $this->buildClampedMonthDate($shifted->year, $shifted->month, $targetDay);
    }

    private function buildClampedMonthDate(int $year, int $month, int $targetDay): Carbon
    {
        $base = Carbon::create($year, $month, 1, 0, 0, 0);
        $clampedDay = min($targetDay, $base->daysInMonth);

        return Carbon::create($year, $month, $clampedDay, 0, 0, 0);
    }
}
