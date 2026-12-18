<script setup lang="ts">
/**
 * Shared preventive maintenance form body supporting standardized checklist items
 * or simple Ok/Not Ok + Note fallback, helper instructions, soft warning confirmation,
 * condition impact selection, and optional attachment/camera capture.
 */
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { AlertTriangle, Camera, ChevronDown, ClockAlert, Info, Trash2 } from 'lucide-vue-next';
import { Button } from '@/Components/ui/button';
import { Field, FieldLabel, FieldContent, FieldError } from '@/Components/ui/field';
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuTrigger,
} from '@/Components/ui/dropdown-menu';
import { compressImageIfNeeded } from '@/utils/imageCompressor';
import {
  formatPreventiveMaintenanceFrequency,
  getPreventiveMaintenanceDueCardClass,
  getPreventiveMaintenanceResultClass,
  resolvePreventiveMaintenanceDueState,
  type PreventiveMaintenanceScheduleSummary,
} from '@/lib/preventiveMaintenance';
import type { ChecklistItemSubmission } from '@/composables/usePreventiveMaintenanceForm';

const props = withDefaults(defineProps<{
  summaries: PreventiveMaintenanceScheduleSummary[];
  selectedScheduleId: number | null;
  selectedSummary: PreventiveMaintenanceScheduleSummary | null;
  hasChecklistItems: boolean;
  derivedResult: 'ok' | 'not_ok' | '';
  showSoftWarning: boolean;
  isAlreadyDamaged: boolean;
  result: 'ok' | 'not_ok' | '';
  note: string;
  condition: string;
  attachmentName: string;
  checklistInputs: ChecklistItemSubmission[];
  errors: Record<string, string>;
  showCameraCapture?: boolean;
  singleColumn?: boolean;
}>(), {
  showCameraCapture: false,
  singleColumn: false,
});

const emit = defineEmits<{
  (e: 'update:selectedScheduleId', value: number): void;
  (e: 'update:result', value: 'ok' | 'not_ok'): void;
  (e: 'update:note', value: string): void;
  (e: 'update:condition', value: string): void;
  (e: 'file-selected', file: File | null): void;
  (e: 'view-attachment'): void;
}>();

const { t, locale } = useI18n();
const fileInputRef = ref<HTMLInputElement | null>(null);
const cameraInputRef = ref<HTMLInputElement | null>(null);

const dueState = computed(() => resolvePreventiveMaintenanceDueState(props.selectedSummary));
const dueStatusLabel = computed(() => t(`inventory.preventiveMaintenance.dueState.${dueState.value}`));

const handleFileUpload = async (e: Event) => {
  const target = e.target as HTMLInputElement;
  const rawFile = target.files?.[0];
  if (!rawFile) return;

  try {
    const file = rawFile.type.startsWith('image/')
      ? await compressImageIfNeeded(rawFile)
      : rawFile;
    emit('file-selected', file);
  } catch {
    emit('file-selected', rawFile);
  } finally {
    target.value = '';
  }
};

const clearFile = () => {
  emit('file-selected', null);
  if (fileInputRef.value) fileInputRef.value.value = '';
  if (cameraInputRef.value) cameraInputRef.value.value = '';
};

const conditionLabel = (val: string) => {
  if (val === 'tidak_berubah') return t('inventory.unchanged');
  if (val === 'rusak') return t('inventory.conditionDamaged');
  if (val === 'ditandai_rusak_total') return t('inventory.conditionMarkedTotalDamage');
  return t('inventory.selectCondition');
};
</script>

