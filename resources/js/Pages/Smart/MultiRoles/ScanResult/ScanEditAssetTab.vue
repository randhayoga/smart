<script setup lang="ts">
/**
 * Mobile-optimized Edit Asset tab inside ScanResult.
 * Shares 100% validation, restrictions, sanitization, BoD/BoC approvals, and logging parity
 * with Desktop EditAssetForm via useEditAssetForm, while providing a single-column mobile card UI
 * with camera capture support and a collapsible More Info accordion.
 */
import { computed, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { usePage } from '@inertiajs/vue3';
import { toast } from 'vue-sonner';
import { ChevronDown, Loader2, Camera, Trash2 } from 'lucide-vue-next';
import { Button } from '@/Components/ui/button';
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuTrigger,
} from '@/Components/ui/dropdown-menu';
import { Field, FieldLabel, FieldContent, FieldError } from '@/Components/ui/field';
import Combobox from '@/Components/Combobox.vue';
import LocationCombobox from '@/Components/LocationCombobox.vue';
import CurrencyInput from '@/Components/CurrencyInput.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import AssetDocumentsSection from '@/Pages/Smart/Admin/StockManagement/Modals/EditAsset/AssetDocumentsSection.vue';
import { usePermissions } from '@/composables/usePermissions';
import { useEditAssetForm, type EditAssetProjectOption } from '@/composables/useEditAssetForm';

interface Props {
  asset: any;
  locations?: any[];
  projects?: EditAssetProjectOption[];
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
const { can } = usePermissions();
const page = usePage();

const photoInput = ref<HTMLInputElement | null>(null);
const cameraInput = ref<HTMLInputElement | null>(null);
const isMoreInfoOpen = ref(false);

const {
  form,
  errors,
  selectedItem,
  isVehicle,
  isComp,
  isSoft,
  arrNeedApproval,
  isBorrowedUnit,
  isBorrowingTypeDisabled,
  isKondisiDisabled,
  isDocumentDisabled,
  isBodBocFieldVisible,
  canShowAssignToLocation,
  bodBocDecisionType,
  hasImage,
  isProcessing,
  projectOptions,
  getConditionLabel,
  getClassificationLabel,
  getBurdenLabel,
  handleAssignToLocationSelect,
  handleFileUpload,
  handleDeletePhoto,
  triggerInputById,
  validateAndAssignDoc,
  handleToggleBodBocDecision,
  openFileOrMedia,
  viewImageInNewTab,
  handleSubmit,
} = useEditAssetForm({
  active: computed(() => Boolean(props.asset)),
  items: computed(() => (props.asset ? [props.asset] : [])),
  lot: computed(() => props.lot ?? null),
  barang: computed(() => props.barang ?? null),
  projects: computed(() => props.projects || []),
  fileInputIds: [
    'scan-edit-photo-upload',
    'scan-edit-camera-upload',
    'edit-asset-memo-upload',
    'edit-asset-lost-doc-upload',
    'edit-asset-bod-boc-doc-upload',
    'edit-asset-bod-boc-disapproval-doc-upload',
  ],
  resetOnSuccess: false,
  onSaved: () => {
    if ((page.props as any).flash) {
      (page.props as any).flash.success = null;
    }
    toast.success(t('scanner.assetUpdatedSuccess'));
    emit('success');
  },
});

const moreInfoErrorKeys = ['type', 'price', 'classification', 'burden', 'project_id', 'warranty_date'] as const;
watch(
  () => moreInfoErrorKeys.some((k) => Boolean((errors.value as Record<string, string>)[k])),
  (hasError) => {
    if (hasError) {
      isMoreInfoOpen.value = true;
    }
  }
);

const licenseType = computed({
  get: () => form.license_type || (form.license_exp_date ? 'Subscription' : 'Perpetual'),
  set: (val: 'Subscription' | 'Perpetual') => {
    form.license_type = val;
    if (val === 'Perpetual') {
      form.license_exp_date = null;
      form.renewal_reminder = null;
      if (errors.value.license_exp_date) {
        errors.value.license_exp_date = '';
      }
    }
  },
});
</script>

<template>
  <form @submit.prevent="handleSubmit" class="space-y-4 pb-8">
    <!-- Card 1: Main Edit Asset Card -->
    <div class="bg-card rounded-2xl border border-border overflow-hidden shadow-sm">
      <div class="px-4 py-3 border-b border-border bg-muted/20 flex items-center justify-between">
        <h3 class="text-xs font-bold text-foreground uppercase tracking-wider">
          {{ t('scanner.editAsset') }}
        </h3>
      </div>

