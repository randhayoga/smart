<script setup lang="ts">
/**
 * Export panel for Preventive Maintenance Audit reports (Excel .xlsx and A4 Landscape PDF).
 * Filters dynamically by Type, existing Interval for that Type, Year (current/previous), and Month (for daily/weekly).
 */
import { computed, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import axios from 'axios';
import { toast } from 'vue-sonner';
import { ChevronDown, FileSpreadsheet, FileText, Loader2 } from 'lucide-vue-next';
import Combobox from '@/Components/Combobox.vue';
import ResetFilterButton from '@/Components/ResetFilterButton.vue';
import { Button } from '@/Components/ui/button';
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuTrigger,
} from '@/Components/ui/dropdown-menu';
import type { PmTypeIntervalOption } from '../DataExport.vue';

interface Props {
  typeIntervals: PmTypeIntervalOption[];
}

const props = defineProps<Props>();
const { t } = useI18n();

const currentYear = new Date().getFullYear();
const currentMonth = new Date().getMonth() + 1;

const typeId = ref<string | number | null>(null);
const selectedIntervalKey = ref<string>('');
const selectedYear = ref<number>(currentYear);
const selectedMonth = ref<number>(currentMonth);
const downloadingFormat = ref<'xlsx' | 'pdf' | null>(null);

const yearOptions = [currentYear, currentYear - 1];
const availableMonths = computed(() => {
  const maxMonth = selectedYear.value === currentYear ? currentMonth : 12;
  return Array.from({ length: maxMonth }, (_, idx) => idx + 1);
});

watch(selectedYear, (yr) => {
  if (yr === currentYear && selectedMonth.value > currentMonth) {
    selectedMonth.value = currentMonth;
  }
});

const selectedType = computed(() => {
  if (typeId.value === null || typeId.value === '') return null;
  return props.typeIntervals.find((item) => String(item.id) === String(typeId.value)) ?? null;
});

const availableIntervals = computed(() => selectedType.value?.intervals ?? []);

const selectedInterval = computed(() => {
  if (!selectedIntervalKey.value) return null;
  return availableIntervals.value.find((iv) => iv.key === selectedIntervalKey.value) ?? null;
});

const requiresMonth = computed(
  () => selectedInterval.value?.unit === 'day' || selectedInterval.value?.unit === 'week'
);

const multiYearSpan = computed(() => {
  if (selectedInterval.value?.unit === 'month' && selectedInterval.value.value > 12) {
    return Math.ceil(selectedInterval.value.value / 12);
  }
  return 1;
});

watch(typeId, () => {
  const intervals = availableIntervals.value;
  if (intervals.length === 1) {
    selectedIntervalKey.value = intervals[0].key;
  } else {
    selectedIntervalKey.value = '';
  }
});

const formatIntervalOption = (value: number, unit: string): string => {
  if (unit === 'day') return t('dataExport.everyIntervalDay', { value });
  if (unit === 'week') return t('dataExport.everyIntervalWeek', { value });
  return t('dataExport.everyIntervalMonth', { value });
};

const selectedIntervalLabel = computed(() => {
  if (!selectedInterval.value) {
    return t('dataExport.selectIntervalPlaceholder');
  }
  return formatIntervalOption(selectedInterval.value.value, selectedInterval.value.unit);
});

const formatYearOption = (year: number): string => {
  if (multiYearSpan.value > 1) {
    return `${year}–${year + multiYearSpan.value - 1}`;
  }
  return String(year);
};

const selectedMonthLabel = computed(() => t(`dataExport.months.${selectedMonth.value}`));

const hasActiveFilters = computed(
  () =>
    (typeId.value !== null && typeId.value !== '') ||
    selectedIntervalKey.value !== '' ||
    selectedYear.value !== currentYear ||
    (requiresMonth.value && selectedMonth.value !== currentMonth)
);

const canDownload = computed(
  () =>
    selectedType.value !== null &&
    selectedInterval.value !== null &&
    downloadingFormat.value === null &&
    (!requiresMonth.value || (selectedMonth.value >= 1 && selectedMonth.value <= 12))
);

const clearFilters = () => {
  typeId.value = null;
  selectedIntervalKey.value = '';
  selectedYear.value = currentYear;
  selectedMonth.value = currentMonth;
};

const parseFilenameFromHeader = (disposition: string | undefined, fallback: string): string => {
  if (!disposition) return fallback;
  const match = disposition.match(/filename="?([^";]+)"?/i);
  return match?.[1] || fallback;
};

