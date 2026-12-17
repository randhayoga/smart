<script setup lang="ts">
/**
 * Mobile-optimized Stock Opname verification tab inside ScanResult.
 * Combines physical attribute updates, Quality Control, Photo,
 * and LT assignment verification (user & location) in a single mobile workflow.
 */
import { ref, computed, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { useForm } from '@inertiajs/vue3';
import { toast } from 'vue-sonner';
import { ShieldAlert, ChevronDown, Loader2, Camera, Trash2 } from 'lucide-vue-next';
import { Button } from '@/Components/ui/button';
import { Field, FieldLabel, FieldContent, FieldError } from '@/Components/ui/field';
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuTrigger,
} from '@/Components/ui/dropdown-menu';
import { RadioGroup, RadioGroupItem } from '@/Components/ui/radio-group';
import Combobox from '@/Components/Combobox.vue';
import LocationCombobox from '@/Components/LocationCombobox.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { getConditionLabel } from '@/lib/assetStatus';
import { formatDate, formatLocation } from '@/lib/utils';
import { getQcColorClass } from '@/lib/qualityControl';
import { compressImageIfNeeded } from '@/utils/imageCompressor';

interface Props {
  asset: any;
  locations?: any[];
  lot?: any;
  barang?: any;
  users?: { id: number; name: string; employee_id?: string }[];
}

const props = defineProps<Props>();
const emit = defineEmits<{
  (e: 'cancel'): void;
  (e: 'success'): void;
}>();

const { t } = useI18n();

const photoInput = ref<HTMLInputElement | null>(null);
const cameraInput = ref<HTMLInputElement | null>(null);
const previewObjectUrl = ref<string | null>(null);

const isOpnameAllowed = computed(() => Boolean(props.asset?.is_opname_allowed ?? true));
const isBorrowedStOrRent = computed(() => {
  const s = String(props.asset?.status || '').toLowerCase();
  return s === 'dipinjam_st' || s === 'dipinjam_sewa';
});
const isInvalidAssignment = computed(() => props.asset?.status === 'assignment_tak_valid');
const isTersedia = computed(() => props.asset?.status === 'tersedia');
const isLocationAssignedLt = computed(() => props.asset?.status === 'di_assign_lt' && Boolean(props.asset?.is_assigned_to_location));
const isRequestLt = computed(() => props.asset?.status === 'di_assign_lt' && !props.asset?.is_assigned_to_location);

const isAssignmentOrBorrowing = computed(() => {
  const s = String(props.asset?.status || '').toLowerCase();
  return s.includes('di_assign') || s.includes('dipinjam');
});

const isVehicle = computed(() => {
  const category = (props.asset?.barang_category || props.barang?.category || props.asset?.model_category || '').toLowerCase();
  const subcategory = (props.asset?.barang_subcategory || props.asset?.model_type || '').toLowerCase();
  return category.includes('kendaraan') || subcategory.includes('kendaraan') ||
         category.includes('mobil') || subcategory.includes('mobil') ||
         category.includes('motor') || subcategory.includes('motor');
});

const qcFormattedDate = computed(() => {
  const lastQc = props.asset?.last_qc ?? props.asset?.lq;
  if (!lastQc) return null;
  const formatted = formatDate(lastQc);
  return formatted && formatted !== '-' ? formatted : null;
});

const currentHolderName = computed(() => {
  if (props.asset?.active_borrowing?.user_name) {
    return props.asset.active_borrowing.user_name;
  }
  return t('inventory.opname.noneInStorage');
});

const currentHolderId = computed<number | null>(() => {
  if (props.asset?.active_borrowing?.user_id) {
    return Number(props.asset.active_borrowing.user_id);
  }
  if (props.asset?.location_pic_id) {
    return Number(props.asset.location_pic_id);
  }
  return null;
});

const conditionOptions = [
  { value: 'bagus', label: () => t('inventory.conditionGood') },
  { value: 'rusak', label: () => t('inventory.conditionDamaged') },
  { value: 'ditandai_rusak_total', label: () => t('inventory.conditionMarkedTotalDamage') },
];

type AssignmentAction =
  | 'match'
  | 'unrecorded_return'
  | 'invalid_assignment'
  | 'transfer'
  | 'location_pic_update'
  | 'assign_to_location'
  | 'transfer_to_location'
  | 'transfer_to_another_location';

