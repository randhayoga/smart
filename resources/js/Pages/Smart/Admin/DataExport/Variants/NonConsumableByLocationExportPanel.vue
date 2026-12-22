<script setup lang="ts">
/**
 * Export panel for Non-Consumable Assets by Location (terminal room mandatory, organizer optional, active assets only).
 * Renders Filters Card (Card 2) and Preview Card (Card 3) matching the /smart/master card and DataTable styling.
 */
import { computed, h, onBeforeUnmount, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import axios from 'axios';
import { toast } from 'vue-sonner';
import type { ColumnDef } from '@tanstack/vue-table';
import { ChevronDown, FileSpreadsheet, FileText, Loader2 } from 'lucide-vue-next';
import Combobox from '@/Components/Combobox.vue';
import DataTable from '@/Components/DataTable.vue';
import ResetFilterButton from '@/Components/ResetFilterButton.vue';
import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuTrigger,
} from '@/Components/ui/dropdown-menu';
import type { OrganizerOption, TerminalLocationOption } from '../DataExport.vue';

interface PreviewHeader {
  title: string;
  subtitle_room: string | null;
  subtitle_location: string | null;
  subtitle_period: string;
  lowest_location_name: string;
  location_full_name: string;
}

interface PreviewRow {
  no: number;
  number: string;
  name: string;
  brand: string;
  category: string;
  location: string;
  status: string;
}

interface PreviewResponse {
  header: PreviewHeader;
  total_count: number;
  preview_rows: PreviewRow[];
  truncated: boolean;
}

interface Props {
  locations: TerminalLocationOption[];
  organizers: OrganizerOption[];
}

const props = defineProps<Props>();
const { t } = useI18n();

const locationId = ref<string | number | null>(null);
const organizerId = ref<string | number | null>('');

const isLoadingPreview = ref(false);
const downloadingFormat = ref<'xlsx' | 'pdf' | null>(null);
const preview = ref<PreviewResponse | null>(null);

let previewAbortController: AbortController | null = null;

const selectedOrganizerLabel = computed(() => {
  if (organizerId.value === null || organizerId.value === '') {
    return t('dataExport.allOrganizers');
  }
  const found = props.organizers.find((org) => String(org.id) === String(organizerId.value));
  return found ? found.name : t('dataExport.allOrganizers');
});

const columns = computed<ColumnDef<PreviewRow>[]>(() => [
  {
    accessorKey: 'no',
    header: () => h('div', { class: 'text-center' }, t('dataExport.columns.no')),
    cell: ({ row }) => h('div', { class: 'text-center tabular-nums' }, String(row.original.no)),
    enableSorting: false,
    meta: { fit: true },
  },
  {
    accessorKey: 'number',
    header: () => t('dataExport.columns.assetNumber'),
    cell: ({ row }) => h('span', { class: 'font-mono text-xs whitespace-nowrap' }, row.original.number),
    enableSorting: false,
  },
  {
    accessorKey: 'name',
    header: () => t('dataExport.columns.name'),
    cell: ({ row }) => row.original.name,
    enableSorting: false,
  },
  {
    accessorKey: 'brand',
    header: () => t('dataExport.columns.brand'),
    cell: ({ row }) => row.original.brand,
    enableSorting: false,
  },
  {
    accessorKey: 'category',
    header: () => t('dataExport.columns.category'),
    cell: ({ row }) => row.original.category,
    enableSorting: false,
  },
  {
    accessorKey: 'location',
    header: () => t('dataExport.columns.location'),
    cell: ({ row }) => row.original.location,
    enableSorting: false,
  },
  {
    accessorKey: 'status',
    header: () => h('div', { class: 'text-center' }, t('dataExport.columns.status')),
    cell: ({ row }) => h('div', { class: 'text-center' }, row.original.status),
    enableSorting: false,
  },
]);

