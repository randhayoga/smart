<script setup lang="ts">
/**
 * Shared opt-in toggle card displayed in Corrective Maintenance forms when the asset
 * ends in 'bagus' condition and has active PM schedules within 7 days before or past due.
 */
import { useI18n } from 'vue-i18n';
import { ShieldCheck } from 'lucide-vue-next';
import { Switch } from '@/Components/ui/switch';
import {
  formatPreventiveMaintenanceFrequency,
  getPreventiveMaintenanceDueBadgeClass,
  resolvePreventiveMaintenanceDueState,
  type PreventiveMaintenanceScheduleSummary,
} from '@/lib/preventiveMaintenance';

withDefaults(
  defineProps<{
    schedules: PreventiveMaintenanceScheduleSummary[];
    compact?: boolean;
  }>(),
  {
    compact: false,
  }
);

const modelValue = defineModel<boolean>({ default: false });
const { t, locale } = useI18n();
</script>

<template>
  <div
    data-testid="auto-ok-preventive-card"
    class="border p-3.5 space-y-2.5 transition-colors"
    :class="[
      compact ? 'rounded-xl' : 'rounded-[14px]',
      modelValue
        ? 'border-emerald-300 dark:border-emerald-800 bg-emerald-50/60 dark:bg-emerald-950/30'
        : 'border-border bg-muted/20',
    ]"
  >
    <div class="flex items-start justify-between gap-3">
      <div class="flex items-start gap-2.5 min-w-0">
        <ShieldCheck
          class="w-4 h-4 shrink-0 mt-0.5 transition-colors"
          :class="modelValue ? 'text-emerald-600 dark:text-emerald-400' : 'text-muted-foreground'"
        />
        <div class="space-y-0.5 min-w-0">
          <p class="text-sm font-semibold text-foreground leading-snug">
            {{ t('inventory.preventiveMaintenance.autoOkFromCorrectiveTitle') }}
          </p>
          <p class="text-xs text-muted-foreground leading-relaxed">
            {{ t('inventory.preventiveMaintenance.autoOkFromCorrectiveDescription') }}
          </p>
        </div>
      </div>

      <Switch
        v-model="modelValue"
        data-testid="auto-ok-preventive-switch"
        class="shrink-0 mt-0.5 data-[state=checked]:bg-[#66BB6A]"
        :aria-label="t('inventory.preventiveMaintenance.autoOkFromCorrectiveTitle')"
      />
    </div>

    <div class="pt-2 border-t border-border/70 space-y-1.5">
      <p class="text-[11px] font-medium uppercase tracking-wider text-muted-foreground">
        {{ t('inventory.preventiveMaintenance.autoOkEligibleFrequencies') }}
      </p>
      <div class="flex flex-wrap gap-1.5">
        <div
          v-for="s in schedules"
          :key="s.schedule_id"
          class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border border-border bg-background text-xs"
        >
          <span class="font-medium text-foreground">
            {{ formatPreventiveMaintenanceFrequency(s, locale) }}
          </span>
          <span
            class="inline-flex items-center px-1.5 py-0.5 rounded-full text-[11px] font-semibold leading-none"
            :class="getPreventiveMaintenanceDueBadgeClass(resolvePreventiveMaintenanceDueState(s))"
          >
            {{ s.next_due_at_formatted || '-' }}
          </span>
        </div>
      </div>
    </div>
  </div>
</template>