const form = useForm({
  asset_id: props.asset?.id || null,
  location_id: props.asset?.location_id || null,
  condition: props.asset?.condition || 'bagus',
  image_url: null as File | null,
  image_url_name: props.asset?.image_url ? props.asset.image_url.split('/').pop() || '' : '',
  delete_image: false,
  vehicle_registration: props.asset?.vehicle_registration || '',
  assignment_action: 'match' as AssignmentAction,
  observed_holder_id: null as number | null,
  location_pic_id: props.asset?.location_pic_id ? Number(props.asset.location_pic_id) : (null as number | null),
});

watch(() => props.asset, (next) => {
  if (!next) return;
  form.asset_id = next.id;
  form.location_id = next.location_id || null;
  form.condition = next.condition || 'bagus';
  form.image_url = null;
  form.image_url_name = next.image_url ? next.image_url.split('/').pop() || '' : '';
  form.delete_image = false;
  form.vehicle_registration = next.vehicle_registration || '';
  form.assignment_action = 'match';
  form.observed_holder_id = null;
  form.location_pic_id = next.location_pic_id ? Number(next.location_pic_id) : null;
}, { immediate: true });

// Inherit desktop Edit Asset restriction: disable location edit when assigned to a location
// unless transferred to another location or returned to storage.
const isLocationDisabled = computed(() => {
  if (!isLocationAssignedLt.value) return false;
  return form.assignment_action === 'match' || form.assignment_action === 'location_pic_update';
});

watch(isLocationDisabled, (disabled) => {
  if (disabled) {
    form.location_id = props.asset?.location_id || null;
  }
});

const assignableUsers = computed(() => {
  return (props.users || []).filter((u) => Number(u.id) !== currentHolderId.value);
});

const requiresLocationPic = computed(() => {
  return ['location_pic_update', 'assign_to_location', 'transfer_to_location', 'transfer_to_another_location'].includes(form.assignment_action);
});

interface ActionOption {
  value: AssignmentAction;
  title: string;
  subtitlePrefix?: string;
  badgeStatus?: string;
  subtitleSuffix?: string;
}

const availableActions = computed<ActionOption[]>(() => {
  if (isBorrowedStOrRent.value || isInvalidAssignment.value) {
    return [{ value: 'match', title: t('inventory.opname.matchSystem') }];
  }
  if (isTersedia.value) {
    return [
      { value: 'match', title: t('inventory.opname.matchSystem') },
      {
        value: 'invalid_assignment',
        title: t('inventory.opname.invalidAssignmentTitle'),
        subtitlePrefix: t('inventory.opname.switchStatusPrefix'),
        badgeStatus: 'assignment_tak_valid',
      },
      {
        value: 'assign_to_location',
        title: t('inventory.opname.assignedToLocationTitle'),
        subtitlePrefix: t('inventory.opname.switchStatusPrefix'),
        badgeStatus: 'di_assign_lt',
      },
    ];
  }
  if (isLocationAssignedLt.value) {
    return [
      { value: 'match', title: t('inventory.opname.matchSystem') },
      { value: 'location_pic_update', title: t('inventory.opname.updateLocationPic') },
      {
        value: 'unrecorded_return',
        title: t('inventory.opname.unrecordedReturnTitle'),
        subtitlePrefix: t('inventory.opname.switchStatusPrefix'),
        badgeStatus: 'tersedia',
      },
      {
        value: 'transfer_to_another_location',
        title: t('inventory.opname.assignedToAnotherLocationTitle'),
        subtitleSuffix: t('inventory.opname.transferAssignmentSuffix'),
      },
    ];
  }
  if (isRequestLt.value) {
    return [
      { value: 'match', title: t('inventory.opname.matchSystem') },
      {
        value: 'transfer',
        title: t('inventory.opname.transferHolderTitle'),
        subtitleSuffix: t('inventory.opname.transferAssignmentSuffix'),
      },
      {
        value: 'unrecorded_return',
        title: t('inventory.opname.unrecordedReturnTitle'),
        subtitlePrefix: t('inventory.opname.switchStatusPrefix'),
        badgeStatus: 'tersedia',
      },
      {
        value: 'transfer_to_location',
        title: t('inventory.opname.assignedToLocationTitle'),
        subtitleSuffix: t('inventory.opname.transferAssignmentSuffix'),
      },
    ];
  }
  return [{ value: 'match', title: t('inventory.opname.matchSystem') }];
});

