<script setup lang="ts">
/**
 * CorrectiveMaintenanceTab Component.
 * Provides a structured 2-column input form for recording SMART corrective maintenance
 * with optional code, organizer-scoped TiSu categories, and before/after attachments.
 */
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { ChevronDown, Trash2 } from 'lucide-vue-next';
import { Button } from '@/Components/ui/button';
import { Field, FieldLabel, FieldContent, FieldError } from '@/Components/ui/field';
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuTrigger,
} from '@/Components/ui/dropdown-menu';
import Combobox from '@/Components/Combobox.vue';
import CurrencyInput from '@/Components/CurrencyInput.vue';
import CorrectiveAutoOkPreventiveToggle from '@/Pages/Smart/Admin/PreventiveMaintenance/Components/CorrectiveAutoOkPreventiveToggle.vue';
import {
  useCorrectiveMaintenanceForm,
  type AttachmentKind,
  type UserOption,
} from '@/composables/useCorrectiveMaintenanceForm';

const props = defineProps<{
  asset: any;
  users?: UserOption[];
  activeBorrowing?: any;
  preventiveMaintenanceId?: number | null;
  initialProblem?: string | null;
  initialProblemAttachment?: File | null;
}>();

const emit = defineEmits<{
  (e: 'saved', payload: { maintenance: any; assetCondition: string }): void;
  (e: 'submitting', isSubmitting: boolean): void;
}>();

const { t } = useI18n();

const problemFileInputRef = ref<HTMLInputElement | null>(null);
const solutionFileInputRef = ref<HTMLInputElement | null>(null);

const {
  form,
  errors,
  isSubmitting,
  availableUsers,
  availableCategories,
  availableCategoryDetails,
  eligibleAutoOkSchedules,
  canAutoOkPreventive,
  resetForm: baseResetForm,
  setAttachment,
  viewAttachment,
  submitForm,
} = useCorrectiveMaintenanceForm(
  () => props.asset,
  () => props.users,
  (payload) => emit('saved', payload),
  (submitting) => emit('submitting', submitting),
  () => props.activeBorrowing,
  () => props.preventiveMaintenanceId,
  () => ({
    problemNote: props.initialProblem,
    attachment: props.initialProblemAttachment,
  })
);

const resetForm = () => {
  baseResetForm();
  if (problemFileInputRef.value) problemFileInputRef.value.value = '';
  if (solutionFileInputRef.value) solutionFileInputRef.value.value = '';
};

const handleFileUpload = (kind: AttachmentKind, e: Event) => {
  const target = e.target as HTMLInputElement;
  const file = target.files?.[0];
  if (!file) return;

  const ok = setAttachment(kind, file);
  if (!ok) {
    target.value = '';
  }
};

const handleDeleteAttachment = (kind: AttachmentKind) => {
  setAttachment(kind, null);
  if (kind === 'problem' && problemFileInputRef.value) problemFileInputRef.value.value = '';
  if (kind === 'solution' && solutionFileInputRef.value) solutionFileInputRef.value.value = '';
};

defineExpose({
  submitForm,
  resetForm,
  isSubmitting,
});
</script>

