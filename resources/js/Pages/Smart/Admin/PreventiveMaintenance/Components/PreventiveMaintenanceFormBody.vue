<script setup lang="ts">
/**
 * Shared preventive maintenance form body supporting standardized checklist items
 * or simple Ok/Not Ok + Note fallback, helper instructions, soft warning confirmation,
 * condition impact selection, and optional attachment/camera capture.
 */
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { AlertTriangle, Camera, ChevronDown, Info, Trash2 } from 'lucide-vue-next';
import { Button } from '@/Components/ui/button';
import { Field, FieldLabel, FieldContent, FieldError } from '@/Components/ui/field';
import Checkbox from '@/Components/ui/checkbox/Checkbox.vue';
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuTrigger,
} from '@/Components/ui/dropdown-menu';
import { compressImageIfNeeded } from '@/utils/imageCompressor';
import {
  formatPreventiveMaintenanceFrequency,
  getPreventiveMaintenanceResultClass,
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
  softWarningAcknowledged: boolean;
  isAlreadyDamaged: boolean;
  result: 'ok' | 'not_ok' | '';
  note: string;
  condition: string;
  attachmentName: string;
  checklistInputs: ChecklistItemSubmission[];
  errors: Record<string, string>;
  showCameraCapture?: boolean;
}>(), {
  showCameraCapture: false,
});

const emit = defineEmits<{
  (e: 'update:selectedScheduleId', value: number): void;
  (e: 'update:softWarningAcknowledged', value: boolean): void;
  (e: 'update:result', value: 'ok' | 'not_ok'): void;
  (e: 'update:note', value: string): void;
  (e: 'update:condition', value: string): void;
  (e: 'file-selected', file: File | null): void;
}>();

