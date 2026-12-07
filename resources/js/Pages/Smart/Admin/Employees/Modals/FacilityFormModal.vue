<script setup lang="ts">
import { ref, computed, watch, onMounted, onUnmounted } from 'vue';
import { useI18n } from 'vue-i18n';
import axios from 'axios';
import { toast } from 'vue-sonner';
import { X, Loader2, ChevronDown, Check } from 'lucide-vue-next';
import { useModalLock } from '@/composables/useModalLock';
import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';
import { Field, FieldLabel, FieldContent, FieldError } from '@/Components/ui/field';
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuTrigger,
} from '@/Components/ui/dropdown-menu';

export type FacilityTypeValue = 'id_card' | 'parking_card' | 'email' | 'internet';

export interface EmployeeFacilityItem {
  id: number;
  employee_id: number;
  facility_type: FacilityTypeValue;
  facility_value: string;
  is_active: boolean;
  assigned_at?: string | null;
  assigned_at_raw?: string | null;
  assigned_by_npk?: string | null;
  revoked_at?: string | null;
  revoked_at_raw?: string | null;
  revoked_by_npk?: string | null;
}

const ALL_FACILITY_TYPES: FacilityTypeValue[] = ['id_card', 'parking_card', 'email', 'internet'];

interface Props {
  open: boolean;
  employeeId: number | null;
  employeeEmail?: string | null;
}

const props = defineProps<Props>();
const emit = defineEmits<{
  (e: 'update:open', val: boolean): void;
  (e: 'saved', facility: EmployeeFacilityItem): void;
}>();

const { t } = useI18n();

useModalLock(computed(() => props.open));

const facilityType = ref<FacilityTypeValue>('id_card');
const facilityValue = ref('');
const errors = ref<Record<string, string>>({});
const isSubmitting = ref(false);

const facilityTypeOptions = computed(() =>
  ALL_FACILITY_TYPES.map(type => ({
    id: type,
    name: t(`admin.facilityTypes.${type}`),
  }))
);

const valueLabel = computed(() =>
  t(`admin.facilityValueLabels.${facilityType.value}`)
);

const valuePlaceholder = computed(() =>
  t(`admin.facilityValuePlaceholders.${facilityType.value}`)
);

watch(
  () => props.open,
  (isOpen) => {
    if (!isOpen) return;
    errors.value = {};
    facilityType.value = 'id_card';
    facilityValue.value = '';
  }
);

const closeModal = () => {
  if (isSubmitting.value) return;
  emit('update:open', false);
};

const closeOnEscape = (e: KeyboardEvent) => {
  if (e.key === 'Escape' && props.open) {
    e.stopImmediatePropagation();
    closeModal();
  }
};

onMounted(() => {
  window.addEventListener('keydown', closeOnEscape, true);
});

onUnmounted(() => {
  window.removeEventListener('keydown', closeOnEscape, true);
});

const handleTypeChange = (nextType: FacilityTypeValue) => {
  const defaultEmail = props.employeeEmail && props.employeeEmail !== '-' ? props.employeeEmail : '';

  if (nextType === 'email' && !facilityValue.value.trim() && defaultEmail) {
    facilityValue.value = defaultEmail;
  } else if (facilityType.value === 'email' && nextType !== 'email' && facilityValue.value === defaultEmail) {
    facilityValue.value = '';
  }

  facilityType.value = nextType;
  delete errors.value.facility_type;
  delete errors.value.facility_value;
};

