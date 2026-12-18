import { describe, expect, it, vi, afterEach } from 'vitest';
import {
  formatPreventiveMaintenanceFrequency,
  getPreventiveMaintenanceDueDotClass,
  getPreventiveMaintenanceResultDotClass,
  getScheduleCycleMonths,
  shouldShowEarlyPreventiveMaintenanceWarning,
} from '../preventiveMaintenance';

describe('preventiveMaintenance helpers', () => {
  afterEach(() => {
    vi.useRealTimers();
  });

  it('formats daily, monthly, quarterly, and yearly frequencies with anchors cleanly', () => {
    expect(formatPreventiveMaintenanceFrequency({ interval_unit: 'day', interval_value: 1 }, 'id')).toBe('Harian');
    expect(formatPreventiveMaintenanceFrequency({ interval_unit: 'day', interval_value: 1 }, 'en')).toBe('Daily');
    expect(
      formatPreventiveMaintenanceFrequency({ interval_unit: 'month', interval_value: 1, due_day: 15 }, 'id')
    ).toBe('Bulanan (Tgl 15)');
    expect(
      formatPreventiveMaintenanceFrequency(
        { interval_unit: 'month', interval_value: 3, due_day: 15, due_month: 2 },
        'id'
      )
    ).toBe('3 Bulanan (Feb, Mei, Agu, Nov — Tgl 15)');
    expect(
      formatPreventiveMaintenanceFrequency(
        { interval_unit: 'month', interval_value: 12, due_day: 10, due_month: 1 },
        'en'
      )
    ).toBe('Yearly (Jan — Day 10)');
  });

  it('computes repeating cycle months cleanly', () => {
    expect(getScheduleCycleMonths(3, 2, 'en')).toEqual(['Feb', 'May', 'Aug', 'Nov']);
    expect(getScheduleCycleMonths(6, 3, 'id')).toEqual(['Mar', 'Sep']);
  });

  it('detects when soft warning should appear for recently completed schedules', () => {
    vi.useFakeTimers();
    vi.setSystemTime(new Date('2026-12-10T10:00:00Z'));

    expect(
      shouldShowEarlyPreventiveMaintenanceWarning({
        last_performed_at: '2026-12-01T10:00:00Z',
        last_result: 'ok',
        next_due_at: '2027-01-15T00:00:00Z',
        reminder_days_before: 3,
      })
    ).toBe(true);

    expect(
      shouldShowEarlyPreventiveMaintenanceWarning({
        last_performed_at: '2026-12-01T10:00:00Z',
        last_result: 'not_ok',
        next_due_at: '2027-01-15T00:00:00Z',
        reminder_days_before: 3,
      })
    ).toBe(false);
  });

  it('returns border-only dot classes for result and solid dot classes for due state', () => {
    expect(getPreventiveMaintenanceResultDotClass('ok')).toContain('border-emerald-500');
    expect(getPreventiveMaintenanceResultDotClass('ok')).toContain('bg-transparent');
    expect(getPreventiveMaintenanceResultDotClass('not_ok')).toContain('border-rose-500');
    expect(getPreventiveMaintenanceResultDotClass('not_ok')).toContain('bg-transparent');
    expect(getPreventiveMaintenanceResultDotClass(null)).toContain('border-muted-foreground/40');

    expect(getPreventiveMaintenanceDueDotClass('overdue')).toContain('bg-rose-500');
    expect(getPreventiveMaintenanceDueDotClass('due_soon')).toContain('bg-amber-500');
    expect(getPreventiveMaintenanceDueDotClass('paused')).toContain('bg-slate-400');
    expect(getPreventiveMaintenanceDueDotClass('up_to_date')).toContain('bg-emerald-500');
  });
});
