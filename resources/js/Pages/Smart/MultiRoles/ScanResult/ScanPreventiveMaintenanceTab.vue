<script setup lang="ts">
/**
 * Mobile-optimized Preventive Maintenance tab inside ScanResult.
 * Displays per-frequency last check summary, checklist/note submission, and optional Corrective Maintenance prompt.
 */
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { Loader2, Wrench } from 'lucide-vue-next';
import { Button } from '@/Components/ui/button';
import { usePreventiveMaintenanceForm } from '@/composables/usePreventiveMaintenanceForm';
import {
  formatPreventiveMaintenanceFrequency,
  getPreventiveMaintenanceResultClass,
  type PreventiveMaintenanceScheduleSummary,
} from '@/lib/preventiveMaintenance';
import PreventiveMaintenanceFormBody from '@/Pages/Smart/Admin/PreventiveMaintenance/Components/PreventiveMaintenanceFormBody.vue';

const props = defineProps<{
  asset: any;
}>();

const emit = defineEmits<{
  (e: 'cancel'): void;
  (e: 'saved', payload: { summary: PreventiveMaintenanceScheduleSummary[]; assetCondition: string | null }): void;
  (e: 'open-corrective', payload: { id: number; problemNote: string; attachment: File | null }): void;
}>();

const { t, locale } = useI18n();
const promptCorrectiveId = ref<number | null>(null);
const promptCorrectivePrefill = ref<{ problemNote: string; attachment: File | null } | null>(null);

const summaries = computed<PreventiveMaintenanceScheduleSummary[]>(
  () => props.asset?.preventive_maintenance_schedules_summary || []
);

const {
  selectedScheduleId,
  selectedSummary,
  hasChecklistItems,
  derivedResult,
  showSoftWarning,
  isAlreadyDamaged,
  result,
  note,
  condition,
  attachmentName,
  checklistInputs,
  errors,
  isSubmitting,
  setAttachmentFile,
  submitForm,
} = usePreventiveMaintenanceForm(
  () => props.asset,
  () => summaries.value,
  (payload) => {
    emit('saved', {
      summary: payload.summary,
      assetCondition: payload.asset_condition,
    });
    if (payload.prompt_corrective_maintenance && payload.preventive_maintenance?.id) {
      promptCorrectiveId.value = payload.preventive_maintenance.id;
      promptCorrectivePrefill.value = {
        problemNote: payload.preventive_maintenance.note || '',
        attachment: payload.submitted_attachment ?? null,
      };
    } else {
      emit('cancel');
    }
  }
);
</script>

<template>
  <div class="space-y-4 pb-8">
    <!-- Card 1: Per-Frequency Status Summary -->
    <div class="bg-card rounded-2xl border border-border p-4 shadow-sm space-y-2.5">
      <h3 class="text-sm font-bold text-foreground">
        {{ t('inventory.preventiveMaintenance.tabTitle') }}
      </h3>
      <div class="space-y-2">
        <div
          v-for="s in summaries"
          :key="s.schedule_id"
          class="rounded-xl border border-border bg-muted/20 p-3 flex items-center justify-between gap-2"
        >
          <div class="min-w-0 space-y-0.5">
            <div class="flex items-center gap-1.5 flex-wrap">
              <p class="text-xs font-semibold text-foreground truncate">
                {{ formatPreventiveMaintenanceFrequency(s, locale) }}
              </p>
              <span
                class="inline-flex items-center px-1.5 py-0.5 rounded-full text-[10px] font-medium shrink-0"
                :class="s.is_asset_specific ? 'bg-sky-100 text-sky-700 dark:bg-sky-950/60 dark:text-sky-300' : 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300'"
              >
                {{ s.is_asset_specific ? t('inventory.preventiveMaintenance.scopeAssetBadge') : t('inventory.preventiveMaintenance.scopeTypeBadge') }}
              </span>
            </div>
            <p class="text-[11px] text-muted-foreground">
              {{ t('inventory.preventiveMaintenance.lastCheck') }}: {{ s.last_performed_at_formatted || '-' }}
            </p>
            <p class="text-[11px] text-muted-foreground">
              {{ t('inventory.preventiveMaintenance.nextDue') }}: {{ s.next_due_at_formatted || '-' }}
            </p>
          </div>
          <span
            v-if="s.last_result"
            class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold shrink-0"
            :class="getPreventiveMaintenanceResultClass(s.last_result)"
          >
            {{ s.last_result === 'ok' ? t('inventory.preventiveMaintenance.resultOk') : t('inventory.preventiveMaintenance.resultNotOk') }}
          </span>
          <span v-else class="text-xs text-muted-foreground shrink-0">-</span>
        </div>
      </div>
    </div>

    <!-- Optional Corrective Maintenance Prompt after Not Ok -> Damaged -->
    <div
      v-if="promptCorrectiveId"
      class="bg-card rounded-2xl border border-amber-300 dark:border-amber-800 p-4 shadow-sm space-y-3"
    >
      <div class="flex items-start gap-2.5">
        <Wrench class="w-5 h-5 text-amber-600 shrink-0 mt-0.5" />
        <div class="space-y-1">
          <h4 class="text-lg font-semibold leading-5 text-foreground">
            {{ t('inventory.preventiveMaintenance.promptCorrectiveTitle') }}
          </h4>
          <p class="text-sm text-muted-foreground">
            {{ t('inventory.preventiveMaintenance.promptCorrectiveBody') }}
          </p>
        </div>
      </div>
      <div class="flex gap-2">
        <Button type="button" variant="white" class="flex-1" @click="promptCorrectiveId = null; promptCorrectivePrefill = null; emit('cancel')">
          {{ t('inventory.preventiveMaintenance.skipForLater') }}
        </Button>
        <Button
          type="button"
          variant="primary"
          class="flex-1"
          @click="emit('open-corrective', { id: promptCorrectiveId, problemNote: promptCorrectivePrefill?.problemNote || '', attachment: promptCorrectivePrefill?.attachment ?? null })"
        >
          {{ t('inventory.preventiveMaintenance.createCorrectiveNow') }}
        </Button>
      </div>
    </div>

    <!-- Card 2: Form Body -->
    <form v-else class="bg-card rounded-2xl border border-border p-4 shadow-sm space-y-4" @submit.prevent="submitForm">
      <PreventiveMaintenanceFormBody
        :summaries="summaries"
        :selected-schedule-id="selectedScheduleId"
        :selected-summary="selectedSummary"
        :has-checklist-items="hasChecklistItems"
        :derived-result="derivedResult"
        :show-soft-warning="showSoftWarning"
        :is-already-damaged="isAlreadyDamaged"
        :result="result"
        :note="note"
        :condition="condition"
        :attachment-name="attachmentName"
        :checklist-inputs="checklistInputs"
        :errors="errors"
        :show-camera-capture="true"
        @update:selected-schedule-id="selectedScheduleId = $event"
        @update:result="result = $event"
        @update:note="note = $event"
        @update:condition="condition = $event"
        @file-selected="setAttachmentFile"
      />

      <div class="flex gap-2 pt-2">
        <Button type="button" variant="white" class="flex-1" @click="emit('cancel')">
          {{ t('common.cancel') }}
        </Button>
        <Button type="submit" variant="primary" class="flex-1" :disabled="isSubmitting">
          <Loader2 v-if="isSubmitting" class="w-4 h-4 mr-1.5 animate-spin" />
          {{ t('common.save') }}
        </Button>
      </div>
    </form>
  </div>
</template>
