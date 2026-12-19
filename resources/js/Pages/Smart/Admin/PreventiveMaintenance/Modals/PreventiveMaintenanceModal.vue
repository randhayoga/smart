<script setup lang="ts">
/**
 * Desktop modal for recording preventive maintenance checks, viewing asset preventive maintenance logs,
 * and optionally creating a linked corrective maintenance record when an asset is marked Damaged.
 */
import { computed, defineAsyncComponent, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import axios from 'axios';
import { Loader2, Wrench, X } from 'lucide-vue-next';
import { Button } from '@/Components/ui/button';
import Tabs from '@/Components/Tabs.vue';
import { getConditionColorClass, getConditionLabel } from '@/lib/assetStatus';
import { formatItemDisplayName } from '@/lib/utils';
import { useModalLock } from '@/composables/useModalLock';
import { usePreventiveMaintenanceForm } from '@/composables/usePreventiveMaintenanceForm';
import type { PreventiveMaintenanceScheduleSummary } from '@/lib/preventiveMaintenance';
import PreventiveMaintenanceFormBody from '../Components/PreventiveMaintenanceFormBody.vue';

const AssetLifecycleTab = defineAsyncComponent(
  () => import('@/Pages/Smart/MultiRoles/Tabs/AssetLifecycleTab.vue')
);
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

const { t, te } = useI18n();
useModalLock(computed(() => props.open));

const activeTab = ref<'record' | 'history' | 'corrective'>('record');
const isLoading = ref(false);
const isLoadingLifecycles = ref(false);
const hasLoadedLifecycles = ref(false);
const summaries = ref<PreventiveMaintenanceScheduleSummary[]>([]);
const lifecycles = ref<any[]>([]);
const promptCorrectiveId = ref<number | null>(null);
const promptCorrectivePrefill = ref<{ problemNote: string; attachment: File | null } | null>(null);
const correctiveTabRef = ref<any>(null);
const isCorrectiveSubmitting = ref(false);

const isTabSwitchingDisabled = computed(
  () => Boolean(promptCorrectiveId.value) || activeTab.value === 'corrective'
);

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

const assetNumberDisplay = computed(() => props.asset?.asset_number || props.asset?.number || '-');

const categoryDisplay = computed(() => {
  const cat = props.asset?.category_name || props.asset?.barang_category || '';
  const sub = props.asset?.type_name || props.asset?.barang_subcategory || '';
  if (cat && sub && cat !== '-' && sub !== '-') {
    return `${cat} (${sub})`;
  }
  return cat || sub || '-';
});

const modelDisplay = computed(() => {
  const rawBrand = props.asset?.brand_name || props.asset?.barang_brand || '';
  const rawName = props.asset?.model_name || props.asset?.barang_nama || '';
  const rawSpec = props.asset?.specification || props.asset?.barang_specification || '';
  const brand = rawBrand && rawBrand !== '-' ? rawBrand : '';
  const name = rawName && rawName !== '-' ? rawName : '';
  const spec = rawSpec && String(rawSpec).trim() !== '' && String(rawSpec).trim() !== '-' ? String(rawSpec).trim() : '';

  return formatItemDisplayName({ brand, name, spec, number: '-' });
});

const showRequiredMarker = computed(
  () => (activeTab.value === 'record' && !promptCorrectiveId.value) || activeTab.value === 'corrective'
);

const localAssetCondition = ref<string | null>(null);
const assetConditionValue = computed(
  () => localAssetCondition.value || props.asset?.asset_condition || props.asset?.condition || ''
);
const assetConditionDisplay = computed(() => getConditionLabel(assetConditionValue.value, t, te) || '-');

const fetchSummary = async () => {
  if (!props.asset?.id) return;
  isLoading.value = true;
  try {
    const res = await axios.get(`/smart/stock-management/assets/${props.asset.id}/preventive-maintenances`, {
      params: { include: 'summary' },
    });
    summaries.value = res.data?.summary || [];
    if (props.initialScheduleId && summaries.value.some((s) => s.schedule_id === props.initialScheduleId)) {
      selectedScheduleId.value = props.initialScheduleId;
    }
  } finally {
    isLoading.value = false;
  }
};

const fetchLifecycles = async () => {
  if (!props.asset?.id || hasLoadedLifecycles.value) return;
  isLoadingLifecycles.value = true;
  try {
    const res = await axios.get(`/smart/stock-management/assets/${props.asset.id}/preventive-maintenances`, {
      params: { include: 'lifecycles' },
    });
    lifecycles.value = res.data?.lifecycles || [];
    hasLoadedLifecycles.value = true;
  } finally {
    isLoadingLifecycles.value = false;
  }
};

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
    summaries.value = payload.summary || [];
    if (Array.isArray(payload.lifecycles)) {
      lifecycles.value = payload.lifecycles;
      hasLoadedLifecycles.value = true;
    } else {
      hasLoadedLifecycles.value = false;
    }
    if (payload.asset_condition) {
      localAssetCondition.value = payload.asset_condition;
      if (props.asset) {
        props.asset.condition = payload.asset_condition;
        if ('asset_condition' in props.asset) {
          props.asset.asset_condition = payload.asset_condition;
        }
      }
    }
    emit('saved');

    if (payload.prompt_corrective_maintenance && payload.preventive_maintenance?.id) {
      promptCorrectiveId.value = payload.preventive_maintenance.id;
      promptCorrectivePrefill.value = {
        problemNote: payload.preventive_maintenance.note || '',
        attachment: payload.submitted_attachment ?? null,
      };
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
      localAssetCondition.value = null;
      promptCorrectiveId.value = null;
      promptCorrectivePrefill.value = null;
      hasLoadedLifecycles.value = false;
      lifecycles.value = [];
      void fetchSummary();
    }
  },
  { immediate: true }
);