      <div class="p-4 space-y-3.5">
        <!-- 1. Asset Code -->
        <Field data-disabled>
          <FieldLabel>{{ t('inventory.assetCode') }}</FieldLabel>
          <FieldContent>
            <input
              type="text"
              :value="form.number"
              disabled
              class="w-full px-4 py-2 text-sm border border-input rounded-xl bg-muted/30 text-muted-foreground cursor-not-allowed h-10"
            />
          </FieldContent>
        </Field>

        <!-- 2. Legacy Number -->
        <Field v-if="form.legacy_number" data-disabled>
          <FieldLabel>{{ t('inventory.legacyNumber') }}</FieldLabel>
          <FieldContent>
            <input
              type="text"
              :value="form.legacy_number"
              disabled
              class="w-full px-4 py-2 text-sm border border-input rounded-xl bg-muted/30 text-muted-foreground cursor-not-allowed h-10"
            />
          </FieldContent>
        </Field>

        <!-- 3. Status (Always Disabled) -->
        <Field data-disabled="true">
          <FieldLabel>
            <span>{{ t('inventory.status') }}<span class="text-rose-500">*</span></span>
          </FieldLabel>
          <FieldContent>
            <div
              class="w-full flex items-center justify-between px-4 py-2 text-sm border border-input rounded-xl bg-muted/30 text-muted-foreground cursor-not-allowed h-10 select-none"
              :title="t('inventory.statusCannotBeChangedManually')"
            >
              <div v-if="form.status" class="flex items-center gap-1.5 overflow-hidden">
                <StatusBadge
                  :active-status="form.active_status"
                  :status="form.status"
                  :approval-status="form.approval_status"
                  class="rounded-sm"
                />
              </div>
              <span v-else>{{ t('inventory.selectStatus') }}</span>
              <ChevronDown class="w-4 h-4 opacity-50 ml-auto shrink-0" />
            </div>
          </FieldContent>
          <p class="text-[11px] text-muted-foreground mt-1 ml-0.5">{{ t('inventory.statusCannotBeChangedManually') }}</p>
          <FieldError v-if="errors.status">{{ errors.status }}</FieldError>
        </Field>

