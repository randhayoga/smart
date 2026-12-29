<script setup lang="ts">
/**
 * Shared preventive maintenance schedule configurator for Master Type (stacked toggle) and Asset (2-column split).
 */
import { ref, computed, watch, onBeforeUnmount } from 'vue';
import { useI18n } from 'vue-i18n';
import { router } from '@inertiajs/vue3';
import axios from 'axios';
import { toast } from 'vue-sonner';
import { Plus } from 'lucide-vue-next';
import { Button } from '@/Components/ui/button';
import PreventiveMaintenanceScheduleList from './PreventiveMaintenanceScheduleList.vue';
import PreventiveMaintenanceScheduleFormCard from './PreventiveMaintenanceScheduleFormCard.vue';
import type {
  PreventiveMaintenanceScheduleConfigItem,
  ScheduleCopyTemplate,
  ScheduleDraft,
} from './types';

export type { ChecklistItemDraft, PreventiveMaintenanceScheduleConfigItem } from './types';

const props = withDefaults(
  defineProps<{
    scope: 'type' | 'asset';
    targetId: number;
    schedules: PreventiveMaintenanceScheduleConfigItem[];
    inheritedSchedules?: PreventiveMaintenanceScheduleConfigItem[];
    canManage?: boolean;
  }>(),
  {
    inheritedSchedules: () => [],
    canManage: true,
  }
);

const emit = defineEmits<{
  (e: 'updated', schedules: PreventiveMaintenanceScheduleConfigItem[]): void;
  (e: 'editor-open-change', isOpen: boolean): void;
}>();

const { t } = useI18n();

const createDefaultDraft = (): ScheduleDraft => ({
  interval_unit: 'month',
  interval_value: 1,
  due_day: 15,
  due_month: new Date().getMonth() + 1,
  reminder_days_before: 1,
  instruction: '',
  is_active: true,
  checklist_items: [],
});

const localSchedules = ref<PreventiveMaintenanceScheduleConfigItem[]>([]);
watch(
  () => props.schedules,
  (val) => {
    localSchedules.value = Array.isArray(val) ? val.map((s) => ({ ...s })) : [];
  },
  { immediate: true, deep: true }
);

const isEditorOpen = ref(false);
watch(isEditorOpen, (open) => {
  emit('editor-open-change', open);
});

const editingScheduleId = ref<number | null>(null);
const isSaving = ref(false);
const deletingId = ref<number | null>(null);
const formError = ref('');
const draft = ref<ScheduleDraft>(createDefaultDraft());
const copyTemplates = ref<ScheduleCopyTemplate[]>([]);
const checklistSuggestions = ref<string[]>([]);
let suggestionsAbortController: AbortController | null = null;

const fetchSuggestions = async () => {
  if (suggestionsAbortController) {
    suggestionsAbortController.abort();
    suggestionsAbortController = null;
  }

  if (props.scope !== 'asset' || !props.canManage || !props.targetId) {
    copyTemplates.value = [];
    checklistSuggestions.value = [];
    return;
  }

  const controller = new AbortController();
  suggestionsAbortController = controller;
  try {
    const res = await axios.get(
      `/smart/stock-management/assets/${props.targetId}/preventive-maintenance-schedules/suggestions`,
      { signal: controller.signal }
    );
    copyTemplates.value = Array.isArray(res?.data?.templates) ? res.data.templates : [];
    checklistSuggestions.value = Array.isArray(res?.data?.checklist_labels) ? res.data.checklist_labels : [];
  } catch {
    // Non-critical helper; ignore cancellation or unavailable responses
  } finally {
    if (suggestionsAbortController === controller) {
      suggestionsAbortController = null;
    }
  }
};

watch(
  () => [props.scope, props.targetId, props.canManage],
  () => {
    fetchSuggestions();
  },
  { immediate: true }
);

onBeforeUnmount(() => {
  if (suggestionsAbortController) {
    suggestionsAbortController.abort();
  }
});

const storeUrl = computed(() =>
  props.scope === 'asset'
    ? `/smart/stock-management/assets/${props.targetId}/preventive-maintenance-schedules`
    : `/smart/master/types/${props.targetId}/preventive-maintenance-schedules`
);

const scheduleUrl = (scheduleId: number) =>
  props.scope === 'asset'
    ? `/smart/stock-management/asset-preventive-maintenance-schedules/${scheduleId}`
    : `/smart/master/preventive-maintenance-schedules/${scheduleId}`;

