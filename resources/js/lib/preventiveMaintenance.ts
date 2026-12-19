/**
 * Shared Preventive Maintenance formatting, cycle preview, and due-state utilities.
 */

export type PreventiveMaintenanceIntervalUnit = 'day' | 'week' | 'month';
export type PreventiveMaintenanceResult = 'ok' | 'not_ok';
export type PreventiveMaintenanceDueState = 'overdue' | 'due_soon' | 'up_to_date' | 'paused';

export interface PreventiveMaintenanceChecklistItemOption {
  id: number;
  schedule_id?: number;
  label: string;
  sort_order?: number;
  is_active: boolean;
}

export interface PreventiveMaintenanceScheduleSummary {
  id: number;
  schedule_id: number;
  type_id?: number | null;
  asset_id?: number | null;
  scope?: 'type' | 'asset';
  is_asset_specific?: boolean;
  interval_value: number;
  interval_unit: PreventiveMaintenanceIntervalUnit;
  due_day: number | null;
  due_month: number | null;
  instruction: string | null;
  reminder_days_before: number;
  is_active: boolean;
  last_performed_at: string | null;
  last_performed_at_formatted?: string | null;
  last_result: PreventiveMaintenanceResult | null;
  next_due_at: string | null;
  next_due_at_formatted?: string | null;
  due_state?: PreventiveMaintenanceDueState;
  is_recently_completed?: boolean;
  is_reminder_paused?: boolean;
  checklist_items?: PreventiveMaintenanceChecklistItemOption[];
}

const SHORT_MONTHS_ID = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
const SHORT_MONTHS_EN = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

export function getShortMonthLabels(locale: string): string[] {
  return locale.startsWith('en') ? SHORT_MONTHS_EN : SHORT_MONTHS_ID;
}

/**
 * Compute the recurring month names for a multi-month schedule starting at dueMonth.
 */
export function getScheduleCycleMonths(
  intervalValue: number,
  dueMonth: number | null | undefined,
  locale: string
): string[] {
  if (intervalValue <= 1 || !dueMonth) return [];
  const labels = getShortMonthLabels(locale);
  const startIdx = ((dueMonth - 1) % 12 + 12) % 12;
  const result: string[] = [];
  const seen = new Set<number>();

  let current = startIdx;
  for (let i = 0; i < 12; i++) {
    if (seen.has(current)) break;
    seen.add(current);
    result.push(labels[current]);
    current = (current + intervalValue) % 12;
  }

  return result;
}

/**
 * Format a schedule's frequency label in Indonesian or English (with optional anchor day/months).
 */
export function formatPreventiveMaintenanceFrequency(
  schedule: {
    interval_value: number;
    interval_unit: PreventiveMaintenanceIntervalUnit | string;
    due_day?: number | null;
    due_month?: number | null;
  },
  locale: string,
  includeAnchor = true
): string {
  const isEn = locale.startsWith('en');
  const val = Number(schedule.interval_value || 1);
  const unit = schedule.interval_unit;

  let base = '';
  if (unit === 'day') {
    base = val === 1 ? (isEn ? 'Daily' : 'Harian') : (isEn ? `Every ${val} Days` : `Setiap ${val} Hari`);
  } else if (unit === 'week') {
    base = val === 1 ? (isEn ? 'Weekly' : 'Mingguan') : (isEn ? `Every ${val} Weeks` : `Setiap ${val} Minggu`);
  } else {
    if (val === 1) {
      base = isEn ? 'Monthly' : 'Bulanan';
    } else if (val === 12) {
      base = isEn ? 'Yearly' : 'Tahunan';
    } else {
      base = isEn ? `Every ${val} Months` : `${val} Bulanan`;
    }
  }

  if (!includeAnchor || unit !== 'month' || !schedule.due_day) {
    return base;
  }

  const dayText = isEn ? `Day ${schedule.due_day}` : `Tgl ${schedule.due_day}`;
  if (val > 1 && schedule.due_month) {
    const months = getScheduleCycleMonths(val, schedule.due_month, locale);
    if (months.length > 0) {
      return `${base} (${months.join(', ')} — ${dayText})`;
    }
  }

  return `${base} (${dayText})`;
}

