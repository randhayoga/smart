import { computed, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import axios from 'axios';
import { toast } from 'vue-sonner';
import {
  shouldShowEarlyPreventiveMaintenanceWarning,
  type PreventiveMaintenanceResult,
  type PreventiveMaintenanceScheduleSummary,
} from '@/lib/preventiveMaintenance';

export interface ChecklistItemSubmission {
  checklist_item_id: number;
  label: string;
  result: PreventiveMaintenanceResult | '';
  note: string;
}

const ALLOWED_ATTACHMENT_TYPES = ['application/pdf', 'image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
const MAX_ATTACHMENT_BYTES = 2 * 1024 * 1024;

/**
 * Shared composable for preventive maintenance recording across Scanner, Exclusive Page Modal, and Asset Detail Modal.
 */
export function usePreventiveMaintenanceForm(
  getAsset: () => any,
  getSummaries: () => PreventiveMaintenanceScheduleSummary[],
  onSaved: (payload: {
    preventive_maintenance: any;
    asset_condition: string | null;
    prompt_corrective_maintenance: boolean;
    summary: PreventiveMaintenanceScheduleSummary[];
    history: any[];
    lifecycles?: any[];
    submitted_attachment?: File | null;
  }) => void
) {
  const { t } = useI18n();

  const selectedScheduleId = ref<number | null>(null);
  const result = ref<PreventiveMaintenanceResult | ''>('');
  const note = ref('');
  const condition = ref<string>('');
  const attachment = ref<File | null>(null);
  const attachmentName = ref('');
  const checklistInputs = ref<ChecklistItemSubmission[]>([]);
  const errors = ref<Record<string, string>>({});
  const isSubmitting = ref(false);

  const summaries = computed(() => getSummaries() || []);

  const selectedSummary = computed(() =>
    summaries.value.find((s) => Number(s.schedule_id) === Number(selectedScheduleId.value)) || null
  );

  const hasChecklistItems = computed(
    () => (selectedSummary.value?.checklist_items || []).filter((i) => i.is_active).length > 0
  );

  const derivedResult = computed<PreventiveMaintenanceResult | ''>(() => {
    if (!hasChecklistItems.value) {
      return result.value;
    }
    if (checklistInputs.value.length === 0) return '';
    if (checklistInputs.value.some((item) => item.result === 'not_ok')) {
      return 'not_ok';
    }
    if (checklistInputs.value.every((item) => item.result === 'ok')) {
      return 'ok';
    }
    return '';
  });

  const showSoftWarning = computed(() =>
    shouldShowEarlyPreventiveMaintenanceWarning(selectedSummary.value)
  );

  const isAlreadyDamaged = computed(() => {
    const cond = getAsset()?.asset_condition || getAsset()?.condition;
    return cond === 'rusak' || cond === 'ditandai_rusak_total';
  });

  const syncChecklistForSelectedSchedule = () => {
    const activeItems = (selectedSummary.value?.checklist_items || []).filter((i) => i.is_active);
    checklistInputs.value = activeItems.map((item) => ({
      checklist_item_id: item.id,
      label: item.label,
      result: '',
      note: '',
    }));
    result.value = '';
    note.value = '';
    condition.value = isAlreadyDamaged.value ? 'tidak_berubah' : '';
    errors.value = {};
  };

  watch(
    summaries,
    (list) => {
      if (list.length === 1 && selectedScheduleId.value !== list[0].schedule_id) {
        selectedScheduleId.value = list[0].schedule_id;
      } else if (
        list.length > 0 &&
        (!selectedScheduleId.value || !list.some((s) => s.schedule_id === selectedScheduleId.value))
      ) {
        selectedScheduleId.value = list[0].schedule_id;
      } else if (list.length === 0) {
        selectedScheduleId.value = null;
      }
      syncChecklistForSelectedSchedule();
    },
    { immediate: true }
  );

  watch(selectedScheduleId, () => {
    syncChecklistForSelectedSchedule();
  });

  const setAttachmentFile = (file: File | null) => {
    if (!file) {
      attachment.value = null;
      attachmentName.value = '';
      delete errors.value.attachment;
      return;
    }

    if (!ALLOWED_ATTACHMENT_TYPES.includes(file.type) && !file.type.startsWith('image/')) {
      toast.error(t('inventory.invalidDocFormat'));
      return;
    }
    if (file.size > MAX_ATTACHMENT_BYTES) {
      toast.error(t('inventory.docMaxSize2MB'));
      return;
    }

    attachment.value = file;
    attachmentName.value = file.name;
    delete errors.value.attachment;
  };

  const viewAttachment = () => {
    if (attachment.value) {
      const objectUrl = URL.createObjectURL(attachment.value);
      window.open(objectUrl, '_blank');
      setTimeout(() => URL.revokeObjectURL(objectUrl), 10000);
    }
  };

  const resetForm = () => {
    attachment.value = null;
    attachmentName.value = '';
    syncChecklistForSelectedSchedule();
  };

  const validate = (): boolean => {
    const nextErrors: Record<string, string> = {};

    if (!selectedScheduleId.value) {
      nextErrors.schedule_id = t('inventory.preventiveMaintenance.frequencyRequired');
    }

    if (hasChecklistItems.value) {
      const incomplete = checklistInputs.value.some((i) => i.result !== 'ok' && i.result !== 'not_ok');
      if (incomplete) {
        nextErrors.items = t('inventory.preventiveMaintenance.checklistRequired');
      }
    } else {
      if (result.value !== 'ok' && result.value !== 'not_ok') {
        nextErrors.result = t('inventory.preventiveMaintenance.resultRequired');
      }
      if (!note.value.trim()) {
        nextErrors.note = t('inventory.preventiveMaintenance.noteRequired');
      }
    }

    if (derivedResult.value === 'not_ok') {
      const allowed = isAlreadyDamaged.value
        ? ['tidak_berubah', 'rusak', 'ditandai_rusak_total']
        : ['rusak', 'ditandai_rusak_total'];
      if (!allowed.includes(condition.value)) {
        nextErrors.condition = t('inventory.preventiveMaintenance.conditionRequired');
      }
    }

    errors.value = nextErrors;
    return Object.keys(nextErrors).length === 0;
  };

  const submitForm = async () => {
    const asset = getAsset();
    if (!asset?.id || isSubmitting.value) return;

    if (!validate()) {
      toast.error(t('common.modals.formInvalid'));
      return;
    }

    isSubmitting.value = true;
    try {
      const fd = new FormData();
      fd.append('schedule_id', String(selectedScheduleId.value));
      if (note.value.trim()) {
        fd.append('note', note.value.trim());
      }

      if (hasChecklistItems.value) {
        checklistInputs.value.forEach((item, idx) => {
          fd.append(`items[${idx}][checklist_item_id]`, String(item.checklist_item_id));
          fd.append(`items[${idx}][result]`, item.result);
          if (item.note.trim()) {
            fd.append(`items[${idx}][note]`, item.note.trim());
          }
        });
      } else {
        fd.append('result', result.value);
      }

      if (derivedResult.value === 'not_ok' && condition.value) {
        fd.append('condition', condition.value);
      }
      if (attachment.value) {
        fd.append('attachment', attachment.value);
      }

      const res = await axios.post(
        `/smart/stock-management/assets/${asset.id}/preventive-maintenances`,
        fd,
        { headers: { 'Content-Type': 'multipart/form-data' } }
      );

      const submittedAttachment = attachment.value;
      toast.success(t('inventory.preventiveMaintenance.savedSuccess'));
      resetForm();
      onSaved({
        ...res.data,
        submitted_attachment: submittedAttachment,
      });
    } catch (err: any) {
      const serverErrors = err?.response?.data?.errors;
      if (serverErrors && typeof serverErrors === 'object') {
        errors.value = Object.keys(serverErrors).reduce((acc, key) => {
          acc[key] = Array.isArray(serverErrors[key]) ? serverErrors[key][0] : String(serverErrors[key]);
          return acc;
        }, {} as Record<string, string>);
      }
      toast.error(err?.response?.data?.message || t('inventory.preventiveMaintenance.saveError'));
    } finally {
      isSubmitting.value = false;
    }
  };

  return {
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
    resetForm,
    submitForm,
  };
}
