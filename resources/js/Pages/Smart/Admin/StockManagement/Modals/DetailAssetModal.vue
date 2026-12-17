<script setup lang="ts">
/**
 * Detail Asset Modal component displaying asset unit specifications, borrow assignments, QR code generation, and audit trail tabs.
 */
import { computed, defineAsyncComponent, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { useModalLock } from '@/composables/useModalLock';
import { router, usePage } from '@inertiajs/vue3';
import { toast } from 'vue-sonner';
import { X, FileText, Upload, Loader2, ExternalLink, ChevronDown } from 'lucide-vue-next';
import { Button } from '@/Components/ui/button';
import { formatDate, formatItemDisplayName, formatLocation, isLocationActive } from '@/lib/utils';
import { formatQcStatus, getQcColorClass } from '@/lib/qualityControl';
import { isWarrantyActive, getWarrantyColorClass, formatWarrantyDate } from '@/lib/warranty';
import { hasAssetStatus, isMaintenanceAllowed } from '@/lib/assetStatus';
import StatusBadge from '@/Components/StatusBadge.vue';
import Tabs from '@/Components/Tabs.vue';
import AssetLifecycleTab from '@/Pages/Smart/MultiRoles/Tabs/AssetLifecycleTab.vue';

const CorrectiveMaintenanceTab = defineAsyncComponent(() => import('./CorrectiveMaintenanceTab.vue'));
const CorrectiveMaintenanceHistoryTab = defineAsyncComponent(() => import('./CorrectiveMaintenanceHistoryTab.vue'));
const AssetPreventiveMaintenanceTab = defineAsyncComponent(() => import('./AssetPreventiveMaintenanceTab.vue'));
const InvalidAssignmentFollowUpTab = defineAsyncComponent(() => import('./InvalidAssignmentFollowUpTab.vue'));
const EditAssetForm = defineAsyncComponent(() => import('./EditAsset/EditAssetForm.vue'));

interface Props {
  open: boolean;
  asset: any;
  lot?: any;
  barang?: any;
  locations?: any[];
  projects?: { id?: number; id_project?: number; no_project: string; project_name: string; client_id?: string }[];
  users?: { id: number; name: string; employee_name?: string; employee_id?: string }[];
}

const props = defineProps<Props>();
const emit = defineEmits<{
  (e: 'update:open', value: boolean): void;
  (e: 'saved'): void;
  (e: 'request-edit-options'): void;
}>();

import { usePermissions } from '@/composables/usePermissions';

const { t, locale } = useI18n();
const { can } = usePermissions();

useModalLock(computed(() => props.open));

const detailActiveTab = ref('Detail Aset');
const fileInputRef = ref<HTMLInputElement | null>(null);
const disapprovalFileInputRef = ref<HTMLInputElement | null>(null);
const isUploading = ref(false);
const fetchedLifecycles = ref<any[]>([]);
const showMoreInfo = ref(false);
const refreshedAsset = ref<Record<string, any> | null>(null);
const fetchedEditOptions = ref<{ locations?: any[]; projects?: any[]; users?: any[] } | null>(null);

const effectiveAsset = computed(() => {
  if (!props.asset) return refreshedAsset.value;
  return refreshedAsset.value ? { ...props.asset, ...refreshedAsset.value } : props.asset;
});

const effectiveLifecycles = computed(() => {
  if (Array.isArray(effectiveAsset.value?.lifecycles)) {
    return effectiveAsset.value.lifecycles;
  }
  return fetchedLifecycles.value;
});

const isBorrowing = computed(() => {
  const s = effectiveAsset.value?.status || '';
  return s === 'dipinjam_st' || s === 'dipinjam_sewa' || s.toLowerCase().startsWith('dipinjam');
});

const isAssignment = computed(() => {
  const s = effectiveAsset.value?.status || '';
  return s === 'di_assign_lt' || s.toLowerCase().startsWith('di_assign');
});

const isAssignmentOrBorrowing = computed(() => isBorrowing.value || isAssignment.value);

const fetchedActiveBorrowing = ref<any>(undefined);
const fetchedAssetPatch = ref<Record<string, any> | null>(null);
const fetchedPendingOpname = ref<any>(undefined);

const resolvedLocations = computed(() => (props.locations && props.locations.length > 0) ? props.locations : (fetchedEditOptions.value?.locations || []));
const resolvedProjects = computed(() => (props.projects && props.projects.length > 0) ? props.projects : (fetchedEditOptions.value?.projects || []));
const resolvedUsers = computed(() => (props.users && props.users.length > 0) ? props.users : (fetchedEditOptions.value?.users || []));

const localLocationPicBorrowing = computed(() => {
  if (!effectiveAsset.value?.is_assigned_to_location || !effectiveAsset.value?.location_pic_id || !Array.isArray(resolvedUsers.value)) {
    return undefined;
  }
  const picId = Number(effectiveAsset.value.location_pic_id);
  const pic = resolvedUsers.value.find((u) => Number(u.id) === picId);
  if (!pic) return undefined;

  const userName = pic.employee_name?.trim() || pic.name.replace(/\s*\([^)]*\)\s*$/, '').trim() || '-';
  return {
    assignment_id: null,
    request_id: null,
    request_number: null,
    user_id: pic.id,
    user_name: userName,
    is_location_assignment: true,
  };
});

const resolvedActiveBorrowing = computed(() => {
  if (effectiveAsset.value?.is_assigned_to_location) {
    return localLocationPicBorrowing.value ?? effectiveAsset.value?.active_borrowing ?? fetchedActiveBorrowing.value;
  }
  if (effectiveAsset.value?.active_borrowing !== undefined) {
    return effectiveAsset.value.active_borrowing;
  }
  if (fetchedActiveBorrowing.value !== undefined) {
    return fetchedActiveBorrowing.value;
  }
  return localLocationPicBorrowing.value;
});

