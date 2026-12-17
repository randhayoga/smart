<script setup lang="ts">
/**
 * Create Asset Modal component for registering new asset units (single or bulk batch creation) with photo compression.
 */
import { ref, watch, computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { useModalLock } from '@/composables/useModalLock';
import { useForm } from '@inertiajs/vue3';
import { toast } from 'vue-sonner';
import { X, ChevronDown, Loader2, Trash2 } from 'lucide-vue-next';
import { Button } from '@/Components/ui/button';
import {
  DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger,
} from '@/Components/ui/dropdown-menu';
import Combobox from '@/Components/Combobox.vue';
import LocationCombobox from '@/Components/LocationCombobox.vue';
import CurrencyInput from '@/Components/CurrencyInput.vue';
import { Checkbox } from '@/Components/ui/checkbox';
import { Field, FieldLabel, FieldContent, FieldError } from '@/Components/ui/field';
import { compressImageIfNeeded } from '@/utils/imageCompressor';

interface Props {
  open: boolean;
  lot: any;
  units: any[];
  barang: any;
  locations: any[];
  floors?: any[];
  rooms?: any[];
  projects?: { id?: number; id_project?: number; no_project: string; project_name: string; client_id?: string }[];
}

const props = defineProps<Props>();
const emit = defineEmits<{
  (e: 'update:open', value: boolean): void;
  (e: 'success'): void;
}>();

const { t } = useI18n();

useModalLock(computed(() => props.open));

const isVehicle = computed(() => {
  return props.barang?.category_code === 'KEND' ||
    props.barang?.category === 'Kendaraan' ||
    props.barang?.category === 'KEND' ||
    props.lot?.barang_category_code === 'KEND';
});

const isComp = computed(() => {
  return props.barang?.category_code === 'COMP' ||
    props.barang?.category === 'Computer' ||
    props.barang?.category === 'COMP' ||
    props.lot?.barang_category_code === 'COMP';
});

const isSoft = computed(() => {
  return props.barang?.category_code === 'SOFT' ||
    props.barang?.category === 'Software' ||
    props.barang?.category === 'SOFT' ||
    props.lot?.barang_category_code === 'SOFT' ||
    props.lot?.model_category_code === 'SOFT';
});

const projectOptions = computed(() => {
  return (props.projects || [])
    .filter(p => Boolean(p.no_project?.trim() && p.project_name?.trim()))
    .map(p => ({
      id: (p.id ?? p.id_project) as number,
      name: `[${p.no_project}] ${p.project_name}`,
    }));
});

const getConditionLabel = (c: string) => {
  if (!c) return t('inventory.selectCondition');
  const map: Record<string, string> = {
    'bagus': t('inventory.conditionGood'),
    'rusak': t('inventory.conditionDamaged'),
  };
  return map[c] || c;
};

const getClassificationLabel = (c: string) => {
  if (!c) return '';
  if (c === 'aset') return t('inventory.classificationAsset');
  if (c === 'inventaris') return t('inventory.classificationInventory');
  return c;
};

const form = useForm({
  _method: 'POST',
  lot_id: props.lot?.id,
  location_id: '' as string | number,
  status: 'belum_diverifikasi',
  condition: '',
  qc_pass: null as boolean | null,
  type: '',
  classification: '',
  is_non_owned: false,
  burden: 'corporate' as 'corporate' | 'project',
  project_id: '' as string | number,
  price: '' as string | number,
  specification: '',
  image_url: null as File | null,
  image_url_name: '',
  is_bulk: false,
  bulk_quantity: '' as string | number,
  vehicle_registration: '',
  serial_number: '',
  warranty_date: null as string | null,
  license_exp_date: null as string | null,
  renewal_reminder: null as number | string | null,
  license_type: 'Subscription' as 'Subscription' | 'Perpetual',
});

const licenseType = computed({
  get: () => form.license_type || (form.license_exp_date ? 'Subscription' : 'Subscription'),
  set: (val: 'Subscription' | 'Perpetual') => {
    form.license_type = val;
    if (val === 'Perpetual') {
      form.license_exp_date = null;
      form.renewal_reminder = null;
      errors.value.license_exp_date = '';
    }
  }
});

const errors = ref({
  specification: '',
  location_id: '',
  condition: '',
  qc_pass: '',
  type: '',
  price: '',
  classification: '',
  burden: '',
  project_id: '',
  image_url: '',
  vehicle_registration: '',
  bulk_quantity: '',
  license_exp_date: '',
  renewal_reminder: '',
  serial_number: '',
  warranty_date: '',
});

const resetErrors = () => {
  errors.value = {
    specification: '',
    location_id: '',
    condition: '',
    qc_pass: '',
    type: '',
    price: '',
    classification: '',
    burden: '',
    project_id: '',
    image_url: '',
    vehicle_registration: '',
    bulk_quantity: '',
    license_exp_date: '',
    renewal_reminder: '',
    serial_number: '',
    warranty_date: '',
  };
};

// Reactive error clearing
watch(() => form.specification, v => { if (v && errors.value.specification) errors.value.specification = ''; });
watch(() => form.location_id, v => { if (v && errors.value.location_id) errors.value.location_id = ''; });
watch(() => form.condition, v => { if (v && errors.value.condition) errors.value.condition = ''; });
watch(() => form.qc_pass, v => { if (v !== null && errors.value.qc_pass) errors.value.qc_pass = ''; });
watch(() => form.type, v => { if (v && errors.value.type) errors.value.type = ''; });
watch(() => form.classification, v => { if (v && errors.value.classification) errors.value.classification = ''; });
watch(() => form.burden, v => {
  if (v && errors.value.burden) errors.value.burden = '';
  if (v !== 'project') {
    form.project_id = '';
    errors.value.project_id = '';
  }
});
watch(() => form.project_id, v => { if (v && errors.value.project_id) errors.value.project_id = ''; });
watch(() => form.image_url, v => { if (v && errors.value.image_url) errors.value.image_url = ''; });
watch(() => form.image_url_name, v => { if (v && errors.value.image_url) errors.value.image_url = ''; });
watch(() => form.vehicle_registration, v => { if (v && errors.value.vehicle_registration) errors.value.vehicle_registration = ''; });
watch(() => form.bulk_quantity, v => { if (v !== '' && errors.value.bulk_quantity) errors.value.bulk_quantity = ''; });

const isBulkMultiple = computed(() => form.is_bulk && Number(form.bulk_quantity) > 1);
watch(isBulkMultiple, (multiple) => {
  if (multiple) {
    form.serial_number = '';
    errors.value.serial_number = '';
  }
});

const onSelectBurden = (burden: 'corporate' | 'project') => {
  form.burden = burden;
  if (burden !== 'project') {
    form.project_id = '';
    errors.value.project_id = '';
  }
};

// Init form when modal opens
watch(() => props.open, (val) => {
  if (!val) return;
  form.reset();
  form.clearErrors();
  resetErrors();
  form.lot_id = props.lot?.id;
  form.status = 'belum_diverifikasi';
  form.condition = '';
  form.qc_pass = null;
  form.type = '';
  form.classification = '';
  form.is_non_owned = false;
  form.burden = 'corporate';
  form.project_id = '';
  form.specification = '';
  form.image_url = null;
  form.image_url_name = '';
  form.license_exp_date = null;
  form.renewal_reminder = null;
  form.serial_number = '';
  form.warranty_date = null;
  form.license_type = 'Subscription';
});

const closeModal = () => { emit('update:open', false); };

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
    form.image_url = file;
    form.image_url_name = file.name;
  } catch (err) {
    console.error('Gagal memproses gambar:', err);
    toast.error(t('inventory.failedProcessImage'));
  } finally {
    target.value = '';
  }
};

