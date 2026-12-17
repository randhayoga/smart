<script setup lang="ts">
/**
 * Renders inherited Type and owned Preventive Maintenance schedule cards with toggle/edit/delete actions.
 */
import { useI18n } from 'vue-i18n';
import { Pencil, Trash2 } from 'lucide-vue-next';
import { Button } from '@/Components/ui/button';
import Switch from '@/Components/ui/switch/Switch.vue';
import { formatPreventiveMaintenanceFrequency } from '@/lib/preventiveMaintenance';
import type { PreventiveMaintenanceScheduleConfigItem } from './types';

withDefaults(
  defineProps<{
    scope: 'type' | 'asset';
    schedules: PreventiveMaintenanceScheduleConfigItem[];
    inheritedSchedules?: PreventiveMaintenanceScheduleConfigItem[];
    canManage?: boolean;
    deletingId?: number | null;
  }>(),
  {
    inheritedSchedules: () => [],
    canManage: true,
    deletingId: null,
  }
);

const emit = defineEmits<{
  (e: 'edit', schedule: PreventiveMaintenanceScheduleConfigItem): void;
  (e: 'toggle-active', schedule: PreventiveMaintenanceScheduleConfigItem): void;
  (e: 'delete', schedule: PreventiveMaintenanceScheduleConfigItem): void;
}>();

const { t, locale } = useI18n();

const activeChecklistLabels = (schedule: PreventiveMaintenanceScheduleConfigItem) =>
  (schedule.checklist_items || [])
    .filter((i) => i.is_active)
    .map((i) => i.label)
    .join(', ');
</script>

<template>
  <div class="space-y-3">
    <!-- Inherited Type Schedules (Read-Only when scope === 'asset') -->
    <div v-if="scope === 'asset' && inheritedSchedules.length > 0" class="space-y-2">
      <p class="text-[11px] font-semibold uppercase tracking-wide text-muted-foreground">
        {{ t('masterData.preventiveMaintenance.inheritedSectionLabel') }}
      </p>
      <div
        v-for="sched in inheritedSchedules"
        :key="`inherited-${sched.id}`"
        class="rounded-xl border border-border/80 bg-background p-3 space-y-1"
      >
        <div class="flex items-center gap-2 flex-wrap">
          <span class="text-sm font-semibold text-foreground">
            {{ formatPreventiveMaintenanceFrequency(sched, locale) }}
          </span>
          <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300">
            {{ t('masterData.preventiveMaintenance.scopeTypeBadge') }}
          </span>
          <span
            class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium"
            :class="sched.is_active ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-muted text-muted-foreground'"
          >
            {{ sched.is_active ? t('masterData.status.active') : t('masterData.status.inactive') }}
          </span>
        </div>
        <p v-if="sched.reminder_days_before > 0" class="text-xs text-muted-foreground">
          {{ t('masterData.preventiveMaintenance.cardReminder', { days: sched.reminder_days_before }) }}
        </p>
        <p v-if="sched.instruction" class="text-xs text-muted-foreground line-clamp-2">
          {{ t('masterData.preventiveMaintenance.cardInstruction', { value: sched.instruction }) }}
        </p>
        <p v-if="activeChecklistLabels(sched)" class="text-xs text-muted-foreground">
          {{ t('masterData.preventiveMaintenance.cardChecklists', { values: activeChecklistLabels(sched) }) }}
        </p>
      </div>
    </div>

    <!-- Owned Schedules List -->
    <div v-if="schedules.length > 0" class="space-y-2">
      <p v-if="scope === 'asset'" class="text-[11px] font-semibold uppercase tracking-wide text-muted-foreground">
        {{ t('masterData.preventiveMaintenance.assetSpecificSectionLabel') }}
      </p>
      <div
        v-for="sched in schedules"
        :key="sched.id"
        class="rounded-xl border border-border p-3 flex items-center justify-between gap-3"
        :class="scope === 'asset' ? 'bg-background' : 'bg-muted/20'"
      >
        <div class="space-y-1 min-w-0">
          <div class="flex items-center gap-2 flex-wrap">
            <span class="text-sm font-semibold text-foreground">
              {{ formatPreventiveMaintenanceFrequency(sched, locale) }}
            </span>
            <span
              v-if="scope === 'asset'"
              class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium bg-sky-100 text-sky-700 dark:bg-sky-950/60 dark:text-sky-300"
            >
              {{ t('masterData.preventiveMaintenance.scopeAssetBadge') }}
            </span>
            <span
              class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium"
              :class="sched.is_active ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-muted text-muted-foreground'"
            >
              {{ sched.is_active ? t('masterData.status.active') : t('masterData.status.inactive') }}
            </span>
          </div>
          <p v-if="sched.reminder_days_before > 0" class="text-xs text-muted-foreground">
            {{ t('masterData.preventiveMaintenance.cardReminder', { days: sched.reminder_days_before }) }}
          </p>
          <p v-if="sched.instruction" class="text-xs text-muted-foreground line-clamp-2">
            {{ t('masterData.preventiveMaintenance.cardInstruction', { value: sched.instruction }) }}
          </p>
          <p v-if="activeChecklistLabels(sched)" class="text-xs text-muted-foreground">
            {{ t('masterData.preventiveMaintenance.cardChecklists', { values: activeChecklistLabels(sched) }) }}
          </p>
        </div>

        <div v-if="canManage" class="flex items-center gap-1.5 shrink-0">
          <Switch :model-value="sched.is_active" class="data-[state=checked]:bg-[#66BB6A]" @update:model-value="emit('toggle-active', sched)" />
          <Button
            type="button"
            size="icon"
            variant="ghost"
            class="h-8 w-8 text-amber-500 hover:text-amber-600 hover:bg-amber-500/10"
            @click="emit('edit', sched)"
          >
            <Pencil class="w-3.5 h-3.5" />
          </Button>
          <Button
            type="button"
            size="icon"
            variant="ghost"
            class="h-8 w-8 text-destructive hover:text-destructive hover:bg-destructive/10"
            :disabled="deletingId === sched.id"
            @click="emit('delete', sched)"
          >
            <Trash2 class="w-3.5 h-3.5" />
          </Button>
        </div>
      </div>
    </div>

    <p v-else-if="scope !== 'asset' || inheritedSchedules.length === 0" class="text-xs text-muted-foreground italic">
      {{ scope === 'asset' ? t('masterData.preventiveMaintenance.emptyAsset') : t('masterData.preventiveMaintenance.empty') }}
    </p>
  </div>
</template>
