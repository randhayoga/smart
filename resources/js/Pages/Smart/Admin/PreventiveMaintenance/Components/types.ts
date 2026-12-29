import type { PreventiveMaintenanceIntervalUnit } from '@/lib/preventiveMaintenance';

export interface ChecklistItemDraft {
  id?: number;
  label: string;
  is_active: boolean;
}

export interface PreventiveMaintenanceScheduleConfigItem {
  id: number;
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
  checklist_items?: ChecklistItemDraft[];
}

export interface ScheduleDraft {
  interval_unit: PreventiveMaintenanceIntervalUnit;
  interval_value: number;
  due_day: number | undefined;
  due_month: number | null;
  reminder_days_before: number;
  instruction: string;
  is_active: boolean;
  checklist_items: ChecklistItemDraft[];
}

export interface ScheduleCopyTemplate {
  signature: string;
  interval_value: number;
  interval_unit: PreventiveMaintenanceIntervalUnit;
  due_day: number | null;
  due_month: number | null;
  reminder_days_before: number;
  instruction: string;
  checklist_items: string[];
  asset_count: number;
}