/**
 * Determine whether a schedule qualifies for the non-blocking early-completion soft warning.
 */
export function shouldShowEarlyPreventiveMaintenanceWarning(
  summary: Pick<PreventiveMaintenanceScheduleSummary, 'last_performed_at' | 'last_result' | 'next_due_at' | 'reminder_days_before' | 'is_recently_completed'> | null | undefined
): boolean {
  if (!summary) return false;
  if (typeof summary.is_recently_completed === 'boolean') {
    return summary.is_recently_completed;
  }
  if (!summary.last_performed_at || summary.last_result !== 'ok' || !summary.next_due_at) {
    return false;
  }

  const due = new Date(summary.next_due_at);
  if (Number.isNaN(due.getTime())) return false;

  const reminderWindowStart = new Date(due);
  reminderWindowStart.setHours(0, 0, 0, 0);
  reminderWindowStart.setDate(reminderWindowStart.getDate() - Number(summary.reminder_days_before || 0));

  const today = new Date();
  today.setHours(0, 0, 0, 0);

  return today.getTime() < reminderWindowStart.getTime();
}

export function getPreventiveMaintenanceResultClass(result: PreventiveMaintenanceResult | string | null | undefined): string {
  if (result === 'ok') {
    return 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300';
  }
  if (result === 'not_ok') {
    return 'bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300';
  }
  return 'bg-muted text-muted-foreground';
}

export function getPreventiveMaintenanceDueBadgeClass(state: PreventiveMaintenanceDueState | string): string {
  switch (state) {
    case 'overdue':
      return 'bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300';
    case 'due_soon':
      return 'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300';
    case 'paused':
      return 'bg-slate-200 text-slate-700 dark:bg-slate-800 dark:text-slate-300';
    default:
      return 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300';
  }
}

/**
 * Pure-color border-only dot indicator classes (no text, hollow ring) for last preventive maintenance result.
 */
export function getPreventiveMaintenanceResultDotClass(result: PreventiveMaintenanceResult | string | null | undefined): string {
  if (result === 'ok') return 'border-2 border-emerald-500 bg-transparent';
  if (result === 'not_ok') return 'border-2 border-rose-500 bg-transparent';
  return 'border-2 border-muted-foreground/40 bg-transparent';
}

/**
 * Pure-color dot indicator classes (no text) for schedule due state.
 */
export function getPreventiveMaintenanceDueDotClass(state: PreventiveMaintenanceDueState | string): string {
  switch (state) {
    case 'overdue':
      return 'bg-rose-500';
    case 'due_soon':
      return 'bg-amber-500';
    case 'paused':
      return 'bg-slate-400';
    default:
      return 'bg-emerald-500';
  }
}

export function resolvePreventiveMaintenanceDueState(
  summary: Pick<PreventiveMaintenanceScheduleSummary, 'due_state' | 'is_reminder_paused' | 'next_due_at' | 'reminder_days_before'> | null | undefined
): PreventiveMaintenanceDueState {
  if (!summary) return 'up_to_date';
  if (summary.due_state) return summary.due_state;
  if (summary.is_reminder_paused) return 'paused';
  if (!summary.next_due_at) return 'up_to_date';

  const due = new Date(summary.next_due_at);
  if (Number.isNaN(due.getTime())) return 'up_to_date';

  const todayStart = new Date();
  todayStart.setHours(0, 0, 0, 0);
  if (due.getTime() < todayStart.getTime()) return 'overdue';

  const dueSoonEnd = new Date(todayStart);
  dueSoonEnd.setHours(23, 59, 59, 999);
  dueSoonEnd.setDate(dueSoonEnd.getDate() + Number(summary.reminder_days_before || 0));
  if (due.getTime() <= dueSoonEnd.getTime()) return 'due_soon';

  return 'up_to_date';
}