        <!-- 4. Condition (Non-software) -->
        <Field v-if="!isSoft" :data-invalid="!!errors.condition || undefined" :data-disabled="isKondisiDisabled || undefined">
          <FieldLabel>
            <span>{{ t('inventory.condition') }}<span class="text-rose-500">*</span></span>
          </FieldLabel>
          <FieldContent>
            <div
              v-if="isKondisiDisabled"
              class="w-full flex items-center justify-between px-4 py-2 text-sm border border-input rounded-xl bg-muted/30 text-muted-foreground cursor-not-allowed h-10 select-none"
            >
              <span>{{ getConditionLabel(form.condition) || t('inventory.selectCondition') }}</span>
              <ChevronDown class="w-4 h-4 opacity-50" />
            </div>
            <DropdownMenu v-else>
              <DropdownMenuTrigger as-child>
                <Button
                  type="button"
                  variant="outline"
                  :class="['w-full justify-between rounded-xl font-normal h-10 px-4', !form.condition ? 'text-muted-foreground' : 'text-foreground', errors.condition ? 'border-destructive' : '']"
                >
                  {{ getConditionLabel(form.condition) || t('inventory.selectCondition') }}
                  <ChevronDown class="w-4 h-4 opacity-50" />
                </Button>
              </DropdownMenuTrigger>
              <DropdownMenuContent align="start" class="w-(--reka-dropdown-menu-trigger-width) min-w-(--reka-dropdown-menu-trigger-width) rounded-xl z-[1001]">
                <DropdownMenuItem @select="form.condition = 'bagus'">{{ t('inventory.conditionGood') }}</DropdownMenuItem>
                <DropdownMenuItem @select="form.condition = 'rusak'">{{ t('inventory.conditionDamaged') }}</DropdownMenuItem>
                <template v-if="!isBorrowedUnit && can('inventory.status_approval.request')">
                  <DropdownMenuItem @select="form.condition = 'rusak_total'">{{ t('inventory.conditionTotalDamage') }}</DropdownMenuItem>
                  <DropdownMenuItem @select="form.condition = 'hilang'">{{ t('inventory.conditionLost') }}</DropdownMenuItem>
                </template>
              </DropdownMenuContent>
            </DropdownMenu>
          </FieldContent>
          <FieldError v-if="errors.condition">{{ errors.condition }}</FieldError>
        </Field>

        <!-- 5b. Software License Expiration & Renewal Reminder -->
        <template v-if="isSoft">
          <Field :data-invalid="!!errors.license_exp_date || undefined">
            <FieldLabel for="scan-edit-exp-date">
              <span>
                {{ t('inventory.licenseExpDate') }}
                <span v-if="licenseType === 'Subscription'" class="text-rose-500">*</span>
              </span>
            </FieldLabel>
            <FieldContent>
              <div class="flex items-center gap-2">
                <DropdownMenu>
                  <DropdownMenuTrigger as-child>
                    <Button type="button" variant="outline" class="w-32 shrink-0 justify-between rounded-xl font-normal h-10 px-3 text-sm">
                      {{ licenseType === 'Subscription' ? t('inventory.subscription') : t('inventory.perpetual') }}
                      <ChevronDown class="w-4 h-4 opacity-50 ml-1 shrink-0" />
                    </Button>
                  </DropdownMenuTrigger>
                  <DropdownMenuContent align="start" class="w-36 rounded-xl z-[1001]">
                    <DropdownMenuItem @select="licenseType = 'Subscription'">{{ t('inventory.subscription') }}</DropdownMenuItem>
                    <DropdownMenuItem @select="licenseType = 'Perpetual'">{{ t('inventory.perpetual') }}</DropdownMenuItem>
                  </DropdownMenuContent>
                </DropdownMenu>

                <input
                  id="scan-edit-exp-date"
                  type="date"
                  v-model="form.license_exp_date"
                  :disabled="licenseType === 'Perpetual'"
                  class="w-full px-3 py-2 border rounded-xl bg-background focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-colors h-10 text-sm disabled:opacity-50 disabled:cursor-not-allowed disabled:bg-muted/30"
                  :class="[errors.license_exp_date ? 'border-destructive' : 'border-input']"
                />
              </div>
            </FieldContent>
            <FieldError v-if="errors.license_exp_date">{{ errors.license_exp_date }}</FieldError>
          </Field>

