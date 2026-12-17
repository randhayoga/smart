/**
 * Shared Edit Asset form composable providing 100% parity between Desktop EditAssetForm
 * and Mobile ScanEditAssetTab across state initialization, restrictions, sanitization,
 * file compression/validation, BoD/BoC decision handling, and submission.
 */
import { ref, watch, computed, type ComputedRef } from 'vue';
import { useI18n } from 'vue-i18n';
import { useForm, router } from '@inertiajs/vue3';
import { toast } from 'vue-sonner';
import { compressImageIfNeeded } from '@/utils/imageCompressor';
import {
  hasAssetStatus,
  isRestrictedAssetStatus,
  formatAssetStatusLabels,
} from '@/lib/assetStatus';

export interface EditAssetProjectOption {
  id?: number;
  id_project?: number;
  no_project: string;
  project_name: string;
  client_id?: string;
}

export interface UseEditAssetFormOptions {
  active: ComputedRef<boolean>;
  items: ComputedRef<any[]>;
  lot: ComputedRef<any>;
  barang: ComputedRef<any>;
  projects: ComputedRef<EditAssetProjectOption[]>;
  fileInputIds?: string[];
  onSaved?: () => void;
  onSubmitting?: (value: boolean) => void;
  resetOnSuccess?: boolean;
}

const DEFAULT_FILE_INPUT_IDS = [
  'edit-asset-photo-upload',
  'edit-asset-memo-upload',
  'edit-asset-lost-doc-upload',
  'edit-asset-bod-boc-doc-upload',
  'edit-asset-bod-boc-disapproval-doc-upload',
];

export const ARR_NEED_APPROVAL = ['rusak_total', 'hilang'];
export const ARR_INACTIVE_CONDITIONS = ['rusak_total', 'hilang'];