const activeRequestNumber = computed<string | null>(() => {
  if (effectiveAsset.value?.is_assigned_to_location) {
    return null;
  }
  if (resolvedActiveBorrowing.value?.request_number) {
    return String(resolvedActiveBorrowing.value.request_number);
  }
  if (effectiveAsset.value?.request_number) {
    return String(effectiveAsset.value.request_number);
  }
  const lifecycleWithReq = effectiveLifecycles.value?.find((l: any) => l.request_number);
  if (lifecycleWithReq?.request_number) {
    return String(lifecycleWithReq.request_number);
  }
  return null;
});

const assignmentOrBorrowingUrl = computed<string | null>(() => {
  if (!isAssignmentOrBorrowing.value) return null;
  const reqNumber = activeRequestNumber.value;
  if (!reqNumber) return null;
  return `/smart/requests/${reqNumber}`;
});

const isInvalidAssignmentStatus = computed(() =>
  hasAssetStatus(effectiveAsset.value?.status, 'assignment_tak_valid')
);

const resolvedPendingOpname = computed(() => {
  if (effectiveAsset.value?.pending_invalid_opname !== undefined) {
    return effectiveAsset.value.pending_invalid_opname;
  }
  return fetchedPendingOpname.value ?? null;
});

const refreshAssetDetail = async () => {
  if (!props.asset?.id || typeof fetch !== 'function') return;
  try {
    const res = await fetch(`/smart/stock-management/assets/${props.asset.id}`, {
      headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
    });
    if (res && res.ok) {
      const data = await res.json();
      if (data) {
        refreshedAsset.value = data;
        if (Array.isArray(data.lifecycles)) {
          fetchedLifecycles.value = data.lifecycles;
          if (props.asset) {
            props.asset.lifecycles = data.lifecycles;
          }
        }
        if (data.active_borrowing !== undefined) {
          fetchedActiveBorrowing.value = data.active_borrowing;
        }
        if (data.pending_invalid_opname !== undefined) {
          fetchedPendingOpname.value = data.pending_invalid_opname;
        }
        fetchedAssetPatch.value = {
          ...(data.location_pic_id !== undefined ? { location_pic_id: data.location_pic_id } : {}),
          ...(data.is_assigned_to_location !== undefined ? { is_assigned_to_location: data.is_assigned_to_location } : {}),
        };
      }
    }
  } catch {
    // Gracefully ignore refresh errors in tests/offline
  }
};

const ensureEditOptionsIfNeeded = async () => {
  if (!props.open) return;
  const missingLocations = !props.locations || props.locations.length === 0;
  const missingProjects = !props.projects || props.projects.length === 0;
  const missingUsers = !props.users || props.users.length === 0;

  if (missingProjects || missingUsers) {
    emit('request-edit-options');
  }

  if ((missingLocations || missingProjects || missingUsers) && !fetchedEditOptions.value && typeof fetch === 'function') {
    try {
      const res = await fetch('/smart/stock-management/assets/edit-options', {
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      });
      if (res && res.ok) {
        const data = await res.json();
        fetchedEditOptions.value = {
          locations: Array.isArray(data?.locations) ? data.locations : [],
          projects: Array.isArray(data?.projects) ? data.projects : [],
          users: Array.isArray(data?.users) ? data.users : [],
        };
      }
    } catch {
      // Gracefully ignore in tests/offline
    }
  }
};

const fetchAssetDetailsIfNeeded = async () => {
  if (!props.open || !props.asset?.id) return;
  // If Jejak Audit is open and lifecycles already exists, no need to fetch
  const needsLifecycles = detailActiveTab.value === 'Asset Lifecycle' && !Array.isArray(props.asset.lifecycles);
  // If Perawatan is open or asset is borrowed/assigned, and active_borrowing is not yet resolved
  const needsBorrowing = (detailActiveTab.value === 'Perawatan' || isAssignmentOrBorrowing.value) && resolvedActiveBorrowing.value === undefined;
  // If Tindak Lanjut is open and pending_invalid_opname is not yet resolved
  const needsFollowUp = detailActiveTab.value === 'Tindak Lanjut' && props.asset?.pending_invalid_opname === undefined && fetchedPendingOpname.value === undefined;

  if (!needsLifecycles && !needsBorrowing && !needsFollowUp) {
    if (detailActiveTab.value === 'Asset Lifecycle' && Array.isArray(props.asset.lifecycles)) {
      fetchedLifecycles.value = props.asset.lifecycles;
    }
    return;
  }

  if (typeof fetch !== 'function') return;

  try {
    const res = await fetch(`/smart/stock-management/assets/${props.asset.id}`, {
      headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
    });
    if (res && res.ok) {
      const data = await res.json();
      if (data && Array.isArray(data.lifecycles)) {
        fetchedLifecycles.value = data.lifecycles;
        if (props.asset) {
          props.asset.lifecycles = data.lifecycles;
        }
      }
      if (data && data.active_borrowing !== undefined) {
        fetchedActiveBorrowing.value = data.active_borrowing;
      }
      if (data && data.pending_invalid_opname !== undefined) {
        fetchedPendingOpname.value = data.pending_invalid_opname;
      }
      if (data) {
        fetchedAssetPatch.value = {
          ...(data.location_pic_id !== undefined ? { location_pic_id: data.location_pic_id } : {}),
          ...(data.is_assigned_to_location !== undefined ? { is_assigned_to_location: data.is_assigned_to_location } : {}),
        };
      }
    }
  } catch {
    // Gracefully ignore background detail fetch errors in tests/offline
  }
};

