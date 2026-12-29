<script setup lang="ts">
/**
 * Add/Edit schedule card form shared between Type modal (collapsible) and Asset Detail modal (always open right pane).
 */
import { ref, computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { Plus, Trash2, ChevronDown, Loader2, X, Copy } from 'lucide-vue-next';
import { Button } from '@/Components/ui/button';
import { Field, FieldLabel, FieldContent, FieldError } from '@/Components/ui/field';
import { Input } from '@/Components/ui/input';
import {
  NumberField,
  NumberFieldContent,
  NumberFieldDecrement,
  NumberFieldIncrement,
  NumberFieldInput,
} from '@/Components/ui/number-field';
import Switch from '@/Components/ui/switch/Switch.vue';
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuTrigger,
} from '@/Components/ui/dropdown-menu';
import {
  getScheduleCycleMonths,
  getShortMonthLabels,
  type PreventiveMaintenanceIntervalUnit,
} from '@/lib/preventiveMaintenance';
import type { ScheduleCopyTemplate, ScheduleDraft } from './types';

const props = withDefaults(
  defineProps<{
    draft: ScheduleDraft;
    editingScheduleId: number | null;
    isSaving: boolean;
    formError: string;
    alwaysOpen?: boolean;
    copyTemplates?: ScheduleCopyTemplate[];
    checklistSuggestions?: string[];
  }>(),
  {
    alwaysOpen: false,
    copyTemplates: () => [],
    checklistSuggestions: () => [],
  }
);

const emit = defineEmits<{
  (e: 'save'): void;
  (e: 'cancel'): void;
}>();

const { t, locale } = useI18n();
const newChecklistLabel = ref('');

const monthOptions = computed(() =>
  getShortMonthLabels(locale.value).map((label, idx) => ({ value: idx + 1, label }))
);

const dropdownItemClass =
  'focus:bg-amber-500 focus:text-white data-[highlighted]:bg-amber-500 data-[highlighted]:text-white';

const unitLabel = (unit: PreventiveMaintenanceIntervalUnit) => {
  if (unit === 'day') return t('masterData.preventiveMaintenance.unitDay');
  if (unit === 'week') return t('masterData.preventiveMaintenance.unitWeek');
  return t('masterData.preventiveMaintenance.unitMonth');
};

const cyclePreview = computed(() => {
  if (props.draft.interval_unit !== 'month' || Number(props.draft.interval_value) <= 1) return '';
  const months = getScheduleCycleMonths(Number(props.draft.interval_value), props.draft.due_month, locale.value);
  return months.length > 0 ? `${months.join(', ')} (${t('masterData.preventiveMaintenance.dayPrefix')} ${props.draft.due_day || 1})` : '';
});

const addChecklistItem = () => {
  const trimmed = newChecklistLabel.value.trim();
  if (!trimmed) return;
  props.draft.checklist_items.push({ label: trimmed, is_active: true });
  newChecklistLabel.value = '';
};

const removeChecklistItem = (index: number) => {
  props.draft.checklist_items.splice(index, 1);
};

const checklistDatalistId = `pm-checklist-suggestions-${Math.random().toString(36).slice(2, 9)}`;

const applyCopyTemplate = (template: ScheduleCopyTemplate) => {
  props.draft.interval_unit = template.interval_unit;
  props.draft.interval_value = template.interval_value;
  props.draft.due_day = template.due_day ?? (template.interval_unit === 'month' ? 15 : undefined);
  props.draft.due_month = template.due_month ?? new Date().getMonth() + 1;
  props.draft.reminder_days_before = template.reminder_days_before ?? 0;
  props.draft.instruction = template.instruction || '';
  props.draft.checklist_items = (template.checklist_items || []).map((label) => ({
    label,
    is_active: true,
  }));
};

const formatTemplateLabel = (template: ScheduleCopyTemplate): string => {
  const freq = `${template.interval_value} ${unitLabel(template.interval_unit)}`;
  const instr = template.instruction ? ` — ${template.instruction}` : '';
  const count = t('masterData.preventiveMaintenance.usedByAssets', { count: template.asset_count });
  return `${freq}${instr} (${count})`;
};
</script>