const triggerFileInput = () => {
  const input = document.getElementById('create-asset-photo-upload') as HTMLInputElement;
  input?.click();
};

const viewImageInNewTab = () => {
  if (form.image_url) {
    window.open(URL.createObjectURL(form.image_url), '_blank');
  }
};

const hasImage = computed(() => Boolean(form.image_url || form.image_url_name));

const handleDeletePhoto = () => {
  form.image_url = null;
  form.image_url_name = '';
  const input = document.getElementById('create-asset-photo-upload') as HTMLInputElement;
  if (input) input.value = '';
};

const parseCurrencyToNumber = (val: string | number) => {
  if (typeof val === 'number') return val;
  if (!val) return 0;
  let clean = val.toString().trim();
  if (clean.includes('.') && clean.includes(',')) {
    if (clean.lastIndexOf('.') > clean.lastIndexOf(',')) {
      clean = clean.replace(/,/g, '');
    } else {
      clean = clean.replace(/\./g, '').replace(/,/g, '.');
    }
  } else if (clean.includes(',')) {
    const parts = clean.split(',');
    if (parts[parts.length - 1].length === 3) {
      clean = clean.replace(/,/g, '');
    } else {
      clean = clean.replace(/,/g, '.');
    }
  }
  const parsed = parseFloat(clean);
  return isNaN(parsed) ? 0 : parsed;
};