const handleDownload = async (format: 'xlsx' | 'pdf') => {
  if (!canDownload.value || !selectedType.value || !selectedInterval.value) return;

  downloadingFormat.value = format;
  try {
    const params: Record<string, string | number> = {
      type_id: selectedType.value.id,
      interval_value: selectedInterval.value.value,
      interval_unit: selectedInterval.value.unit,
      year: selectedYear.value,
      format,
    };
    if (requiresMonth.value) {
      params.month = selectedMonth.value;
    }

    const response = await axios.get('/smart/data-export/preventive-maintenance/download', {
      params,
      responseType: 'blob',
    });

    const fallbackName = `checklist_maintenance.${format}`;
    const filename = parseFilenameFromHeader(response.headers?.['content-disposition'], fallbackName);
    const blob = new Blob([response.data], {
      type:
        format === 'xlsx'
          ? 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
          : 'application/pdf',
    });

    const url = window.URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.setAttribute('download', filename);
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    window.URL.revokeObjectURL(url);

    toast.success(t('dataExport.downloadSuccess'));
  } catch (error: any) {
    let message = t('dataExport.downloadError');
    if (error?.response?.data instanceof Blob) {
      try {
        const text = await error.response.data.text();
        const parsed = JSON.parse(text);
        if (parsed?.message) message = parsed.message;
      } catch {
        // Fallback to default message
      }
    } else if (error?.response?.data?.message) {
      message = error.response.data.message;
    }
    toast.error(message);
  } finally {
    downloadingFormat.value = null;
  }
};
</script>

