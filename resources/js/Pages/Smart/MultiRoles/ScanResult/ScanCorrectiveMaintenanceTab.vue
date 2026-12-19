<script setup lang="ts">
/**
 * ScanCorrectiveMaintenanceTab Component.
 * Mobile-optimized corrective maintenance recording matching CorrectiveMaintenanceTab rules,
 * featuring camera capture support for before (problem) and after (solution) attachments.
 */
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { toast } from 'vue-sonner';
import { ChevronDown, Loader2, Camera, Trash2 } from 'lucide-vue-next';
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
import { compressImageIfNeeded } from '@/utils/imageCompressor';
import {
  useCorrectiveMaintenanceForm,
  type AttachmentKind,
  type UserOption,
} from '@/composables/useCorrectiveMaintenanceForm';

const props = defineProps<{
  asset: any;
  users?: UserOption[];
  preventiveMaintenanceId?: number | null;
  initialProblem?: string | null;
  initialProblemAttachment?: File | null;
}>();

const emit = defineEmits<{
  (e: 'cancel'): void;
  (e: 'saved', payload: { maintenance: any; assetCondition: string }): void;
}>();

const { t } = useI18n();

const problemFileInput = ref<HTMLInputElement | null>(null);
const problemCameraInput = ref<HTMLInputElement | null>(null);
const solutionFileInput = ref<HTMLInputElement | null>(null);
const solutionCameraInput = ref<HTMLInputElement | null>(null);

const {
  form,
  errors,
  isSubmitting,
  availableUsers,
  availableCategories,
  availableCategoryDetails,
  eligibleAutoOkSchedules,
  canAutoOkPreventive,
  setAttachment,
  viewAttachment,
  submitForm,
} = useCorrectiveMaintenanceForm(
  () => props.asset,
  () => props.users,
  (payload) => emit('saved', payload),
  undefined,
  undefined,
  () => props.preventiveMaintenanceId,
  () => ({
    problemNote: props.initialProblem,
    attachment: props.initialProblemAttachment,
  })
);

