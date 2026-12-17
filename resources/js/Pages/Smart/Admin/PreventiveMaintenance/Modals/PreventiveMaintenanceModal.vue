<script setup lang="ts">
/**
 * Desktop modal for recording preventive maintenance checks, viewing asset preventive maintenance history,
 * and optionally creating a linked corrective maintenance record when an asset is marked Damaged.
 */
import { computed, defineAsyncComponent, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import axios from 'axios';
import { Loader2, Wrench, X } from 'lucide-vue-next';
import { Button } from '@/Components/ui/button';
import Tabs from '@/Components/Tabs.vue';
import { useModalLock } from '@/composables/useModalLock';
import { usePreventiveMaintenanceForm } from '@/composables/usePreventiveMaintenanceForm';
import type { PreventiveMaintenanceScheduleSummary } from '@/lib/preventiveMaintenance';
import PreventiveMaintenanceFormBody from '../Components/PreventiveMaintenanceFormBody.vue';
import PreventiveMaintenanceHistoryList from '../Components/PreventiveMaintenanceHistoryList.vue';

const CorrectiveMaintenanceTab = defineAsyncComponent(
  () => import('@/Pages/Smart/Admin/StockManagement/Modals/CorrectiveMaintenanceTab.vue')
);

const props = defineProps<{
  open: boolean;
  asset: any;
  initialScheduleId?: number | null;
}>();

const emit = defineEmits<{
  (e: 'update:open', value: boolean): void;
  (e: 'saved'): void;
}>();

const { t } = useI18n();
useModalLock(computed(() => props.open));

const activeTab = ref<'record' | 'history' | 'corrective'>('record');
const isLoading = ref(false);
const summaries = ref<PreventiveMaintenanceScheduleSummary[]>([]);
const history = ref<any[]>([]);
const promptCorrectiveId = ref<number | null>(null);
const correctiveTabRef = ref<any>(null);
const isCorrectiveSubmitting = ref(false);

const tabItems = computed(() => {
  const list = [
    { id: 'record', label: t('inventory.preventiveMaintenance.recordTab') },
    { id: 'history', label: t('inventory.preventiveMaintenance.historyTab') },
  ];
  if (activeTab.value === 'corrective') {
    list.push({ id: 'corrective', label: t('inventory.correctiveMaintenanceTab') });
  }
  return list;
});

const fetchAssetData = async () => {
  if (!props.asset?.id) return;
  isLoading.value = true;
  try {
    const res = await axios.get(`/smart/stock-management/assets/${props.asset.id}/preventive-maintenances`, {
      params: { include: 'execution' },
    });
    summaries.value = res.data?.summary || [];
    history.value = res.data?.history || [];
    if (props.initialScheduleId && summaries.value.some((s) => s.schedule_id === props.initialScheduleId)) {
      selectedScheduleId.value = props.initialScheduleId;
    }
  } finally {
    isLoading.value = false;
  }
};

const {
  selectedScheduleId,
  selectedSummary,
  hasChecklistItems,
  derivedResult,
  showSoftWarning,
  softWarningAcknowledged,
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
    summaries.value = payload.summary || [];
    history.value = payload.history || [];
    if (props.asset && payload.asset_condition) {
      props.asset.condition = payload.asset_condition;
    }
    emit('saved');

    if (payload.prompt_corrective_maintenance && payload.preventive_maintenance?.id) {
      promptCorrectiveId.value = payload.preventive_maintenance.id;
    } else {
      activeTab.value = 'history';
    }
  }
);

watch(
  () => [props.open, props.asset?.id, props.initialScheduleId] as const,
  ([isOpen]) => {
    if (isOpen) {
      activeTab.value = 'record';
      promptCorrectiveId.value = null;
      void fetchAssetData();
    }
  },
  { immediate: true }
);

const openCorrectivePromptForm = () => {
  activeTab.value = 'corrective';
};

const dismissCorrectivePrompt = () => {
  promptCorrectiveId.value = null;
  activeTab.value = 'history';
};

const handleCorrectiveSaved = () => {
  promptCorrectiveId.value = null;
  emit('saved');
  emit('update:open', false);
};
</script>