const hasImage = computed(() => {
  if (form.image_url) return true;
  if (form.delete_image) return false;
  return Boolean(props.asset?.image_url);
});

const triggerFileInput = () => photoInput.value?.click();
const triggerCameraInput = () => cameraInput.value?.click();

const handleFileUpload = async (e: Event) => {
  const target = e.target as HTMLInputElement;
  const file = target.files?.[0];
  if (!file) return;

  const validTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
  if (!validTypes.includes(file.type)) {
    toast.error(t('scanner.invalidImageFormat'));
    target.value = '';
    return;
  }

  try {
    const processedFile = await compressImageIfNeeded(file, { maxSizeBytes: 1024 * 1024 });
    if (processedFile.size > 1024 * 1024) {
      toast.error(t('scanner.photoMaxSize1MB'));
      target.value = '';
      return;
    }

    if (previewObjectUrl.value) {
      URL.revokeObjectURL(previewObjectUrl.value);
    }
    previewObjectUrl.value = URL.createObjectURL(processedFile);
    form.image_url = processedFile;
    form.image_url_name = processedFile.name;
    form.delete_image = false;
  } catch {
    toast.error(t('scanner.processImageFailed'));
    target.value = '';
  }
};

const handleDeletePhoto = () => {
  if (previewObjectUrl.value) {
    URL.revokeObjectURL(previewObjectUrl.value);
    previewObjectUrl.value = null;
  }
  form.image_url = null;
  form.image_url_name = '';
  form.delete_image = true;
  if (photoInput.value) photoInput.value.value = '';
  if (cameraInput.value) cameraInput.value.value = '';
};

const viewImageInNewTab = () => {
  if (form.image_url && previewObjectUrl.value) {
    window.open(previewObjectUrl.value, '_blank');
  } else if (props.asset?.image_url && !form.delete_image) {
    window.open('/media/' + props.asset.image_url, '_blank');
  }
};

const handleSubmit = () => {
  form.clearErrors();
  form
    .transform((data) => {
      const payload: Record<string, any> = {
        ...data,
        delete_image: data.delete_image ? '1' : '0',
      };
      if (!data.image_url) {
        delete payload.image_url;
      }
      if (!requiresLocationPic.value) {
        delete payload.location_pic_id;
      }
      if (data.assignment_action !== 'invalid_assignment' && data.assignment_action !== 'transfer') {
        delete payload.observed_holder_id;
      }
      return payload;
    })
    .post(route('smart.opname.store'), {
      forceFormData: true,
      preserveScroll: true,
      onSuccess: () => {
        toast.success(t('inventory.opname.opnameSaved'));
        emit('success');
      },
      onError: (errors: Record<string, string>) => {
        const firstError = Object.values(errors)[0];
        if (firstError) {
          toast.error(firstError);
        }
      },
    });
};
</script>

