<script setup lang="ts">
/**
 * Asset section of the Input New Stock modal handling asset attributes, condition, location, and registration.
 */
import { ref, computed, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { ChevronDown, Trash2 } from 'lucide-vue-next';
import Combobox from '@/Components/Combobox.vue';
import Checkbox from '@/Components/ui/checkbox/Checkbox.vue';
import { Button } from '@/Components/ui/button';
import LocationCombobox from '@/Components/LocationCombobox.vue';
import CurrencyInput from '@/Components/CurrencyInput.vue';
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuTrigger,
} from '@/Components/ui/dropdown-menu';
import { Field, FieldLabel, FieldContent, FieldError } from '@/Components/ui/field';

interface LocationItem {
  id: number;
  name: string;
  full_name?: string;
  [key: string]: any;
}

interface ProjectItem {
  id_project: number;
  project_name: string;
  no_project?: string;
}

const props = defineProps<{
  form: any;
  errors: Record<string, string>;
  locations: LocationItem[];
  projects?: ProjectItem[];
  isComp: boolean;
  isKend: boolean;
  isSoft?: boolean;
  lotReady: boolean;
  isConsumable?: boolean;
}>();

const { t } = useI18n();

const photoFileInputRef = ref<HTMLInputElement | null>(null);

const projectOptions = computed(() => {
  return (props.projects || [])
    .filter(p => Boolean(p.no_project?.trim() && p.project_name?.trim()))
    .map(p => ({
      id: p.id_project,
      name: `[${p.no_project}] ${p.project_name}`,
    }));
});

const licenseType = computed({
  get: () => props.form.license_type || (props.form.license_exp_date ? 'Subscription' : 'Subscription'),
  set: (val: 'Subscription' | 'Perpetual') => {
    props.form.license_type = val;
    if (val === 'Perpetual') {
      props.form.license_exp_date = null;
      props.form.renewal_reminder = null;
      if (props.errors.license_exp_date) {
        delete props.errors.license_exp_date;
      }
    }
  }
});

watch(() => props.form.license_type, (val) => {
  if (val === 'Perpetual') {
    props.form.license_exp_date = null;
    props.form.renewal_reminder = null;
    if (props.errors.license_exp_date) {
      delete props.errors.license_exp_date;
    }
  }
});

defineExpose({
  licenseType,
});

const onSelectBurden = (burden: 'corporate' | 'project') => {
  props.form.burden = burden;
  if (burden !== 'project') {
    props.form.project_id = null;
  }
};

const onToggleInputAsset = (checked: boolean | 'indeterminate' | null | undefined) => {
  props.form.input_asset = checked === true;
  if (!props.form.input_asset) {
    props.form.asset_specification = '';
    props.form.borrowing_type = 'lt';
    props.form.condition = 'bagus';
    props.form.location_id = null;
    props.form.price = '';
    props.form.classification = 'aset';
    props.form.is_non_owned = false;
    props.form.burden = 'corporate';
    props.form.project_id = null;
    props.form.photo = null;
    props.form.photo_name = '';
    props.form.plate_number = '';
    props.form.is_bulk = false;
    props.form.bulk_quantity = '';
    props.form.license_exp_date = null;
    props.form.renewal_reminder = null;
    props.form.serial_number = '';
    props.form.warranty_date = null;
    props.form.license_type = 'Subscription';
  }
};

const isBulkMultiple = computed(() => Boolean(props.form.is_bulk) && Number(props.form.bulk_quantity) > 1);
watch(isBulkMultiple, (multiple) => {
  if (multiple) {
    props.form.serial_number = '';
    if (props.errors.serial_number) {
      delete props.errors.serial_number;
    }
  }
});

const onToggleIsBulk = (checked: boolean | 'indeterminate' | null | undefined) => {
  props.form.is_bulk = checked === true;
  if (!props.form.is_bulk) {
    props.form.bulk_quantity = '';
    if (props.errors.bulk_quantity) {
      delete props.errors.bulk_quantity;
    }
  }
};

const triggerPhotoFileInput = () => {
  photoFileInputRef.value?.click();
};

const handlePhotoFileUpload = (e: Event) => {
  const target = e.target as HTMLInputElement;
  const file = target.files?.[0];
  if (!file) return;

  const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
  if (!allowedTypes.includes(file.type)) {
    alert(t('inventory.invalidFileFormat'));
    target.value = '';
    return;
  }
  if (file.size > 1024 * 1024) {
    alert(t('inventory.fileTooLarge1Mb'));
    target.value = '';
    return;
  }

  props.form.photo = file;
  props.form.photo_name = file.name;
};