const tabs = computed(() => {
  const list = [
    { id: 'Detail Aset', label: t('inventory.assetDetail') },
  ];

  if (can('inventory.manage')) {
    list.push({ id: 'Edit Detail Aset', label: t('inventory.editAssetDetail') });
  }

  if (isInvalidAssignmentStatus.value && can('inventory.opname.perform')) {
    list.push({ id: 'Tindak Lanjut', label: t('inventory.opname.followUpTab') });
  }

  if ((effectiveAsset.value?.has_preventive_maintenance_schedules && (can('inventory.view') || can('inventory.maintenance'))) || (can('inventory.manage') && !isSoft.value && !effectiveAsset.value?.is_software)) {
    list.push({ id: 'Preventive Maintenance', label: t('inventory.preventiveMaintenance.tabTitle') });
  }

  if (can('inventory.maintenance') && isMaintenanceAllowed(effectiveAsset.value?.status, effectiveAsset.value?.approval_status, effectiveAsset.value?.active_status)) {
    list.push({ id: 'Perawatan', label: t('inventory.correctiveMaintenanceTab') });
  }

  if (can('inventory.view') || can('inventory.maintenance')) {
    list.push({ id: 'Riwayat Perawatan', label: t('inventory.correctiveMaintenanceHistory') });
  }

  list.push({ id: 'Asset Lifecycle', label: t('inventory.assetLifecycle') });

  return list;
});

watch(
  () => [props.open, props.asset?.id] as const,
  ([newOpen]) => {
    if (newOpen) {
      detailActiveTab.value = 'Detail Aset';
      showMoreInfo.value = false;
      isUploading.value = false;
      refreshedAsset.value = null;
      fetchedActiveBorrowing.value = undefined;
      fetchedAssetPatch.value = null;
      fetchedPendingOpname.value = undefined;
      fetchedLifecycles.value = Array.isArray(props.asset?.lifecycles) ? props.asset.lifecycles : [];
      if (fileInputRef.value) {
        fileInputRef.value.value = '';
      }
      if (disapprovalFileInputRef.value) {
        disapprovalFileInputRef.value.value = '';
      }
      if (isAssignmentOrBorrowing.value && resolvedActiveBorrowing.value === undefined) {
        void fetchAssetDetailsIfNeeded();
      }
    }
  },
  { immediate: true }
);

watch(detailActiveTab, (tab) => {
  if (tab === 'Edit Detail Aset') {
    void ensureEditOptionsIfNeeded();
  } else if (tab === 'Asset Lifecycle' || tab === 'Perawatan' || tab === 'Tindak Lanjut') {
    void fetchAssetDetailsIfNeeded();
  }
});

const isVehicle = computed(() => {
  if (!props.asset) return false;
  const category = (finalBarangCategory.value || '').toLowerCase();
  const subcategory = (finalBarangSubcategory.value || '').toLowerCase();
  return category.includes('kendaraan') || subcategory.includes('kendaraan') ||
         category.includes('mobil') || subcategory.includes('mobil') ||
         category.includes('motor') || subcategory.includes('motor');
});

// Helper Functions
const formatRupiah = (val: number | string | null | undefined) => {
  if (val === null || val === undefined) return '-';
  const num = typeof val === 'string' ? parseFloat(val) : val;
  if (isNaN(num)) return '-';
  const loc = locale.value === 'en' ? 'en-US' : 'id-ID';
  const formatted = Math.floor(num).toLocaleString(loc);
  return `Rp${formatted}`;
};

const getConditionLabel = (cond: string) => {
  if (!cond) return '';
  const map: Record<string, string> = {
    'bagus': t('inventory.conditionGood'),
    'rusak': t('inventory.conditionDamaged'),
    'ditandai_rusak_total': t('inventory.conditionMarkedTotalDamage'),
    'rusak_total': t('inventory.conditionTotalDamage'),
    'hilang': t('inventory.conditionLost'),
  };
  return map[cond] || cond;
};

const getClassificationLabel = (c: string) => {
  if (!c) return '';
  if (c === 'aset') return t('inventory.classificationAsset');
  if (c === 'inventaris') return t('inventory.classificationInventory');
  return c;
};

const getAge = (dateStr: string | null) => {
  if (!dateStr || dateStr === '-') return null;
  const receipt = new Date(dateStr);
  if (isNaN(receipt.getTime())) return null;
  const diffTime = new Date().getTime() - receipt.getTime();
  const years = Math.floor(diffTime / (1000 * 60 * 60 * 24 * 365));
  return years >= 0 ? years : 0;
};

const openMemoFile = (path?: string | null) => {
  if (!path) return;
  window.open('/media/' + path, '_blank');
};

const triggerBodBocUpload = () => {
  if (isUploading.value) return;
  fileInputRef.value?.click();
};

const triggerBodBocDisapprovalUpload = () => {
  if (isUploading.value) return;
  disapprovalFileInputRef.value?.click();
};