export function useEditAssetForm(options: UseEditAssetFormOptions) {
  const { t, te } = useI18n();
  const fileInputIds = options.fileInputIds ?? DEFAULT_FILE_INPUT_IDS;

  const isSingle = computed(() => {
    if (!options.active.value) return true;
    return options.items.value.length === 1;
  });

  const selectedItem = computed(() => {
    if (!options.active.value) return null;
    return isSingle.value && options.items.value.length > 0 ? options.items.value[0] : null;
  });

  const isVehicle = computed(() => {
    if (!options.active.value) return false;
    const catCode = String(
      options.barang.value?.category_code ||
      options.lot.value?.barang_category_code ||
      selectedItem.value?.barang_category_code ||
      selectedItem.value?.model_category_code ||
      ''
    ).toUpperCase();
    if (catCode === 'KEND') return true;

    const category = String(
      options.barang.value?.category ||
      selectedItem.value?.barang_category ||
      selectedItem.value?.model_category ||
      ''
    ).toLowerCase();
    const subcategory = String(
      selectedItem.value?.barang_subcategory ||
      selectedItem.value?.model_type ||
      selectedItem.value?.type_name ||
      ''
    ).toLowerCase();

    return (
      category.includes('kendaraan') ||
      subcategory.includes('kendaraan') ||
      category.includes('mobil') ||
      subcategory.includes('mobil') ||
      category.includes('motor') ||
      subcategory.includes('motor')
    );
  });

  const isComp = computed(() => {
    if (!options.active.value) return false;
    const catCode = String(
      options.barang.value?.category_code ||
      options.lot.value?.barang_category_code ||
      selectedItem.value?.barang_category_code ||
      selectedItem.value?.model_category_code ||
      ''
    ).toUpperCase();
    const category = String(
      options.barang.value?.category ||
      selectedItem.value?.barang_category ||
      selectedItem.value?.model_category ||
      ''
    ).toLowerCase();
    return catCode === 'COMP' || category === 'computer' || category === 'comp';
  });

  const isSoft = computed(() => {
    if (!options.active.value) return false;
    return (
      options.barang.value?.category_code === 'SOFT' ||
      options.barang.value?.category === 'Software' ||
      options.barang.value?.category === 'SOFT' ||
      options.lot.value?.barang_category_code === 'SOFT' ||
      options.lot.value?.model_category_code === 'SOFT' ||
      (isSingle.value && (
        selectedItem.value?.lot?.model?.type?.category?.code === 'SOFT' ||
        selectedItem.value?.model_category_code === 'SOFT' ||
        selectedItem.value?.barang_category_code === 'SOFT'
      ))
    );
  });

  const getStatusLabel = (s: string) => formatAssetStatusLabels(s, t, te);

  const getConditionLabel = (c: string) => {
    if (!c) return '';
    const map: Record<string, string> = {
      bagus: t('inventory.conditionGood'),
      rusak: t('inventory.conditionDamaged'),
      ditandai_rusak_total: t('inventory.conditionMarkedTotalDamage'),
      rusak_total: t('inventory.conditionTotalDamage'),
      hilang: t('inventory.conditionLost'),
    };
    return map[c] || c;
  };

  const getClassificationLabel = (c: string) => {
    if (!c) return '';
    if (c === 'aset') return t('inventory.classificationAsset');
    if (c === 'inventaris') return t('inventory.classificationInventory');
    return c;
  };

  const getBurdenLabel = (b: string) => {
    if (!b || b === 'tidak_berubah') return t('inventory.unchanged');
    if (b === 'project') return t('inventory.project');
    if (b === 'corporate') return t('inventory.corporate');
    return b;
  };

  const isRestrictedStatus = (status: string | null | undefined, _approvalStatus?: string | null | undefined) => {
    return isRestrictedAssetStatus(status);
  };

  const isBorrowedUnit = computed(() => {
    if (!options.active.value) return false;
    return (options.items.value || []).some((item) => {
      const s = String(item?.status || '').trim().toLowerCase();
      return s === 'dipinjam_st' || s === 'dipinjam_sewa';
    });
  });

  const isBorrowingTypeDisabled = computed(() => {
    if (!options.active.value) return false;
    return (options.items.value || []).some((item) => {
      const s = String(item?.status || '').trim().toLowerCase();
      return (
        s === 'dipinjam_st' ||
        s === 'dipinjam_sewa' ||
        s === 'di_assign_lt' ||
        s === 'assignment_tak_valid' ||
        s.startsWith('dipinjam') ||
        s.startsWith('di_assign')
      );
    });
  });

  const hasRestrictedUnit = computed(() => {
    if (!options.active.value) return false;
    return (options.items.value || []).some(
      (item) => isRestrictedStatus(item?.status, item?.approval_status) || ARR_INACTIVE_CONDITIONS.includes(item?.condition)
    );
  });

  const isKondisiDisabled = computed(() => hasRestrictedUnit.value);
  const isStatusDisabled = computed(() => true);
  const isDocumentDisabled = computed(() => hasRestrictedUnit.value);

  const isBodBocFieldVisible = computed(() => {
    if (!options.active.value) return false;
    if (isSingle.value) {
      return hasAssetStatus(selectedItem.value?.status, 'pending_bod_boc', selectedItem.value?.approval_status);
    }
    return (
      options.items.value.length > 0 &&
      options.items.value.every((item: any) => hasAssetStatus(item.status, 'pending_bod_boc', item.approval_status))
    );
  });

  const canShowAssignToLocation = computed(() => {
    if (isSoft.value) return false;
    if (!options.active.value || !options.items.value || options.items.value.length === 0) return false;
    if (isSingle.value) {
      const s = String(selectedItem.value?.status || '').trim().toLowerCase();
      return s === 'tersedia' || (s === 'di_assign_lt' && Boolean(selectedItem.value?.is_assigned_to_location));
    }
    return options.items.value.every((item) => String(item?.status || '').trim().toLowerCase() === 'tersedia');
  });

  const form = useForm({
    ids: [] as number[],
    number: '',
    legacy_number: '',
    location_id: '' as string | number,
    active_status: '',
    status: '',
    approval_status: '',
    is_assigned_to_location: null as boolean | null,
    location_pic_id: null as number | null,
    condition: '',
    type: '',
    classification: '',
    is_non_owned: null as boolean | null,
    price: '' as string | number,
    specification: '',
    image_url: null as File | null,
    image_url_name: '',
    vehicle_registration: '',
    serial_number: '',
    warranty_date: null as string | null,
    memo_file: null as File | null,
    memo_file_name: '',
    lost_doc_file: null as File | null,
    lost_doc_file_name: '',
    admin_note: '',
    bod_boc_approval_file: null as File | null,
    bod_boc_approval_file_name: '',
    bod_boc_disapproval_file: null as File | null,
    bod_boc_disapproval_file_name: '',
    burden: '',
    project_id: '' as string | number,
    license_exp_date: null as string | null,
    renewal_reminder: null as number | string | null,
    license_type: 'Subscription' as 'Subscription' | 'Perpetual',
  });

  const bodBocDecisionType = ref<'approval' | 'disapproval' | null>(null);

  const createEmptyErrors = () => ({
    specification: '',
    location_id: '',
    location_pic_id: '',
    status: '',
    condition: '',
    type: '',
    classification: '',
    price: '',
    image_url: '',
    vehicle_registration: '',
    memo_file: '',
    lost_doc_file: '',
    admin_note: '',
    bod_boc_approval_file: '',
    bod_boc_disapproval_file: '',
    burden: '',
    project_id: '',
    license_exp_date: '',
    renewal_reminder: '',
    serial_number: '',
    warranty_date: '',
  });

  const errors = ref(createEmptyErrors());
  const resetErrors = () => {
    errors.value = createEmptyErrors();
  };

  const isSubmitting = ref(false);
  const isProcessing = computed(() => form.processing || isSubmitting.value);
  watch(isProcessing, (val) => options.onSubmitting?.(val), { immediate: true });

  const projectOptions = computed(() => {
    if (!options.active.value) return [];
    return (options.projects.value || [])
      .filter((p) => Boolean(p.no_project?.trim() && p.project_name?.trim()))
      .map((p) => ({
        id: (p.id ?? p.id_project) as number,
        name: `[${p.no_project}] ${p.project_name}`,
      }));
  });

  // Reactive error clearing
  watch(() => form.specification, (v) => { if (v && errors.value.specification) errors.value.specification = ''; });
  watch(() => form.location_id, (v) => { if (v && errors.value.location_id) errors.value.location_id = ''; });
  watch(() => form.location_pic_id, (v) => { if (v && errors.value.location_pic_id) errors.value.location_pic_id = ''; });
  watch(() => form.status, (v) => { if (v && errors.value.status) errors.value.status = ''; });
  watch(() => form.condition, (v) => { if (v && errors.value.condition) errors.value.condition = ''; });
  watch(() => form.type, (v) => { if (v && errors.value.type) errors.value.type = ''; });
  watch(() => form.classification, (v) => { if (v && errors.value.classification) errors.value.classification = ''; });
  watch(() => form.image_url, (v) => { if (v && errors.value.image_url) errors.value.image_url = ''; });
  watch(() => form.image_url_name, (v) => { if (v && errors.value.image_url) errors.value.image_url = ''; });
  watch(() => form.vehicle_registration, (v) => { if (v && errors.value.vehicle_registration) errors.value.vehicle_registration = ''; });
  watch(() => form.memo_file, (v) => { if (v && errors.value.memo_file) errors.value.memo_file = ''; });
  watch(() => form.lost_doc_file, (v) => { if (v && errors.value.lost_doc_file) errors.value.lost_doc_file = ''; });
  watch(() => form.bod_boc_approval_file, (v) => { if (v && errors.value.bod_boc_approval_file) errors.value.bod_boc_approval_file = ''; });
  watch(() => form.bod_boc_disapproval_file, (v) => { if (v && errors.value.bod_boc_disapproval_file) errors.value.bod_boc_disapproval_file = ''; });
  watch(() => form.burden, (v) => {
    if (v && errors.value.burden) errors.value.burden = '';
    if (v !== 'project') {
      form.project_id = '';
      errors.value.project_id = '';
    }
  });
  watch(() => form.project_id, (v) => { if (v && errors.value.project_id) errors.value.project_id = ''; });

  watch(() => form.condition, (newVal, oldVal) => {
    const isRestricted = isSingle.value
      ? isRestrictedStatus(selectedItem.value?.status, selectedItem.value?.approval_status)
      : hasRestrictedUnit.value;

    if (!isRestricted) {
      if (ARR_INACTIVE_CONDITIONS.includes(newVal)) {
        form.approval_status = 'pending_dm';
      } else if (oldVal && ARR_INACTIVE_CONDITIONS.includes(oldVal)) {
        form.approval_status = isSingle.value ? (selectedItem.value?.approval_status || '') : '';
      }
    }

    if (!ARR_NEED_APPROVAL.includes(newVal)) {
      form.memo_file = null;
      form.memo_file_name = '';
    }
    if (newVal !== 'hilang') {
      form.lost_doc_file = null;
      form.lost_doc_file_name = '';
    }
  });

  const isImageDeleted = ref(false);

  const hasImage = computed(() => {
    if (!isSingle.value) return Boolean(form.image_url);
    if (form.image_url) return true;
    if (isImageDeleted.value) return false;
    return Boolean(selectedItem.value?.image_url);
  });

  const handleAssignToLocationSelect = (value: boolean | null) => {
    form.is_assigned_to_location = value;
    if (value === true) {
      form.status = 'di_assign_lt';
      if (isSingle.value && selectedItem.value) {
        form.location_id = selectedItem.value.location_id || form.location_id;
      }
    } else if (value === false) {
      form.status = 'tersedia';
      form.location_pic_id = null;
      errors.value.location_pic_id = '';
    } else {
      form.status = '';
      form.location_pic_id = null;
      errors.value.location_pic_id = '';
    }
  };

  const resetModalState = () => {
    form.reset();
    form.clearErrors();
    resetErrors();
    isImageDeleted.value = false;
    form.ids = [];
    form.number = '';
    form.legacy_number = '';
    form.location_id = '';
    form.active_status = '';
    form.status = '';
    form.approval_status = '';
    form.is_assigned_to_location = null;
    form.location_pic_id = null;
    form.condition = '';
    form.type = '';
    form.classification = '';
    form.is_non_owned = null;
    form.price = '';
    form.specification = '';
    form.image_url = null;
    form.image_url_name = '';
    form.vehicle_registration = '';
    form.memo_file = null;
    form.memo_file_name = '';
    form.lost_doc_file = null;
    form.lost_doc_file_name = '';
    form.admin_note = '';
    form.bod_boc_approval_file = null;
    form.bod_boc_approval_file_name = '';
    form.bod_boc_disapproval_file = null;
    form.bod_boc_disapproval_file_name = '';
    bodBocDecisionType.value = null;
    form.burden = 'tidak_berubah';
    form.project_id = '';
    form.license_exp_date = null;
    form.renewal_reminder = null;
    form.serial_number = '';
    form.warranty_date = null;
    form.license_type = 'Subscription';

    fileInputIds.forEach((id) => {
      const el = document.getElementById(id) as HTMLInputElement | null;
      if (el) el.value = '';
    });
  };

  const initializeFormFromProps = () => {
    resetModalState();
    form.ids = options.items.value.map((r) => r.id);

    if (isSingle.value && selectedItem.value) {
      const item = selectedItem.value;
      form.number = item.number || '';
      form.legacy_number = item.legacy_number || '';
      form.location_id = item.location_id || '';
      form.active_status = item.active_status || '';
      form.status = item.status || 'tersedia';
      form.approval_status = item.approval_status || '';
      form.is_assigned_to_location = Boolean(item.is_assigned_to_location);
      form.location_pic_id = item.location_pic_id ? Number(item.location_pic_id) : null;
      form.condition = item.condition || '';
      form.type = item.type || item.borrowing_type || '';
      form.classification = item.classification || '';
      form.is_non_owned = Boolean(item.is_non_owned);
      if (!isRestrictedStatus(item.status, item.approval_status) && ARR_INACTIVE_CONDITIONS.includes(form.condition)) {
        form.approval_status = 'pending_dm';
      }
      form.price = item.price !== null && item.price !== undefined ? item.price : '';
      form.image_url_name = item.image_url ? item.image_url.split('/').pop() || '' : '';
      form.vehicle_registration = item.vehicle_registration || '';
      form.memo_file_name = item.memo_file_name || (item.memo_url ? item.memo_url.split('/').pop() || '' : '');
      form.lost_doc_file_name = item.lost_doc_file_name || (item.lost_doc_url ? item.lost_doc_url.split('/').pop() || '' : '');
      form.admin_note = item.admin_note || '';
      form.bod_boc_approval_file_name = item.bod_boc_approval_file_name || (item.bod_boc_approval_url ? item.bod_boc_approval_url.split('/').pop() || '' : '');
      form.bod_boc_disapproval_file_name = item.bod_boc_disapproval_file_name || (item.bod_boc_disapproval_url ? item.bod_boc_disapproval_url.split('/').pop() || '' : '');
      if (form.bod_boc_approval_file_name) {
        bodBocDecisionType.value = 'approval';
      } else if (form.bod_boc_disapproval_file_name) {
        bodBocDecisionType.value = 'disapproval';
      } else {
        bodBocDecisionType.value = null;
      }
      form.burden = item.burden || 'corporate';
      form.project_id = item.project_id || '';
      form.specification = item.specification || '';
      const hasExpDate = item.license_exp_date !== null && item.license_exp_date !== undefined && item.license_exp_date !== '';
      form.license_type = hasExpDate ? 'Subscription' : 'Perpetual';
      form.license_exp_date = hasExpDate ? item.license_exp_date : null;
      form.renewal_reminder = item.renewal_reminder !== null && item.renewal_reminder !== undefined ? item.renewal_reminder : null;
      form.serial_number = item.serial_number || '';
      form.warranty_date = item.warranty_date || null;
    } else {
      form.number = '';
      form.legacy_number = '';
      form.location_id = '';
      form.active_status = '';
      form.status = '';
      form.approval_status = '';
      form.is_assigned_to_location = null;
      form.location_pic_id = null;
      form.condition = '';
      form.type = '';
      form.classification = '';
      form.is_non_owned = null;
      form.price = '';
      form.specification = '';
      form.vehicle_registration = '';
      form.burden = 'tidak_berubah';
      form.project_id = '';
      form.license_exp_date = null;
      form.renewal_reminder = null;
      form.serial_number = '';
      form.warranty_date = null;
      form.license_type = 'Subscription';
    }
  };

  watch(
    () => options.active.value,
    (val) => {
      if (!val) {
        resetModalState();
        return;
      }
      initializeFormFromProps();
    },
    { immediate: true }
  );

  const handleFileUpload = async (e: any) => {
    const target = e.target as HTMLInputElement;
    const rawFile = target.files?.[0];
    if (!rawFile) return;

    const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
    if (!allowedTypes.includes(rawFile.type) && !rawFile.type.startsWith('image/')) {
      toast.error(t('inventory.invalidFileFormat'));
      target.value = '';
      return;
    }

    try {
      const file = await compressImageIfNeeded(rawFile);
      if (file.size > 1024 * 1024) {
        toast.error(t('inventory.fileTooLarge1Mb'));
        target.value = '';
        return;
      }
      isImageDeleted.value = false;
      form.image_url = file;
      form.image_url_name = file.name;
    } catch (err) {
      console.error('Gagal memproses gambar:', err);
      toast.error(t('inventory.failedProcessImage'));
    } finally {
      target.value = '';
    }
  };

  const handleDeletePhoto = () => {
    isImageDeleted.value = true;
    form.image_url = null;
    form.image_url_name = '';
    fileInputIds
      .filter((id) => id.includes('photo') || id.includes('camera'))
      .forEach((id) => {
        const input = document.getElementById(id) as HTMLInputElement | null;
        if (input) input.value = '';
      });
  };

  const triggerInputById = (id: string) => {
    const input = document.getElementById(id) as HTMLInputElement | null;
    input?.click();
  };

  const validateAndAssignDoc = (
    e: any,
    fileKey: 'memo_file' | 'lost_doc_file' | 'bod_boc_approval_file' | 'bod_boc_disapproval_file',
    nameKey: 'memo_file_name' | 'lost_doc_file_name' | 'bod_boc_approval_file_name' | 'bod_boc_disapproval_file_name'
  ) => {
    const file = e.target.files?.[0];
    if (!file) return;
    const allowed = ['application/pdf', 'image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
    if (!allowed.includes(file.type)) {
      toast.error(t('inventory.invalidDocFormat'));
      return;
    }
    if (file.size > 2 * 1024 * 1024) {
      toast.error(t('inventory.fileTooLarge2Mb'));
      return;
    }
    form[fileKey] = file;
    form[nameKey] = file.name;
  };

  const handleToggleBodBocDecision = (type: 'approval' | 'disapproval', checked: boolean) => {
    const approvalInputId = fileInputIds.find((id) => id.includes('bod-boc-doc')) ?? 'edit-asset-bod-boc-doc-upload';
    const disapprovalInputId = fileInputIds.find((id) => id.includes('bod-boc-disapproval')) ?? 'edit-asset-bod-boc-disapproval-doc-upload';

    if (!checked) {
      if (bodBocDecisionType.value === type) {
        bodBocDecisionType.value = null;
        if (type === 'approval') {
          form.bod_boc_approval_file = null;
          form.bod_boc_approval_file_name = '';
        } else {
          form.bod_boc_disapproval_file = null;
          form.bod_boc_disapproval_file_name = '';
        }
      }
    } else {
      bodBocDecisionType.value = type;
      if (type === 'approval') {
        form.bod_boc_disapproval_file = null;
        form.bod_boc_disapproval_file_name = '';
        const disapprovalInput = document.getElementById(disapprovalInputId) as HTMLInputElement | null;
        if (disapprovalInput) disapprovalInput.value = '';
      } else {
        form.bod_boc_approval_file = null;
        form.bod_boc_approval_file_name = '';
        const approvalInput = document.getElementById(approvalInputId) as HTMLInputElement | null;
        if (approvalInput) approvalInput.value = '';
      }
    }
  };

  const openFileOrMedia = (localFile: File | null, mediaUrl?: string | null) => {
    if (localFile) {
      window.open(URL.createObjectURL(localFile), '_blank');
    } else if (isSingle.value && mediaUrl) {
      window.open('/media/' + mediaUrl, '_blank');
    }
  };

  const viewImageInNewTab = () => {
    if (form.image_url) {
      window.open(URL.createObjectURL(form.image_url), '_blank');
    } else if (!isImageDeleted.value && isSingle.value && selectedItem.value?.image_url) {
      window.open('/media/' + selectedItem.value.image_url, '_blank');
    }
  };

  const parseCurrencyToNumber = (val: any): number => {
    if (typeof val === 'number') return val;
    if (!val) return 0;
    let clean = val.toString().replace(/[^0-9.,]/g, '');
    if (clean.includes('.') && clean.includes(',')) {
      clean = clean.replace(/\./g, '').replace(',', '.');
    } else if (clean.includes('.')) {
      const parts = clean.split('.');
      if (parts[parts.length - 1].length === 3) clean = clean.replace(/\./g, '');
    } else if (clean.includes(',')) {
      const parts = clean.split(',');
      clean = parts[parts.length - 1].length === 3 ? clean.replace(/,/g, '') : clean.replace(/,/g, '.');
    }
    const parsed = parseFloat(clean);
    return isNaN(parsed) ? 0 : parsed;
  };

  const handleSubmit = () => {
    if (isProcessing.value) return;
    resetErrors();

    if (isSingle.value) {
      let isValid = true;
      if (isComp.value && !form.specification?.trim()) {
        errors.value.specification = t('inventory.specificationRequired');
        isValid = false;
      }
      if (!isSoft.value) {
        if (!form.location_id) {
          errors.value.location_id = t('inventory.locationRequired');
          isValid = false;
        }
        if (!form.condition) {
          errors.value.condition = t('inventory.conditionRequired');
          isValid = false;
        }
        if (canShowAssignToLocation.value && form.is_assigned_to_location === true && !form.location_pic_id) {
          errors.value.location_pic_id = t('inventory.locationPicRequired');
          isValid = false;
        }
      } else {
        form.location_id = '' as any;
        form.location_pic_id = null;
        form.condition = '';
      }
      if (!form.type) {
        errors.value.type = t('inventory.typeRequired');
        isValid = false;
      }
      if (!form.classification) {
        errors.value.classification = t('inventory.classificationRequired');
        isValid = false;
      }
      if (!form.status) {
        errors.value.status = t('inventory.statusRequired');
        isValid = false;
      }
      if (isVehicle.value && !form.vehicle_registration) {
        errors.value.vehicle_registration = t('inventory.nopolRequired');
        isValid = false;
      }
      if (ARR_NEED_APPROVAL.includes(form.condition) && !isDocumentDisabled.value && !form.memo_file_name) {
        errors.value.memo_file = t('inventory.memoRequired');
        isValid = false;
      }
      if (form.condition === 'hilang' && !isDocumentDisabled.value && !form.lost_doc_file_name) {
        errors.value.lost_doc_file = t('inventory.lostDocRequired');
        isValid = false;
      }
      if (!form.burden) {
        errors.value.burden = t('inventory.burdenRequired');
        isValid = false;
      }
      if (form.burden === 'project' && !form.project_id) {
        errors.value.project_id = t('inventory.projectRequired');
        isValid = false;
      }
      if (isSoft.value) {
        if (form.license_type === 'Subscription') {
          if (!form.license_exp_date) {
            errors.value.license_exp_date = t('inventory.expDateRequiredForSubscription');
            isValid = false;
          }
        } else {
          form.license_exp_date = null;
          form.renewal_reminder = null;
        }
      }
      if (!isValid) {
        toast.error(t('common.modals.formInvalid'));
        return;
      }

      form
        .transform((data) => {
          const fd: any = {
            _method: 'PUT',
            number: data.number,
            lot_id: options.lot.value?.id || selectedItem.value?.lot_id,
            location_id: isSoft.value ? null : data.location_id,
            status: data.status,
            condition: isSoft.value ? null : data.condition,
            type: data.type,
            borrowing_type: data.type,
            classification: data.classification,
            is_non_owned: Boolean(data.is_non_owned),
            price: data.price !== '' && data.price !== null ? parseCurrencyToNumber(data.price) : null,
            burden: data.burden,
            project_id: data.burden === 'project' ? data.project_id : null,
            serial_number: data.serial_number || null,
            warranty_date: data.warranty_date || null,
          };
          if (canShowAssignToLocation.value && data.is_assigned_to_location !== null) {
            fd.is_assigned_to_location = data.is_assigned_to_location;
            fd.location_pic_id =
              !isSoft.value && data.is_assigned_to_location === true ? data.location_pic_id || null : null;
          }
          if (isVehicle.value) fd.vehicle_registration = data.vehicle_registration;
          fd.specification = data.specification || null;
          if (isSoft.value) {
            fd.license_exp_date = data.license_type === 'Subscription' ? data.license_exp_date : null;
            fd.renewal_reminder =
              data.license_type === 'Subscription'
                ? data.renewal_reminder !== null && data.renewal_reminder !== ''
                  ? Number(data.renewal_reminder)
                  : null
                : null;
          }
          if (data.image_url) {
            fd.image_url = data.image_url;
          } else if (isSingle.value && isImageDeleted.value) {
            fd.delete_image = true;
          }
          if (data.memo_file) fd.memo_file = data.memo_file;
          if (data.lost_doc_file) fd.lost_doc_file = data.lost_doc_file;
          if (ARR_NEED_APPROVAL.includes(form.condition)) fd.admin_note = data.admin_note || null;
          if (bodBocDecisionType.value === 'approval' && data.bod_boc_approval_file) {
            fd.bod_boc_approval_file = data.bod_boc_approval_file;
          } else if (bodBocDecisionType.value === 'disapproval' && data.bod_boc_disapproval_file) {
            fd.bod_boc_disapproval_file = data.bod_boc_disapproval_file;
          }
          return fd;
        })
        .post(`/smart/stock-management/assets/${form.ids[0]}`, {
          preserveScroll: true,
          onSuccess: () => {
            if (options.resetOnSuccess !== false) {
              resetModalState();
            }
            options.onSaved?.();
          },
          onError: (errs) => {
            const errorKeys = Object.keys(errs || {});
            if (errorKeys.length > 0) {
              let firstUnmappedError = '';
              errorKeys.forEach((key) => {
                if (key in errors.value) {
                  (errors.value as any)[key] = errs[key];
                } else if (!firstUnmappedError && errs[key]) {
                  firstUnmappedError = String(errs[key]);
                }
              });
              toast.error(firstUnmappedError || t('common.modals.formInvalid'));
            }
          },
        });
    } else {
      // Bulk edit
      if (canShowAssignToLocation.value && !isSoft.value && form.is_assigned_to_location === true && !form.location_pic_id) {
        errors.value.location_pic_id = t('inventory.locationPicRequired');
        toast.error(t('common.modals.formInvalid'));
        return;
      }
      if (form.burden === 'project' && !form.project_id) {
        errors.value.project_id = t('inventory.projectRequired');
        toast.error(t('common.modals.formInvalid'));
        return;
      }

      const hasField = !!(
        (form.status && !isStatusDisabled.value) ||
        (form.condition && !isKondisiDisabled.value) ||
        (canShowAssignToLocation.value && form.is_assigned_to_location !== null) ||
        form.type ||
        form.classification ||
        form.is_non_owned !== null ||
        form.location_id ||
        form.price ||
        form.specification ||
        (isSoft.value && (form.license_exp_date || form.renewal_reminder !== null || form.license_type === 'Perpetual')) ||
        !!form.warranty_date ||
        form.image_url ||
        form.memo_file ||
        form.lost_doc_file ||
        form.bod_boc_approval_file ||
        form.bod_boc_disapproval_file ||
        (form.burden && form.burden !== 'tidak_berubah')
      );
      if (!hasField) {
        toast.error(t('inventory.atLeastOneField'));
        return;
      }

      if (form.condition && !isKondisiDisabled.value && ARR_NEED_APPROVAL.includes(form.condition) && !isDocumentDisabled.value && !form.memo_file_name) {
        errors.value.memo_file = t('inventory.memoRequired');
        toast.error(t('common.modals.formInvalid'));
        return;
      }
      if (form.condition && !isKondisiDisabled.value && form.condition === 'hilang' && !isDocumentDisabled.value && !form.lost_doc_file_name) {
        errors.value.lost_doc_file = t('inventory.lostDocRequired');
        toast.error(t('common.modals.formInvalid'));
        return;
      }

      const payload: any = { ids: form.ids };
      if (canShowAssignToLocation.value && form.is_assigned_to_location !== null) {
        payload.is_assigned_to_location = form.is_assigned_to_location;
        payload.location_pic_id = !isSoft.value && form.is_assigned_to_location === true ? form.location_pic_id || null : null;
      }
      if (form.status && !isStatusDisabled.value) payload.status = form.status;
      if (isSoft.value) {
        payload.condition = null;
      } else if (form.condition && !isKondisiDisabled.value) {
        payload.condition = form.condition;
      }
      if (form.type) {
        payload.type = form.type;
        payload.borrowing_type = form.type;
      }
      if (form.classification) payload.classification = form.classification;
      if (form.is_non_owned !== null) payload.is_non_owned = form.is_non_owned;
      if (form.specification) {
        payload.specification = form.specification;
      }
      if (isSoft.value) {
        if (form.license_type === 'Subscription') {
          if (form.license_exp_date) payload.license_exp_date = form.license_exp_date;
          if (form.renewal_reminder !== null && form.renewal_reminder !== '') payload.renewal_reminder = Number(form.renewal_reminder);
        } else if (form.license_type === 'Perpetual') {
          payload.license_exp_date = null;
          payload.renewal_reminder = null;
        }
      }
      if (isSoft.value) {
        payload.location_id = null;
      } else if (form.location_id) {
        payload.location_id = form.location_id;
      }
      if (form.price) payload.price = parseCurrencyToNumber(form.price).toString();
      if (form.warranty_date) payload.warranty_date = form.warranty_date;
      if (form.burden && form.burden !== 'tidak_berubah') {
        payload.burden = form.burden;
        if (form.burden === 'project') {
          payload.project_id = form.project_id;
        }
      }
      if (form.image_url instanceof File) payload.image_url = form.image_url;
      if (form.memo_file instanceof File) payload.memo_file = form.memo_file;
      if (form.lost_doc_file instanceof File) payload.lost_doc_file = form.lost_doc_file;
      if (ARR_NEED_APPROVAL.includes(form.condition) && form.admin_note) payload.admin_note = form.admin_note;
      if (bodBocDecisionType.value === 'approval' && form.bod_boc_approval_file instanceof File) {
        payload.bod_boc_approval_file = form.bod_boc_approval_file;
      } else if (bodBocDecisionType.value === 'disapproval' && form.bod_boc_disapproval_file instanceof File) {
        payload.bod_boc_disapproval_file = form.bod_boc_disapproval_file;
      }

      isSubmitting.value = true;
      router.post('/smart/stock-management/assets/bulk-update', payload, {
        onFinish: () => {
          isSubmitting.value = false;
        },
        onSuccess: () => {
          resetModalState();
          options.onSaved?.();
        },
        onError: (errs) => {
          isSubmitting.value = false;
          console.error('Bulk update errors:', errs);
          toast.error(t('inventory.bulkAssetFailed') || 'Failed to update assets');
        },
      });
    }
  };

  return {
    form,
    errors,
    isSingle,
    selectedItem,
    isVehicle,
    isComp,
    isSoft,
    arrNeedApproval: ARR_NEED_APPROVAL,
    isRestrictedStatus,
    isBorrowedUnit,
    isBorrowingTypeDisabled,
    hasRestrictedUnit,
    isKondisiDisabled,
    isStatusDisabled,
    isDocumentDisabled,
    isBodBocFieldVisible,
    canShowAssignToLocation,
    bodBocDecisionType,
    isImageDeleted,
    hasImage,
    isProcessing,
    projectOptions,
    getStatusLabel,
    getConditionLabel,
    getClassificationLabel,
    getBurdenLabel,
    handleAssignToLocationSelect,
    resetModalState,
    initializeFormFromProps,
    handleFileUpload,
    handleDeletePhoto,
    triggerInputById,
    validateAndAssignDoc,
    handleToggleBodBocDecision,
    openFileOrMedia,
    viewImageInNewTab,
    handleSubmit,
  };
}