const handleFileUpload = async (kind: AttachmentKind, e: Event) => {
  const target = e.target as HTMLInputElement;
  const rawFile = target.files?.[0];
  if (!rawFile) return;

  const allowedTypes = ['application/pdf', 'image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
  if (!allowedTypes.includes(rawFile.type) && !rawFile.type.startsWith('image/')) {
    toast.error(t('inventory.invalidDocFormat'));
    target.value = '';
    return;
  }

  try {
    let file = rawFile;
    if (rawFile.type.startsWith('image/')) {
      file = await compressImageIfNeeded(rawFile);
    }
    setAttachment(kind, file);
  } catch (err) {
    console.error('Failed to process file:', err);
    toast.error(t('scanner.processImageFailed'));
  } finally {
    target.value = '';
  }
};

const handleDeleteAttachment = (kind: AttachmentKind) => {
  setAttachment(kind, null);
  if (kind === 'problem') {
    if (problemFileInput.value) problemFileInput.value.value = '';
    if (problemCameraInput.value) problemCameraInput.value.value = '';
  } else {
    if (solutionFileInput.value) solutionFileInput.value.value = '';
    if (solutionCameraInput.value) solutionCameraInput.value.value = '';
  }
};
</script>

<template>
  <div class="space-y-4 pb-8">
    <div class="bg-card rounded-2xl p-5 border border-border shadow-sm space-y-4">
      <!-- 1. Code / Reference (Optional) -->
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
            class="w-full px-4 py-2 border rounded-xl text-sm h-10 transition-colors bg-background focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary"
            :class="[errors.code ? 'border-destructive focus:ring-destructive/20 focus:border-destructive' : 'border-input']"
          />
        </FieldContent>
        <FieldError v-if="errors.code">{{ errors.code }}</FieldError>
      </Field>

      <!-- 2. Category (Organizer-scoped from RE_TICKETING) -->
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
            widthClass="w-full h-10 px-4 rounded-xl"
          />
        </FieldContent>
        <FieldError v-if="errors.category_id">{{ errors.category_id }}</FieldError>
      </Field>

      <!-- 3. Category Detail -->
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
            widthClass="w-full h-10 px-4 rounded-xl"
          />
        </FieldContent>
        <FieldError v-if="errors.category_detail_id">{{ errors.category_detail_id }}</FieldError>
      </Field>

      <!-- 4. User -->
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
            widthClass="w-full h-10 px-4 rounded-xl"
          />
        </FieldContent>
        <FieldError v-if="errors.user_id">{{ errors.user_id }}</FieldError>
      </Field>

      <!-- 5. Condition After Maintenance -->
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
                class="w-full justify-between rounded-xl font-normal h-10 px-4 text-foreground"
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
            <DropdownMenuContent align="start" class="w-(--reka-dropdown-menu-trigger-width) min-w-(--reka-dropdown-menu-trigger-width) rounded-xl z-[1001]">
              <DropdownMenuItem @select="form.condition = 'tidak_berubah'">{{ t('inventory.conditionUnchanged') }}</DropdownMenuItem>
              <DropdownMenuItem @select="form.condition = 'bagus'">{{ t('inventory.conditionGood') }}</DropdownMenuItem>
              <DropdownMenuItem @select="form.condition = 'rusak'">{{ t('inventory.conditionDamaged') }}</DropdownMenuItem>
              <DropdownMenuItem @select="form.condition = 'ditandai_rusak_total'">{{ t('inventory.conditionMarkedTotalDamage') }}</DropdownMenuItem>
            </DropdownMenuContent>
          </DropdownMenu>
        </FieldContent>
        <FieldError v-if="errors.condition">{{ errors.condition }}</FieldError>
      </Field>

      <!-- 6. Date -->
      <Field :data-invalid="!!errors.maintained_at || undefined">
        <FieldLabel>
          <span>{{ t('inventory.date') }}<span class="text-rose-500">*</span></span>
        </FieldLabel>
        <FieldContent>
          <input
            v-model="form.maintained_at"
            type="date"
            class="w-full px-4 py-2 border rounded-xl bg-background focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-colors text-sm h-10"
            :class="[errors.maintained_at ? 'border-destructive focus:ring-destructive/20 focus:border-destructive' : 'border-input']"
          />
        </FieldContent>
        <FieldError v-if="errors.maintained_at">{{ errors.maintained_at }}</FieldError>
      </Field>

      <!-- Optional Auto-OK Preventive Maintenance Toggle -->
      <CorrectiveAutoOkPreventiveToggle
        v-if="canAutoOkPreventive"
        v-model="form.auto_ok_preventive"
        :schedules="eligibleAutoOkSchedules"
        compact
      />

      <!-- 7. Cost -->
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
            class="rounded-xl"
          />
        </FieldContent>
        <FieldError v-if="errors.cost">{{ errors.cost }}</FieldError>
      </Field>

      <!-- 8. Before Attachment (Problem) -->
      <Field :data-invalid="!!errors.attachment_problem || undefined">
        <FieldLabel>
          <span>{{ t('inventory.attachmentProblem') }}</span>
        </FieldLabel>
        <FieldContent>
          <div class="space-y-2">
            <div class="flex items-center gap-2">
              <div
                class="flex-1 min-w-0 px-4 py-2 text-sm border rounded-xl truncate flex items-center h-10"
                :class="[
                  form.attachment_problem_name
                    ? 'cursor-pointer hover:bg-muted/20 hover:text-primary transition-colors text-foreground font-medium underline decoration-dotted bg-muted/10'
                    : 'text-muted-foreground cursor-default bg-muted/10',
                  errors.attachment_problem ? 'border-destructive' : 'border-input'
                ]"
                @click="form.attachment_problem_name && viewAttachment('problem')"
              >
                {{ form.attachment_problem_name || t('inventory.noProofSelected') }}
              </div>
              <Button
                type="button"
                variant="destructive"
                size="icon"
                class="w-10 h-10 rounded-xl shrink-0 cursor-pointer"
                :disabled="!form.attachment_problem_name"
                @click="handleDeleteAttachment('problem')"
                :title="t('common.delete')"
              >
                <Trash2 class="w-4 h-4" />
              </Button>
            </div>
            <div class="flex gap-2 w-full">
              <input ref="problemFileInput" type="file" class="hidden" accept=".pdf,.jpg,.jpeg,.png,.webp" @change="(e) => handleFileUpload('problem', e)" />
              <input ref="problemCameraInput" type="file" class="hidden" accept="image/*" capture="environment" @change="(e) => handleFileUpload('problem', e)" />
              <Button type="button" @click="problemFileInput?.click()" size="lg" class="flex-1 rounded-xl h-10 cursor-pointer font-semibold">
                {{ t('inventory.chooseFile') }}
              </Button>
              <Button
                type="button"
                @click="problemCameraInput?.click()"
                variant="success"
                size="lg"
                class="flex-1 rounded-xl h-10 bg-emerald-600 hover:bg-emerald-700 text-white cursor-pointer font-semibold flex items-center justify-center gap-2"
              >
                <Camera class="w-4 h-4" />
                <span>{{ t('scanner.takePhoto') }}</span>
              </Button>
            </div>
            <p class="text-[10px] text-muted-foreground ml-1">{{ t('scanner.maxFileSize') }}</p>
          </div>
        </FieldContent>
        <FieldError v-if="errors.attachment_problem">{{ errors.attachment_problem }}</FieldError>
      </Field>

      <!-- 9. After Attachment (Solution) -->
      <Field :data-invalid="!!errors.attachment_solution || undefined">
        <FieldLabel>
          <span>{{ t('inventory.attachmentSolution') }}</span>
        </FieldLabel>
        <FieldContent>
          <div class="space-y-2">
            <div class="flex items-center gap-2">
              <div
                class="flex-1 min-w-0 px-4 py-2 text-sm border rounded-xl truncate flex items-center h-10"
                :class="[
                  form.attachment_solution_name
                    ? 'cursor-pointer hover:bg-muted/20 hover:text-primary transition-colors text-foreground font-medium underline decoration-dotted bg-muted/10'
                    : 'text-muted-foreground cursor-default bg-muted/10',
                  errors.attachment_solution ? 'border-destructive' : 'border-input'
                ]"
                @click="form.attachment_solution_name && viewAttachment('solution')"
              >
                {{ form.attachment_solution_name || t('inventory.noProofSelected') }}
              </div>
              <Button
                type="button"
                variant="destructive"
                size="icon"
                class="w-10 h-10 rounded-xl shrink-0 cursor-pointer"
                :disabled="!form.attachment_solution_name"
                @click="handleDeleteAttachment('solution')"
                :title="t('common.delete')"
              >
                <Trash2 class="w-4 h-4" />
              </Button>
            </div>
            <div class="flex gap-2 w-full">
              <input ref="solutionFileInput" type="file" class="hidden" accept=".pdf,.jpg,.jpeg,.png,.webp" @change="(e) => handleFileUpload('solution', e)" />
              <input ref="solutionCameraInput" type="file" class="hidden" accept="image/*" capture="environment" @change="(e) => handleFileUpload('solution', e)" />
              <Button type="button" @click="solutionFileInput?.click()" size="lg" class="flex-1 rounded-xl h-10 cursor-pointer font-semibold">
                {{ t('inventory.chooseFile') }}
              </Button>
              <Button
                type="button"
                @click="solutionCameraInput?.click()"
                variant="success"
                size="lg"
                class="flex-1 rounded-xl h-10 bg-emerald-600 hover:bg-emerald-700 text-white cursor-pointer font-semibold flex items-center justify-center gap-2"
              >
                <Camera class="w-4 h-4" />
                <span>{{ t('scanner.takePhoto') }}</span>
              </Button>
            </div>
            <p class="text-[10px] text-muted-foreground ml-1">{{ t('scanner.maxFileSize') }}</p>
          </div>
        </FieldContent>
        <FieldError v-if="errors.attachment_solution">{{ errors.attachment_solution }}</FieldError>
      </Field>

      <!-- 10. Problem -->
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
            class="w-full px-4 py-2 border rounded-xl bg-background focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-colors text-sm resize-none"
            :class="[errors.subject_problem ? 'border-destructive focus:ring-destructive/20 focus:border-destructive' : 'border-input']"
          />
        </FieldContent>
        <FieldError v-if="errors.subject_problem">{{ errors.subject_problem }}</FieldError>
      </Field>

      <!-- 11. Solution -->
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
            class="w-full px-4 py-2 border rounded-xl bg-background focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-colors text-sm resize-none"
            :class="[errors.action_solution ? 'border-destructive focus:ring-destructive/20 focus:border-destructive' : 'border-input']"
          />
        </FieldContent>
        <FieldError v-if="errors.action_solution">{{ errors.action_solution }}</FieldError>
      </Field>
    </div>

    <p class="text-xs text-rose-500 italic font-medium px-1">{{ t('inventory.requiredMarker') }}</p>

    <!-- Action Buttons -->
    <div class="border-t border-border pt-4 flex gap-3">
      <Button @click="emit('cancel')" variant="white" size="lg" class="flex-1 rounded-xl h-11 text-sm font-semibold cursor-pointer">
        {{ t('common.cancel') }}
      </Button>
      <Button
        @click="submitForm"
        :disabled="isSubmitting"
        variant="primary"
        size="lg"
        class="flex-1 rounded-xl h-11 text-sm font-semibold relative cursor-pointer"
      >
        <Loader2 v-if="isSubmitting" class="absolute inset-0 m-auto h-5 w-5 animate-spin" />
        <span :class="{ 'opacity-0': isSubmitting }" class="flex items-center justify-center">
          {{ t('inventory.saveCorrective') }}
        </span>
      </Button>
    </div>
  </div>
</template>