const handleSubmit = () => {
  if (form.processing) return;
  resetErrors();

  let isValid = true;
  if (isComp.value && !form.specification?.trim()) { errors.value.specification = t('inventory.specificationRequired'); isValid = false; }
  if (!form.type) { errors.value.type = t('inventory.typeRequired'); isValid = false; }
  if (!isSoft.value) {
    if (!form.condition) { errors.value.condition = t('inventory.conditionRequired'); isValid = false; }
    if (form.qc_pass === null) { errors.value.qc_pass = t('inventory.qcRequired'); isValid = false; }
  } else {
    form.condition = '';
    form.qc_pass = null;
    form.location_id = '';
  }
  if (!form.classification) { errors.value.classification = t('inventory.classificationRequired'); isValid = false; }
  if (!form.burden) { errors.value.burden = t('inventory.burdenRequired'); isValid = false; }
  if (form.burden === 'project' && !form.project_id) { errors.value.project_id = t('inventory.projectRequired'); isValid = false; }
  if (isVehicle.value && !form.vehicle_registration) { errors.value.vehicle_registration = t('inventory.nopolRequired'); isValid = false; }
  if (form.is_bulk && (form.bulk_quantity === '' || form.bulk_quantity === null)) { errors.value.bulk_quantity = t('inventory.assetCountRequired'); isValid = false; }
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

  form.transform((data) => {
    const fd: any = {
      _method: 'POST',
      lot_id: data.lot_id,
      location_id: isSoft.value ? null : (data.location_id || null),
      status: data.status,
      condition: isSoft.value ? null : data.condition,
      qc_pass: isSoft.value ? null : data.qc_pass,
      type: data.type,
      borrowing_type: data.type,
      classification: data.classification,
      is_non_owned: Boolean(data.is_non_owned),
      burden: data.burden,
      project_id: data.burden === 'project' ? data.project_id : null,
      price: data.price !== '' && data.price !== null ? parseCurrencyToNumber(data.price) : null,
      serial_number: isBulkMultiple.value ? null : (data.serial_number || null),
      warranty_date: data.warranty_date || null,
    };
    if (isVehicle.value) fd.vehicle_registration = data.vehicle_registration;
    fd.specification = data.specification || null;
    if (isSoft.value) {
      fd.license_exp_date = data.license_type === 'Subscription' ? data.license_exp_date : null;
      fd.renewal_reminder = data.license_type === 'Subscription' ? (data.renewal_reminder !== null && data.renewal_reminder !== '' ? Number(data.renewal_reminder) : null) : null;
    }
    if (data.image_url) fd.image_url = data.image_url;
    if (data.is_bulk) {
      fd.is_bulk = data.is_bulk;
      fd.bulk_quantity = data.bulk_quantity;
    }
    return fd;
  });

  const url = form.is_bulk ? '/smart/stock-management/assets/bulk' : '/smart/stock-management/assets';
  form.post(url, {
    forceFormData: true,
    preserveScroll: true,
    onSuccess: () => {
      closeModal();
      emit('success');
    },
    onError: (errs) => {
      console.error('Validation errors:', errs);
      toast.error(t('common.modals.formInvalid'));
    },
  });
};
</script>