const { t, locale } = useI18n();
const fileInputRef = ref<HTMLInputElement | null>(null);
const cameraInputRef = ref<HTMLInputElement | null>(null);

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
    <!-- Frequency Selection -->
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
              <span
                v-if="s.is_asset_specific"
                class="ml-auto inline-flex items-center px-1.5 py-0.5 rounded-full text-[10px] font-medium bg-sky-100 text-sky-700 dark:bg-sky-950/60 dark:text-sky-300"
              >
                {{ t('inventory.preventiveMaintenance.scopeAssetBadge') }}
              </span>
            </DropdownMenuItem>
          </DropdownMenuContent>
        </DropdownMenu>
        <div v-else-if="selectedSummary" class="px-3.5 py-2.5 rounded-[14px] border border-border bg-muted/30 text-sm font-medium text-foreground flex items-center justify-between gap-2">
          <span>{{ formatPreventiveMaintenanceFrequency(selectedSummary, locale) }}</span>
          <span
            v-if="selectedSummary.is_asset_specific"
            class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium bg-sky-100 text-sky-700 dark:bg-sky-950/60 dark:text-sky-300 shrink-0"
          >
            {{ t('inventory.preventiveMaintenance.scopeAssetBadge') }}
          </span>
        </div>
      </FieldContent>
      <FieldError v-if="errors.schedule_id">{{ errors.schedule_id }}</FieldError>
    </Field>

    <!-- Instruction Helper Box -->
    <div v-if="selectedSummary?.instruction" class="rounded-xl border border-sky-200 dark:border-sky-900/60 bg-sky-50/70 dark:bg-sky-950/30 p-3 flex gap-2.5">
      <Info class="w-4 h-4 text-sky-600 dark:text-sky-400 shrink-0 mt-0.5" />
      <div class="text-xs space-y-0.5">
        <p class="font-semibold text-sky-900 dark:text-sky-200">{{ t('inventory.preventiveMaintenance.instruction') }}</p>
        <p class="text-sky-800 dark:text-sky-300 whitespace-pre-line">{{ selectedSummary.instruction }}</p>
      </div>
    </div>

    <!-- Soft Warning Banner -->
    <div v-if="showSoftWarning" class="rounded-xl border border-amber-300 dark:border-amber-800 bg-amber-50 dark:bg-amber-950/30 p-3 space-y-2">
      <div class="flex gap-2.5">
        <AlertTriangle class="w-4 h-4 text-amber-600 dark:text-amber-400 shrink-0 mt-0.5" />
        <div class="text-xs space-y-0.5">
          <p class="font-semibold text-amber-900 dark:text-amber-200">{{ t('inventory.preventiveMaintenance.softWarningTitle') }}</p>
          <p class="text-amber-800 dark:text-amber-300">
            {{
              t('inventory.preventiveMaintenance.softWarningMessage', {
                date: selectedSummary?.last_performed_at_formatted || '-',
                nextDue: selectedSummary?.next_due_at_formatted || '-',
              })
            }}
          </p>
        </div>
      </div>
      <label class="flex items-center gap-2 text-xs font-medium text-amber-950 dark:text-amber-100 cursor-pointer pl-6">
        <Checkbox
          :model-value="softWarningAcknowledged"
          @update:model-value="(val) => emit('update:softWarningAcknowledged', Boolean(val))"
        />
        <span>{{ t('inventory.preventiveMaintenance.softWarningAck') }}</span>
      </label>
      <FieldError v-if="errors.soft_warning" class="pl-6">{{ errors.soft_warning }}</FieldError>
    </div>

    <!-- Standardized Checklist Items Mode -->
    <div v-if="hasChecklistItems" class="space-y-3">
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
          <div class="flex items-center justify-between gap-2">
            <span class="text-sm font-medium text-foreground">{{ item.label }}</span>
            <div class="flex items-center gap-1.5 shrink-0">
              <Button
                type="button"
                size="sm"
                :variant="item.result === 'ok' ? 'default' : 'outline'"
                :class="item.result === 'ok' ? 'bg-emerald-600 hover:bg-emerald-700 text-white border-emerald-600 h-7 px-2.5 text-xs' : 'h-7 px-2.5 text-xs'"
                @click="item.result = 'ok'"
              >
                {{ t('inventory.preventiveMaintenance.resultOk') }}
              </Button>
              <Button
                type="button"
                size="sm"
                :variant="item.result === 'not_ok' ? 'destructive' : 'outline'"
                class="h-7 px-2.5 text-xs"
                @click="item.result = 'not_ok'"
              >
                {{ t('inventory.preventiveMaintenance.resultNotOk') }}
              </Button>
            </div>
          </div>
          <input
            v-model="item.note"
            type="text"
            maxlength="500"
            :placeholder="t('inventory.preventiveMaintenance.itemNotePlaceholder')"
            class="w-full px-3 py-1.5 text-xs border border-input rounded-lg bg-background focus:outline-none focus:ring-2 focus:ring-primary/20"
          />
        </div>
      </div>
      <FieldError v-if="errors.items">{{ errors.items }}</FieldError>
    </div>

    <!-- Simple Mode (No Standardized Checklist Items) -->
    <Field v-else :data-invalid="!!errors.result || undefined">
      <FieldLabel>
        <span>{{ t('inventory.preventiveMaintenance.overallResult') }}<span class="text-rose-500">*</span></span>
      </FieldLabel>
      <FieldContent>
        <div class="grid grid-cols-2 gap-2.5">
          <Button
            type="button"
            :variant="result === 'ok' ? 'default' : 'outline'"
            :class="result === 'ok' ? 'bg-emerald-600 hover:bg-emerald-700 text-white border-emerald-600 h-10 rounded-[14px]' : 'h-10 rounded-[14px]'"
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

    <!-- Note -->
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
          class="w-full px-3 py-2 text-sm border rounded-[14px] bg-background focus:outline-none focus:ring-2 transition-colors"
          :class="errors.note ? 'border-destructive focus:ring-destructive/20' : 'border-input focus:ring-primary/20'"
          @input="emit('update:note', ($event.target as HTMLTextAreaElement).value)"
        />
      </FieldContent>
      <FieldError v-if="errors.note">{{ errors.note }}</FieldError>
    </Field>

    <!-- Condition Impact when Not Ok -->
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
            <DropdownMenuItem class="text-amber-600 font-semibold" @select="emit('update:condition', 'rusak')">
              {{ t('inventory.conditionDamaged') }}
            </DropdownMenuItem>
            <DropdownMenuItem class="text-rose-600 font-semibold" @select="emit('update:condition', 'ditandai_rusak_total')">
              {{ t('inventory.conditionMarkedTotalDamage') }}
            </DropdownMenuItem>
          </DropdownMenuContent>
        </DropdownMenu>
      </FieldContent>
      <FieldError v-if="errors.condition">{{ errors.condition }}</FieldError>
    </Field>

    <!-- Attachment (Optional) -->
    <Field :data-invalid="!!errors.attachment || undefined">
      <FieldLabel>{{ t('inventory.preventiveMaintenance.attachment') }}</FieldLabel>
      <FieldContent>
        <div class="flex gap-2">
          <div class="flex-1 min-w-0 px-3 py-2 text-sm border border-input rounded-[14px] bg-muted/10 truncate flex items-center h-10 text-muted-foreground">
            {{ attachmentName || t('inventory.noFileSelected') }}
          </div>
          <input ref="fileInputRef" type="file" class="hidden" accept=".pdf,.jpg,.jpeg,.png,.webp" @change="handleFileUpload" />
          <input
            v-if="showCameraCapture"
            ref="cameraInputRef"
            type="file"
            class="hidden"
            accept="image/*"
            capture="environment"
            @change="handleFileUpload"
          />
          <Button type="button" variant="outline" size="icon" class="h-10 w-10 shrink-0" v-if="showCameraCapture" @click="cameraInputRef?.click()">
            <Camera class="w-4 h-4" />
          </Button>
          <Button type="button" variant="default" class="h-10 shrink-0" @click="fileInputRef?.click()">
            {{ t('inventory.chooseFile') }}
          </Button>
          <Button type="button" variant="destructive" size="icon" class="h-10 w-10 shrink-0" :disabled="!attachmentName" @click="clearFile">
            <Trash2 class="w-4 h-4" />
          </Button>
        </div>
        <p class="text-[10px] text-muted-foreground mt-1">{{ t('inventory.maxFileSize2Mb') }}</p>
      </FieldContent>
      <FieldError v-if="errors.attachment">{{ errors.attachment }}</FieldError>
    </Field>
  </div>
</template>