<template>
  <div class="space-y-4 pb-8">
    <!-- Existing Data Card (matches Primary Information in Details tab) -->
    <div class="bg-card rounded-2xl border border-border overflow-hidden shadow-sm">
      <div class="px-4 py-3 border-b border-border bg-muted/20 flex items-center justify-between">
        <h3 class="text-xs font-bold text-foreground uppercase tracking-wider">
          {{ t('inventory.opname.expectedState') }}
        </h3>
      </div>

      <div class="p-4 space-y-3.5 text-sm">
        <!-- 1. Status (+ User if assigned/borrowed) -->
        <div class="flex justify-between items-start gap-4">
          <span class="text-muted-foreground font-medium shrink-0">{{ t('scanner.status') }}</span>
          <StatusBadge
            :active-status="asset?.active_status"
            :status="asset?.status"
            :proposed-status="asset?.proposed_status"
            :approval-status="asset?.approval_status"
          />
        </div>

        <div v-if="isAssignmentOrBorrowing" class="flex justify-between items-start gap-4">
          <span class="text-muted-foreground font-medium shrink-0">{{ t('inventory.opname.currentHolder') }}</span>
          <span class="text-foreground font-semibold text-right">{{ currentHolderName }}</span>
        </div>

        <!-- 2. Condition -->
        <div class="flex justify-between items-start gap-4">
          <span class="text-muted-foreground font-medium shrink-0">{{ t('scanner.condition') }}</span>
          <span
            :class="[
              'font-semibold text-right',
              asset?.condition === 'bagus' ? 'text-emerald-600' :
              asset?.condition === 'Lelang/Hibah' ? 'text-purple-600' :
              'text-rose-600'
            ]"
          >
            {{ getConditionLabel(asset?.condition, t) || asset?.condition || '-' }}
          </span>
        </div>

        <!-- 3. Location -->
        <div class="flex justify-between items-start gap-4">
          <span class="text-muted-foreground font-medium shrink-0">{{ t('scanner.location') }}</span>
          <span class="text-foreground font-semibold text-right">
            {{ formatLocation(asset?.location, asset?.floor, asset?.room) }}
          </span>
        </div>

        <!-- 4. Quality Control -->
        <div class="flex justify-between items-start gap-4">
          <span class="text-muted-foreground font-medium shrink-0">{{ t('inventory.qualityControl') }}</span>
          <span v-if="asset?.qc_pass === null || asset?.qc_pass === undefined" class="text-muted-foreground">
            -
          </span>
          <div v-else class="text-right leading-tight space-y-0.5">
            <div :class="['font-semibold', getQcColorClass(asset.qc_pass)]">
              {{ asset.qc_pass ? t('inventory.qcPass') : t('inventory.qcFail') }}
            </div>
            <div v-if="qcFormattedDate" class="text-xs text-muted-foreground font-normal">
              {{ qcFormattedDate }}
            </div>
          </div>
        </div>

        <!-- 5. Last Opname -->
        <div class="flex justify-between items-start gap-4">
          <span class="text-muted-foreground font-medium shrink-0">{{ t('inventory.opname.lastOpnamed') }}</span>
          <span class="text-foreground font-semibold text-right">
            {{ asset?.latest_opname?.audited_at || t('inventory.opname.neverOpnamed') }}
          </span>
        </div>
      </div>
    </div>

    <!-- Disallowed State Notice -->
    <div
      v-if="!isOpnameAllowed"
      class="bg-card border border-border rounded-2xl p-4 text-sm text-muted-foreground flex items-start gap-2.5"
    >
      <ShieldAlert class="w-5 h-5 text-amber-600 shrink-0 mt-0.5" />
      <p>{{ t('inventory.opname.opnameNotAllowed') }}</p>
    </div>

    <form v-else @submit.prevent="handleSubmit" class="space-y-4">
      <!-- Physical Verification Card (Condition -> Quality Control -> Location -> Photo) -->
      <div class="bg-card rounded-2xl border border-border overflow-hidden shadow-sm">
        <div class="px-4 py-3 border-b border-border bg-muted/20 flex items-center justify-between">
          <h3 class="text-xs font-bold text-foreground uppercase tracking-wider">
            {{ t('inventory.opname.physicalVerification') }}
          </h3>
        </div>

        <div class="p-4 space-y-3.5">

        <!-- 1. Condition -->
        <Field :data-invalid="!!form.errors.condition || undefined">
          <FieldLabel>{{ t('scanner.condition') }}</FieldLabel>
          <FieldContent>
            <DropdownMenu>
              <DropdownMenuTrigger as-child>
                <Button variant="outline" type="button" class="w-full justify-between font-normal rounded-xl h-10 px-4">
                  <span>{{ getConditionLabel(form.condition, t) || form.condition }}</span>
                  <ChevronDown class="w-4 h-4 opacity-50" />
                </Button>
              </DropdownMenuTrigger>
              <DropdownMenuContent class="w-[--reka-dropdown-menu-trigger-width] rounded-xl z-[1001]">
                <DropdownMenuItem
                  v-for="opt in conditionOptions"
                  :key="opt.value"
                  @select="form.condition = opt.value"
                >
                  {{ opt.label() }}
                </DropdownMenuItem>
              </DropdownMenuContent>
            </DropdownMenu>
          </FieldContent>
          <FieldError v-if="form.errors.condition">{{ form.errors.condition }}</FieldError>
        </Field>

        <!-- 2. Location (disabled when assigned to location unless transferred/returned) -->
        <Field :data-invalid="!!form.errors.location_id || undefined" :data-disabled="isLocationDisabled || undefined">
          <FieldLabel>{{ t('scanner.location') }}</FieldLabel>
          <FieldContent>
            <LocationCombobox
              v-model="form.location_id"
              :locations="locations || []"
              :placeholder="t('scanner.selectLocation')"
              :disabled="isLocationDisabled"
              :active-only="true"
              :error="!!form.errors.location_id"
              wrap-label
            />
          </FieldContent>
          <FieldError v-if="form.errors.location_id">{{ form.errors.location_id }}</FieldError>
        </Field>

        <!-- 4. Photo -->
        <Field :data-invalid="!!form.errors.image_url || undefined">
          <FieldLabel>{{ t('scanner.photo') }}</FieldLabel>
          <FieldContent>
            <div class="space-y-2">
              <div class="flex items-center gap-2">
                <div
                  class="flex-1 min-w-0 px-4 py-2 text-sm border rounded-xl bg-muted/10 truncate flex items-center h-10"
                  :class="[
                    hasImage ? 'cursor-pointer hover:bg-muted/20 hover:text-primary transition-colors text-foreground font-medium underline decoration-dotted' : 'text-muted-foreground cursor-default',
                    form.errors.image_url ? 'border-destructive' : 'border-input'
                  ]"
                  @click="hasImage && viewImageInNewTab()"
                >
                  {{ form.image_url_name || t('scanner.noPhotoSelected') }}
                </div>
                <Button
                  type="button"
                  variant="destructive"
                  size="icon"
                  class="w-10 h-10 rounded-xl shrink-0 cursor-pointer"
                  :disabled="!hasImage"
                  @click="handleDeletePhoto"
                  :title="t('inventory.deletePhoto')"
                >
                  <Trash2 class="w-4 h-4" />
                </Button>
              </div>
              <div class="flex gap-2 w-full">
                <input ref="cameraInput" type="file" id="opname-asset-camera-upload" class="hidden" accept="image/*" capture="environment" @change="handleFileUpload" />
                <input ref="photoInput" type="file" id="opname-asset-photo-upload" class="hidden" accept=".jpg,.jpeg,.png,.webp" @change="handleFileUpload" />
                <Button type="button" @click="triggerFileInput" size="lg" class="flex-1 rounded-xl h-10 cursor-pointer font-semibold">
                  {{ t('scanner.upload') }}
                </Button>
                <Button
                  type="button"
                  @click="triggerCameraInput"
                  variant="success"
                  size="lg"
                  class="flex-1 rounded-xl h-10 bg-emerald-600 hover:bg-emerald-700 text-white cursor-pointer font-semibold flex items-center justify-center gap-2"
                  :title="t('scanner.takePhoto')"
                >
                  <Camera class="w-4 h-4" />
                  <span>{{ t('scanner.takePhoto') }}</span>
                </Button>
              </div>
            </div>
            <p class="text-[10px] text-muted-foreground ml-1 mt-1">{{ t('scanner.maxPhotoSize') }}</p>
          </FieldContent>
          <FieldError v-if="form.errors.image_url">{{ form.errors.image_url }}</FieldError>
        </Field>

        <!-- TNKB (Only for Vehicles) -->
        <Field v-if="isVehicle" :data-invalid="!!form.errors.vehicle_registration || undefined">
          <FieldLabel>{{ t('scanner.tnkb') }}</FieldLabel>
          <FieldContent>
            <input
              type="text"
              v-model="form.vehicle_registration"
              :placeholder="t('scanner.tnkbPlaceholder')"
              class="w-full px-4 py-2 text-sm border border-input rounded-xl bg-background focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-colors h-10"
            />
          </FieldContent>
          <FieldError v-if="form.errors.vehicle_registration">{{ form.errors.vehicle_registration }}</FieldError>
        </Field>
        </div>
      </div>

      <!-- Assignment & Holder Verification Card -->
      <div class="bg-card rounded-2xl border border-border overflow-hidden shadow-sm">
        <div class="px-4 py-3 border-b border-border bg-muted/20 flex items-center justify-between">
          <h3 class="text-xs font-bold text-foreground uppercase tracking-wider">
            {{ t('inventory.opname.assignmentVerification') }}
          </h3>
        </div>

        <div class="p-4 space-y-3.5">

        <div
          v-if="isBorrowedStOrRent"
          class="rounded-xl border border-border bg-muted/40 p-3 text-sm text-muted-foreground"
        >
          {{ t('inventory.opname.borrowedHolderDisabledNotice') }}
        </div>

        <div
          v-else-if="isInvalidAssignment"
          class="rounded-xl border border-orange-300 bg-orange-50 dark:bg-orange-950/30 dark:border-orange-700 p-3 text-sm text-orange-800 dark:text-orange-300"
        >
          {{ t('inventory.opname.invalidAssignmentLockedNotice') }}
        </div>

        <RadioGroup v-else v-model="form.assignment_action" class="space-y-2.5">
          <label
            v-for="opt in availableActions"
            :key="opt.value"
            :for="`opname-action-${opt.value}`"
            class="flex items-start gap-3 px-4 py-3 rounded-xl border cursor-pointer transition-colors text-sm font-medium"
            :class="form.assignment_action === opt.value
              ? 'border-primary bg-primary/5 text-foreground'
              : 'border-border bg-background hover:bg-muted/40 text-foreground'"
          >
            <RadioGroupItem
              :id="`opname-action-${opt.value}`"
              :value="opt.value"
              class="mt-0.5 shrink-0 cursor-pointer"
            />
            <span class="leading-snug flex flex-col gap-1">
              <span>{{ opt.title }}</span>
              <span v-if="opt.badgeStatus" class="inline-flex flex-wrap items-center gap-1.5 text-xs text-muted-foreground font-normal">
                <span>({{ opt.subtitlePrefix }}</span>
                <StatusBadge :status="opt.badgeStatus" class="text-[11px]" />
                <span>)</span>
              </span>
              <span v-else-if="opt.subtitleSuffix" class="text-xs text-muted-foreground font-normal">
                ({{ opt.subtitleSuffix }})
              </span>
            </span>
          </label>
        </RadioGroup>

        <!-- Observed Holder Picker (Invalid Assignment or User LT Transfer) -->
        <Field
          v-if="form.assignment_action === 'invalid_assignment' || form.assignment_action === 'transfer'"
          :data-invalid="!!form.errors.observed_holder_id || undefined"
        >
          <FieldLabel>
            {{ t('inventory.opname.selectActualHolder') }}
          </FieldLabel>
          <FieldContent>
            <Combobox
              v-model="form.observed_holder_id"
              :options="form.assignment_action === 'transfer' ? assignableUsers : (users || [])"
              :placeholder="t('inventory.searchEmployeePlaceholder')"
              width-class="w-full h-10 px-4 rounded-xl"
              :error="!!form.errors.observed_holder_id"
            />
          </FieldContent>
          <FieldError v-if="form.errors.observed_holder_id">{{ form.errors.observed_holder_id }}</FieldError>
        </Field>

        <!-- PIC Location Assignment Picker -->
        <Field
          v-if="requiresLocationPic"
          :data-invalid="!!form.errors.location_pic_id || undefined"
        >
          <FieldLabel>
            {{ t('inventory.opname.picLocationAssignment') }}
          </FieldLabel>
          <FieldContent>
            <Combobox
              v-model="form.location_pic_id"
              :options="users || []"
              :placeholder="t('inventory.searchEmployeePlaceholder')"
              width-class="w-full h-10 px-4 rounded-xl"
              :error="!!form.errors.location_pic_id"
            />
          </FieldContent>
          <FieldError v-if="form.errors.location_pic_id">{{ form.errors.location_pic_id }}</FieldError>
        </Field>
        </div>
      </div>

      <!-- Submit Actions -->
      <div class="border-t border-border pt-4 flex gap-3">
        <Button
          type="button"
          variant="white"
          size="lg"
          class="flex-1 rounded-xl h-11 text-sm font-semibold cursor-pointer"
          @click="emit('cancel')"
          :disabled="form.processing"
        >
          {{ t('common.cancel') }}
        </Button>
        <Button
          type="submit"
          variant="primary"
          size="lg"
          class="flex-1 rounded-xl h-11 text-sm font-semibold relative cursor-pointer"
          :disabled="form.processing"
        >
          <Loader2 v-if="form.processing" class="absolute inset-0 m-auto h-5 w-5 animate-spin" />
          <span :class="{ 'opacity-0': form.processing }" class="flex items-center justify-center">
            {{ t('inventory.opname.submitOpname') }}
          </span>
        </Button>
      </div>
    </form>
  </div>
</template>