const hasSelectedLocation = computed(() => locationId.value !== null && locationId.value !== '');
const hasActiveFilters = computed(
  () => hasSelectedLocation.value || (organizerId.value !== null && organizerId.value !== '')
);
const canDownload = computed(
  () =>
    hasSelectedLocation.value &&
    !isLoadingPreview.value &&
    downloadingFormat.value === null &&
    (preview.value?.total_count ?? 0) > 0
);

const buildQueryParams = (format?: 'xlsx' | 'pdf'): Record<string, string | number> => {
  const params: Record<string, string | number> = {
    location_id: Number(locationId.value),
  };
  if (organizerId.value !== null && organizerId.value !== '') {
    params.organizer_id = Number(organizerId.value);
  }
  if (format) {
    params.format = format;
  }
  return params;
};

const fetchPreview = async () => {
  if (previewAbortController) {
    previewAbortController.abort();
    previewAbortController = null;
  }

  if (!hasSelectedLocation.value) {
    preview.value = null;
    isLoadingPreview.value = false;
    return;
  }

  const controller = new AbortController();
  previewAbortController = controller;
  isLoadingPreview.value = true;

  try {
    const response = await axios.get<PreviewResponse>(
      '/smart/data-export/non-consumables-by-location/preview',
      {
        params: buildQueryParams(),
        signal: controller.signal,
      }
    );
    preview.value = response.data;
  } catch (error: any) {
    if (axios.isCancel(error) || error?.name === 'CanceledError' || error?.code === 'ERR_CANCELED') {
      return;
    }
    preview.value = null;
    const message = error?.response?.data?.message || t('dataExport.previewError');
    toast.error(message);
  } finally {
    if (previewAbortController === controller) {
      isLoadingPreview.value = false;
      previewAbortController = null;
    }
  }
};

watch([locationId, organizerId], () => {
  fetchPreview();
});

onBeforeUnmount(() => {
  if (previewAbortController) {
    previewAbortController.abort();
  }
});

const clearFilters = () => {
  locationId.value = null;
  organizerId.value = '';
};

const parseFilenameFromHeader = (disposition: string | undefined, fallback: string): string => {
  if (!disposition) return fallback;
  const match = disposition.match(/filename="?([^";]+)"?/i);
  return match?.[1] || fallback;
};