const handleSubmit = async () => {
  if (!props.employeeId || isSubmitting.value) return;

  isSubmitting.value = true;
  errors.value = {};

  try {
    const response = await axios.post(`/smart/employee-list/${props.employeeId}/facilities`, {
      facility_type: facilityType.value,
      facility_value: facilityValue.value,
    });

    toast.success(t('admin.facilitySaved'));
    emit('saved', response.data.facility);
    emit('update:open', false);
  } catch (err: any) {
    const validationErrors = err?.response?.data?.errors;
    if (validationErrors) {
      errors.value = Object.fromEntries(
        Object.entries(validationErrors).map(([k, v]) => [k, Array.isArray(v) ? v[0] : String(v)])
      );
    } else {
      toast.error(t('admin.saveFacilityFailed'));
    }
  } finally {
    isSubmitting.value = false;
  }
};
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
      <div
        v-if="open"
        class="fixed inset-0 z-[150] flex items-center justify-center bg-black/40 backdrop-blur-sm p-4 overscroll-contain"
        @click="closeModal"
      >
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
            class="bg-card w-full max-w-[540px] rounded-[14px] shadow-2xl overflow-hidden flex flex-col max-h-[90vh]"
            @click.stop
          >
            <!-- Modal Header -->
            <div class="flex items-center justify-between pt-3 pb-2 px-4 border-b border-border shrink-0">
              <h3 class="text-lg font-bold text-foreground">{{ t('admin.inputFacility') }}</h3>
              <button
                type="button"
                @click="closeModal"
                :disabled="isSubmitting"
                class="p-2 hover:bg-muted rounded-full transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
              >
                <X class="w-5 h-5 text-muted-foreground cursor-pointer" />
              </button>
            </div>

            <!-- Modal Body -->
            <form @submit.prevent="handleSubmit" class="flex flex-col flex-1 overflow-hidden">
              <div class="p-6 overflow-y-auto flex-1 space-y-6">
                <!-- Facility Type -->
                <Field :data-invalid="!!errors.facility_type || undefined">
                  <FieldLabel for="facility-type">
                    <span>{{ t('admin.facilityType') }}<span class="text-rose-500">*</span></span>
                  </FieldLabel>
                  <FieldContent>
                    <DropdownMenu>
                      <DropdownMenuTrigger asChild>
                        <Button
                          id="facility-type"
                          type="button"
                          variant="outline"
                          :class="[
                            'w-full justify-between rounded-[14px] font-normal bg-background text-foreground',
                            errors.facility_type ? '!border-destructive' : '',
                          ]"
                        >
                          <span class="truncate">{{ t(`admin.facilityTypes.${facilityType}`) }}</span>
                          <ChevronDown class="w-4 h-4 opacity-50 shrink-0 ml-2" />
                        </Button>
                      </DropdownMenuTrigger>
                      <DropdownMenuContent class="w-(--reka-dropdown-menu-trigger-width) min-w-[220px] rounded-[14px] z-[10000]" align="start" :side-offset="4">
                        <DropdownMenuItem
                          v-for="opt in facilityTypeOptions"
                          :key="opt.id"
                          @select="handleTypeChange(opt.id)"
                          class="flex items-center justify-between cursor-pointer"
                        >
                          <span>{{ opt.name }}</span>
                          <Check v-if="facilityType === opt.id" class="w-4 h-4 text-primary shrink-0" />
                        </DropdownMenuItem>
                      </DropdownMenuContent>
                    </DropdownMenu>
                  </FieldContent>
                  <FieldError v-if="errors.facility_type">{{ errors.facility_type }}</FieldError>
                </Field>

                <!-- Facility Value / Detail -->
                <Field :data-invalid="!!errors.facility_value || undefined">
                  <FieldLabel for="facility-value">
                    <span>{{ valueLabel }}</span>
                  </FieldLabel>
                  <FieldContent>
                    <Input
                      id="facility-value"
                      v-model="facilityValue"
                      type="text"
                      :inputmode="facilityType === 'email' ? 'email' : 'text'"
                      autocomplete="off"
                      :placeholder="valuePlaceholder"
                      :class="[
                        'rounded-[14px]',
                        errors.facility_value ? 'border-destructive focus-visible:ring-destructive' : '',
                      ]"
                    />
                    <p v-if="facilityType === 'internet'" class="text-xs text-muted-foreground mt-1">
                      {{ t('admin.facilityInternetHint') }}
                    </p>
                  </FieldContent>
                  <FieldError v-if="errors.facility_value">{{ errors.facility_value }}</FieldError>
                </Field>
              </div>

              <!-- Modal Footer -->
              <div class="py-3 px-4 border-t border-border flex items-center justify-between shrink-0">
                <p class="text-sm text-rose-500 italic font-medium">{{ t('inventory.requiredMarker') }}</p>
                <div class="flex items-center gap-3">
                  <Button
                    type="button"
                    @click="closeModal"
                    :disabled="isSubmitting"
                    variant="white"
                    size="xl"
                  >
                    {{ t('common.cancel') }}
                  </Button>
                  <Button
                    type="submit"
                    :disabled="isSubmitting"
                    variant="primary"
                    size="xl"
                    class="relative"
                  >
                    <Loader2 v-if="isSubmitting" class="absolute inset-0 m-auto h-5 w-5 animate-spin" />
                    <span :class="{ 'opacity-0': isSubmitting }">
                      {{ t('admin.inputFacility') }}
                    </span>
                  </Button>
                </div>
              </div>
            </form>
          </div>
        </Transition>
      </div>
    </Transition>
  </Teleport>
</template>