<template>
  <!-- Card 2: Preventive Maintenance Filters & Export Actions -->
  <div
    data-testid="pm-filters-card"
    class="p-6 bg-card rounded-xl border border-border shadow-sm space-y-4"
  >
    <div class="flex items-center justify-between">
      <div>
        <h2 class="text-base font-semibold text-foreground">{{ t('dataExport.filtersTitle') }}</h2>
        <p class="text-xs text-muted-foreground mt-1">
          {{ t('dataExport.pmActiveAssetsOnlyNote') }}
        </p>
      </div>
    </div>

    <div
      v-if="props.typeIntervals.length === 0"
      data-testid="pm-no-schedules"
      class="py-6 text-center text-sm text-muted-foreground"
    >
      {{ t('dataExport.noScheduledTypes') }}
    </div>

    <template v-else>
      <div class="flex flex-wrap items-end gap-3">
        <!-- Asset Type (Mandatory, searchable Combobox) -->
        <div class="space-y-1.5 w-full sm:flex-1 sm:min-w-[280px] max-w-xl">
          <label class="text-xs text-muted-foreground font-medium block">
            <span>{{ t('inventory.type') }}<span class="text-destructive">*</span></span>
          </label>
          <Combobox
            v-model="typeId"
            :options="props.typeIntervals"
            :placeholder="t('dataExport.selectTypePlaceholder')"
            :default-label="t('dataExport.selectTypePlaceholder')"
            :search-placeholder="t('dataExport.searchTypePlaceholder')"
            :limit="40"
            width-class="w-full"
            bg-class="bg-white"
          />
        </div>

        <!-- Interval (Mandatory, dynamic from selected Type) -->
        <div class="space-y-1.5 w-full sm:w-[220px]">
          <label class="text-xs text-muted-foreground font-medium block">
            <span>{{ t('dataExport.interval') }}<span class="text-destructive">*</span></span>
          </label>
          <DropdownMenu>
            <DropdownMenuTrigger asChild :disabled="!selectedType">
              <Button
                type="button"
                data-testid="interval-dropdown-trigger"
                variant="outline"
                :disabled="!selectedType"
                :class="[
                  'w-full justify-between rounded-[14px] font-normal bg-white',
                  !selectedInterval ? 'text-muted-foreground' : 'text-foreground',
                ]"
              >
                <span class="truncate">{{ selectedIntervalLabel }}</span>
                <ChevronDown class="w-4 h-4 opacity-50 shrink-0" />
              </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent
              class="w-(--reka-dropdown-menu-trigger-width) min-w-(--reka-dropdown-menu-trigger-width) rounded-[14px] max-h-60 overflow-y-auto"
              align="start"
              :side-offset="4"
            >
              <DropdownMenuItem
                v-for="iv in availableIntervals"
                :key="iv.key"
                data-testid="interval-dropdown-item"
                @select="selectedIntervalKey = iv.key"
              >
                {{ formatIntervalOption(iv.value, iv.unit) }}
              </DropdownMenuItem>
            </DropdownMenuContent>
          </DropdownMenu>
        </div>

        <!-- Year (Mandatory, Current Year & Previous Year) -->
        <div class="space-y-1.5 w-full sm:w-[150px]">
          <label class="text-xs text-muted-foreground font-medium block">
            <span>{{ t('dataExport.year') }}<span class="text-destructive">*</span></span>
          </label>
          <DropdownMenu>
            <DropdownMenuTrigger asChild>
              <Button
                type="button"
                data-testid="year-dropdown-trigger"
                variant="outline"
                class="w-full justify-between rounded-[14px] font-normal bg-white text-foreground"
              >
                <span class="truncate">{{ formatYearOption(selectedYear) }}</span>
                <ChevronDown class="w-4 h-4 opacity-50 shrink-0" />
              </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent
              class="w-(--reka-dropdown-menu-trigger-width) min-w-(--reka-dropdown-menu-trigger-width) rounded-[14px]"
              align="start"
              :side-offset="4"
            >
              <DropdownMenuItem
                v-for="yr in yearOptions"
                :key="yr"
                data-testid="year-dropdown-item"
                @select="selectedYear = yr"
              >
                {{ formatYearOption(yr) }}
              </DropdownMenuItem>
            </DropdownMenuContent>
          </DropdownMenu>
        </div>

        <!-- Month (Mandatory, shown only for day/week intervals) -->
        <div v-if="requiresMonth" data-testid="month-filter-wrap" class="space-y-1.5 w-full sm:w-[170px]">
          <label class="text-xs text-muted-foreground font-medium block">
            <span>{{ t('dataExport.month') }}<span class="text-destructive">*</span></span>
          </label>
          <DropdownMenu>
            <DropdownMenuTrigger asChild>
              <Button
                type="button"
                data-testid="month-dropdown-trigger"
                variant="outline"
                class="w-full justify-between rounded-[14px] font-normal bg-white text-foreground"
              >
                <span class="truncate">{{ selectedMonthLabel }}</span>
                <ChevronDown class="w-4 h-4 opacity-50 shrink-0" />
              </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent
              class="w-(--reka-dropdown-menu-trigger-width) min-w-(--reka-dropdown-menu-trigger-width) rounded-[14px] max-h-60 overflow-y-auto"
              align="start"
              :side-offset="4"
            >
              <DropdownMenuItem
                v-for="m in availableMonths"
                :key="m"
                data-testid="month-dropdown-item"
                @select="selectedMonth = m"
              >
                {{ t(`dataExport.months.${m}`) }}
              </DropdownMenuItem>
            </DropdownMenuContent>
          </DropdownMenu>
        </div>

        <!-- Reset Filters -->
        <div class="pb-0.5">
          <ResetFilterButton v-if="hasActiveFilters" @click="clearFilters" />
        </div>
      </div>

      <!-- Export Action Footer -->
      <div class="flex flex-wrap items-center justify-between gap-3 pt-4 border-t border-border/60">
        <p data-testid="required-marker" class="text-sm text-rose-500 italic font-medium">
          {{ t('inventory.requiredMarker') }}
        </p>
        <div class="flex flex-wrap items-center gap-3">
          <Button
            type="button"
            data-testid="download-excel-btn"
            size="xl"
            :disabled="!canDownload"
            @click="handleDownload('xlsx')"
            class="bg-[#66BB6A] hover:bg-[#57a85b] text-white shadow-sm"
          >
            <Loader2 v-if="downloadingFormat === 'xlsx'" class="w-4 h-4 animate-spin" />
            <FileSpreadsheet v-else class="w-4 h-4" />
            <span>{{ downloadingFormat === 'xlsx' ? t('dataExport.exporting') : t('dataExport.downloadExcel') }}</span>
          </Button>

          <Button
            type="button"
            data-testid="download-pdf-btn"
            size="xl"
            :disabled="!canDownload"
            @click="handleDownload('pdf')"
            class="bg-[#FFA726] hover:bg-[#f59812] text-white shadow-sm"
          >
            <Loader2 v-if="downloadingFormat === 'pdf'" class="w-4 h-4 animate-spin" />
            <FileText v-else class="w-4 h-4" />
            <span>{{ downloadingFormat === 'pdf' ? t('dataExport.exporting') : t('dataExport.downloadPdf') }}</span>
          </Button>
        </div>
      </div>
    </template>
  </div>
</template>