const handleDownload = async (format: 'xlsx' | 'pdf') => {
  if (!canDownload.value) return;

  downloadingFormat.value = format;
  try {
    const response = await axios.get('/smart/data-export/non-consumables-by-location/download', {
      params: buildQueryParams(format),
      responseType: 'blob',
    });

    const fallbackName = `daftar_aset.${format}`;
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
  <!-- Card 2: Filters & Export Actions -->
  <div
    data-testid="filters-card"
    class="p-6 bg-card rounded-xl border border-border shadow-sm space-y-4"
  >
    <div class="flex items-center justify-between">
      <div>
        <h2 class="text-base font-semibold text-foreground">{{ t('dataExport.filtersTitle') }}</h2>
        <p class="text-xs text-muted-foreground mt-1">
          {{ t('dataExport.activeAssetsOnlyNote') }}
        </p>
      </div>
    </div>

    <div class="flex flex-wrap items-end gap-3">
      <!-- Wide Room / Terminal Location Combobox (Mandatory) -->
      <div class="space-y-1.5 w-full sm:flex-1 sm:min-w-[360px] max-w-3xl">
        <label class="text-xs text-muted-foreground font-medium block">
          <span>{{ t('inventory.location') }}<span class="text-destructive">*</span></span>
        </label>
        <Combobox
          v-model="locationId"
          :options="props.locations"
          :placeholder="t('dataExport.selectLocationPlaceholder')"
          :default-label="t('dataExport.selectLocationPlaceholder')"
          :search-placeholder="t('dataExport.searchLocationPlaceholder')"
          :limit="40"
          width-class="w-full"
          bg-class="bg-white"
        />
      </div>

      <!-- Organizer DropdownMenu (Optional, starts empty) -->
      <div class="space-y-1.5 w-full sm:w-[220px]">
        <label class="text-xs text-muted-foreground font-medium block">
          {{ t('inventory.organizer') }}
          <span class="text-muted-foreground/70 font-normal ml-1">({{ t('dataExport.optional') }})</span>
        </label>
        <DropdownMenu>
          <DropdownMenuTrigger asChild>
            <Button
              type="button"
              data-testid="organizer-dropdown-trigger"
              variant="outline"
              :class="[
                'w-full justify-between rounded-[14px] font-normal bg-white',
                !organizerId ? 'text-muted-foreground' : 'text-foreground',
              ]"
            >
              <span class="truncate">{{ selectedOrganizerLabel }}</span>
              <ChevronDown class="w-4 h-4 opacity-50 shrink-0" />
            </Button>
          </DropdownMenuTrigger>
          <DropdownMenuContent
            class="w-(--reka-dropdown-menu-trigger-width) min-w-(--reka-dropdown-menu-trigger-width) rounded-[14px] max-h-60 overflow-y-auto"
            align="start"
            :side-offset="4"
          >
            <DropdownMenuItem
              data-testid="organizer-dropdown-item"
              @select="organizerId = ''"
            >
              {{ t('dataExport.allOrganizers') }}
            </DropdownMenuItem>
            <DropdownMenuItem
              v-for="org in props.organizers"
              :key="org.id"
              data-testid="organizer-dropdown-item"
              @select="organizerId = org.id"
            >
              {{ org.name }}
            </DropdownMenuItem>
          </DropdownMenuContent>
        </DropdownMenu>
      </div>

      <!-- Reset Filters -->
      <div class="pb-0.5">
        <ResetFilterButton v-if="hasActiveFilters" @click="clearFilters" />
      </div>
    </div>

    <!-- Export Action Buttons -->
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
  </div>

  <!-- Card 3: Document Preview -->
  <div
    data-testid="preview-card"
    class="p-6 bg-card rounded-xl border border-border shadow-sm space-y-4"
  >
    <div class="flex flex-wrap items-center justify-between gap-2">
      <div>
        <h2 class="text-base font-semibold text-foreground">{{ t('dataExport.previewTitle') }}</h2>
      </div>
      <Badge
        v-if="preview"
        data-testid="active-assets-badge"
        variant="secondary"
        class="text-xs font-medium shrink-0"
      >
        {{ t('dataExport.totalMatched', { count: preview.total_count }) }}
      </Badge>
    </div>

    <!-- Prompt when no room selected (no description text) -->
    <div
      v-if="!hasSelectedLocation"
      data-testid="preview-empty-prompt"
      class="py-6 text-center text-sm font-medium text-muted-foreground"
    >
      {{ t('dataExport.selectLocationPromptTitle') }}
    </div>

    <!-- Preview Table matching /smart/master styling -->
    <div v-else class="space-y-4">
      <div
        v-if="!isLoadingPreview && preview"
        class="text-center space-y-0.5 py-2 border-y border-border/60"
      >
        <div class="text-sm font-bold tracking-wide text-foreground uppercase">
          {{ preview.header.title }}
        </div>
        <div v-if="preview.header.subtitle_room" class="text-xs font-semibold text-foreground">
          {{ preview.header.subtitle_room }}
        </div>
        <div v-if="preview.header.subtitle_location" class="text-xs font-semibold text-foreground">
          {{ preview.header.subtitle_location }}
        </div>
        <div class="text-xs font-semibold text-muted-foreground">
          {{ preview.header.subtitle_period }}
        </div>
      </div>

      <DataTable
        :columns="columns"
        :data="preview?.preview_rows ?? []"
        :page-size="25"
        :show-selection-count="false"
        :preserve-initial-order="true"
        :loading="isLoadingPreview"
      />

      <p
        v-if="!isLoadingPreview && preview?.truncated"
        class="text-xs text-muted-foreground text-right"
      >
        {{ t('dataExport.showingFirstRows', { shown: preview.preview_rows.length, total: preview.total_count }) }}
      </p>
    </div>
  </div>
</template>