const resetToCreateDraft = () => {
  editingScheduleId.value = null;
  formError.value = '';
  draft.value = createDefaultDraft();
};

const openCreate = () => {
  if (!props.canManage) return;
  resetToCreateDraft();
  isEditorOpen.value = true;
};

const openEdit = (schedule: PreventiveMaintenanceScheduleConfigItem) => {
  if (!props.canManage) return;
  editingScheduleId.value = schedule.id;
  formError.value = '';
  draft.value = {
    interval_unit: schedule.interval_unit,
    interval_value: schedule.interval_value,
    due_day: schedule.due_day ?? undefined,
    due_month: schedule.due_month ?? new Date().getMonth() + 1,
    reminder_days_before: schedule.reminder_days_before ?? 0,
    instruction: schedule.instruction || '',
    is_active: Boolean(schedule.is_active),
    checklist_items: (schedule.checklist_items || []).map((ci) => ({
      id: ci.id,
      label: ci.label,
      is_active: Boolean(ci.is_active),
    })),
  };
  isEditorOpen.value = true;
};

const handleCancelForm = () => {
  if (props.scope === 'asset') {
    resetToCreateDraft();
    return;
  }
  isEditorOpen.value = false;
  resetToCreateDraft();
};

const afterMutation = () => {
  emit('updated', localSchedules.value);
  if (props.scope === 'type') {
    router.reload({ only: ['types', 'subcategories'] });
  } else if (props.scope === 'asset') {
    fetchSuggestions();
  }
};

const saveSchedule = async () => {
  if (isSaving.value) return;
  formError.value = '';

  const isMonth = draft.value.interval_unit === 'month';
  const intervalVal = Math.max(1, Number(draft.value.interval_value || 1));

  if (editingScheduleId.value === null) {
    const dupLocal = localSchedules.value.some(
      (s) => Number(s.interval_value) === intervalVal && s.interval_unit === draft.value.interval_unit
    );
    if (dupLocal) {
      formError.value = t('masterData.preventiveMaintenance.duplicateLocalFrequency');
      return;
    }

    if (props.scope === 'asset') {
      const dupInherited = (props.inheritedSchedules || []).some(
        (s) => Number(s.interval_value) === intervalVal && s.interval_unit === draft.value.interval_unit
      );
      if (dupInherited) {
        formError.value = t('masterData.preventiveMaintenance.duplicateTypeFrequency');
        return;
      }
    }
  }

  isSaving.value = true;
  try {
    const payload: Record<string, any> = {
      due_day: isMonth ? Math.min(30, Math.max(1, Number(draft.value.due_day || 1))) : null,
      due_month: isMonth && intervalVal > 1 ? Number(draft.value.due_month || 1) : null,
      reminder_days_before: Math.max(0, Number(draft.value.reminder_days_before || 0)),
      instruction: draft.value.instruction.trim() || null,
      is_active: draft.value.is_active,
      checklist_items: draft.value.checklist_items
        .filter((ci) => ci.label.trim() !== '')
        .map((ci) => ({ id: ci.id, label: ci.label.trim(), is_active: ci.is_active })),
    };

    if (editingScheduleId.value === null) {
      payload.interval_unit = draft.value.interval_unit;
      payload.interval_value = intervalVal;
      const res = await axios.post(storeUrl.value, payload);
      if (res.data?.schedule) {
        localSchedules.value.push(res.data.schedule);
      }
      toast.success(t('masterData.preventiveMaintenance.saved'));
    } else {
      const res = await axios.patch(scheduleUrl(editingScheduleId.value), payload);
      if (res.data?.schedule) {
        const idx = localSchedules.value.findIndex((s) => s.id === editingScheduleId.value);
        if (idx !== -1) localSchedules.value[idx] = res.data.schedule;
      }
      toast.success(t('masterData.preventiveMaintenance.updated'));
    }

    if (props.scope === 'asset') {
      resetToCreateDraft();
    } else {
      isEditorOpen.value = false;
      resetToCreateDraft();
    }
    afterMutation();
  } catch (err: any) {
    const errors = err?.response?.data?.errors;
    const firstMsg = errors ? Object.values(errors).flat()[0] : err?.response?.data?.message;
    formError.value = String(firstMsg || t('common.modals.formInvalid'));
  } finally {
    isSaving.value = false;
  }
};