<template>
  <div class="grid grid-cols-1 md:grid-cols-2 gap-x-12 gap-y-6">
    <!-- Left Column -->
    <div class="space-y-6">
      <!-- Code / Reference (Optional) -->
      <Field :data-invalid="!!errors.code || undefined">
        <FieldLabel>
          <span>{{ t('inventory.maintenanceCode') }}</span>
        </FieldLabel>
        <FieldContent>
          <input
            v-model="form.code"
            type="text"
            maxlength="255"
            :placeholder="t('inventory.maintenanceCodePlaceholder')"
            class="w-full px-4 py-2 border rounded-[14px] text-sm h-10 transition-colors bg-background focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary"
            :class="[errors.code ? 'border-destructive focus:ring-destructive/20 focus:border-destructive' : 'border-input']"
          />
        </FieldContent>
        <FieldError v-if="errors.code">{{ errors.code }}</FieldError>
      </Field>

      <!-- Category (Organizer-scoped from RE_TICKETING) -->
      <Field v-if="availableCategories.length > 0" :data-invalid="!!errors.category_id || undefined">
        <FieldLabel>
          <span>{{ t('inventory.category') }}</span>
        </FieldLabel>
        <FieldContent>
          <Combobox
            v-model="form.category_id"
            :options="availableCategories"
            :placeholder="t('inventory.categoryPlaceholder')"
            :error="!!errors.category_id"
            widthClass="w-full"
          />
        </FieldContent>
        <FieldError v-if="errors.category_id">{{ errors.category_id }}</FieldError>
      </Field>

      <!-- Category Detail (Dependent on Category) -->
      <Field v-if="availableCategories.length > 0" :data-invalid="!!errors.category_detail_id || undefined">
        <FieldLabel>
          <span>{{ t('inventory.categoryDetail') }}</span>
        </FieldLabel>
        <FieldContent>
          <Combobox
            v-model="form.category_detail_id"
            :options="availableCategoryDetails"
            :placeholder="t('inventory.categoryDetailPlaceholder')"
            :disabled="!form.category_id || availableCategoryDetails.length === 0"
            :error="!!errors.category_detail_id"
            widthClass="w-full"
          />
        </FieldContent>
        <FieldError v-if="errors.category_detail_id">{{ errors.category_detail_id }}</FieldError>
      </Field>

      <!-- User (Combobox defaulting to borrower) -->
      <Field :data-invalid="!!errors.user_id || undefined">
        <FieldLabel>
          <span>{{ t('inventory.maintenanceUser') }}</span>
        </FieldLabel>
        <FieldContent>
          <Combobox
            v-model="form.user_id"
            :options="availableUsers"
            :placeholder="t('inventory.userSelectPlaceholder')"
            :error="!!errors.user_id"
            widthClass="w-full"
          />
        </FieldContent>
        <FieldError v-if="errors.user_id">{{ errors.user_id }}</FieldError>
      </Field>

      <!-- Condition After Maintenance -->
      <Field :data-invalid="!!errors.condition || undefined">
        <FieldLabel>
          <span>{{ t('inventory.conditionAfterMaintenance') }}<span class="text-rose-500">*</span></span>
        </FieldLabel>
        <FieldContent>
          <DropdownMenu>
            <DropdownMenuTrigger asChild>
              <Button
                type="button"
                variant="outline"
                class="w-full justify-between rounded-[14px] font-normal h-10 px-4"
                :class="[errors.condition ? 'border-destructive' : '']"
              >
                {{ ({
                  'tidak_berubah': t('inventory.conditionUnchanged'),
                  'bagus': t('inventory.conditionGood'),
                  'rusak': t('inventory.conditionDamaged'),
                  'ditandai_rusak_total': t('inventory.conditionMarkedTotalDamage'),
                } as Record<string, string>)[form.condition] ?? form.condition }}
                <ChevronDown class="w-4 h-4 opacity-50" />
              </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="start" class="w-(--reka-dropdown-menu-trigger-width) min-w-(--reka-dropdown-menu-trigger-width) rounded-[14px] z-[1001]">
              <DropdownMenuItem @select="form.condition = 'tidak_berubah'">{{ t('inventory.conditionUnchanged') }}</DropdownMenuItem>
              <DropdownMenuItem @select="form.condition = 'bagus'">{{ t('inventory.conditionGood') }}</DropdownMenuItem>
              <DropdownMenuItem @select="form.condition = 'rusak'">{{ t('inventory.conditionDamaged') }}</DropdownMenuItem>
              <DropdownMenuItem @select="form.condition = 'ditandai_rusak_total'">{{ t('inventory.conditionMarkedTotalDamage') }}</DropdownMenuItem>
            </DropdownMenuContent>
          </DropdownMenu>
        </FieldContent>
        <FieldError v-if="errors.condition">{{ errors.condition }}</FieldError>
      </Field>
    </div>

    <!-- Right Column -->
    <div class="space-y-6">
      <!-- Maintained Date -->
      <Field :data-invalid="!!errors.maintained_at || undefined">
        <FieldLabel>
          <span>{{ t('inventory.date') }}<span class="text-rose-500">*</span></span>
        </FieldLabel>
        <FieldContent>
          <input
            v-model="form.maintained_at"
            type="date"
            class="w-full px-4 py-2 border rounded-[14px] bg-background focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-colors text-sm h-10"
            :class="[errors.maintained_at ? 'border-destructive focus:ring-destructive/20 focus:border-destructive' : 'border-input']"
          />
        </FieldContent>
        <FieldError v-if="errors.maintained_at">{{ errors.maintained_at }}</FieldError>
      </Field>

      <!-- Cost -->
      <Field :data-invalid="!!errors.cost || undefined">
        <FieldLabel>
          <span>{{ t('inventory.cost') }}<span class="text-rose-500">*</span></span>
        </FieldLabel>
        <FieldContent>
          <CurrencyInput
            v-model="form.cost"
            prefix="Rp"
            placeholder="0"
            :error="!!errors.cost"
          />
        </FieldContent>
        <FieldError v-if="errors.cost">{{ errors.cost }}</FieldError>
      </Field>

      <!-- Before Attachment (Problem) -->
      <Field :data-invalid="!!errors.attachment_problem || undefined">
        <FieldLabel>
          <span>{{ t('inventory.attachmentProblem') }}</span>
        </FieldLabel>
        <FieldContent>
          <div class="flex items-center gap-2">
            <div
              class="flex-1 px-3 py-2 text-sm border rounded-[10px] bg-muted/40 truncate h-10 flex items-center"
              :class="[
                form.attachment_problem_name
                  ? 'cursor-pointer hover:bg-muted/20 hover:text-primary transition-colors text-foreground font-medium underline decoration-dotted'
                  : 'text-muted-foreground cursor-default',
                errors.attachment_problem ? 'border-destructive' : 'border-input',
              ]"
              @click="form.attachment_problem_name && viewAttachment('problem')"
            >
              {{ form.attachment_problem_name || t('inventory.noProofSelected') }}
            </div>
            <input
              ref="problemFileInputRef"
              type="file"
              class="hidden"
              accept=".pdf,.jpg,.jpeg,.png,.webp"
              @change="(e) => handleFileUpload('problem', e)"
            />
            <Button type="button" size="lg" class="shrink-0" @click="problemFileInputRef?.click()">
              {{ t('inventory.chooseFile') }}
            </Button>
            <Button
              type="button"
              variant="destructive"
              size="icon"
              class="w-9 shrink-0"
              :disabled="!form.attachment_problem_name"
              @click="handleDeleteAttachment('problem')"
            >
              <Trash2 class="w-4 h-4" />
            </Button>
          </div>
        </FieldContent>
        <FieldError v-if="errors.attachment_problem">{{ errors.attachment_problem }}</FieldError>
      </Field>

      <!-- After Attachment (Solution) -->
      <Field :data-invalid="!!errors.attachment_solution || undefined">
        <FieldLabel>
          <span>{{ t('inventory.attachmentSolution') }}</span>
        </FieldLabel>
        <FieldContent>
          <div class="flex items-center gap-2">
            <div
              class="flex-1 px-3 py-2 text-sm border rounded-[10px] bg-muted/40 truncate h-10 flex items-center"
              :class="[
                form.attachment_solution_name
                  ? 'cursor-pointer hover:bg-muted/20 hover:text-primary transition-colors text-foreground font-medium underline decoration-dotted'
                  : 'text-muted-foreground cursor-default',
                errors.attachment_solution ? 'border-destructive' : 'border-input',
              ]"
              @click="form.attachment_solution_name && viewAttachment('solution')"
            >
              {{ form.attachment_solution_name || t('inventory.noProofSelected') }}
            </div>
            <input
              ref="solutionFileInputRef"
              type="file"
              class="hidden"
              accept=".pdf,.jpg,.jpeg,.png,.webp"
              @change="(e) => handleFileUpload('solution', e)"
            />
            <Button type="button" size="lg" class="shrink-0" @click="solutionFileInputRef?.click()">
              {{ t('inventory.chooseFile') }}
            </Button>
            <Button
              type="button"
              variant="destructive"
              size="icon"
              class="w-9 shrink-0"
              :disabled="!form.attachment_solution_name"
              @click="handleDeleteAttachment('solution')"
            >
              <Trash2 class="w-4 h-4" />
            </Button>
          </div>
        </FieldContent>
        <FieldError v-if="errors.attachment_solution">{{ errors.attachment_solution }}</FieldError>
      </Field>

      <!-- Problem -->
      <Field :data-invalid="!!errors.subject_problem || undefined">
        <FieldLabel>
          <span>{{ t('inventory.problem') }}<span class="text-rose-500">*</span></span>
        </FieldLabel>
        <FieldContent>
          <textarea
            v-model="form.subject_problem"
            rows="3"
            maxlength="2000"
            :placeholder="t('inventory.problemPlaceholder')"
            class="w-full px-4 py-2 border rounded-[14px] bg-background focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-colors text-sm resize-none"
            :class="[errors.subject_problem ? 'border-destructive focus:ring-destructive/20 focus:border-destructive' : 'border-input']"
          />
        </FieldContent>
        <FieldError v-if="errors.subject_problem">{{ errors.subject_problem }}</FieldError>
      </Field>

      <!-- Solution -->
      <Field :data-invalid="!!errors.action_solution || undefined">
        <FieldLabel>
          <span>{{ t('inventory.solution') }}<span class="text-rose-500">*</span></span>
        </FieldLabel>
        <FieldContent>
          <textarea
            v-model="form.action_solution"
            rows="3"
            maxlength="2000"
            :placeholder="t('inventory.solutionPlaceholder')"
            class="w-full px-4 py-2 border rounded-[14px] bg-background focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-colors text-sm resize-none"
            :class="[errors.action_solution ? 'border-destructive focus:ring-destructive/20 focus:border-destructive' : 'border-input']"
          />
        </FieldContent>
        <FieldError v-if="errors.action_solution">{{ errors.action_solution }}</FieldError>
      </Field>
    </div>

    <!-- Optional Auto-OK Preventive Maintenance Toggle (spans full width below columns) -->
    <div v-if="canAutoOkPreventive" class="md:col-span-2">
      <CorrectiveAutoOkPreventiveToggle
        v-model="form.auto_ok_preventive"
        :schedules="eligibleAutoOkSchedules"
      />
    </div>
  </div>
</template>
