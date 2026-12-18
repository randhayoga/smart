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
  getPreventiveMaintenanceDueBadgeClass,
  getPreventiveMaintenanceResultClass,
  resolvePreventiveMaintenanceDueState,
  type PreventiveMaintenanceScheduleSummary,
} from '@/lib/preventiveMaintenance';
import PreventiveMaintenanceFormBody from '@/Pages/Smart/Admin/PreventiveMaintenance/Components/PreventiveMaintenanceFormBody.vue';

const props = defineProps<{
  asset: any;
}>();

const emit = defineEmits<{
  (e: 'cancel'): void;
  (e: 'saved', payload: { summary: PreventiveMaintenanceScheduleSummary[]; assetCondition: string | null; promptCorrectiveMaintenance: boolean }): void;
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
  viewAttachment,
  submitForm,
} = usePreventiveMaintenanceForm(
  () => props.asset,
  () => summaries.value,
  (payload) => {
    const promptCorrectiveMaintenance = Boolean(
      payload.prompt_corrective_maintenance && payload.preventive_maintenance?.id
    );
    emit('saved', {
      summary: payload.summary,
      assetCondition: payload.asset_condition,
      promptCorrectiveMaintenance,
    });
    if (promptCorrectiveMaintenance && payload.preventive_maintenance?.id) {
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
    <div class="bg-card rounded-2xl border border-border overflow-hidden shadow-sm">
      <div class="px-4 py-3 border-b border-border bg-muted/20 flex items-center justify-between">
        <h3 class="text-xs font-bold text-foreground uppercase tracking-wider">
          {{ t('inventory.preventiveMaintenance.tabTitle') }}
        </h3>
      </div>
      <div class="p-4 space-y-2.5">
        <div
          v-for="s in summaries"
          :key="s.schedule_id"
          class="rounded-xl border border-border bg-muted/20 p-3 space-y-1.5"
        >
          <p class="text-sm font-medium text-foreground">
            {{ formatPreventiveMaintenanceFrequency(s, locale) }}
          </p>
          <div class="flex items-center gap-1.5 flex-wrap text-xs text-muted-foreground">
            <span>{{ t('inventory.preventiveMaintenance.lastCheck') }}:</span>
            <span
              v-if="s.last_result"
              class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold leading-none"
              :class="getPreventiveMaintenanceResultClass(s.last_result)"
            >
              {{ s.last_result === 'ok' ? t('inventory.preventiveMaintenance.resultOk') : t('inventory.preventiveMaintenance.resultNotOk') }}
            </span>
            <span>{{ s.last_performed_at_formatted || '-' }}</span>
          </div>
          <div class="flex items-center gap-1.5 flex-wrap text-xs text-muted-foreground">
            <span>{{ t('inventory.preventiveMaintenance.nextDue') }}:</span>
            <span
              class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold leading-none"
              :class="getPreventiveMaintenanceDueBadgeClass(resolvePreventiveMaintenanceDueState(s))"
            >
              {{ t(`inventory.preventiveMaintenance.dueState.${resolvePreventiveMaintenanceDueState(s)}`) }}
            </span>
            <span>{{ s.next_due_at_formatted || '-' }}</span>
          </div>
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
          variant="more-round-warning"
          class="flex-1"
          @click="emit('open-corrective', { id: promptCorrectiveId, problemNote: promptCorrectivePrefill?.problemNote || '', attachment: promptCorrectivePrefill?.attachment ?? null })"
        >
          {{ t('inventory.preventiveMaintenance.createCorrectiveNow') }}
        </Button>
      </div>
    </div>

    <!-- Card 2: Form Body -->
    <form v-else class="space-y-4" @submit.prevent="submitForm">
      <div class="bg-card rounded-2xl border border-border p-4 shadow-sm">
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
          :single-column="true"
          @update:selected-schedule-id="selectedScheduleId = $event"
          @update:result="result = $event"
          @update:note="note = $event"
          @update:condition="condition = $event"
          @file-selected="setAttachmentFile"
          @view-attachment="viewAttachment"
        />
      </div>

      <p class="text-xs text-rose-500 italic font-medium px-1">{{ t('inventory.requiredMarker') }}</p>

      <div class="border-t border-border pt-4 flex gap-3">
        <Button
          type="button"
          variant="white"
          size="lg"
          class="flex-1 rounded-xl h-11 text-sm font-semibold cursor-pointer"
          :disabled="isSubmitting"
          @click="emit('cancel')"
        >
          {{ t('common.cancel') }}
        </Button>
        <Button
          type="submit"
          variant="primary"
          size="lg"
          class="flex-1 rounded-xl h-11 text-sm font-semibold relative cursor-pointer"
          :disabled="isSubmitting"
        >
          <Loader2 v-if="isSubmitting" class="absolute inset-0 m-auto h-5 w-5 animate-spin" />
          <span :class="{ 'opacity-0': isSubmitting }" class="flex items-center justify-center">
            {{ t('inventory.preventiveMaintenance.savePreventive') }}
          </span>
        </Button>
      </div>
    </form>
  </div>
</template>