const toggleActive = async (schedule: PreventiveMaintenanceScheduleConfigItem) => {
  if (!props.canManage) return;
  try {
    const res = await axios.patch(scheduleUrl(schedule.id), {
      due_day: schedule.due_day,
      due_month: schedule.due_month,
      instruction: schedule.instruction,
      reminder_days_before: schedule.reminder_days_before ?? 0,
      is_active: !schedule.is_active,
    });
    if (res.data?.schedule) {
      const idx = localSchedules.value.findIndex((s) => s.id === schedule.id);
      if (idx !== -1) localSchedules.value[idx] = res.data.schedule;
    }
    afterMutation();
  } catch (err: any) {
    toast.error(err?.response?.data?.message || t('common.error'));
  }
};

const deleteSchedule = async (schedule: PreventiveMaintenanceScheduleConfigItem) => {
  if (!props.canManage || deletingId.value) return;
  deletingId.value = schedule.id;
  try {
    await axios.delete(scheduleUrl(schedule.id));
    localSchedules.value = localSchedules.value.filter((s) => s.id !== schedule.id);
    if (editingScheduleId.value === schedule.id) {
      resetToCreateDraft();
    }
    toast.success(t('masterData.preventiveMaintenance.deleted'));
    afterMutation();
  } catch (err: any) {
    const errCode = err?.response?.data?.error_code;
    const message = errCode === 'schedule_has_history'
      ? t('masterData.preventiveMaintenance.cannotDeleteWithHistory')
      : (err?.response?.data?.message || t('common.error'));
    toast.error(message);
  } finally {
    deletingId.value = null;
  }
};
</script>

<template>
  <div class="space-y-3" :class="scope === 'type' ? 'sm:col-span-2 pt-4 mt-2 border-t border-border' : ''">
    <div class="flex items-center justify-between gap-2">
      <h4 class="text-base font-bold text-foreground">
        {{ scope === 'asset' ? t('masterData.preventiveMaintenance.assetSectionTitle') : t('masterData.preventiveMaintenance.sectionTitle') }}
      </h4>
      <Button
        v-if="scope === 'type' && canManage && !isEditorOpen"
        type="button"
        size="sm"
        variant="more-round-warning"
        @click="openCreate"
      >
        <Plus class="w-4 h-4 mr-1" />
        {{ t('masterData.preventiveMaintenance.addSchedule') }}
      </Button>
    </div>

    <!-- Asset Scope: Two-Column Split Layout -->
    <template v-if="scope === 'asset'">
      <div
        class="grid gap-4 items-stretch"
        :class="canManage ? 'grid-cols-1 lg:grid-cols-2' : 'grid-cols-1'"
      >
        <div class="rounded-xl border border-border bg-muted/15 p-3 flex flex-col lg:h-[470px] max-h-[470px]">
          <div class="flex-1 overflow-y-auto pr-1">
            <PreventiveMaintenanceScheduleList
              scope="asset"
              :schedules="localSchedules"
              :inherited-schedules="inheritedSchedules"
              :can-manage="canManage"
              :deleting-id="deletingId"
              @edit="openEdit"
              @toggle-active="toggleActive"
              @delete="deleteSchedule"
            />
          </div>
        </div>

        <PreventiveMaintenanceScheduleFormCard
          v-if="canManage"
          :draft="draft"
          :editing-schedule-id="editingScheduleId"
          :is-saving="isSaving"
          :form-error="formError"
          :always-open="true"
          :copy-templates="copyTemplates"
          :checklist-suggestions="checklistSuggestions"
          @save="saveSchedule"
          @cancel="handleCancelForm"
        />
      </div>
    </template>

    <!-- Type Scope: Stacked Toggle Layout -->
    <template v-else>
      <PreventiveMaintenanceScheduleList
        v-if="!isEditorOpen"
        scope="type"
        :schedules="localSchedules"
        :can-manage="canManage"
        :deleting-id="deletingId"
        @edit="openEdit"
        @toggle-active="toggleActive"
        @delete="deleteSchedule"
      />

      <PreventiveMaintenanceScheduleFormCard
        v-else
        :draft="draft"
        :editing-schedule-id="editingScheduleId"
        :is-saving="isSaving"
        :form-error="formError"
        :always-open="false"
        @save="saveSchedule"
        @cancel="handleCancelForm"
      />
    </template>
  </div>
</template>