export function getPreventiveMaintenanceDueCardClass(state: PreventiveMaintenanceDueState | string): string {
  switch (state) {
    case 'overdue':
      return 'border-rose-200 dark:border-rose-900/60 bg-rose-50/70 dark:bg-rose-950/30 text-rose-700 dark:text-rose-300';
    case 'due_soon':
      return 'border-amber-200 dark:border-amber-900/60 bg-amber-50/70 dark:bg-amber-950/30 text-amber-800 dark:text-amber-300';
    case 'paused':
      return 'border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-900/40 text-slate-700 dark:text-slate-300';
    default:
      return 'border-emerald-200 dark:border-emerald-900/60 bg-emerald-50/70 dark:bg-emerald-950/30 text-emerald-700 dark:text-emerald-300';
  }
}

function parseLocalCalendarDate(value: string | null | undefined): Date | null {
  if (!value) return null;
  const trimmed = String(value).trim();

  const ymd = /^(\d{4})-(\d{2})-(\d{2})$/.exec(trimmed);
  if (ymd) {
    return new Date(Number(ymd[1]), Number(ymd[2]) - 1, Number(ymd[3]));
  }

  const dmy = /^(\d{2})-(\d{2})-(\d{4})$/.exec(trimmed);
  if (dmy) {
    return new Date(Number(dmy[3]), Number(dmy[2]) - 1, Number(dmy[1]));
  }

  const parsed = new Date(trimmed);
  if (Number.isNaN(parsed.getTime())) return null;
  return new Date(parsed.getFullYear(), parsed.getMonth(), parsed.getDate());
}

function advanceClampedMonth(anchor: Date, monthsToAdd: number, targetDay: number): Date {
  const shifted = new Date(anchor.getFullYear(), anchor.getMonth() + monthsToAdd, 1);
  const daysInMonth = new Date(shifted.getFullYear(), shifted.getMonth() + 1, 0).getDate();
  const clampedDay = Math.min(Math.max(1, Math.min(30, targetDay)), daysInMonth);
  return new Date(shifted.getFullYear(), shifted.getMonth(), clampedDay);
}

function computePreviousDueStart(
  dueDate: Date,
  intervalValue: number,
  intervalUnit: PreventiveMaintenanceIntervalUnit | string,
  dueDay?: number | null
): Date {
  const val = Math.max(1, Number(intervalValue || 1));
  if (intervalUnit === 'day') {
    return new Date(dueDate.getFullYear(), dueDate.getMonth(), dueDate.getDate() - val);
  }
  if (intervalUnit === 'week') {
    return new Date(dueDate.getFullYear(), dueDate.getMonth(), dueDate.getDate() - val * 7);
  }
  return advanceClampedMonth(dueDate, -val, dueDay ?? dueDate.getDate());
}

/**
 * Determine whether a schedule qualifies for Auto-OK when a corrective maintenance
 * is performed on `maintainedAt` (within 7 days before due date or any time after,
 * and strictly inside the active schedule cycle).
 */
export function isScheduleEligibleForCorrectiveAutoOk(
  summary: Pick<
    PreventiveMaintenanceScheduleSummary,
    'interval_value' | 'interval_unit' | 'due_day' | 'next_due_at' | 'next_due_at_formatted' | 'is_active'
  >,
  maintainedAt: string | null | undefined
): boolean {
  if (summary.is_active === false) return false;

  const maintainedDate = parseLocalCalendarDate(maintainedAt);
  const dueDate =
    parseLocalCalendarDate(summary.next_due_at_formatted) ??
    parseLocalCalendarDate(summary.next_due_at);

  if (!maintainedDate || !dueDate) return false;

  const windowStart = new Date(dueDate.getFullYear(), dueDate.getMonth(), dueDate.getDate() - 7);
  const previousDueStart = computePreviousDueStart(
    dueDate,
    summary.interval_value,
    summary.interval_unit,
    summary.due_day
  );

  return (
    maintainedDate.getTime() >= windowStart.getTime() &&
    maintainedDate.getTime() > previousDueStart.getTime()
  );
}

export function getEligibleSchedulesForCorrectiveAutoOk(
  summaries: PreventiveMaintenanceScheduleSummary[],
  maintainedAt: string | null | undefined
): PreventiveMaintenanceScheduleSummary[] {
  if (!Array.isArray(summaries) || summaries.length === 0) return [];
  return summaries.filter((summary) => isScheduleEligibleForCorrectiveAutoOk(summary, maintainedAt));
}