<template>
  <Teleport to="body">
    <Transition
      enter-active-class="ease-out duration-300"
      enter-from-class="opacity-0"
      enter-to-class="opacity-100"
      leave-active-class="ease-in duration-200"
      leave-from-class="opacity-100"
      leave-to-class="opacity-0"
    >
      <div v-if="open" @click="closeModal" class="fixed inset-0 z-[100] flex items-center justify-center bg-black/40 backdrop-blur-sm p-4 overscroll-contain">
        <Transition enter-active-class="ease-out duration-200" enter-from-class="opacity-0 scale-95" enter-to-class="opacity-100 scale-100" leave-active-class="ease-in duration-150" leave-from-class="opacity-100 scale-100" leave-to-class="opacity-0 scale-95">
          <div v-if="open" class="bg-card w-full max-w-[1100px] rounded-[14px] shadow-2xl overflow-hidden flex flex-col max-h-[90vh]" @click.stop>
            <!-- Header -->
            <div class="flex items-center justify-between pt-3 pb-2 px-6 border-b border-border">
              <h3 class="text-lg font-bold text-foreground">{{ t('inventory.createNewAsset') }}</h3>
              <button @click="closeModal" :disabled="form.processing" class="p-2 hover:bg-muted rounded-full transition-colors cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">
                <X class="w-5 h-5 text-muted-foreground" />
              </button>
            </div>

            <!-- Body -->
            <div class="p-6 overflow-y-auto max-h-[70vh] overscroll-contain">
              <div class="grid grid-cols-1 md:grid-cols-2 gap-x-12 gap-y-6">
                <!-- Left Column: Form Fields -->
                <div class="space-y-6">
                  <!-- Specification (Required for COMP, optional for other non-consumables) -->
                  <Field :data-invalid="!!errors.specification || undefined">
                    <FieldLabel for="create-unit-specification">
                      <span>{{ t('inventory.specification') }}<span v-if="isComp" class="text-rose-500">*</span></span>
                    </FieldLabel>
                    <FieldContent>
                      <textarea
                        id="create-unit-specification"
                        name="specification"
                        v-model="form.specification"
                        rows="3"
                        maxlength="255"
                        :placeholder="t('inventory.specificationPlaceholder')"
                        class="w-full px-4 py-2 border rounded-[14px] bg-background focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-colors text-sm resize-none"
                        :class="[errors.specification ? 'border-destructive focus:ring-destructive/20 focus:border-destructive' : 'border-input']"
                      />
                    </FieldContent>
                    <FieldError v-if="errors.specification">{{ errors.specification }}</FieldError>
                  </Field>

                  <!-- Borrowing Type (LT, ST) -->
                  <Field :data-invalid="!!errors.type || undefined">
                    <FieldLabel>
                      <span>{{ t('inventory.borrowingType') }}<span class="text-rose-500">*</span></span>
                    </FieldLabel>
                    <FieldContent>
                      <DropdownMenu>
                        <DropdownMenuTrigger asChild>
                          <Button variant="outline" :class="['w-full justify-between rounded-[14px] font-normal h-10 px-4', !form.type ? 'text-muted-foreground' : 'text-foreground', errors.type ? 'border-destructive' : '']">
                            {{ form.type ? form.type.toUpperCase() : t('inventory.selectBorrowingType') }}
                            <ChevronDown class="w-4 h-4 opacity-50" />
                          </Button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="start" class="w-(--reka-dropdown-menu-trigger-width) min-w-(--reka-dropdown-menu-trigger-width) rounded-[14px] z-[1001]">
                          <DropdownMenuItem @select="form.type = 'lt'">LT</DropdownMenuItem>
                          <DropdownMenuItem @select="form.type = 'st'">ST</DropdownMenuItem>
                        </DropdownMenuContent>
                      </DropdownMenu>
                    </FieldContent>
                    <FieldError v-if="errors.type">{{ errors.type }}</FieldError>
                  </Field>

                  <!-- Condition (bagus, rusak) -->
                  <Field v-if="!isSoft" :data-invalid="!!errors.condition || undefined">
                    <FieldLabel>
                      <span>{{ t('inventory.condition') }}<span class="text-rose-500">*</span></span>
                    </FieldLabel>
                    <FieldContent>
                      <DropdownMenu>
                        <DropdownMenuTrigger asChild>
                          <Button variant="outline" :class="['w-full justify-between rounded-[14px] font-normal h-10 px-4', !form.condition ? 'text-muted-foreground' : 'text-foreground', errors.condition ? 'border-destructive' : '']">
                            {{ getConditionLabel(form.condition) }}
                            <ChevronDown class="w-4 h-4 opacity-50" />
                          </Button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="start" class="w-(--reka-dropdown-menu-trigger-width) min-w-(--reka-dropdown-menu-trigger-width) rounded-[14px] z-[1001]">
                          <DropdownMenuItem @select="form.condition = 'bagus'">{{ t('inventory.conditionGood') }}</DropdownMenuItem>
                          <DropdownMenuItem @select="form.condition = 'rusak'">{{ t('inventory.conditionDamaged') }}</DropdownMenuItem>
                        </DropdownMenuContent>
                      </DropdownMenu>
                    </FieldContent>
                    <FieldError v-if="errors.condition">{{ errors.condition }}</FieldError>
                  </Field>

                  <!-- Quality Control -->
                  <Field v-if="!isSoft" :data-invalid="!!errors.qc_pass || undefined">
                    <FieldLabel>
                      <span>{{ t('inventory.qualityControl') }}<span class="text-rose-500">*</span></span>
                    </FieldLabel>
                    <FieldContent>
                      <DropdownMenu>
                        <DropdownMenuTrigger asChild>
                          <Button variant="outline" :class="['w-full justify-between rounded-[14px] font-normal h-10 px-4', form.qc_pass === null ? 'text-muted-foreground' : (form.qc_pass ? 'text-emerald-600 dark:text-emerald-500 font-semibold' : 'text-rose-600 dark:text-rose-500 font-semibold'), errors.qc_pass ? 'border-destructive' : '']">
                            {{ form.qc_pass === null ? t('inventory.selectQualityControl') : (form.qc_pass ? t('inventory.qcPass') : t('inventory.qcFail')) }}
                            <ChevronDown class="w-4 h-4 opacity-50" />
                          </Button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="start" class="w-(--reka-dropdown-menu-trigger-width) min-w-(--reka-dropdown-menu-trigger-width) rounded-[14px] z-[1001]">
                          <DropdownMenuItem class="text-emerald-600 dark:text-emerald-500 font-semibold" @select="form.qc_pass = true">{{ t('inventory.qcPass') }}</DropdownMenuItem>
                          <DropdownMenuItem class="text-rose-600 dark:text-rose-500 font-semibold" @select="form.qc_pass = false">{{ t('inventory.qcFail') }}</DropdownMenuItem>
                        </DropdownMenuContent>
                      </DropdownMenu>
                    </FieldContent>
                    <FieldError v-if="errors.qc_pass">{{ errors.qc_pass }}</FieldError>
                  </Field>

                  <!-- Software License Expiration Date (with integrated License Type Dropdown) -->
                  <Field v-if="isSoft" :data-invalid="!!errors.license_exp_date || undefined">
                    <FieldLabel for="create-asset-exp-date">
                      <span>
                        {{ t('inventory.licenseExpDate') }}
                        <span v-if="licenseType === 'Subscription'" class="text-rose-500">*</span>
                      </span>
                    </FieldLabel>
                    <FieldContent>
                      <div class="flex items-center gap-2">
                        <DropdownMenu>
                          <DropdownMenuTrigger asChild>
                            <Button
                              variant="outline"
                              class="w-36 shrink-0 justify-between rounded-[14px] font-normal h-10 px-3 text-sm"
                            >
                              {{ licenseType === 'Subscription' ? t('inventory.subscription') : t('inventory.perpetual') }}
                              <ChevronDown class="w-4 h-4 opacity-50 ml-1 shrink-0" />
                            </Button>
                          </DropdownMenuTrigger>
                          <DropdownMenuContent align="start" class="w-36 rounded-[14px] z-[1001]">
                            <DropdownMenuItem @select="licenseType = 'Subscription'">
                              {{ t('inventory.subscription') }}
                            </DropdownMenuItem>
                            <DropdownMenuItem @select="licenseType = 'Perpetual'">
                              {{ t('inventory.perpetual') }}
                            </DropdownMenuItem>
                          </DropdownMenuContent>
                        </DropdownMenu>

                        <input
                          id="create-asset-exp-date"
                          type="date"
                          v-model="form.license_exp_date"
                          :disabled="licenseType === 'Perpetual'"
                          class="w-full px-4 py-2 border rounded-[14px] bg-background focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-colors h-10 text-sm disabled:opacity-50 disabled:cursor-not-allowed disabled:bg-muted/30"
                          :class="[errors.license_exp_date ? 'border-destructive focus:ring-destructive/20 focus:border-destructive' : 'border-input']"
                        />
                      </div>
                    </FieldContent>
                    <FieldError v-if="errors.license_exp_date">{{ errors.license_exp_date }}</FieldError>
                  </Field>

                  <!-- Renewal Reminder (Software only, disabled and erased if Perpetual) -->
                  <Field v-if="isSoft" :data-invalid="!!errors.renewal_reminder || undefined">
                    <FieldLabel for="create-asset-renewal-reminder">
                      <span>{{ t('inventory.renewalReminder') }}</span>
                    </FieldLabel>
                    <FieldContent>
                      <div class="space-y-1">
                        <div
                          class="flex rounded-[14px] border bg-background focus-within:ring-2 transition-colors h-10 overflow-hidden"
                          :class="[
                            errors.renewal_reminder
                              ? 'border-destructive focus-within:ring-destructive/20 focus-within:border-destructive'
                              : 'border-input focus-within:ring-primary/20 focus-within:border-primary',
                            licenseType === 'Perpetual' ? 'opacity-50 cursor-not-allowed bg-muted/20' : '',
                          ]"
                        >
                          <input
                            id="create-asset-renewal-reminder"
                            type="number"
                            min="0"
                            v-model.number="form.renewal_reminder"
                            :disabled="licenseType === 'Perpetual'"
                            :placeholder="licenseType === 'Perpetual' ? t('inventory.renewalReminderDisabledPerpetual') : t('inventory.renewalReminderPlaceholder')"
                            class="flex-1 min-w-0 px-4 py-2 text-sm bg-transparent border-0 focus:outline-none focus:ring-0 transition-colors h-full disabled:cursor-not-allowed"
                          />
                          <span
                            class="inline-flex items-center px-3 bg-muted/10 text-muted-foreground text-sm border-l border-input select-none font-medium shrink-0"
                          >
                            {{ t('inventory.renewalReminderSuffix') }}
                          </span>
                        </div>
                        <p class="text-[10px] text-muted-foreground ml-1">{{ t('inventory.renewalReminderHint') }}</p>
                      </div>
                    </FieldContent>
                    <FieldError v-if="errors.renewal_reminder">{{ errors.renewal_reminder }}</FieldError>
                  </Field>

                  <!-- Serial Number (Single asset creation only) -->
                  <Field v-if="!isBulkMultiple" :data-invalid="!!errors.serial_number || undefined">
                    <FieldLabel for="create-asset-serial-number">
                      <span>{{ t('inventory.serialNumber') }}</span>
                    </FieldLabel>
                    <FieldContent>
                      <input
                        id="create-asset-serial-number"
                        type="text"
                        v-model="form.serial_number"
                        :placeholder="t('inventory.serialNumberPlaceholder')"
                        class="w-full px-4 py-2 text-sm border rounded-[14px] bg-background focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-colors h-10"
                        :class="[errors.serial_number ? 'border-destructive' : 'border-input']"
                      />
                    </FieldContent>
                    <FieldError v-if="errors.serial_number">{{ errors.serial_number }}</FieldError>
                  </Field>

                  <!-- Warranty End Date -->
                  <Field :data-invalid="!!errors.warranty_date || undefined">
                    <FieldLabel for="create-asset-warranty-date">
                      <span>{{ t('inventory.warrantyDate') }}</span>
                    </FieldLabel>
                    <FieldContent>
                      <input
                        id="create-asset-warranty-date"
                        type="date"
                        v-model="form.warranty_date"
                        class="w-full px-4 py-2 border rounded-[14px] bg-background focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-colors h-10 text-sm"
                        :class="[errors.warranty_date ? 'border-destructive focus:ring-destructive/20 focus:border-destructive' : 'border-input']"
                      />
                    </FieldContent>
                    <FieldError v-if="errors.warranty_date">{{ errors.warranty_date }}</FieldError>
                  </Field>

                  <!-- Bulk Creation (Only when not vehicle category) -->
                  <Field v-if="!isVehicle" :data-invalid="!!errors.bulk_quantity || undefined">
                    <FieldContent>
                      <div class="flex items-center gap-2 w-full pt-2">
                        <Checkbox id="auto-create-checkbox" v-model="form.is_bulk" />
                        <label for="auto-create-checkbox" class="cursor-pointer select-none text-sm font-medium text-foreground">
                          {{ t('inventory.autoCreateLabelPrefix') }}
                        </label>
                        <input type="number" v-model="form.bulk_quantity" placeholder="..." min="1" :disabled="!form.is_bulk"
                          class="w-16 px-2 py-1 text-sm border rounded-[10px] bg-background focus:outline-none focus:ring-2 transition-colors h-8 disabled:opacity-50 disabled:cursor-not-allowed mx-1"
                          :class="[errors.bulk_quantity ? 'border-destructive' : 'border-input']"
                        />
                        <span class="text-sm font-medium text-foreground">{{ t('inventory.autoCreateLabelSuffix') }}</span>
                      </div>
                    </FieldContent>
                    <FieldError v-if="errors.bulk_quantity" class="pl-6">{{ errors.bulk_quantity }}</FieldError>
                  </Field>
                </div>

                <!-- Right Column -->
                <div class="space-y-6">
                  <!-- Location -->
                  <Field v-if="!isSoft" :data-invalid="!!errors.location_id || undefined">
                    <FieldLabel>
                      <span>{{ t('inventory.location') }}</span>
                    </FieldLabel>
                    <FieldContent>
                      <LocationCombobox
                        v-model="form.location_id"
                        :locations="locations"
                        :placeholder="t('inventory.selectLocation')"
                        :error="!!errors.location_id"
                        :active-only="true"
                        :default-label="t('inventory.selectLocation')"
                      />
                    </FieldContent>
                    <FieldError v-if="errors.location_id">{{ errors.location_id }}</FieldError>
                  </Field>

                  <!-- Price -->
                  <Field :data-invalid="!!errors.price || undefined">
                    <FieldLabel for="create-asset-price">
                      <span>{{ t('inventory.price') }}</span>
                    </FieldLabel>
                    <FieldContent>
                      <CurrencyInput
                        id="create-asset-price"
                        v-model="form.price"
                        :error="!!errors.price"
                        placeholder="0"
                      />
                    </FieldContent>
                    <FieldError v-if="errors.price">{{ errors.price }}</FieldError>
                  </Field>

                  <!-- Classification -->
                  <Field :data-invalid="!!errors.classification || undefined">
                    <FieldLabel>
                      <span>{{ t('inventory.classification') }}<span class="text-rose-500">*</span></span>
                    </FieldLabel>
                    <FieldContent>
                      <DropdownMenu>
                        <DropdownMenuTrigger asChild>
                          <Button variant="outline" :class="['w-full justify-between rounded-[14px] font-normal h-10 px-4', !form.classification ? 'text-muted-foreground' : 'text-foreground', errors.classification ? 'border-destructive' : '']">
                            {{ getClassificationLabel(form.classification) || t('inventory.selectClassification') }}
                            <ChevronDown class="w-4 h-4 opacity-50" />
                          </Button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="start" class="w-(--reka-dropdown-menu-trigger-width) min-w-(--reka-dropdown-menu-trigger-width) rounded-[14px] z-[1001]">
                          <DropdownMenuItem @select="form.classification = 'aset'">{{ t('inventory.classificationAsset') }}</DropdownMenuItem>
                          <DropdownMenuItem @select="form.classification = 'inventaris'">{{ t('inventory.classificationInventory') }}</DropdownMenuItem>
                        </DropdownMenuContent>
                      </DropdownMenu>
                    </FieldContent>
                    <FieldError v-if="errors.classification">{{ errors.classification }}</FieldError>
                  </Field>

                  <!-- Ownership (Kepemilikan) -->
                  <Field>
                    <FieldLabel>
                      <span>{{ t('inventory.ownership') }}<span class="text-rose-500">*</span></span>
                    </FieldLabel>
                    <FieldContent>
                      <DropdownMenu>
                        <DropdownMenuTrigger asChild>
                          <Button variant="outline" class="w-full justify-between rounded-[14px] font-normal h-10 px-4 text-foreground">
                            {{ form.is_non_owned ? t('inventory.managedOnly') : t('inventory.companyOwned') }}
                            <ChevronDown class="w-4 h-4 opacity-50" />
                          </Button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="start" class="w-(--reka-dropdown-menu-trigger-width) min-w-(--reka-dropdown-menu-trigger-width) rounded-[14px] z-[1001]">
                          <DropdownMenuItem @select="form.is_non_owned = false">{{ t('inventory.companyOwned') }}</DropdownMenuItem>
                          <DropdownMenuItem @select="form.is_non_owned = true">{{ t('inventory.managedOnly') }}</DropdownMenuItem>
                        </DropdownMenuContent>
                      </DropdownMenu>
                    </FieldContent>
                  </Field>

                  <!-- Burden -->
                  <Field :data-invalid="!!errors.burden || undefined">
                    <FieldLabel>
                      <span>{{ t('inventory.burden') }}<span class="text-rose-500">*</span></span>
                    </FieldLabel>
                    <FieldContent>
                      <DropdownMenu>
                        <DropdownMenuTrigger asChild>
                          <Button
                            variant="outline"
                            class="w-full justify-between rounded-[14px] font-normal h-10 px-4"
                            :class="[errors.burden ? 'border-destructive' : '']"
                          >
                            {{ form.burden === 'project' ? t('inventory.project') : t('inventory.corporate') }}
                            <ChevronDown class="w-4 h-4 opacity-50" />
                          </Button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="start" class="w-(--reka-dropdown-menu-trigger-width) min-w-(--reka-dropdown-menu-trigger-width) rounded-[14px] z-[1001]">
                          <DropdownMenuItem @select="onSelectBurden('corporate')">{{ t('inventory.corporate') }}</DropdownMenuItem>
                          <DropdownMenuItem @select="onSelectBurden('project')">{{ t('inventory.project') }}</DropdownMenuItem>
                        </DropdownMenuContent>
                      </DropdownMenu>
                    </FieldContent>
                    <FieldError v-if="errors.burden">{{ errors.burden }}</FieldError>
                  </Field>

                  <!-- Project Combobox (if Burden = project) -->
                  <Field v-if="form.burden === 'project'" :data-invalid="!!errors.project_id || undefined">
                    <FieldLabel>
                      <span>{{ t('inventory.project') }}<span class="text-rose-500">*</span></span>
                    </FieldLabel>
                    <FieldContent>
                      <Combobox
                        v-model="form.project_id"
                        :options="projectOptions"
                        :search-placeholder="t('inventory.searchProjectPlaceholder')"
                        :default-label="t('inventory.selectProject')"
                        width-class="w-full h-10 px-4"
                        :error="!!errors.project_id"
                      />
                    </FieldContent>
                    <FieldError v-if="errors.project_id">{{ errors.project_id }}</FieldError>
                  </Field>

                  <!-- Photo -->
                  <Field :data-invalid="!!errors.image_url || undefined">
                    <FieldLabel>
                      <span>{{ t('inventory.photo') }}</span>
                    </FieldLabel>
                    <FieldContent>
                      <div class="flex gap-2">
                        <div class="flex-grow min-w-0 px-4 py-2 text-sm border rounded-[14px] bg-muted/10 truncate flex items-center h-10"
                          :class="[(form.image_url || form.image_url_name) ? 'cursor-pointer hover:bg-muted/20 hover:text-primary transition-colors text-foreground font-medium underline decoration-dotted' : 'text-muted-foreground cursor-default', errors.image_url ? 'border-destructive' : 'border-input']"
                          @click="(form.image_url || form.image_url_name) && viewImageInNewTab()"
                        >
                          {{ form.image_url_name || t('inventory.noPhotoSelected') }}
                        </div>
                        <input type="file" id="create-asset-photo-upload" class="hidden" accept=".jpg,.jpeg,.png,.webp" @change="handleFileUpload" />
                        <Button type="button" @click="triggerFileInput" size="lg" class="shrink-0">{{ t('inventory.chooseFile') }}</Button>
                        <Button
                          type="button"
                          variant="destructive"
                          size="icon"
                          class="w-9 shrink-0"
                          :disabled="!hasImage"
                          @click="handleDeletePhoto"
                          :title="t('inventory.deletePhoto')"
                        >
                          <Trash2 class="w-4 h-4" />
                        </Button>
                      </div>
                      <p class="text-[10px] text-muted-foreground ml-1 mt-1">{{ t('inventory.maxFileSize1Mb') }}</p>
                    </FieldContent>
                    <FieldError v-if="errors.image_url">{{ errors.image_url }}</FieldError>
                  </Field>

                  <!-- Plate Number / TNKB (Only for Vehicles) -->
                  <Field v-if="isVehicle" :data-invalid="!!errors.vehicle_registration || undefined">
                    <FieldLabel><span>{{ t('inventory.plateNumber') }}<span class="text-rose-500">*</span></span></FieldLabel>
                    <FieldContent>
                      <input type="text" v-model="form.vehicle_registration" :placeholder="t('inventory.nopolPlaceholder')"
                        class="w-full px-4 py-2 text-sm border border-input rounded-[14px] bg-background focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-colors h-10 uppercase"
                        :class="[errors.vehicle_registration ? 'border-destructive' : '']"
                      />
                    </FieldContent>
                    <FieldError v-if="errors.vehicle_registration">{{ errors.vehicle_registration }}</FieldError>
                  </Field>
                </div>
              </div>
            </div>

            <!-- Footer -->
            <div class="py-3 px-4 border-t border-border flex items-center justify-between">
              <p class="text-sm text-rose-500 italic font-medium">{{ t('inventory.requiredMarker') }}</p>
              <div class="flex items-center gap-3">
                <Button @click="closeModal" :disabled="form.processing" variant="white" size="xl">{{ t('common.cancel') }}</Button>
                <Button @click="handleSubmit" :disabled="form.processing" variant="primary" size="xl" class="relative">
                  <Loader2 v-if="form.processing" class="absolute inset-0 m-auto h-5 w-5 animate-spin" />
                  <span :class="{ 'opacity-0': form.processing }">{{ t('inventory.createAssetBtn') }}</span>
                </Button>
              </div>
            </div>
          </div>
        </Transition>
      </div>
    </Transition>
  </Teleport>
</template>