<template>
  <div
    class="rounded-xl border border-amber-500/50 bg-muted/20 p-4 flex flex-col gap-3"
    :class="alwaysOpen ? 'lg:h-[470px] overflow-y-auto' : ''"
  >
    <div class="flex items-center justify-between shrink-0">
      <span class="text-sm font-semibold text-foreground">
        {{ editingScheduleId === null ? t('masterData.preventiveMaintenance.addSchedule') : t('masterData.preventiveMaintenance.editSchedule') }}
      </span>
      <button
        v-if="!alwaysOpen || editingScheduleId !== null"
        type="button"
        class="text-muted-foreground hover:text-foreground"
        @click="emit('cancel')"
      >
        <X class="w-4 h-4" />
      </button>
    </div>

    <div class="space-y-3">
      <!-- Copy from existing sibling schedule (asset-specific creation only) -->
      <Field v-if="editingScheduleId === null && copyTemplates.length > 0">
        <FieldLabel class="flex items-center gap-1.5">
          <Copy class="w-3.5 h-3.5 text-amber-600" />
          <span>{{ t('masterData.preventiveMaintenance.copyFromExisting') }}</span>
        </FieldLabel>
        <FieldContent>
          <DropdownMenu>
            <DropdownMenuTrigger as-child>
              <Button
                type="button"
                data-testid="copy-schedule-trigger"
                variant="outline"
                class="w-full justify-between rounded-[14px] h-9 font-normal text-muted-foreground focus-visible:ring-amber-500/30 focus-visible:border-amber-500"
              >
                <span class="truncate">{{ t('masterData.preventiveMaintenance.copyFromExistingPlaceholder') }}</span>
                <ChevronDown class="w-4 h-4 opacity-50 shrink-0" />
              </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent class="w-(--reka-dropdown-menu-trigger-width) min-w-(--reka-dropdown-menu-trigger-width) rounded-[14px] max-h-56 overflow-y-auto z-[1005]">
              <DropdownMenuItem
                v-for="tpl in copyTemplates"
                :key="tpl.signature"
                data-testid="copy-schedule-item"
                :class="dropdownItemClass"
                @select="applyCopyTemplate(tpl)"
              >
                <span class="truncate">{{ formatTemplateLabel(tpl) }}</span>
              </DropdownMenuItem>
            </DropdownMenuContent>
          </DropdownMenu>
        </FieldContent>
      </Field>

      <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        <!-- Interval Value -->
        <Field :data-disabled="editingScheduleId !== null || undefined">
          <FieldLabel>
            <span>{{ t('masterData.preventiveMaintenance.intervalValue') }}<span class="text-destructive">*</span></span>
          </FieldLabel>
          <FieldContent>
            <NumberField
              v-model="draft.interval_value"
              :min="1"
              :max="draft.interval_unit === 'month' ? 12 : 365"
              :disabled="editingScheduleId !== null"
            >
              <NumberFieldContent>
                <NumberFieldDecrement />
                <NumberFieldInput class="rounded-[14px] bg-background focus-visible:ring-amber-500/30 focus-visible:border-amber-500" />
                <NumberFieldIncrement />
              </NumberFieldContent>
            </NumberField>
          </FieldContent>
        </Field>

        <!-- Interval Unit -->
        <Field :data-disabled="editingScheduleId !== null || undefined">
          <FieldLabel>
            <span>{{ t('masterData.preventiveMaintenance.unit') }}<span class="text-destructive">*</span></span>
          </FieldLabel>
          <FieldContent>
            <DropdownMenu>
              <DropdownMenuTrigger as-child :disabled="editingScheduleId !== null">
                <Button type="button" variant="outline" class="w-full justify-between rounded-[14px] h-9 font-normal focus-visible:ring-amber-500/30 focus-visible:border-amber-500 data-[state=open]:border-amber-500 data-[state=open]:ring-1 data-[state=open]:ring-amber-500/30" :disabled="editingScheduleId !== null">
                  {{ unitLabel(draft.interval_unit) }}
                  <ChevronDown class="w-4 h-4 opacity-50" />
                </Button>
              </DropdownMenuTrigger>
              <DropdownMenuContent class="w-(--reka-dropdown-menu-trigger-width) min-w-(--reka-dropdown-menu-trigger-width) rounded-[14px] z-[1005]">
                <DropdownMenuItem :class="dropdownItemClass" @select="draft.interval_unit = 'day'; draft.interval_value = 1">{{ unitLabel('day') }}</DropdownMenuItem>
                <DropdownMenuItem :class="dropdownItemClass" @select="draft.interval_unit = 'week'; draft.interval_value = 1">{{ unitLabel('week') }}</DropdownMenuItem>
                <DropdownMenuItem :class="dropdownItemClass" @select="draft.interval_unit = 'month'; draft.interval_value = 1; draft.due_day = draft.due_day || 15">{{ unitLabel('month') }}</DropdownMenuItem>
              </DropdownMenuContent>
            </DropdownMenu>
          </FieldContent>
        </Field>

        <!-- Reminder Days Before -->
        <Field>
          <FieldLabel>
            <span>{{ t('masterData.preventiveMaintenance.reminderDaysBefore') }}<span class="text-destructive">*</span></span>
          </FieldLabel>
          <FieldContent>
            <NumberField v-model="draft.reminder_days_before" :min="0" :max="90">
              <NumberFieldContent>
                <NumberFieldDecrement />
                <NumberFieldInput class="rounded-[14px] bg-background focus-visible:ring-amber-500/30 focus-visible:border-amber-500" />
                <NumberFieldIncrement />
              </NumberFieldContent>
            </NumberField>
          </FieldContent>
        </Field>
      </div>

      <div v-if="draft.interval_unit === 'month'" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <Field>
          <FieldLabel>
            <span>{{ t('masterData.preventiveMaintenance.dueDay') }}<span class="text-destructive">*</span></span>
          </FieldLabel>
          <FieldContent>
            <NumberField v-model="draft.due_day" :min="1" :max="30">
              <NumberFieldContent>
                <NumberFieldDecrement />
                <NumberFieldInput class="rounded-[14px] bg-background focus-visible:ring-amber-500/30 focus-visible:border-amber-500" />
                <NumberFieldIncrement />
              </NumberFieldContent>
            </NumberField>
          </FieldContent>
        </Field>

        <Field v-if="Number(draft.interval_value) > 1">
          <FieldLabel>{{ t('masterData.preventiveMaintenance.dueMonth') }}</FieldLabel>
          <FieldContent>
            <DropdownMenu>
              <DropdownMenuTrigger as-child>
                <Button type="button" variant="outline" class="w-full justify-between rounded-[14px] h-9 font-normal focus-visible:ring-amber-500/30 focus-visible:border-amber-500 data-[state=open]:border-amber-500 data-[state=open]:ring-1 data-[state=open]:ring-amber-500/30">
                  {{ monthOptions.find(m => m.value === draft.due_month)?.label || '-' }}
                  <ChevronDown class="w-4 h-4 opacity-50" />
                </Button>
              </DropdownMenuTrigger>
              <DropdownMenuContent class="w-(--reka-dropdown-menu-trigger-width) min-w-(--reka-dropdown-menu-trigger-width) rounded-[14px] max-h-56 overflow-y-auto z-[1005]">
                <DropdownMenuItem v-for="m in monthOptions" :key="m.value" :class="dropdownItemClass" @select="draft.due_month = m.value">
                  {{ m.label }}
                </DropdownMenuItem>
              </DropdownMenuContent>
            </DropdownMenu>
          </FieldContent>
        </Field>
      </div>

      <p v-if="cyclePreview" class="text-xs text-foreground font-medium">
        {{ t('masterData.preventiveMaintenance.cyclePreview', { preview: cyclePreview }) }}
      </p>

      <Field>
        <FieldLabel>{{ t('masterData.preventiveMaintenance.instruction') }}</FieldLabel>
        <FieldContent>
          <textarea
            v-model="draft.instruction"
            rows="2"
            :placeholder="t('masterData.preventiveMaintenance.instructionPlaceholder')"
            class="w-full px-3 py-2 text-sm border border-input rounded-[14px] bg-background focus:outline-none focus:ring-2 focus:ring-amber-500/20 focus:border-amber-500"
          />
        </FieldContent>
      </Field>

      <div class="space-y-2">
        <FieldLabel>{{ t('masterData.preventiveMaintenance.checklistItems') }}</FieldLabel>
        <div class="flex gap-2">
          <Input
            v-model="newChecklistLabel"
            type="text"
            maxlength="255"
            :list="checklistSuggestions.length > 0 ? checklistDatalistId : undefined"
            :placeholder="t('masterData.preventiveMaintenance.checklistItemPlaceholder')"
            class="flex-1 rounded-[14px] bg-background focus-visible:ring-amber-500/30 focus-visible:border-amber-500"
            @keydown.enter.prevent="addChecklistItem"
          />
          <datalist v-if="checklistSuggestions.length > 0" :id="checklistDatalistId">
            <option v-for="label in checklistSuggestions" :key="label" :value="label" />
          </datalist>
          <Button type="button" size="icon" variant="outline" class="h-9 w-9 rounded-[14px] shrink-0" @click="addChecklistItem">
            <Plus class="w-4 h-4" />
          </Button>
        </div>
        <div v-if="draft.checklist_items.length > 0" class="space-y-1.5">
          <div
            v-for="(ci, idx) in draft.checklist_items"
            :key="ci.id ?? `new-${idx}`"
            class="flex items-center gap-2 bg-background border border-border rounded-lg px-2.5 py-1.5"
          >
            <Input
              v-model="ci.label"
              type="text"
              maxlength="255"
              class="flex-1 h-8 border-none shadow-none focus-visible:ring-0 px-1"
            />
            <Switch v-model="ci.is_active" class="data-[state=checked]:bg-amber-500" />
            <Button
              type="button"
              size="icon-sm"
              variant="ghost"
              class="h-7 w-7 text-muted-foreground hover:text-destructive hover:bg-destructive/10"
              @click="removeChecklistItem(idx)"
            >
              <Trash2 class="w-3.5 h-3.5" />
            </Button>
          </div>
        </div>
      </div>

      <FieldError v-if="formError">{{ formError }}</FieldError>
    </div>

    <div class="flex justify-end gap-2 pt-1 shrink-0">
      <Button
        v-if="!alwaysOpen || editingScheduleId !== null"
        type="button"
        size="sm"
        variant="white"
        @click="emit('cancel')"
      >
        {{ t('common.cancel') }}
      </Button>
      <Button type="button" size="sm" variant="more-round-warning" :disabled="isSaving" @click="emit('save')">
        <Loader2 v-if="isSaving" class="w-3.5 h-3.5 mr-1 animate-spin" />
        {{ t('common.save') }}
      </Button>
    </div>
  </div>
</template>