          <Field :data-invalid="!!errors.renewal_reminder || undefined">
            <FieldLabel for="scan-edit-renewal-reminder">{{ t('inventory.renewalReminder') }}</FieldLabel>
            <FieldContent>
              <div class="space-y-1">
                <div
                  class="flex rounded-xl border bg-background focus-within:ring-2 transition-colors h-10 overflow-hidden"
                  :class="[
                    errors.renewal_reminder ? 'border-destructive focus-within:ring-destructive/20' : 'border-input focus-within:ring-primary/20 focus-within:border-primary',
                    licenseType === 'Perpetual' ? 'opacity-50 cursor-not-allowed bg-muted/20' : '',
                  ]"
                >
                  <input
                    id="scan-edit-renewal-reminder"
                    type="number"
                    min="0"
                    v-model.number="form.renewal_reminder"
                    :disabled="licenseType === 'Perpetual'"
                    :placeholder="licenseType === 'Perpetual' ? t('inventory.renewalReminderDisabledPerpetual') : t('inventory.renewalReminderPlaceholder')"
                    class="flex-1 min-w-0 px-4 py-2 text-sm bg-transparent border-0 focus:outline-none focus:ring-0 h-full disabled:cursor-not-allowed"
                  />
                  <span class="inline-flex items-center px-3 bg-muted/10 text-muted-foreground text-sm border-l border-input select-none font-medium shrink-0">
                    {{ t('inventory.renewalReminderSuffix') }}
                  </span>
                </div>
                <p class="text-[10px] text-muted-foreground ml-1">{{ t('inventory.renewalReminderHint') }}</p>
              </div>
            </FieldContent>
            <FieldError v-if="errors.renewal_reminder">{{ errors.renewal_reminder }}</FieldError>
          </Field>
        </template>

        <!-- 6. Location -->
        <Field v-if="!isSoft" :data-invalid="!!errors.location_id || undefined" :data-disabled="form.is_assigned_to_location === true || undefined">
          <FieldLabel>
            <span>{{ t('inventory.location') }}<span class="text-rose-500">*</span></span>
          </FieldLabel>
          <FieldContent>
            <LocationCombobox
              v-model="form.location_id"
              :locations="locations || []"
              :placeholder="t('inventory.selectLocation')"
              :error="!!errors.location_id"
              :disabled="form.is_assigned_to_location === true"
              :active-only="true"
              wrap-label
            />
          </FieldContent>
          <FieldError v-if="errors.location_id">{{ errors.location_id }}</FieldError>
        </Field>

        <!-- 7. Assign to Location -->
        <Field v-if="canShowAssignToLocation">
          <FieldLabel>{{ t('inventory.isAssignedToLocation') }}</FieldLabel>
          <FieldContent>
            <DropdownMenu>
              <DropdownMenuTrigger as-child>
                <Button type="button" variant="outline" class="w-full justify-between rounded-xl font-normal h-10 px-4 text-foreground">
                  {{ form.is_assigned_to_location === true ? t('inventory.assignedToLocationYes') : t('inventory.assignedToLocationNo') }}
                  <ChevronDown class="w-4 h-4 opacity-50" />
                </Button>
              </DropdownMenuTrigger>
              <DropdownMenuContent align="start" class="w-(--reka-dropdown-menu-trigger-width) min-w-(--reka-dropdown-menu-trigger-width) rounded-xl z-[1001]">
                <DropdownMenuItem @select="handleAssignToLocationSelect(false)">{{ t('inventory.assignedToLocationNo') }}</DropdownMenuItem>
                <DropdownMenuItem @select="handleAssignToLocationSelect(true)">{{ t('inventory.assignedToLocationYes') }}</DropdownMenuItem>
              </DropdownMenuContent>
            </DropdownMenu>
          </FieldContent>
        </Field>

        <!-- 8. PIC Location Assignment -->
        <Field v-if="canShowAssignToLocation && !isSoft && form.is_assigned_to_location === true" :data-invalid="!!errors.location_pic_id || undefined">
          <FieldLabel>
            <span>{{ t('inventory.locationPic') }}<span class="text-rose-500">*</span></span>
          </FieldLabel>
          <FieldContent>
            <Combobox
              :model-value="form.location_pic_id"
              :options="users || []"
              :placeholder="t('inventory.selectLocationPic')"
              :default-label="t('inventory.selectLocationPic')"
              :search-placeholder="t('inventory.searchEmployeePlaceholder')"
              :error="!!errors.location_pic_id"
              width-class="w-full"
              bg-class="bg-background h-10"
              :limit="50"
              @update:model-value="(val) => form.location_pic_id = val ? Number(val) : null"
            />
          </FieldContent>
          <FieldError v-if="errors.location_pic_id">{{ errors.location_pic_id }}</FieldError>
        </Field>

        <!-- 9. Photo (Mobile Upload + Camera Capture + Delete) -->
        <Field :data-invalid="!!errors.image_url || undefined">
          <FieldLabel>{{ t('inventory.photo') }}</FieldLabel>
          <FieldContent>
            <div class="space-y-2">
              <div class="flex items-center gap-2">
                <div
                  class="flex-1 min-w-0 px-4 py-2 text-sm border rounded-xl bg-muted/10 truncate flex items-center h-10"
                  :class="[
                    hasImage ? 'cursor-pointer hover:bg-muted/20 hover:text-primary transition-colors text-foreground font-medium underline decoration-dotted' : 'text-muted-foreground cursor-default',
                    errors.image_url ? 'border-destructive' : 'border-input'
                  ]"
                  @click="hasImage && viewImageInNewTab()"
                >
                  {{ form.image_url_name || t('inventory.noPhotoSelected') }}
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
                <input ref="cameraInput" type="file" id="scan-edit-camera-upload" class="hidden" accept="image/*" capture="environment" @change="handleFileUpload" />
                <input ref="photoInput" type="file" id="scan-edit-photo-upload" class="hidden" accept=".jpg,.jpeg,.png,.webp" @change="handleFileUpload" />
                <Button type="button" @click="photoInput?.click()" size="lg" class="flex-1 rounded-xl h-10 cursor-pointer font-semibold">
                  {{ t('scanner.upload') }}
                </Button>
                <Button
                  type="button"
                  @click="cameraInput?.click()"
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
            <p class="text-[10px] text-muted-foreground ml-1 mt-1">{{ t('inventory.maxFileSize1Mb') }}</p>
          </FieldContent>
          <FieldError v-if="errors.image_url">{{ errors.image_url }}</FieldError>
        </Field>

        <!-- 10. Plate Number / TNKB (Vehicles only) -->
        <Field v-if="isVehicle" :data-invalid="!!errors.vehicle_registration || undefined">
          <FieldLabel for="scan-edit-tnkb">
            <span>{{ t('inventory.plateNumber') }}<span class="text-rose-500">*</span></span>
          </FieldLabel>
          <FieldContent>
            <input
              id="scan-edit-tnkb"
              type="text"
              v-model="form.vehicle_registration"
              :placeholder="t('inventory.nopolPlaceholder')"
              class="w-full px-4 py-2 text-sm border rounded-xl bg-background focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-colors h-10 uppercase"
              :class="[errors.vehicle_registration ? 'border-destructive' : 'border-input']"
            />
          </FieldContent>
          <FieldError v-if="errors.vehicle_registration">{{ errors.vehicle_registration }}</FieldError>
        </Field>

        <!-- 11. Specification -->
        <Field :data-invalid="!!errors.specification || undefined">
          <FieldLabel for="scan-edit-specification">
            <span>{{ t('inventory.specification') }}<span v-if="isComp" class="text-rose-500">*</span></span>
          </FieldLabel>
          <FieldContent>
            <textarea
              id="scan-edit-specification"
              v-model="form.specification"
              rows="3"
              maxlength="255"
              :placeholder="t('inventory.specificationPlaceholder')"
              class="w-full px-4 py-2 text-sm border rounded-xl bg-background focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-colors resize-none"
              :class="[errors.specification ? 'border-destructive' : 'border-input']"
            />
          </FieldContent>
          <FieldError v-if="errors.specification">{{ errors.specification }}</FieldError>
        </Field>

        <!-- 12. Serial Number -->
        <Field :data-invalid="!!errors.serial_number || undefined">
          <FieldLabel for="scan-edit-serial-number">{{ t('inventory.serialNumber') }}</FieldLabel>
          <FieldContent>
            <input
              id="scan-edit-serial-number"
              type="text"
              v-model="form.serial_number"
              :placeholder="t('inventory.serialNumberPlaceholder')"
              class="w-full px-4 py-2 text-sm border rounded-xl bg-background focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-colors h-10"
              :class="[errors.serial_number ? 'border-destructive' : 'border-input']"
            />
          </FieldContent>
          <FieldError v-if="errors.serial_number">{{ errors.serial_number }}</FieldError>
        </Field>
      </div>
    </div>

    <!-- Card 2: Collapsible More Info Accordion -->
    <div class="bg-card rounded-2xl border border-border overflow-hidden shadow-sm">
      <button
        type="button"
        data-testid="scan-edit-more-info-toggle"
        @click="isMoreInfoOpen = !isMoreInfoOpen"
        class="w-full px-4 py-3 border-b border-border bg-muted/20 flex items-center justify-between transition-colors hover:bg-muted/30 cursor-pointer focus:outline-none"
        :aria-expanded="isMoreInfoOpen"
      >
        <h3 class="text-xs font-bold text-foreground uppercase tracking-wider">
          {{ t('inventory.moreInfo') }}
        </h3>
        <ChevronDown
          class="w-4 h-4 text-foreground/70 transition-transform duration-200 transform"
          :class="{ 'rotate-180': isMoreInfoOpen }"
        />
      </button>

      <Transition
        enter-active-class="transition-all duration-200 ease-out"
        enter-from-class="opacity-0 -translate-y-1"
        enter-to-class="opacity-100 translate-y-0"
        leave-active-class="transition-all duration-150 ease-in"
        leave-from-class="opacity-100 translate-y-0"
        leave-to-class="opacity-0 -translate-y-1"
      >
        <div v-if="isMoreInfoOpen" class="p-4 space-y-3.5">
          <!-- Borrowing Type -->
          <Field :data-disabled="isBorrowingTypeDisabled || undefined" :data-invalid="!!errors.type || undefined">
            <FieldLabel>
              <span>{{ t('inventory.borrowingType') }}<span v-if="!isBorrowingTypeDisabled" class="text-rose-500">*</span></span>
            </FieldLabel>
            <FieldContent>
              <div
                v-if="isBorrowingTypeDisabled"
                data-testid="scan-edit-borrowing-type-disabled"
                class="w-full flex items-center justify-between px-4 py-2 text-sm border border-input rounded-xl bg-muted/30 text-muted-foreground cursor-not-allowed h-10 select-none"
                :title="t('inventory.borrowingTypeCannotBeChanged')"
              >
                <span>{{ form.type ? String(form.type).toUpperCase() : t('inventory.selectBorrowingType') }}</span>
                <ChevronDown class="w-4 h-4 opacity-50 ml-auto shrink-0" />
              </div>
              <DropdownMenu v-else>
                <DropdownMenuTrigger as-child>
                  <Button
                    type="button"
                    variant="outline"
                    :class="['w-full justify-between rounded-xl font-normal h-10 px-4', !form.type ? 'text-muted-foreground' : 'text-foreground', errors.type ? 'border-destructive' : '']"
                  >
                    {{ form.type ? form.type.toUpperCase() : t('inventory.selectBorrowingType') }}
                    <ChevronDown class="w-4 h-4 opacity-50" />
                  </Button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="start" class="w-(--reka-dropdown-menu-trigger-width) min-w-(--reka-dropdown-menu-trigger-width) rounded-xl z-[1001]">
                  <DropdownMenuItem @select="form.type = 'lt'">LT</DropdownMenuItem>
                  <DropdownMenuItem @select="form.type = 'st'">ST</DropdownMenuItem>
                </DropdownMenuContent>
              </DropdownMenu>
            </FieldContent>
            <p v-if="isBorrowingTypeDisabled" class="text-[11px] text-muted-foreground mt-1 ml-0.5">{{ t('inventory.borrowingTypeCannotBeChanged') }}</p>
            <FieldError v-if="errors.type">{{ errors.type }}</FieldError>
          </Field>

          <!-- Price -->
          <Field :data-invalid="!!errors.price || undefined">
            <FieldLabel for="scan-edit-price">{{ t('inventory.price') }}</FieldLabel>
            <FieldContent>
              <CurrencyInput
                id="scan-edit-price"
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
                <DropdownMenuTrigger as-child>
                  <Button
                    type="button"
                    variant="outline"
                    :class="['w-full justify-between rounded-xl font-normal h-10 px-4', !form.classification ? 'text-muted-foreground' : 'text-foreground', errors.classification ? 'border-destructive' : '']"
                  >
                    {{ getClassificationLabel(form.classification) || t('inventory.selectClassification') }}
                    <ChevronDown class="w-4 h-4 opacity-50" />
                  </Button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="start" class="w-(--reka-dropdown-menu-trigger-width) min-w-(--reka-dropdown-menu-trigger-width) rounded-xl z-[1001]">
                  <DropdownMenuItem @select="form.classification = 'aset'">{{ t('inventory.classificationAsset') }}</DropdownMenuItem>
                  <DropdownMenuItem @select="form.classification = 'inventaris'">{{ t('inventory.classificationInventory') }}</DropdownMenuItem>
                </DropdownMenuContent>
              </DropdownMenu>
            </FieldContent>
            <FieldError v-if="errors.classification">{{ errors.classification }}</FieldError>
          </Field>

          <!-- Ownership -->
          <Field>
            <FieldLabel>
              <span>{{ t('inventory.ownership') }}<span class="text-rose-500">*</span></span>
            </FieldLabel>
            <FieldContent>
              <DropdownMenu>
                <DropdownMenuTrigger as-child>
                  <Button type="button" variant="outline" class="w-full justify-between rounded-xl font-normal h-10 px-4 text-foreground">
                    {{ form.is_non_owned ? t('inventory.managedOnly') : t('inventory.companyOwned') }}
                    <ChevronDown class="w-4 h-4 opacity-50" />
                  </Button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="start" class="w-(--reka-dropdown-menu-trigger-width) min-w-(--reka-dropdown-menu-trigger-width) rounded-xl z-[1001]">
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
                <DropdownMenuTrigger as-child>
                  <Button
                    type="button"
                    variant="outline"
                    :class="['w-full justify-between rounded-xl font-normal h-10 px-4', (!form.burden || form.burden === 'tidak_berubah') ? 'text-muted-foreground' : 'text-foreground', errors.burden ? 'border-destructive' : '']"
                  >
                    {{ getBurdenLabel(form.burden) }}
                    <ChevronDown class="w-4 h-4 opacity-50" />
                  </Button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="start" class="w-(--reka-dropdown-menu-trigger-width) min-w-(--reka-dropdown-menu-trigger-width) rounded-xl z-[1001]">
                  <DropdownMenuItem @select="form.burden = 'corporate'">{{ t('inventory.corporate') }}</DropdownMenuItem>
                  <DropdownMenuItem @select="form.burden = 'project'">{{ t('inventory.project') }}</DropdownMenuItem>
                </DropdownMenuContent>
              </DropdownMenu>
            </FieldContent>
            <FieldError v-if="errors.burden">{{ errors.burden }}</FieldError>
          </Field>

          <!-- Project -->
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
                width-class="w-full h-10 px-4 rounded-xl"
                :error="!!errors.project_id"
              />
            </FieldContent>
            <FieldError v-if="errors.project_id">{{ errors.project_id }}</FieldError>
          </Field>

          <!-- Warranty End Date -->
          <Field :data-invalid="!!errors.warranty_date || undefined">
            <FieldLabel for="scan-edit-warranty-date">{{ t('inventory.warrantyDate') }}</FieldLabel>
            <FieldContent>
              <input
                id="scan-edit-warranty-date"
                type="date"
                v-model="form.warranty_date"
                class="w-full px-4 py-2 border rounded-xl bg-background focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-colors h-10 text-sm"
                :class="[errors.warranty_date ? 'border-destructive' : 'border-input']"
              />
            </FieldContent>
            <FieldError v-if="errors.warranty_date">{{ errors.warranty_date }}</FieldError>
          </Field>
        </div>
      </Transition>
    </div>

    <!-- Card 3: Conditional Approval Documents & BoD/BoC Decision -->
    <div
      v-if="arrNeedApproval.includes(form.condition) || isBodBocFieldVisible"
      class="bg-card rounded-2xl border border-border overflow-hidden shadow-sm p-4"
    >
      <AssetDocumentsSection
        class="!pt-0 !border-t-0"
        :form="form"
        :errors="errors"
        :is-document-disabled="isDocumentDisabled"
        :is-bod-boc-field-visible="isBodBocFieldVisible"
        :bod-boc-decision-type="bodBocDecisionType"
        :arr-need-approval="arrNeedApproval"
        :trigger-memo-file-input="() => triggerInputById('edit-asset-memo-upload')"
        :trigger-lost-doc-file-input="() => triggerInputById('edit-asset-lost-doc-upload')"
        :trigger-bod-boc-file-input="() => triggerInputById('edit-asset-bod-boc-doc-upload')"
        :trigger-bod-boc-disapproval-file-input="() => triggerInputById('edit-asset-bod-boc-disapproval-doc-upload')"
        :handle-memo-upload="(e: any) => validateAndAssignDoc(e, 'memo_file', 'memo_file_name')"
        :handle-lost-doc-upload="(e: any) => validateAndAssignDoc(e, 'lost_doc_file', 'lost_doc_file_name')"
        :handle-bod-boc-file-upload="(e: any) => validateAndAssignDoc(e, 'bod_boc_approval_file', 'bod_boc_approval_file_name')"
        :handle-bod-boc-disapproval-file-upload="(e: any) => validateAndAssignDoc(e, 'bod_boc_disapproval_file', 'bod_boc_disapproval_file_name')"
        :handle-toggle-bod-boc-decision="handleToggleBodBocDecision"
        :view-memo-in-new-tab="() => openFileOrMedia(form.memo_file, selectedItem?.memo_url)"
        :view-lost-doc-in-new-tab="() => openFileOrMedia(form.lost_doc_file, selectedItem?.lost_doc_url)"
        :view-bod-boc-in-new-tab="() => openFileOrMedia(form.bod_boc_approval_file, selectedItem?.bod_boc_approval_url)"
        :view-bod-boc-disapproval-in-new-tab="() => openFileOrMedia(form.bod_boc_disapproval_file, selectedItem?.bod_boc_disapproval_url)"
      />
    </div>

    <!-- Required Indicator & Submit Actions -->
    <p class="text-xs text-rose-500 italic font-medium px-1">{{ t('inventory.requiredMarker') }}</p>
    <div class="border-t border-border pt-4 flex gap-3">
      <Button
        type="button"
        variant="white"
        size="lg"
        class="flex-1 rounded-xl h-11 text-sm font-semibold cursor-pointer"
        @click="emit('cancel')"
        :disabled="isProcessing"
      >
        {{ t('common.cancel') }}
      </Button>
      <Button
        type="submit"
        variant="primary"
        size="lg"
        class="flex-1 rounded-xl h-11 text-sm font-semibold relative cursor-pointer"
        :disabled="isProcessing"
      >
        <Loader2 v-if="isProcessing" class="absolute inset-0 m-auto h-5 w-5 animate-spin" />
        <span :class="{ 'opacity-0': isProcessing }" class="flex items-center justify-center">
          {{ t('inventory.saveChanges') }}
        </span>
      </Button>
    </div>
  </form>
</template>