const handleBodBocUpload = (e: Event) => {
  const target = e.target as HTMLInputElement;
  const file = target.files?.[0];
  if (!file || !props.asset) return;

  const allowedTypes = ['application/pdf', 'image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
  if (!allowedTypes.includes(file.type)) {
    toast.error(t('inventory.invalidDocFormat'));
    target.value = '';
    return;
  }
  if (file.size > 2 * 1024 * 1024) {
    toast.error(t('inventory.fileTooLarge2Mb'));
    target.value = '';
    return;
  }

  isUploading.value = true;
  router.post(
    `/smart/stock-management/assets/${props.asset.id}`,
    {
      _method: 'PUT',
      bod_boc_approval_file: file,
    },
    {
      preserveScroll: true,
      onSuccess: () => {
        isUploading.value = false;
        target.value = '';
        if (props.asset) {
          props.asset.status = 'dihapus';
          props.asset.approval_status = null;
        }
        emit('update:open', false);
      },
      onError: (errors: any) => {
        isUploading.value = false;
        target.value = '';
        if (errors.bod_boc_approval_file) {
          toast.error(errors.bod_boc_approval_file);
        } else {
          toast.error(t('inventory.uploadBodBocFailed'));
        }
      },
      onFinish: () => {
        isUploading.value = false;
        target.value = '';
      },
    }
  );
};

const handleBodBocDisapprovalUpload = (e: Event) => {
  const target = e.target as HTMLInputElement;
  const file = target.files?.[0];
  if (!file || !props.asset) return;

  const allowedTypes = ['application/pdf', 'image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
  if (!allowedTypes.includes(file.type)) {
    toast.error(t('inventory.invalidDocFormat'));
    target.value = '';
    return;
  }
  if (file.size > 2 * 1024 * 1024) {
    toast.error(t('inventory.fileTooLarge2Mb'));
    target.value = '';
    return;
  }

  isUploading.value = true;
  router.post(
    `/smart/stock-management/assets/${props.asset.id}`,
    {
      _method: 'PUT',
      bod_boc_disapproval_file: file,
    },
    {
      preserveScroll: true,
      onSuccess: () => {
        isUploading.value = false;
        target.value = '';
        if (props.asset) {
          props.asset.status = 'tersedia';
          props.asset.approval_status = null;
        }
        emit('update:open', false);
      },
      onError: (errors: any) => {
        isUploading.value = false;
        target.value = '';
        if (errors.bod_boc_disapproval_file) {
          toast.error(errors.bod_boc_disapproval_file);
        } else {
          toast.error(t('inventory.uploadBodBocFailed'));
        }
      },
      onFinish: () => {
        isUploading.value = false;
        target.value = '';
      },
    }
  );
};

const editFormRef = ref<any>(null);
const isEditSubmitting = ref(false);
const maintenanceTabRef = ref<any>(null);
const isMaintenanceSubmitting = ref(false);
const maintenanceRefreshKey = ref(0);
const followUpTabRef = ref<any>(null);
const isFollowUpSubmitting = ref(false);

const resolvedLotForEdit = computed(() => {
  if (props.lot) return props.lot;
  const item = effectiveAsset.value;
  if (!item) return null;
  return {
    id: item.lot_id,
    imageUrl: item.lot_imageUrl,
    unitPrice: item.lot_unitPrice,
    barang_category_code: item.barang_category_code || item.model_category_code,
    model_category_code: item.model_category_code || item.barang_category_code,
  };
});

const resolvedBarangForEdit = computed(() => {
  if (props.barang) return props.barang;
  const item = effectiveAsset.value;
  if (!item) return null;
  return {
    id: item.barang_id || item.model_id,
    name: item.barang_nama || item.model_name,
    category: item.barang_category || item.model_category,
    category_code: item.barang_category_code || item.model_category_code,
  };
});

const completeActionAndReturnToDetail = async () => {
  await refreshAssetDetail();
  detailActiveTab.value = 'Detail Aset';
  emit('saved');
};

const handleEditSaved = async () => {
  await completeActionAndReturnToDetail();
};

const triggerEditSubmit = async () => {
  if (editFormRef.value?.submitForm) {
    await editFormRef.value.submitForm();
  }
};

const handleFollowUpSaved = async () => {
  await completeActionAndReturnToDetail();
};

const triggerFollowUpSubmit = async () => {
  if (followUpTabRef.value?.submitForm) {
    await followUpTabRef.value.submitForm();
  }
};

const handleMaintenanceSaved = async (payload: { maintenance: any; assetCondition: string }) => {
  if (payload?.assetCondition) {
    if (refreshedAsset.value) {
      refreshedAsset.value.condition = payload.assetCondition;
    } else if (props.asset) {
      props.asset.condition = payload.assetCondition;
    }
  }
  maintenanceRefreshKey.value += 1;
  await completeActionAndReturnToDetail();
};

const triggerMaintenanceSubmit = async () => {
  if (maintenanceTabRef.value?.submitForm) {
    await maintenanceTabRef.value.submitForm();
  }
};

// Dynamic attribute resolution
const finalLotAge = computed(() => {
  if (props.lot?.age !== undefined && props.lot?.age !== null) return props.lot.age;
  if (effectiveAsset.value?.lot_age !== undefined && effectiveAsset.value?.lot_age !== null) return effectiveAsset.value.lot_age;
  return getAge(finalLotDateOfReceipt.value);
});

const finalLotOrganizer = computed(() => props.lot?.organizer || effectiveAsset.value?.lot_organizer || effectiveAsset.value?.organizer || '');
const finalLotDateOfReceipt = computed(() => props.lot?.date_of_receipt || effectiveAsset.value?.lot_date_of_receipt || '');

const isSoft = computed(() => {
  const catCode = effectiveAsset.value?.barang_category_code || props.lot?.barang_category_code || effectiveAsset.value?.model_category_code || props.lot?.model_category_code || '';
  const cat = (finalBarangCategory.value || '').toLowerCase();
  return catCode === 'SOFT' || cat === 'software' || cat === 'soft';
});

const finalLotVendor = computed(() => {
  const vId = props.lot?.vendor_id ?? effectiveAsset.value?.lot_vendor_id;
  const vName = props.lot?.vendor || effectiveAsset.value?.lot_vendor;
  if (!vId || vName === '-' || !vName || String(vName).trim().toLowerCase() === 'beragam') {
    return t('inventory.vendorMultiple');
  }
  return vName;
});
const isLotVendorMultiple = computed(() => {
  const vName = props.lot?.vendor || effectiveAsset.value?.lot_vendor;
  return !props.lot?.vendor_id && !effectiveAsset.value?.lot_vendor_id || String(vName).trim().toLowerCase() === 'beragam' || finalLotVendor.value === t('inventory.vendorMultiple');
});
const finalLotPoNumber = computed(() => props.lot?.po_number || effectiveAsset.value?.lot_po_number || '');

const finalBarangBrand = computed(() => props.lot?.barang_brand || effectiveAsset.value?.barang_brand || '');
const finalBarangNama = computed(() => props.lot?.barang_nama || effectiveAsset.value?.barang_nama || '');
const finalBarangSpecification = computed(() => props.lot?.barang_specification || effectiveAsset.value?.barang_specification || '');
const finalBarangCategory = computed(() => props.lot?.barang_category || effectiveAsset.value?.barang_category || '');
const finalBarangSubcategory = computed(() => props.lot?.barang_subcategory || effectiveAsset.value?.barang_subcategory || '');
const finalBarangUom = computed(() => props.lot?.barang_uom || effectiveAsset.value?.barang_uom || '');

const modelDisplay = computed(() => {
  const brand = finalBarangBrand.value && finalBarangBrand.value !== '-' ? finalBarangBrand.value : '';
  const nama = finalBarangNama.value && finalBarangNama.value !== '-' ? finalBarangNama.value : '';
  const rawSpec = effectiveAsset.value?.specification || finalBarangSpecification.value || '';
  const spec = rawSpec && String(rawSpec).trim() !== '' && String(rawSpec).trim() !== '-' ? String(rawSpec).trim() : '';

  return formatItemDisplayName({ brand, name: nama, spec, number: '-' });
});

const categoryWithSubcategory = computed(() => {
  const cat = finalBarangCategory.value;
  const sub = finalBarangSubcategory.value;
  if (cat && sub && cat !== '-' && sub !== '-') {
    return `${cat} (${sub})`;
  }
  return cat || sub || '-';
});

const burdenDisplay = computed(() => {
  if (!effectiveAsset.value?.burden) return '-';
  if (effectiveAsset.value.burden === 'project') {
    const prjNo = effectiveAsset.value.project_no;
    const prjName = effectiveAsset.value.project_name;
    if (prjNo && prjName) {
      return `Project [${prjNo}] ${prjName}`;
    }
    if (prjNo) {
      return `Project [${prjNo}]`;
    }
    if (prjName) {
      return `Project ${prjName}`;
    }
    return 'Project';
  }
  return effectiveAsset.value.burden === 'corporate' ? 'Corporate' : effectiveAsset.value.burden;
});

const isAssetLocationActive = computed(() => {
  if (effectiveAsset.value?.location_is_active === false) return false;
  const locId = effectiveAsset.value?.location_id;
  const locName = effectiveAsset.value?.location;
  if ((locId || locName) && resolvedLocations.value.length > 0) {
    return isLocationActive(locId || locName, resolvedLocations.value);
  }
  return true;
});
</script>

<template>
  <Teleport to="body">
    <Transition
      enter-active-class="ease-out duration-200"
      enter-from-class="opacity-0"
      enter-to-class="opacity-100"
      leave-active-class="ease-in duration-150"
      leave-from-class="opacity-100"
      leave-to-class="opacity-0"
    >
      <div v-if="open" @click="emit('update:open', false)" class="fixed inset-0 z-[100] flex items-center justify-center bg-black/40 backdrop-blur-sm p-4 overscroll-contain">
        <Transition
          enter-active-class="ease-out duration-200"
          enter-from-class="opacity-0 scale-95"
          enter-to-class="opacity-100 scale-100"
          leave-active-class="ease-in duration-150"
          leave-from-class="opacity-100 scale-100"
          leave-to-class="opacity-0 scale-95"
        >
          <div 
            v-if="open" 
            class="bg-card w-full md:max-w-[90%] rounded-[14px] shadow-2xl overflow-hidden flex flex-col" 
            @click.stop
          >
            <!-- Modal Header -->
            <div class="flex items-center justify-between pt-2 px-4 border-b border-border">
              <Tabs v-model="detailActiveTab" :tabs="tabs" />
              <button @click="emit('update:open', false)" class="p-2 hover:bg-muted rounded-full transition-colors">
                <X class="w-5 h-5 text-muted-foreground cursor-pointer" />
              </button>
            </div>

            <!-- Modal Body -->
            <div class="p-6 overflow-y-auto max-h-[70vh] space-y-4 overscroll-contain">
              <!-- ── TAB 1: DETAIL ASET ── -->
              <div v-if="detailActiveTab === 'Detail Aset'" class="space-y-6">
                <div class="flex flex-col md:flex-row gap-6">
                  <!-- Image Column -->
                  <div class="w-48 h-48 rounded-xl bg-muted shrink-0 flex items-center justify-center overflow-hidden border border-border">
                    <img 
                      v-if="effectiveAsset && effectiveAsset.image_url" 
                      :src="'/media/' + effectiveAsset.image_url" 
                      class="w-full h-full object-cover" 
                    />
                    <img 
                      v-else 
                      :src="'/media/inventory/placeholder.jpg'" 
                      class="w-full h-full object-cover opacity-50" 
                    />
                  </div>

                  <!-- Details Single Column (takes full horizontal space) -->
                  <div v-if="effectiveAsset" class="flex-grow flex flex-col gap-1.5 text-foreground">
                    <!-- 1. Nomor Aset -->
                    <p class="font-bold text-foreground">
                      <span class="text-foreground">{{ t('inventory.assetCode') }}:</span> {{ effectiveAsset.number }}
                    </p>

                    <!-- 2. Nomor Aset Lama (only shown when legacy_number is different than number) -->
                    <p v-if="effectiveAsset.legacy_number && effectiveAsset.legacy_number !== effectiveAsset.number" class="text-foreground">
                      <span class="text-foreground">{{ t('inventory.legacyNumber') }}:</span> {{ effectiveAsset.legacy_number }}
                    </p>

                    <!-- 3. Kategori (shows category + type) -->
                    <p class="font-bold text-foreground">
                      <span class="text-foreground">{{ t('inventory.category') }}:</span> {{ categoryWithSubcategory }}
                    </p>

                    <!-- 4. Model (shows brand + name + spec) [dynamic, shows asset's spec for COMP, model's spec for anything else] -->
                    <p class="font-bold text-foreground">
                      <span class="text-foreground">{{ t('inventory.modelLabel') }}:</span> {{ modelDisplay }}
                    </p>

                    <!-- 5. Nopol (only for vehicle category) -->
                    <p v-if="isVehicle" class="font-bold text-foreground">
                      <span class="text-foreground">{{ t('inventory.nopol') }}:</span> {{ effectiveAsset.vehicle_registration || '-' }}
                    </p>

                    <!-- 6. Tanggal Kedaluwarsa Lisensi (only for Software) -->
                    <p v-if="isSoft" class="text-foreground">
                      <span class="text-foreground">{{ t('inventory.licenseExpDate') }}:</span>
                      {{ effectiveAsset.license_exp_date ? formatDate(effectiveAsset.license_exp_date) : t('inventory.perpetual') }}
                    </p>

                    <!-- 7. Pengingat Perpanjangan (only for Software) -->
                    <p v-if="isSoft && effectiveAsset.license_exp_date" class="text-foreground">
                      <span class="text-foreground">{{ t('inventory.renewalReminder') }}:</span>
                      {{ effectiveAsset.renewal_reminder === 0 ? t('inventory.renewalReminderDisabled') : (effectiveAsset.renewal_reminder !== null && effectiveAsset.renewal_reminder !== undefined ? `${effectiveAsset.renewal_reminder} ${t('inventory.renewalReminderSuffix')}` : '-') }}
                    </p>

                    <!-- 8. Status (if assignment or borrowing add a primary new tab icon on the right of the status badge) -->
                    <div class="text-foreground flex items-center gap-1.5 flex-wrap">
                      <span class="text-foreground">{{ t('inventory.status') }}:</span> 
                      <StatusBadge 
                        :active-status="effectiveAsset.active_status"
                        :status="effectiveAsset.status" 
                        :approval-status="effectiveAsset.approval_status"
                        :proposed-status="effectiveAsset.proposed_status" 
                      />
                      <a 
                        v-if="isAssignmentOrBorrowing && assignmentOrBorrowingUrl"
                        :href="assignmentOrBorrowingUrl"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center justify-center text-primary hover:text-primary/80 transition-colors p-0.5 rounded cursor-pointer"
                        :title="t('inventory.openAssignmentOrBorrowing')"
                      >
                        <ExternalLink class="w-4 h-4" />
                      </a>
                    </div>

                    <!-- User (if Borrowed/Assigned) -->
                    <p v-if="isAssignmentOrBorrowing" class="text-foreground">
                      User: <span class="font-semibold">{{ resolvedActiveBorrowing?.user_name || resolvedActiveBorrowing?.employee_name || '-' }}</span>
                    </p>

                    <!-- 9. Kondisi -->
                    <p v-if="!isSoft" class="text-foreground">
                      {{ t('inventory.condition') }}: 
                      <span 
                        :class="[
                          'font-semibold',
                          effectiveAsset.condition === 'bagus' ? 'text-emerald-600' : 'text-rose-600'
                        ]"
                      >
                        {{ getConditionLabel(effectiveAsset.condition) }}
                      </span>
                    </p>

                    <!-- 10. Quality Control -->
                    <p v-if="!isSoft" class="text-foreground">
                      {{ t('inventory.qualityControl') }}: 
                      <span :class="getQcColorClass(effectiveAsset.qc_pass)">
                        {{ formatQcStatus(effectiveAsset.qc_pass, effectiveAsset.last_qc ?? effectiveAsset.lq, t) }}
                      </span>
                    </p>

                    <!-- Admin & DM Notes (kept between Condition/QC and Value for test contracts) -->
                    <p v-if="effectiveAsset.admin_note" class="text-foreground">
                      {{ t('inventory.adminNote') }}: <span class="italic text-muted-foreground font-normal">"{{ effectiveAsset.admin_note }}"</span>
                    </p>
                    <p v-if="effectiveAsset.dm_note" class="text-foreground">
                      {{ t('inventory.dmNote') }}: <span class="italic text-muted-foreground font-normal">"{{ effectiveAsset.dm_note }}"</span>
                    </p>

                    <!-- 11. Lokasi (not "Lokasi Penyimpanan") -->
                    <p v-if="!isSoft" class="text-foreground">
                      {{ t('inventory.location') }}: <span :class="!isAssetLocationActive ? 'text-destructive font-semibold' : ''">{{ formatLocation(effectiveAsset.location, effectiveAsset.floor, effectiveAsset.room) }}</span>
                    </p>

                    <!-- Active Warranty End Date (primary info below location) -->
                    <p v-if="isWarrantyActive(effectiveAsset.warranty_date)" class="text-foreground">
                      {{ t('inventory.warrantyDate') }}: <span :class="getWarrantyColorClass(effectiveAsset.warranty_date)">{{ formatWarrantyDate(effectiveAsset.warranty_date) }}</span>
                    </p>

                    <!-- 12. Umur (calculate from lot's date) -->
                    <p class="text-foreground">
                      {{ t('inventory.age') }}: {{ finalLotAge !== null && finalLotAge !== undefined ? `${finalLotAge} ${t('inventory.yearUnit')}` : '-' }}
                    </p>

                    <!-- Collapsible Toggle: Info Lebih Lanjut (Option B: Static label + GPU-accelerated rotating chevron) -->
                    <div class="pt-1">
                      <button
                        type="button"
                        @click="showMoreInfo = !showMoreInfo"
                        class="text-xs font-semibold text-primary hover:underline flex items-center gap-1 transition-all cursor-pointer focus:outline-none"
                      >
                        <span>{{ t('inventory.moreInfo') }}</span>
                        <ChevronDown 
                          class="w-3.5 h-3.5 transition-transform duration-200 transform" 
                          :class="{ 'rotate-180': showMoreInfo }"
                        />
                      </button>
                    </div>

                    <!-- Collapsible Content with GPU-accelerated animation -->
                    <Transition
                      enter-active-class="transition-all duration-200 ease-out"
                      enter-from-class="opacity-0 -translate-y-1"
                      enter-to-class="opacity-100 translate-y-0"
                      leave-active-class="transition-all duration-150 ease-in"
                      leave-from-class="opacity-100 translate-y-0"
                      leave-to-class="opacity-0 -translate-y-1"
                    >
                      <div v-if="showMoreInfo" class="flex flex-col gap-1.5 pt-0.5">
                        <!-- 13. Nilai -->
                        <p class="text-foreground">
                          {{ t('inventory.value') }}: {{ formatRupiah(effectiveAsset.price) }}
                        </p>

                        <!-- 14. Jenis peminjaman (from "Jenis") -->
                        <p v-if="effectiveAsset.borrowing_type || effectiveAsset.type" class="text-foreground">
                          {{ t('inventory.borrowingType') }}: {{ String(effectiveAsset.borrowing_type || effectiveAsset.type).toUpperCase() }}
                        </p>

                        <!-- 15. Klasifikasi -->
                        <p v-if="effectiveAsset.classification" class="text-foreground">
                          {{ t('inventory.classification') }}: {{ getClassificationLabel(effectiveAsset.classification) }}
                        </p>

                        <!-- Ownership (Kepemilikan) -->
                        <p class="text-foreground">
                          {{ t('inventory.ownership') }}: {{ effectiveAsset.is_non_owned ? t('inventory.managedOnly') : t('inventory.companyOwned') }}
                        </p>

                        <!-- 16. Organizer -->
                        <p class="text-foreground">
                          {{ t('inventory.organizer') }}: {{ finalLotOrganizer || '-' }}
                        </p>

                        <!-- 17. Pembebanan (also shows the project number if project) -->
                        <p class="text-foreground">
                          {{ t('inventory.burden') }}: {{ burdenDisplay }}
                        </p>

                        <!-- Serial Number -->
                        <p class="text-foreground">
                          {{ t('inventory.serialNumber') }}: {{ effectiveAsset.serial_number || '-' }}
                        </p>

                        <!-- Inactive or Null Warranty End Date -->
                        <p v-if="!isWarrantyActive(effectiveAsset.warranty_date)" class="text-foreground">
                          {{ t('inventory.warrantyDate') }}: <span :class="getWarrantyColorClass(effectiveAsset.warranty_date)">{{ formatWarrantyDate(effectiveAsset.warranty_date) }}</span>
                        </p>

                        <!-- 18. Pembaruan Terakhir -->
                        <p class="text-foreground">
                          {{ t('inventory.lastUpdate') }}: {{ effectiveAsset.updated_at || '-' }}
                        </p>
                      </div>
                    </Transition>
                  </div>
                </div>
              </div>

              <!-- ── TAB: EDIT DETAIL ASET ── -->
              <EditAssetForm
                ref="editFormRef"
                v-if="detailActiveTab === 'Edit Detail Aset'"
                :active="props.open && detailActiveTab === 'Edit Detail Aset'"
                :items="effectiveAsset ? [effectiveAsset] : []"
                :lot="resolvedLotForEdit"
                :barang="resolvedBarangForEdit"
                :locations="resolvedLocations"
                :projects="resolvedProjects"
                :users="resolvedUsers"
                @saved="handleEditSaved"
                @submitting="isEditSubmitting = $event"
              />

              <!-- ── TAB: TINDAK LANJUT ASSIGNMENT TAK VALID ── -->
              <InvalidAssignmentFollowUpTab
                ref="followUpTabRef"
                v-if="detailActiveTab === 'Tindak Lanjut'"
                :asset="effectiveAsset"
                :pending-opname="resolvedPendingOpname"
                :locations="resolvedLocations"
                :users="resolvedUsers"
                @saved="handleFollowUpSaved"
                @submitting="isFollowUpSubmitting = $event"
              />

              <!-- ── TAB 2: PERAWATAN KOREKTIF / CORRECTIVE MAINTENANCE ── -->
              <CorrectiveMaintenanceTab
                ref="maintenanceTabRef"
                v-if="detailActiveTab === 'Perawatan'"
                :asset="effectiveAsset"
                :users="resolvedUsers"
                :active-borrowing="resolvedActiveBorrowing"
                @saved="handleMaintenanceSaved"
                @submitting="isMaintenanceSubmitting = $event"
              />

              <!-- ── TAB 2b: RIWAYAT PERAWATAN KOREKTIF / CORRECTIVE HISTORY ── -->
              <CorrectiveMaintenanceHistoryTab
                v-if="detailActiveTab === 'Riwayat Perawatan'"
                :asset="effectiveAsset"
                :refresh-key="maintenanceRefreshKey"
              />

              <!-- ── TAB 2c: PREVENTIVE MAINTENANCE ── -->
              <AssetPreventiveMaintenanceTab
                v-if="detailActiveTab === 'Preventive Maintenance'"
                :asset="effectiveAsset"
                @schedules-updated="(hasActive) => {
                  fetchedAssetPatch = { ...(fetchedAssetPatch || {}), has_preventive_maintenance_schedules: hasActive };
                  if (props.asset) props.asset.has_preventive_maintenance_schedules = hasActive;
                }"
              />

              <!-- ── TAB 3: JEJAK AUDIT ── -->
              <AssetLifecycleTab 
                v-if="detailActiveTab === 'Asset Lifecycle'"
                :lifecycles="effectiveLifecycles" 
              />
            </div>

            <!-- Modal Footer -->
            <div 
              class="py-3 px-4 border-t border-border flex items-center shrink-0 bg-muted/10"
              :class="(detailActiveTab === 'Edit Detail Aset' || detailActiveTab === 'Perawatan' || detailActiveTab === 'Tindak Lanjut') ? 'justify-between' : 'justify-end gap-3'"
            >
              <!-- Left side required marker on Edit / Perawatan / Tindak Lanjut tab -->
              <p v-if="detailActiveTab === 'Edit Detail Aset' || detailActiveTab === 'Perawatan' || detailActiveTab === 'Tindak Lanjut'" class="text-sm text-rose-500 italic font-medium">
                {{ t('inventory.requiredMarker') }}
              </p>

              <!-- Edit Detail Aset Tab Footer Buttons -->
              <div v-if="detailActiveTab === 'Edit Detail Aset'" class="flex items-center gap-3">
                <Button
                  type="button"
                  @click="emit('update:open', false)"
                  :disabled="isEditSubmitting"
                  variant="white"
                  size="xl"
                >
                  {{ t('common.cancel') }}
                </Button>
                <Button
                  type="button"
                  @click="triggerEditSubmit"
                  :disabled="isEditSubmitting"
                  variant="primary"
                  size="xl"
                  class="relative inline-flex items-center gap-2"
                >
                  <Loader2 v-if="isEditSubmitting" class="h-5 w-5 animate-spin" />
                  <span :class="{ 'opacity-0': isEditSubmitting }">
                    {{ t('inventory.saveChanges') }}
                  </span>
                </Button>
              </div>

              <!-- Tindak Lanjut Tab Footer Buttons -->
              <div v-else-if="detailActiveTab === 'Tindak Lanjut'" class="flex items-center gap-3">
                <Button
                  type="button"
                  @click="emit('update:open', false)"
                  :disabled="isFollowUpSubmitting"
                  variant="white"
                  size="xl"
                >
                  {{ t('common.cancel') }}
                </Button>
                <Button
                  type="button"
                  @click="triggerFollowUpSubmit"
                  :disabled="isFollowUpSubmitting"
                  variant="primary"
                  size="xl"
                  class="relative inline-flex items-center gap-2"
                >
                  <Loader2 v-if="isFollowUpSubmitting" class="h-5 w-5 animate-spin" />
                  <span :class="{ 'opacity-0': isFollowUpSubmitting }">
                    {{ t('inventory.opname.saveFollowUp') }}
                  </span>
                </Button>
              </div>

              <!-- Perawatan Tab Footer Buttons -->
              <div v-else-if="detailActiveTab === 'Perawatan'" class="flex items-center gap-3">
                <Button 
                  type="button"
                  @click="emit('update:open', false)"
                  :disabled="isMaintenanceSubmitting"
                  variant="white"
                  size="xl"
                >
                  {{ t('common.cancel') }}
                </Button>
                <Button 
                  type="button"
                  @click="triggerMaintenanceSubmit"
                  :disabled="isMaintenanceSubmitting"
                  variant="primary"
                  size="xl"
                  class="relative inline-flex items-center gap-2"
                >
                  <Loader2 v-if="isMaintenanceSubmitting" class="h-5 w-5 animate-spin" />
                  <span :class="{ 'opacity-0': isMaintenanceSubmitting }">
                    {{ t('inventory.saveMaintenance') }}
                  </span>
                </Button>
              </div>

              <!-- Other Tabs Footer Buttons -->
              <template v-else>
                <template v-if="detailActiveTab === 'Detail Aset'">
                <Button 
                  v-if="can('inventory.view') && effectiveAsset && !isSoft"
                  as="a"
                  :href="`/smart/stock-management/assets/${effectiveAsset.id}/qr-code`" 
                  download 
                  target="_blank"
                  variant="warning"
                  size="lg"
                  class="inline-flex items-center gap-2"
                >
                  <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                  </svg>
                  {{ t('inventory.downloadQr') }}
                </Button>

                <Button 
                  v-if="effectiveAsset && effectiveAsset.memo_url"
                  @click="openMemoFile(effectiveAsset.memo_url)"
                  variant="warning"
                  size="lg"
                  class="inline-flex items-center gap-2"
                >
                  <FileText class="w-4 h-4" />
                  {{ t('inventory.openMemo') }}
                </Button>

                <Button 
                  v-if="effectiveAsset && effectiveAsset.lost_doc_url && (effectiveAsset.proposed_status === 'hilang' || effectiveAsset.condition === 'hilang')"
                  @click="openMemoFile(effectiveAsset.lost_doc_url)"
                  variant="warning"
                  size="lg"
                  class="inline-flex items-center gap-2"
                >
                  <FileText class="w-4 h-4" />
                  {{ t('inventory.openLostDoc') }}
                </Button>

                <!-- Hidden BoD/BoC File Inputs -->
                <input 
                  ref="fileInputRef"
                  type="file"
                  class="hidden"
                  accept=".pdf,.jpg,.jpeg,.png,.webp"
                  @change="handleBodBocUpload"
                />
                <input 
                  ref="disapprovalFileInputRef"
                  type="file"
                  class="hidden"
                  accept=".pdf,.jpg,.jpeg,.png,.webp"
                  @change="handleBodBocDisapprovalUpload"
                />

                <!-- BoD/BoC Approval Document Button -->
                <Button 
                  v-if="effectiveAsset && effectiveAsset.bod_boc_approval_url"
                  @click="openMemoFile(effectiveAsset.bod_boc_approval_url)"
                  variant="success"
                  size="lg"
                  class="inline-flex items-center gap-2"
                >
                  <FileText class="w-4 h-4" />
                  {{ t('inventory.openBodBocDoc') }}
                </Button>

                <Button 
                  v-if="(can('inventory.status_approval.request') || can('inventory.manage')) && effectiveAsset && hasAssetStatus(effectiveAsset.status, 'pending_bod_boc', effectiveAsset.approval_status)"
                  @click="triggerBodBocUpload"
                  :disabled="isUploading"
                  variant="success"
                  size="lg"
                  class="inline-flex items-center gap-2"
                >
                  <Upload class="w-4 h-4" />
                  {{ isUploading ? t('inventory.uploading') : t('inventory.uploadBodBocDoc') }}
                </Button>

                <!-- BoD/BoC Disapproval Document Button -->
                <Button 
                  v-if="effectiveAsset && effectiveAsset.bod_boc_disapproval_url"
                  @click="openMemoFile(effectiveAsset.bod_boc_disapproval_url)"
                  variant="destructive"
                  size="lg"
                  class="inline-flex items-center gap-2"
                >
                  <FileText class="w-4 h-4" />
                  {{ t('inventory.openBodBocDisapprovalDoc') }}
                </Button>

                <Button 
                  v-if="(can('inventory.status_approval.request') || can('inventory.manage')) && effectiveAsset && hasAssetStatus(effectiveAsset.status, 'pending_bod_boc', effectiveAsset.approval_status)"
                  @click="triggerBodBocDisapprovalUpload"
                  :disabled="isUploading"
                  variant="destructive"
                  size="lg"
                  class="inline-flex items-center gap-2"
                >
                  <Upload class="w-4 h-4" />
                  {{ isUploading ? t('inventory.uploading') : t('inventory.uploadBodBocDisapprovalDoc') }}
                </Button>
              </template>

              <Button 
                @click="emit('update:open', false)"
                variant="white"
                size="lg"
              >
                {{ t('common.back') }}
              </Button>
              </template>
            </div>
          </div>
        </Transition>
      </div>
    </Transition>
  </Teleport>
</template>