const handleDeletePhoto = () => {
  props.form.photo = null;
  props.form.photo_name = '';
  if (photoFileInputRef.value) {
    photoFileInputRef.value.value = '';
  }
};

const hasPhoto = computed(() => Boolean(props.form.photo || props.form.photo_name));

const viewPhotoInNewTab = () => {
  if (props.form.photo) {
    window.open(URL.createObjectURL(props.form.photo), '_blank');
  }
};

const getConditionLabel = (cond: string) => {
  if (cond === 'bagus') return t('inventory.conditionGood');
  if (cond === 'rusak') return t('inventory.conditionDamaged');
  return cond || '';
};

const getClassificationLabel = (cls: string) => {
  if (cls === 'aset') return t('inventory.classificationAsset');
  if (cls === 'inventaris') return t('inventory.classificationInventory');
  return cls || '';
};
</script>

<template>
  <div v-if="!isConsumable && lotReady" class="space-y-6 pt-4 border-t border-border">
    <!-- Input Aset dengan LOT di atas checkmark -->
    <div class="flex items-center space-x-2">
      <Checkbox
        id="input-asset-check"
        :model-value="form.input_asset"
        @update:model-value="onToggleInputAsset"
      />
      <label
        for="input-asset-check"
        class="text-sm font-semibold text-foreground cursor-pointer select-none leading-none peer-disabled:cursor-not-allowed peer-disabled:opacity-70"
      >
        {{ t('inventory.inputAssetWithLotAbove') }}
      </label>
    </div>

    <!-- Asset Form -->
    <div v-if="form.input_asset" class="p-4 rounded-[14px] bg-muted/20 border border-border/80 space-y-6">
      <div class="grid grid-cols-1 md:grid-cols-2 gap-x-12 gap-y-6">
        <!-- Left Column -->
        <div class="space-y-6">
          <!-- Specification (optional for non-COMP, required for COMP) -->
          <Field :data-invalid="!!errors.asset_specification || undefined">
            <FieldLabel for="new-asset-specification">
              <span>{{ t('inventory.specification') }}<span v-if="isComp" class="text-rose-500">*</span></span>
            </FieldLabel>
            <FieldContent>
              <textarea
                id="new-asset-specification"
                v-model="form.asset_specification"
                rows="3"
                maxlength="255"
                :placeholder="t('inventory.specificationPlaceholder')"
                class="w-full px-4 py-2 border rounded-[14px] bg-background focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-colors text-sm resize-none"
                :class="[errors.asset_specification ? 'border-destructive focus:ring-destructive/20 focus:border-destructive' : 'border-input']"
              />
            </FieldContent>
            <FieldError v-if="errors.asset_specification">{{ errors.asset_specification }}</FieldError>
          </Field>

          <!-- Type / Borrowing Type (LT, ST) -->
          <Field :data-invalid="!!errors.borrowing_type || undefined">
            <FieldLabel>
              <span>{{ t('inventory.borrowingType') }}<span class="text-rose-500">*</span></span>
            </FieldLabel>
            <FieldContent>
              <DropdownMenu>
                <DropdownMenuTrigger asChild>
                  <Button
                    variant="outline"
                    class="w-full justify-between rounded-[14px] font-normal h-10 px-4"
                    :class="[!form.borrowing_type ? 'text-muted-foreground' : 'text-foreground', errors.borrowing_type ? 'border-destructive' : '']"
                  >
                    {{ form.borrowing_type ? form.borrowing_type.toUpperCase() : t('inventory.selectBorrowingType') }}
                    <ChevronDown class="w-4 h-4 opacity-50" />
                  </Button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="start" class="w-(--reka-dropdown-menu-trigger-width) min-w-(--reka-dropdown-menu-trigger-width) rounded-[14px] z-[1001]">
                  <DropdownMenuItem @select="form.borrowing_type = 'lt'">LT</DropdownMenuItem>
                  <DropdownMenuItem @select="form.borrowing_type = 'st'">ST</DropdownMenuItem>
                </DropdownMenuContent>
              </DropdownMenu>
            </FieldContent>
            <FieldError v-if="errors.borrowing_type">{{ errors.borrowing_type }}</FieldError>
          </Field>

          <!-- Condition (bagus, rusak) -->
          <Field v-if="!isSoft" :data-invalid="!!errors.condition || undefined">
            <FieldLabel>
              <span>{{ t('inventory.condition') }}<span class="text-rose-500">*</span></span>
            </FieldLabel>
            <FieldContent>
              <DropdownMenu>
                <DropdownMenuTrigger asChild>
                  <Button
                    variant="outline"
                    class="w-full justify-between rounded-[14px] font-normal h-10 px-4"
                    :class="[!form.condition ? 'text-muted-foreground' : 'text-foreground', errors.condition ? 'border-destructive' : '']"
                  >
                    {{ getConditionLabel(form.condition) || t('inventory.selectCondition') }}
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
                  <Button
                    variant="outline"
                    class="w-full justify-between rounded-[14px] font-normal h-10 px-4"
                    :class="[form.qc_pass === null ? 'text-muted-foreground' : (form.qc_pass ? 'text-emerald-600 dark:text-emerald-500 font-semibold' : 'text-rose-600 dark:text-rose-500 font-semibold'), errors.qc_pass ? 'border-destructive' : '']"
                  >
                    {{ form.qc_pass === null ? t('inventory.selectQualityControl') : (form.qc_pass ? t('inventory.qcPass') : t('inventory.qcFail')) }}
                    <ChevronDown class="w-4 h-4 opacity-50" />
                  </Button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="start" class="w-(--reka-dropdown-menu-trigger-width) min-w-(--reka-dropdown-menu-trigger-width) rounded-[14px] z-[1001]">
                  <DropdownMenuItem class="text-emerald-600 dark:text-emerald-500 font-semibold" @select="form.qc_pass = true; delete errors.qc_pass;">{{ t('inventory.qcPass') }}</DropdownMenuItem>
                  <DropdownMenuItem class="text-rose-600 dark:text-rose-500 font-semibold" @select="form.qc_pass = false; delete errors.qc_pass;">{{ t('inventory.qcFail') }}</DropdownMenuItem>
                </DropdownMenuContent>
              </DropdownMenu>
            </FieldContent>
            <FieldError v-if="errors.qc_pass">{{ errors.qc_pass }}</FieldError>
          </Field>

          <!-- Software License Expiration Date (with integrated License Type Dropdown) -->
          <Field v-if="isSoft" :data-invalid="!!errors.license_exp_date || undefined">
            <FieldLabel for="new-asset-exp-date">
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
                  id="new-asset-exp-date"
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
            <FieldLabel for="new-asset-renewal-reminder">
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
                    id="new-asset-renewal-reminder"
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
            <FieldLabel for="new-asset-serial-number">
              <span>{{ t('inventory.serialNumber') }}</span>
            </FieldLabel>
            <FieldContent>
              <input
                id="new-asset-serial-number"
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
            <FieldLabel for="new-asset-warranty-date">
              <span>{{ t('inventory.warrantyDate') }}</span>
            </FieldLabel>
            <FieldContent>
              <input
                id="new-asset-warranty-date"
                type="date"
                v-model="form.warranty_date"
                class="w-full px-4 py-2 border rounded-[14px] bg-background focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-colors h-10 text-sm"
                :class="[errors.warranty_date ? 'border-destructive focus:ring-destructive/20 focus:border-destructive' : 'border-input']"
              />
            </FieldContent>
            <FieldError v-if="errors.warranty_date">{{ errors.warranty_date }}</FieldError>
          </Field>

          <!-- Bulk Creation (Only when not vehicle category) -->
          <Field v-if="!isKend" :data-invalid="!!errors.bulk_quantity || undefined">
            <FieldContent>
              <div class="flex items-center gap-2 w-full pt-2">
                <Checkbox
                  id="auto-create-checkbox"
                  :model-value="form.is_bulk"
                  @update:model-value="onToggleIsBulk"
                />
                <label for="auto-create-checkbox" class="cursor-pointer select-none text-sm font-medium text-foreground">
                  {{ t('inventory.autoCreateLabelPrefix') }}
                </label>
                <input
                  type="number"
                  v-model="form.bulk_quantity"
                  placeholder="..."
                  min="1"
                  :disabled="!form.is_bulk"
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
          <!-- Location (combobox list all active location) -->
          <Field v-if="!isSoft" :data-invalid="!!errors.location_id || undefined">
            <FieldLabel for="new-asset-location">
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

          <!-- Price / Harga (freetext, formatted currency) -->
          <Field :data-invalid="!!errors.price || undefined">
            <FieldLabel for="new-asset-price">
              <span>{{ t('inventory.price') }}</span>
            </FieldLabel>
            <FieldContent>
              <CurrencyInput
                id="new-asset-price"
                v-model="form.price"
                :error="!!errors.price"
                placeholder="0"
              />
            </FieldContent>
            <FieldError v-if="errors.price">{{ errors.price }}</FieldError>
          </Field>

          <!-- Classification (selection: Aset, Inventaris - without decide button) -->
          <Field :data-invalid="!!errors.classification || undefined">
            <FieldLabel>
              <span>{{ t('inventory.classification') }}<span class="text-rose-500">*</span></span>
            </FieldLabel>
            <FieldContent>
              <DropdownMenu>
                <DropdownMenuTrigger asChild>
                  <Button
                    variant="outline"
                    class="w-full justify-between rounded-[14px] font-normal h-10 px-4"
                    :class="[!form.classification ? 'text-muted-foreground' : 'text-foreground', errors.classification ? 'border-destructive' : '']"
                  >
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
                  <Button
                    variant="outline"
                    class="w-full justify-between rounded-[14px] font-normal h-10 px-4 text-foreground"
                  >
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

          <!-- Burden / Pembebanan (below Ownership input and above Photo) -->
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
            <FieldLabel for="new-asset-project">
              <span>{{ t('inventory.project') }}<span class="text-rose-500">*</span></span>
            </FieldLabel>
            <FieldContent>
              <Combobox
                id="new-asset-project"
                :model-value="form.project_id"
                :options="projectOptions"
                :placeholder="t('inventory.selectProject')"
                :error="!!errors.project_id"
                width-class="w-full"
                @update:model-value="(val) => { form.project_id = val ? Number(val) : null; }"
              />
            </FieldContent>
            <FieldError v-if="errors.project_id">{{ errors.project_id }}</FieldError>
          </Field>

          <!-- Photo (file upload + deleteIconButton) -->
          <Field :data-invalid="!!errors.photo || undefined">
            <FieldLabel>
              <span>{{ t('inventory.photo') }}</span>
            </FieldLabel>
            <FieldContent>
              <div class="space-y-1">
                <div class="flex items-center gap-2">
                  <div
                    data-testid="asset-photo-preview"
                    class="flex-1 px-3 py-2 text-sm border rounded-[10px] bg-muted/40 truncate h-10 flex items-center"
                    :class="[
                      hasPhoto
                        ? 'cursor-pointer hover:bg-muted/20 hover:text-primary transition-colors text-foreground font-medium underline decoration-dotted'
                        : 'text-muted-foreground cursor-default',
                      errors.photo ? 'border-destructive' : 'border-input',
                    ]"
                    @click="hasPhoto && viewPhotoInNewTab()"
                  >
                    {{ form.photo_name || t('inventory.noPhotoSelected') }}
                  </div>
                  <input
                    ref="photoFileInputRef"
                    type="file"
                    class="hidden"
                    accept=".jpg,.jpeg,.png,.webp"
                    @change="handlePhotoFileUpload"
                  />
                  <Button
                    type="button"
                    size="lg"
                    class="shrink-0"
                    @click="triggerPhotoFileInput"
                  >
                    {{ t('inventory.chooseFile') }}
                  </Button>
                  <Button
                    type="button"
                    variant="destructive"
                    size="icon"
                    class="w-9 shrink-0"
                    :disabled="!hasPhoto"
                    @click="handleDeletePhoto"
                  >
                    <Trash2 class="w-4 h-4" />
                  </Button>
                </div>
                <p class="text-[10px] text-muted-foreground ml-1">{{ t('inventory.maxFileSize1Mb') }}</p>
              </div>
            </FieldContent>
            <FieldError v-if="errors.photo">{{ errors.photo }}</FieldError>
          </Field>

          <!-- Plate Number / Nopol* (only if category.code === 'KEND') -->
          <Field v-if="isKend" :data-invalid="!!errors.plate_number || undefined">
            <FieldLabel for="new-asset-plate-number">
              <span>{{ t('inventory.plateNumber') }}<span class="text-rose-500">*</span></span>
            </FieldLabel>
            <FieldContent>
              <input
                id="new-asset-plate-number"
                v-model="form.plate_number"
                type="text"
                maxlength="20"
                placeholder="B 1234 ABC"
                class="w-full px-4 py-2 border rounded-[14px] bg-background focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-colors h-10 text-sm uppercase"
                :class="[errors.plate_number ? 'border-destructive focus:ring-destructive/20 focus:border-destructive' : 'border-input']"
              />
            </FieldContent>
            <FieldError v-if="errors.plate_number">{{ errors.plate_number }}</FieldError>
          </Field>
        </div>
      </div>
    </div>
  </div>
</template>
