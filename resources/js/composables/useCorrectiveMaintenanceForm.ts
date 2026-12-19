import { computed, onMounted, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { router } from '@inertiajs/vue3';
import { toast } from 'vue-sonner';
import {
  getEligibleSchedulesForCorrectiveAutoOk,
  type PreventiveMaintenanceScheduleSummary,
} from '@/lib/preventiveMaintenance';

export interface UserOption {
  id: number | string;
  name: string;
}

export interface CategoryDetailOption {
  id: number;
  category_id: number;
  name: string;
}

export interface CategoryOption {
  id: number;
  name: string;
  details: CategoryDetailOption[];
}

export type AttachmentKind = 'problem' | 'solution';

const ALLOWED_ATTACHMENT_TYPES = ['application/pdf', 'image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
const MAX_ATTACHMENT_BYTES = 2 * 1024 * 1024;

let cachedUsers: UserOption[] | null = null;
let activeFetchUsersPromise: Promise<UserOption[]> | null = null;
const cachedCategoriesByOrganizer = new Map<string, CategoryOption[]>();
const activeCategoryPromises = new Map<string, Promise<CategoryOption[]>>();

export function resetCorrectiveMaintenanceFormCache(): void {
  cachedUsers = null;
  activeFetchUsersPromise = null;
  cachedCategoriesByOrganizer.clear();
  activeCategoryPromises.clear();
}

export function useCorrectiveMaintenanceForm(
  getAsset: () => any,
  getPropUsers: () => UserOption[] | undefined,
  onSaved: (payload: { maintenance: any; assetCondition: string }) => void,
  onSubmitting?: (isSubmitting: boolean) => void,
  getActiveBorrowing?: () => any,
  getPreventiveMaintenanceId?: () => number | null | undefined,
  getInitialPrefill?: () => { problemNote?: string | null; attachment?: File | null } | undefined
) {
  const { t } = useI18n();

  const isSubmitting = ref(false);
  const fetchedUsers = ref<UserOption[]>(cachedUsers || []);
  const fetchedCategories = ref<CategoryOption[]>([]);
  const pmSummaries = ref<PreventiveMaintenanceScheduleSummary[]>([]);
  const errors = ref<Record<string, string>>({});

  const form = ref({
    code: '',
    category_id: '' as string | number,
    category_detail_id: '' as string | number,
    user_id: '' as string | number,
    maintained_at: new Date().toISOString().split('T')[0],
    cost: 0 as number | '',
    subject_problem: '',
    action_solution: '',
    condition: 'tidak_berubah',
    auto_ok_preventive: false,
    attachment_problem: null as File | null,
    attachment_problem_name: '',
    attachment_solution: null as File | null,
    attachment_solution_name: '',
  });

  const organizerCacheKey = computed(() => {
    const asset = getAsset();
    const org = (asset?.lot_organizer || asset?.organizer || '').toString().trim().toUpperCase();
    return org || `ASSET_${asset?.id || 0}`;
  });

  const ensureFormOptionsLoaded = async () => {
    const asset = getAsset();
    const targetAssetId = asset?.id || 1;
    const orgKey = organizerCacheKey.value;

    const propUsers = getPropUsers();
    const needsUsers = !(Array.isArray(propUsers) && propUsers.length > 0) && !(cachedUsers && cachedUsers.length > 0);
    const needsCategories = !cachedCategoriesByOrganizer.has(orgKey);

    const inlinePmSummaries = Array.isArray(asset?.preventive_maintenance_schedules_summary)
      ? asset.preventive_maintenance_schedules_summary
      : null;
    if (inlinePmSummaries !== null) {
      pmSummaries.value = inlinePmSummaries;
    } else if (asset?.has_preventive_maintenance_schedules === false) {
      pmSummaries.value = [];
    }
    const needsPm = inlinePmSummaries === null && asset?.has_preventive_maintenance_schedules !== false;

    if (!needsUsers && !needsCategories && !needsPm) {
      if (cachedUsers) fetchedUsers.value = cachedUsers;
      fetchedCategories.value = cachedCategoriesByOrganizer.get(orgKey) || [];
      return;
    }

    if (typeof fetch !== 'function') {
      return;
    }

    if (needsCategories || needsUsers) {
      if (!activeCategoryPromises.has(orgKey) || (needsUsers && !activeFetchUsersPromise)) {
        const fetchPromise = (async () => {
          try {
            const res = await fetch(
              `/smart/stock-management/assets/${targetAssetId}/corrective-maintenances?scope=form_options&include_users=${needsUsers ? '1' : '0'}&include_categories=${needsCategories ? '1' : '0'}&include_pm=${needsPm ? '1' : '0'}`,
              {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
              }
            );
            if (res?.ok) {
              const data = await res.json();
              if (Array.isArray(data.users)) {
                cachedUsers = data.users;
              }
              if (Array.isArray(data.categories)) {
                cachedCategoriesByOrganizer.set(orgKey, data.categories);
              }
              if (Array.isArray(data.preventive_maintenance_summaries)) {
                pmSummaries.value = data.preventive_maintenance_summaries;
              }
            }
          } catch {
            // Ignore transient fetch errors
          } finally {
            if (!cachedCategoriesByOrganizer.has(orgKey)) {
              activeCategoryPromises.delete(orgKey);
            }
            if (!cachedUsers) {
              activeFetchUsersPromise = null;
            }
          }
          return cachedCategoriesByOrganizer.get(orgKey) || [];
        })();

        activeCategoryPromises.set(orgKey, fetchPromise);
        if (needsUsers && !activeFetchUsersPromise) {
          activeFetchUsersPromise = fetchPromise.then(() => cachedUsers || []);
        }
      }

      const cats = await (activeCategoryPromises.get(orgKey) ?? Promise.resolve([]));
      fetchedCategories.value = cats;
      if (cachedUsers && cachedUsers.length > 0) {
        fetchedUsers.value = cachedUsers;
      }
      return;
    }

    // Categories and users are already cached; fetch only fresh per-asset PM summaries
    if (cachedUsers) fetchedUsers.value = cachedUsers;
    fetchedCategories.value = cachedCategoriesByOrganizer.get(orgKey) || [];

    try {
      const res = await fetch(
        `/smart/stock-management/assets/${targetAssetId}/corrective-maintenances?scope=form_options&include_users=0&include_categories=0&include_pm=1`,
        {
          headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        }
      );
      if (res?.ok) {
        const data = await res.json();
        if (Array.isArray(data.preventive_maintenance_summaries)) {
          pmSummaries.value = data.preventive_maintenance_summaries;
        }
      }
    } catch {
      // Ignore transient fetch errors
    }
  };

  watch(
    () => getPropUsers(),
    (newUsers) => {
      if (Array.isArray(newUsers) && newUsers.length > 0) {
        cachedUsers = newUsers;
        fetchedUsers.value = newUsers;
      }
    },
    { immediate: true }
  );

  onMounted(() => {
    void ensureFormOptionsLoaded();
  });

  const availableUsers = computed(() => {
    const propUsers = getPropUsers();
    if (Array.isArray(propUsers) && propUsers.length > 0) {
      return propUsers;
    }
    return fetchedUsers.value;
  });

  const availableCategories = computed(() => fetchedCategories.value);

  const availableCategoryDetails = computed<CategoryDetailOption[]>(() => {
    if (!form.value.category_id) return [];
    const selected = availableCategories.value.find(
      (cat) => String(cat.id) === String(form.value.category_id)
    );
    return selected?.details || [];
  });

  watch(
    () => form.value.category_id,
    () => {
      if (!form.value.category_detail_id) return;
      const stillValid = availableCategoryDetails.value.some(
        (detail) => String(detail.id) === String(form.value.category_detail_id)
      );
      if (!stillValid) {
        form.value.category_detail_id = '';
      }
    }
  );

  const resolveActiveBorrowingUserId = (): number | '' => {
    const activeUserId = getActiveBorrowing?.()?.user_id ?? getAsset()?.active_borrowing?.user_id;
    return activeUserId !== undefined && activeUserId !== null && activeUserId !== ''
      ? Number(activeUserId)
      : '';
  };

  const initUserFromAsset = () => {
    const defaultUserId = resolveActiveBorrowingUserId();
    if (defaultUserId !== '') {
      form.value.user_id = defaultUserId;
    }
  };

  const setAttachment = (kind: AttachmentKind, file: File | null) => {
    const fileKey = kind === 'problem' ? 'attachment_problem' : 'attachment_solution';
    const nameKey = kind === 'problem' ? 'attachment_problem_name' : 'attachment_solution_name';

    if (!file) {
      form.value[fileKey] = null;
      form.value[nameKey] = '';
      return;
    }

    if (!ALLOWED_ATTACHMENT_TYPES.includes(file.type)) {
      toast.error(t('inventory.invalidDocFormat'));
      return false;
    }
    if (file.size > MAX_ATTACHMENT_BYTES) {
      toast.error(t('inventory.fileTooLarge2Mb'));
      return false;
    }

    form.value[fileKey] = file;
    form.value[nameKey] = file.name;
    if (errors.value[fileKey]) {
      delete errors.value[fileKey];
    }
    return true;
  };

  const effectivePostCondition = computed(() => {
    if (form.value.condition === 'tidak_berubah') {
      return getAsset()?.condition || '';
    }
    return form.value.condition;
  });

  const eligibleAutoOkSchedules = computed<PreventiveMaintenanceScheduleSummary[]>(() => {
    if (effectivePostCondition.value !== 'bagus') {
      return [];
    }
    return getEligibleSchedulesForCorrectiveAutoOk(pmSummaries.value, form.value.maintained_at);
  });

  const canAutoOkPreventive = computed(() => eligibleAutoOkSchedules.value.length > 0);

  watch(canAutoOkPreventive, (eligible) => {
    if (!eligible && form.value.auto_ok_preventive) {
      form.value.auto_ok_preventive = false;
    }
  });

  watch(
    () => getAsset()?.preventive_maintenance_schedules_summary,
    (inlineList) => {
      if (Array.isArray(inlineList)) {
        pmSummaries.value = inlineList;
      }
    }
  );

  const resetForm = () => {
    const prefill = getInitialPrefill?.();
    form.value = {
      code: '',
      category_id: '',
      category_detail_id: '',
      user_id: resolveActiveBorrowingUserId(),
      maintained_at: new Date().toISOString().split('T')[0],
      cost: 0,
      subject_problem: prefill?.problemNote ? String(prefill.problemNote) : '',
      action_solution: '',
      condition: 'tidak_berubah',
      auto_ok_preventive: false,
      attachment_problem: null,
      attachment_problem_name: '',
      attachment_solution: null,
      attachment_solution_name: '',
    };
    errors.value = {};
    if (prefill?.attachment instanceof File) {
      setAttachment('problem', prefill.attachment);
    }
  };

  watch(
    () => getAsset()?.id,
    (newId) => {
      if (newId) {
        resetForm();
        void ensureFormOptionsLoaded();
      }
    },
    { immediate: true }
  );

  watch(
    () => resolveActiveBorrowingUserId(),
    (activeUserId) => {
      if (activeUserId !== '' && !form.value.user_id) {
        form.value.user_id = activeUserId;
      }
    },
    { immediate: true }
  );

  const viewAttachment = (kind: AttachmentKind) => {
    const file = kind === 'problem' ? form.value.attachment_problem : form.value.attachment_solution;
    if (file) {
      const objectUrl = URL.createObjectURL(file);
      window.open(objectUrl, '_blank');
      setTimeout(() => URL.revokeObjectURL(objectUrl), 10000);
    }
  };

  const submitForm = async (): Promise<boolean> => {
    errors.value = {};

    if (!form.value.maintained_at) {
      errors.value.maintained_at = t('common.required');
    }
    if (form.value.cost === '' || form.value.cost === null || Number(form.value.cost) < 0) {
      errors.value.cost = t('common.required');
    }
    if (!form.value.subject_problem.trim()) {
      errors.value.subject_problem = t('common.required');
    }
    if (!form.value.action_solution.trim()) {
      errors.value.action_solution = t('common.required');
    }
    if (!form.value.condition) {
      errors.value.condition = t('common.required');
    }

    if (Object.keys(errors.value).length > 0) {
      toast.error(t('inventory.fixErrors'));
      return false;
    }

    const asset = getAsset();
    isSubmitting.value = true;
    onSubmitting?.(true);

    const payload: Record<string, any> = {
      user_id: form.value.user_id,
      maintained_at: form.value.maintained_at,
      cost: form.value.cost || 0,
      subject_problem: form.value.subject_problem,
      action_solution: form.value.action_solution,
      condition: form.value.condition,
    };

    if (form.value.code.trim()) {
      payload.code = form.value.code.trim();
    }
    if (form.value.category_id) {
      payload.category_id = Number(form.value.category_id);
    }
    if (form.value.category_detail_id) {
      payload.category_detail_id = Number(form.value.category_detail_id);
    }
    if (form.value.attachment_problem) {
      payload.attachment_problem = form.value.attachment_problem;
    }
    if (form.value.attachment_solution) {
      payload.attachment_solution = form.value.attachment_solution;
    }
    const preventiveId = getPreventiveMaintenanceId?.();
    if (preventiveId) {
      payload.preventive_maintenance_id = preventiveId;
    }
    if (canAutoOkPreventive.value && form.value.auto_ok_preventive) {
      payload.auto_ok_preventive = 1;
    }

    router.post(`/smart/stock-management/assets/${asset.id}/corrective-maintenances`, payload, {
      preserveScroll: true,
      preserveState: true,
      onSuccess: () => {
        toast.success(t('inventory.maintenanceSavedSuccess'));
        const newCondition = form.value.condition !== 'tidak_berubah' ? form.value.condition : asset?.condition;
        if (asset && newCondition) {
          asset.condition = newCondition;
        }
        onSaved({
          maintenance: payload,
          assetCondition: newCondition,
        });
        resetForm();
      },
      onError: (errs: any) => {
        errors.value = Object.keys(errs).reduce((acc, key) => {
          acc[key] = Array.isArray(errs[key]) ? errs[key][0] : String(errs[key]);
          return acc;
        }, {} as Record<string, string>);
        toast.error(t('inventory.fixErrors'));
      },
      onFinish: () => {
        isSubmitting.value = false;
        onSubmitting?.(false);
      },
    });

    return true;
  };

  return {
    form,
    errors,
    isSubmitting,
    availableUsers,
    availableCategories,
    availableCategoryDetails,
    eligibleAutoOkSchedules,
    canAutoOkPreventive,
    initUserFromAsset,
    resetForm,
    setAttachment,
    viewAttachment,
    submitForm,
  };
}