watch(activeTab, (tab) => {
  if (props.open && tab === 'history' && !hasLoadedLifecycles.value) {
    void fetchLifecycles();
  }
});

const openCorrectivePromptForm = () => {
  activeTab.value = 'corrective';
};

const dismissCorrectivePrompt = () => {
  promptCorrectiveId.value = null;
  promptCorrectivePrefill.value = null;
  activeTab.value = 'history';
};

const handleCorrectiveSaved = () => {
  promptCorrectiveId.value = null;
  promptCorrectivePrefill.value = null;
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
        class="bg-card w-full max-w-5xl rounded-[14px] shadow-2xl overflow-hidden flex flex-col max-h-[90vh]"
        @click.stop
      >
        <!-- Top Header with Tabs -->
        <div class="flex items-center justify-between pt-2 px-4 border-b border-border shrink-0">
          <Tabs v-model="activeTab" :tabs="tabItems" :disabled="isTabSwitchingDisabled" />
          <button
            type="button"
            class="p-2 hover:bg-muted rounded-full transition-colors"
            @click="emit('update:open', false)"
          >
            <X class="w-5 h-5 text-muted-foreground cursor-pointer" />
          </button>
        </div>

        <!-- Static Asset Details -->
        <div
          v-if="asset"
          class="px-5 py-2.5 border-b border-border bg-muted/10 flex flex-col gap-1 text-sm text-foreground shrink-0"
        >
          <p class="font-normal text-foreground">
            <span class="text-muted-foreground">{{ t('inventory.assetCode') }}:</span> {{ assetNumberDisplay }}
          </p>
          <p class="font-normal text-foreground">
            <span class="text-muted-foreground">{{ t('inventory.modelAndCategory') }}:</span> {{ modelDisplay }} ({{ categoryDisplay }})
          </p>
          <p class="font-normal text-foreground">
            <span class="text-muted-foreground">{{ t('inventory.condition') }}:</span>
            <span :class="['font-semibold ml-1', getConditionColorClass(assetConditionValue)]">
              {{ assetConditionDisplay }}
            </span>
          </p>
          <p class="font-normal text-foreground">
            <span class="text-muted-foreground">{{ t('inventory.location') }}:</span> {{ asset.location || '-' }}
          </p>
        </div>

        <!-- Body -->
        <div class="p-5 overflow-y-auto flex-1 space-y-4 overscroll-contain">
          <div v-if="isLoading && activeTab === 'record'" class="flex items-center justify-center py-12 text-muted-foreground">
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
                <h4 class="text-lg font-semibold leading-5 text-amber-900 dark:text-amber-100">
                  {{ t('inventory.preventiveMaintenance.promptCorrectiveTitle') }}
                </h4>
                <p class="text-sm text-amber-800 dark:text-amber-300">
                  {{ t('inventory.preventiveMaintenance.promptCorrectiveBody') }}
                </p>
              </div>
            </div>
            <div class="flex justify-end gap-2">
              <Button type="button" variant="white" @click="dismissCorrectivePrompt">
                {{ t('inventory.preventiveMaintenance.skipForLater') }}
              </Button>
              <Button type="button" variant="more-round-warning" @click="openCorrectivePromptForm">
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
              :is-already-damaged="isAlreadyDamaged"
              :result="result"
              :note="note"
              :condition="condition"
              :attachment-name="attachmentName"
              :checklist-inputs="checklistInputs"
              :errors="errors"
              @update:selected-schedule-id="selectedScheduleId = $event"
              @update:result="result = $event"
              @update:note="note = $event"
              @update:condition="condition = $event"
              @file-selected="setAttachmentFile"
              @view-attachment="viewAttachment"
            />

            <div v-else-if="activeTab === 'history'">
              <div v-if="isLoadingLifecycles" class="flex items-center justify-center py-12 text-muted-foreground">
                <Loader2 class="w-5 h-5 animate-spin mr-2" />
                <span>{{ t('common.loading') }}</span>
              </div>
              <AssetLifecycleTab
                v-else
                :lifecycles="lifecycles"
                :hide-action="true"
              />
            </div>

            <CorrectiveMaintenanceTab
              v-else-if="activeTab === 'corrective'"
              ref="correctiveTabRef"
              :asset="{ id: asset.asset_id || asset.id, condition: assetConditionValue || 'rusak', organizer: asset.organizer_name }"
              :preventive-maintenance-id="promptCorrectiveId"
              :initial-problem="promptCorrectivePrefill?.problemNote ?? null"
              :initial-problem-attachment="promptCorrectivePrefill?.attachment ?? null"
              @saved="handleCorrectiveSaved"
              @submitting="isCorrectiveSubmitting = $event"
            />
          </template>
        </div>

        <!-- Footer -->
        <div
          class="py-3 px-4 border-t border-border flex items-center shrink-0 bg-muted/10"
          :class="showRequiredMarker ? 'justify-between' : 'justify-end gap-3'"
        >
          <p v-if="showRequiredMarker" class="text-sm text-rose-500 italic font-medium">
            {{ t('inventory.requiredMarker') }}
          </p>

          <div class="flex items-center gap-3">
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
              {{ t('inventory.preventiveMaintenance.savePreventive') }}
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
              {{ t('inventory.saveCorrective') }}
            </Button>
          </div>
        </div>
      </div>
    </div>
  </Teleport>
</template>