<template>
  <div class="space-y-4">
    <!-- Row 1: Frequency & Due Status -->
    <div :class="singleColumn ? 'grid grid-cols-1 gap-4 items-start' : 'grid grid-cols-1 md:grid-cols-2 gap-4 items-start'">
      <Field :data-invalid="!!errors.schedule_id || undefined">
        <FieldLabel>
          <span>{{ t('inventory.preventiveMaintenance.frequency') }}<span class="text-rose-500">*</span></span>
        </FieldLabel>
        <FieldContent>
          <DropdownMenu v-if="summaries.length > 1">
            <DropdownMenuTrigger as-child>
              <Button type="button" variant="outline" class="w-full justify-between rounded-[14px] h-10 px-4 font-normal">
                <span class="truncate">
                  {{ selectedSummary ? formatPreventiveMaintenanceFrequency(selectedSummary, locale) : t('inventory.preventiveMaintenance.selectFrequency') }}
                </span>
                <ChevronDown class="w-4 h-4 opacity-50 shrink-0" />
              </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent class="w-(--reka-dropdown-menu-trigger-width) rounded-[14px] z-[1005]">
              <DropdownMenuItem
                v-for="s in summaries"
                :key="s.schedule_id"
                @select="emit('update:selectedScheduleId', s.schedule_id)"
              >
                <span>{{ formatPreventiveMaintenanceFrequency(s, locale) }}</span>
              </DropdownMenuItem>
            </DropdownMenuContent>
          </DropdownMenu>
          <div v-else-if="selectedSummary" class="h-10 px-3.5 rounded-[14px] border border-border bg-muted/30 text-sm font-medium text-foreground flex items-center">
            <span class="truncate">{{ formatPreventiveMaintenanceFrequency(selectedSummary, locale) }}</span>
          </div>
        </FieldContent>
        <FieldError v-if="errors.schedule_id">{{ errors.schedule_id }}</FieldError>
      </Field>

      <Field v-if="selectedSummary">
        <FieldLabel>{{ t('inventory.preventiveMaintenance.nextDue') }}</FieldLabel>
        <FieldContent>
          <div
            class="h-10 px-3.5 rounded-[14px] border flex items-center gap-2 text-sm font-medium whitespace-nowrap overflow-hidden"
            :class="getPreventiveMaintenanceDueCardClass(dueState)"
            :title="`${dueStatusLabel} : ${selectedSummary.next_due_at_formatted || '-'}`"
          >
            <ClockAlert class="w-4 h-4 shrink-0" />
            <span class="truncate">{{ dueStatusLabel }} : {{ selectedSummary.next_due_at_formatted || '-' }}</span>
          </div>
        </FieldContent>
      </Field>
    </div>

    <!-- Soft Warning Card (matching two-column instruction card style) -->
    <Field v-if="showSoftWarning">
      <FieldLabel>{{ t('inventory.preventiveMaintenance.softWarningTitle') }}</FieldLabel>
      <FieldContent>
        <div
          class="min-h-10 py-2 px-3.5 rounded-[14px] border border-amber-300 dark:border-amber-800 bg-amber-50 dark:bg-amber-950/30 flex items-center gap-2 text-sm min-w-0"
          :title="t('inventory.preventiveMaintenance.softWarningMessage', { date: selectedSummary?.last_performed_at_formatted || '-', nextDue: selectedSummary?.next_due_at_formatted || '-' })"
        >
          <AlertTriangle class="w-4 h-4 text-amber-600 dark:text-amber-400 shrink-0" />
          <span class="text-amber-900 dark:text-amber-200">
            {{
              t('inventory.preventiveMaintenance.softWarningMessage', {
                date: selectedSummary?.last_performed_at_formatted || '-',
                nextDue: selectedSummary?.next_due_at_formatted || '-',
              })
            }}
          </span>
        </div>
      </FieldContent>
    </Field>

    <!-- Standardized Checklist Items Mode (Full Width) -->
    <template v-if="hasChecklistItems">
      <div v-if="selectedSummary?.instruction" class="rounded-xl border border-sky-200 dark:border-sky-900/60 bg-sky-50/70 dark:bg-sky-950/30 p-3 flex gap-2.5">
        <Info class="w-4 h-4 text-sky-600 dark:text-sky-400 shrink-0 mt-0.5" />
        <div class="text-sm space-y-0.5">
          <p class="font-semibold text-sky-900 dark:text-sky-200">{{ t('inventory.preventiveMaintenance.instruction') }}</p>
          <p class="text-sky-800 dark:text-sky-300 whitespace-pre-line">{{ selectedSummary.instruction }}</p>
        </div>
      </div>

      <div class="space-y-3">
        <div class="flex items-center justify-between">
          <span class="text-sm font-medium text-foreground">
            {{ t('inventory.preventiveMaintenance.checklistItems') }}<span class="text-rose-500">*</span>
          </span>
          <span v-if="derivedResult" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold" :class="getPreventiveMaintenanceResultClass(derivedResult)">
            {{ derivedResult === 'ok' ? t('inventory.preventiveMaintenance.resultOk') : t('inventory.preventiveMaintenance.resultNotOk') }}
          </span>
        </div>

        <div class="space-y-2.5">
          <div
            v-for="item in checklistInputs"
            :key="item.checklist_item_id"
            class="rounded-xl border border-border bg-muted/15 p-3 space-y-2"
          >
            <div class="text-sm font-medium text-foreground">{{ item.label }}</div>
            <div class="flex items-center gap-2">
              <div class="flex items-center gap-1.5 shrink-0">
                <Button
                  type="button"
                  size="sm"
                  :variant="item.result === 'ok' ? 'success' : 'outline'"
                  class="h-9 rounded-[14px] px-3 text-xs"
                  @click="item.result = 'ok'"
                >
                  {{ t('inventory.preventiveMaintenance.resultOk') }}
                </Button>
                <Button
                  type="button"
                  size="sm"
                  :variant="item.result === 'not_ok' ? 'destructive' : 'outline'"
                  class="h-9 rounded-[14px] px-3 text-xs"
                  @click="item.result = 'not_ok'"
                >
                  {{ t('inventory.preventiveMaintenance.resultNotOk') }}
                </Button>
              </div>
              <input
                v-model="item.note"
                type="text"
                maxlength="500"
                :placeholder="t('inventory.preventiveMaintenance.itemNotePlaceholder')"
                class="flex-1 min-w-0 h-9 px-3 text-sm border border-input rounded-[14px] bg-background focus:outline-none focus:ring-2 focus:ring-primary/20"
              />
            </div>
          </div>
        </div>
        <FieldError v-if="errors.items">{{ errors.items }}</FieldError>
      </div>
    </template>

    <!-- Simple Mode (No Checklist Items): 2 Columns (Instruction Left, OK/Not OK Right) -->
    <div v-else :class="singleColumn ? 'grid grid-cols-1 gap-4 items-start' : 'grid grid-cols-1 md:grid-cols-2 gap-4 items-start'">
      <Field v-if="selectedSummary?.instruction">
        <FieldLabel>{{ t('inventory.preventiveMaintenance.instruction') }}</FieldLabel>
        <FieldContent>
          <div
            class="h-10 px-3.5 rounded-[14px] border border-sky-200 dark:border-sky-900/60 bg-sky-50/70 dark:bg-sky-950/30 flex items-center gap-2 text-sm min-w-0"
            :title="selectedSummary.instruction"
          >
            <Info class="w-4 h-4 text-sky-600 dark:text-sky-400 shrink-0" />
            <span class="truncate text-sky-900 dark:text-sky-200">{{ selectedSummary.instruction }}</span>
          </div>
        </FieldContent>
      </Field>

      <Field
        :data-invalid="!!errors.result || undefined"
        :class="!selectedSummary?.instruction && !singleColumn ? 'md:col-start-2' : ''"
      >
        <FieldLabel>
          <span>{{ t('inventory.preventiveMaintenance.overallResult') }}<span class="text-rose-500">*</span></span>
        </FieldLabel>
        <FieldContent>
          <div class="grid grid-cols-2 gap-2.5">
            <Button
              type="button"
              :variant="result === 'ok' ? 'success' : 'outline'"
              class="h-10 rounded-[14px]"
              @click="emit('update:result', 'ok')"
            >
              {{ t('inventory.preventiveMaintenance.resultOk') }}
            </Button>
            <Button
              type="button"
              :variant="result === 'not_ok' ? 'destructive' : 'outline'"
              class="h-10 rounded-[14px]"
              @click="emit('update:result', 'not_ok')"
            >
              {{ t('inventory.preventiveMaintenance.resultNotOk') }}
            </Button>
          </div>
        </FieldContent>
        <FieldError v-if="errors.result">{{ errors.result }}</FieldError>
      </Field>
    </div>

    <!-- Bottom Row: Note Left (resizable), Attachment (+ Condition Impact) Right -->
    <div :class="singleColumn ? 'grid grid-cols-1 gap-4 items-start' : 'grid grid-cols-1 md:grid-cols-2 gap-4 items-start'">
      <Field :data-invalid="!!errors.note || undefined">
        <FieldLabel>
          <span>
            {{ hasChecklistItems ? t('inventory.preventiveMaintenance.noteOptional') : t('inventory.preventiveMaintenance.note') }}
            <span v-if="!hasChecklistItems" class="text-rose-500">*</span>
          </span>
        </FieldLabel>
        <FieldContent>
          <textarea
            :value="note"
            rows="3"
            :placeholder="t('inventory.preventiveMaintenance.notePlaceholder')"
            class="w-full px-3 py-2 text-sm border rounded-[14px] bg-background focus:outline-none focus:ring-2 transition-colors resize-y"
            :class="errors.note ? 'border-destructive focus:ring-destructive/20' : 'border-input focus:ring-primary/20'"
            @input="emit('update:note', ($event.target as HTMLTextAreaElement).value)"
          />
        </FieldContent>
        <FieldError v-if="errors.note">{{ errors.note }}</FieldError>
      </Field>

      <div class="space-y-4">
        <Field v-if="derivedResult === 'not_ok'" :data-invalid="!!errors.condition || undefined">
          <FieldLabel>
            <span>{{ t('inventory.preventiveMaintenance.selectConditionImpact') }}<span class="text-rose-500">*</span></span>
          </FieldLabel>
          <FieldContent>
            <DropdownMenu>
              <DropdownMenuTrigger as-child>
                <Button
                  type="button"
                  variant="outline"
                  class="w-full justify-between rounded-[14px] h-10 px-4 font-normal"
                  :class="[!condition ? 'text-muted-foreground' : 'text-foreground', errors.condition ? 'border-destructive' : '']"
                >
                  <span>{{ conditionLabel(condition) }}</span>
                  <ChevronDown class="w-4 h-4 opacity-50" />
                </Button>
              </DropdownMenuTrigger>
              <DropdownMenuContent class="w-(--reka-dropdown-menu-trigger-width) rounded-[14px] z-[1005]">
                <DropdownMenuItem v-if="isAlreadyDamaged" @select="emit('update:condition', 'tidak_berubah')">
                  {{ t('inventory.unchanged') }}
                </DropdownMenuItem>
                <DropdownMenuItem @select="emit('update:condition', 'rusak')">
                  {{ t('inventory.conditionDamaged') }}
                </DropdownMenuItem>
                <DropdownMenuItem @select="emit('update:condition', 'ditandai_rusak_total')">
                  {{ t('inventory.conditionMarkedTotalDamage') }}
                </DropdownMenuItem>
              </DropdownMenuContent>
            </DropdownMenu>
          </FieldContent>
          <FieldError v-if="errors.condition">{{ errors.condition }}</FieldError>
        </Field>

        <Field :data-invalid="!!errors.attachment || undefined">
          <FieldLabel>{{ t('inventory.preventiveMaintenance.attachment') }}</FieldLabel>
          <FieldContent>
            <div v-if="showCameraCapture" class="space-y-2">
              <div class="flex items-center gap-2">
                <div
                  class="flex-1 min-w-0 px-4 py-2 text-sm border rounded-xl truncate flex items-center h-10 bg-muted/10"
                  :class="[
                    attachmentName
                      ? 'cursor-pointer hover:bg-muted/20 hover:text-primary transition-colors text-foreground font-medium underline decoration-dotted'
                      : 'text-muted-foreground cursor-default',
                    errors.attachment ? 'border-destructive' : 'border-input',
                  ]"
                  @click="attachmentName && emit('view-attachment')"
                >
                  {{ attachmentName || t('inventory.noFileSelected') }}
                </div>
                <Button
                  type="button"
                  variant="destructive"
                  size="icon"
                  class="w-10 h-10 rounded-xl shrink-0 cursor-pointer"
                  :disabled="!attachmentName"
                  :title="t('common.delete')"
                  @click="clearFile"
                >
                  <Trash2 class="w-4 h-4" />
                </Button>
              </div>
              <div class="flex gap-2 w-full">
                <input ref="fileInputRef" type="file" class="hidden" accept=".pdf,.jpg,.jpeg,.png,.webp" @change="handleFileUpload" />
                <input
                  ref="cameraInputRef"
                  type="file"
                  class="hidden"
                  accept="image/*"
                  capture="environment"
                  @change="handleFileUpload"
                />
                <Button type="button" size="lg" class="flex-1 rounded-xl h-10 cursor-pointer font-semibold" @click="fileInputRef?.click()">
                  {{ t('inventory.chooseFile') }}
                </Button>
                <Button
                  type="button"
                  variant="success"
                  size="lg"
                  class="flex-1 rounded-xl h-10 bg-emerald-600 hover:bg-emerald-700 text-white cursor-pointer font-semibold flex items-center justify-center gap-2"
                  :title="t('scanner.takePhoto')"
                  @click="cameraInputRef?.click()"
                >
                  <Camera class="w-4 h-4" />
                  <span>{{ t('scanner.takePhoto') }}</span>
                </Button>
              </div>
              <p class="text-[10px] text-muted-foreground ml-1">{{ t('inventory.maxFileSize2Mb') }}</p>
            </div>
            <template v-else>
              <div class="flex gap-2">
                <div
                  class="flex-1 min-w-0 px-3 py-2 text-sm border rounded-[14px] bg-muted/10 truncate flex items-center h-10"
                  :class="[
                    attachmentName
                      ? 'cursor-pointer hover:bg-muted/20 hover:text-primary transition-colors text-foreground font-medium underline decoration-dotted'
                      : 'text-muted-foreground cursor-default',
                    errors.attachment ? 'border-destructive' : 'border-input',
                  ]"
                  @click="attachmentName && emit('view-attachment')"
                >
                  {{ attachmentName || t('inventory.noFileSelected') }}
                </div>
                <input ref="fileInputRef" type="file" class="hidden" accept=".pdf,.jpg,.jpeg,.png,.webp" @change="handleFileUpload" />
                <Button type="button" variant="default" class="h-10 shrink-0" @click="fileInputRef?.click()">
                  {{ t('inventory.chooseFile') }}
                </Button>
                <Button type="button" variant="destructive" size="icon" class="h-10 w-10 shrink-0" :disabled="!attachmentName" @click="clearFile">
                  <Trash2 class="w-4 h-4" />
                </Button>
              </div>
              <p class="text-[10px] text-muted-foreground mt-1">{{ t('inventory.maxFileSize2Mb') }}</p>
            </template>
          </FieldContent>
          <FieldError v-if="errors.attachment">{{ errors.attachment }}</FieldError>
        </Field>
      </div>
    </div>
  </div>
</template>