<template>
  <Teleport to="body">
    <div
      v-if="open"
      class="fixed inset-0 z-[100] flex items-center justify-center bg-black/40 backdrop-blur-sm p-4 overscroll-contain"
      @click="emit('update:open', false)"
    >
      <div
        class="bg-card w-full max-w-2xl rounded-[14px] shadow-2xl overflow-hidden flex flex-col max-h-[90vh]"
        @click.stop
      >
        <!-- Header -->
        <div class="flex items-center justify-between pt-3 pb-2 px-4 border-b border-border gap-3">
          <div class="min-w-0">
            <h3 class="text-base font-bold text-foreground truncate">
              {{ asset?.asset_number || asset?.number }} — {{ asset?.brand_name }} {{ asset?.model_name }}
            </h3>
            <p class="text-xs text-muted-foreground truncate">
              {{ asset?.type_name }} • {{ asset?.location || '-' }}
            </p>
          </div>
          <button type="button" class="p-2 hover:bg-muted rounded-full transition-colors" @click="emit('update:open', false)">
            <X class="w-5 h-5 text-muted-foreground" />
          </button>
        </div>

        <!-- Tabs -->
        <div class="px-4 pt-2 border-b border-border bg-muted/10">
          <Tabs v-model="activeTab" :tabs="tabItems" />
        </div>

        <!-- Body -->
        <div class="p-5 overflow-y-auto flex-1 space-y-4 overscroll-contain">
          <div v-if="isLoading" class="flex items-center justify-center py-12 text-muted-foreground">
            <Loader2 class="w-5 h-5 animate-spin mr-2" />
            <span>{{ t('common.loading') }}</span>
          </div>

          <!-- Optional Corrective Maintenance Prompt Banner -->
          <div
            v-else-if="promptCorrectiveId && activeTab !== 'corrective'"
            class="rounded-xl border border-amber-300 dark:border-amber-800 bg-amber-50 dark:bg-amber-950/30 p-4 space-y-3"
          >
            <div class="flex items-start gap-2.5">
              <Wrench class="w-5 h-5 text-amber-600 shrink-0 mt-0.5" />
              <div class="space-y-1">
                <h4 class="text-sm font-semibold text-amber-900 dark:text-amber-100">
                  {{ t('inventory.preventiveMaintenance.promptCorrectiveTitle') }}
                </h4>
                <p class="text-xs text-amber-800 dark:text-amber-300">
                  {{ t('inventory.preventiveMaintenance.promptCorrectiveBody') }}
                </p>
              </div>
            </div>
            <div class="flex justify-end gap-2">
              <Button type="button" size="sm" variant="white" @click="dismissCorrectivePrompt">
                {{ t('inventory.preventiveMaintenance.skipForLater') }}
              </Button>
              <Button type="button" size="sm" variant="primary" @click="openCorrectivePromptForm">
                {{ t('inventory.preventiveMaintenance.createCorrectiveNow') }}
              </Button>
            </div>
          </div>

          <template v-else>
            <PreventiveMaintenanceFormBody
              v-if="activeTab === 'record'"
              :summaries="summaries"
              :selected-schedule-id="selectedScheduleId"
              :selected-summary="selectedSummary"
              :has-checklist-items="hasChecklistItems"
              :derived-result="derivedResult"
              :show-soft-warning="showSoftWarning"
              :soft-warning-acknowledged="softWarningAcknowledged"
              :is-already-damaged="isAlreadyDamaged"
              :result="result"
              :note="note"
              :condition="condition"
              :attachment-name="attachmentName"
              :checklist-inputs="checklistInputs"
              :errors="errors"
              @update:selected-schedule-id="selectedScheduleId = $event"
              @update:soft-warning-acknowledged="softWarningAcknowledged = $event"
              @update:result="result = $event"
              @update:note="note = $event"
              @update:condition="condition = $event"
              @file-selected="setAttachmentFile"
            />

            <PreventiveMaintenanceHistoryList
              v-else-if="activeTab === 'history'"
              :history="history"
            />

            <CorrectiveMaintenanceTab
              v-else-if="activeTab === 'corrective'"
              ref="correctiveTabRef"
              :asset="{ id: asset.asset_id || asset.id, condition: asset.condition || 'rusak', organizer: asset.organizer_name }"
              :preventive-maintenance-id="promptCorrectiveId"
              @saved="handleCorrectiveSaved"
              @submitting="isCorrectiveSubmitting = $event"
            />
          </template>
        </div>

        <!-- Footer -->
        <div class="py-3 px-4 border-t border-border flex items-center justify-end gap-3 bg-muted/10">
          <Button type="button" variant="white" size="lg" @click="emit('update:open', false)">
            {{ t('common.close') }}
          </Button>
          <Button
            v-if="activeTab === 'record' && !promptCorrectiveId"
            type="button"
            variant="primary"
            size="lg"
            :disabled="isSubmitting || isLoading || summaries.length === 0"
            @click="submitForm"
          >
            <Loader2 v-if="isSubmitting" class="w-4 h-4 mr-1.5 animate-spin" />
            {{ t('common.save') }}
          </Button>
          <Button
            v-else-if="activeTab === 'corrective'"
            type="button"
            variant="primary"
            size="lg"
            :disabled="isCorrectiveSubmitting"
            @click="correctiveTabRef?.submitForm()"
          >
            <Loader2 v-if="isCorrectiveSubmitting" class="w-4 h-4 mr-1.5 animate-spin" />
            {{ t('common.save') }}
          </Button>
        </div>
      </div>
    </div>
  </Teleport>
</template>
