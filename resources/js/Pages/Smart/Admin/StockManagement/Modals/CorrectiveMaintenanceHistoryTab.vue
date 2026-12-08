<script setup lang="ts">
/**
 * CorrectiveMaintenanceHistoryTab Component.
 * Displays unified corrective maintenance history (SMART + pre-TiSu AMS + live closed TiSu)
 * with search, source filtering, rows-per-page control, and styling aligned to AssetLifecycleTab & NonConsumableListTab.
 */
import { computed, h, onBeforeUnmount, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import type { ColumnDef } from '@tanstack/vue-table';
import { ArrowUpDown, ChevronDown, ExternalLink, Loader2, Paperclip } from 'lucide-vue-next';
import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuTrigger,
} from '@/Components/ui/dropdown-menu';
import DataTable from '@/Components/DataTable.vue';
import TableSearch from '@/Components/TableSearch.vue';

export interface MaintenanceAttachment {
  name: string;
  mime_type?: string | null;
  url?: string | null;
}

export interface CorrectiveMaintenanceItem {
  id: number | string;
  asset_id: number;
  source: 'smart' | 'ams' | 'tisu' | string;
  code?: string | null;
  category_id?: number | null;
  category?: string | null;
  category_detail_id?: number | null;
  category_detail?: string | null;
  subject_problem: string;
  action_solution: string;
  cost: number;
  maintained_at?: string | null;
  formatted_maintained_at?: string;
  maintained_by?: number | null;
  maintainer_name?: string;
  maintainer_employee_id?: string;
  user_id?: number | null;
  user_name?: string;
  user_employee_id?: string;
  problem_attachments?: MaintenanceAttachment[];
  solution_attachments?: MaintenanceAttachment[];
}

interface IndexedCorrectiveMaintenanceItem extends CorrectiveMaintenanceItem {
  _searchText: string;
}

const props = defineProps<{
  asset: any;
  refreshKey?: number;
}>();

const { t, locale } = useI18n();

const isLoading = ref(false);
const records = ref<IndexedCorrectiveMaintenanceItem[]>([]);
const searchQuery = ref('');
const sourceFilter = ref<string>('all');
const categoryFilter = ref<string>('all');
const categoryDetailFilter = ref<string>('all');
const rowsPerPage = ref('50');
let activeAbortController: AbortController | null = null;

const computedPageSize = computed(() => {
  if (rowsPerPage.value === 'all' || !rowsPerPage.value) {
    return 999999;
  }
  return parseInt(rowsPerPage.value, 10) || 50;
});

const buildSearchText = (item: CorrectiveMaintenanceItem): string => {
  return [
    item.code,
    item.subject_problem,
    item.action_solution,
    item.maintainer_name,
    item.maintainer_employee_id,
    item.user_name,
    item.user_employee_id,
  ]
    .filter(Boolean)
    .join(' ')
    .toLowerCase();
};

const fetchHistory = async () => {
  if (activeAbortController) {
    activeAbortController.abort();
    activeAbortController = null;
  }

  const assetId = props.asset?.id;
  if (!assetId || typeof fetch !== 'function') {
    records.value = [];
    return;
  }

  const controller = typeof AbortController !== 'undefined' ? new AbortController() : null;
  activeAbortController = controller;
  isLoading.value = true;

  try {
    const res = await fetch(`/smart/stock-management/assets/${assetId}/corrective-maintenances?scope=history`, {
      headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      ...(controller ? { signal: controller.signal } : {}),
    });
    if (res?.ok) {
      const data = await res.json();
      const raw: CorrectiveMaintenanceItem[] = Array.isArray(data.maintenances) ? data.maintenances : [];
      records.value = raw.map((item) => ({
        ...item,
        _searchText: buildSearchText(item),
      }));
    }
  } catch (err: any) {
    if (err?.name !== 'AbortError') {
      records.value = [];
    }
  } finally {
    if (activeAbortController === controller) {
      activeAbortController = null;
      isLoading.value = false;
    }
  }
};

onBeforeUnmount(() => {
  if (activeAbortController) {
    activeAbortController.abort();
    activeAbortController = null;
  }
});

watch(
  () => [props.asset?.id, props.refreshKey] as const,
  () => {
    void fetchHistory();
  },
  { immediate: true }
);

const formatSourceLabel = (source: string) => {
  if (source === 'smart') return t('inventory.sourceSmart');
  if (source === 'tisu') return t('inventory.sourceTisu');
  if (source === 'ams') return t('inventory.sourceAms');
  return source.toUpperCase();
};

const formatCurrency = (val: number) => {
  const loc = locale.value === 'en' ? 'en-US' : 'id-ID';
  return `Rp${Math.floor(Number(val || 0)).toLocaleString(loc)}`;
};

const formatPerson = (name?: string, empId?: string) => {
  const cleanName = name && name !== '-' ? name : null;
  const cleanId = empId && empId !== '-' ? empId : null;
  if (cleanName && cleanId) return `${cleanName} (${cleanId})`;
  return cleanName || cleanId || '-';
};

const sortableHeader = (label: string, column: any) =>
  h(
    Button,
    {
      variant: 'ghost',
      onClick: () => column.toggleSorting(column.getIsSorted() === 'asc'),
      class: 'p-0 hover:bg-transparent font-semibold text-foreground justify-start',
    },
    () => [label, h(ArrowUpDown, { class: 'ml-2 h-3.5 w-3.5 text-muted-foreground no-print' })]
  );

const categoryOptions = computed<string[]>(() => {
  const set = new Set<string>();
  for (const item of records.value) {
    const cat = item.category?.trim();
    if (cat) set.add(cat);
  }
  return Array.from(set).sort((a, b) => a.localeCompare(b));
});

const categoryDetailOptions = computed<string[]>(() => {
  const activeCategory = categoryFilter.value;
  const set = new Set<string>();
  for (const item of records.value) {
    if (activeCategory !== 'all' && (item.category?.trim() || '') !== activeCategory) {
      continue;
    }
    const detail = item.category_detail?.trim();
    if (detail) set.add(detail);
  }
  return Array.from(set).sort((a, b) => a.localeCompare(b));
});

watch(categoryFilter, () => {
  if (
    categoryDetailFilter.value !== 'all' &&
    !categoryDetailOptions.value.includes(categoryDetailFilter.value)
  ) {
    categoryDetailFilter.value = 'all';
  }
});

const filteredRecords = computed(() => {
  const activeSource = sourceFilter.value;
  const activeCategory = categoryFilter.value;
  const activeCategoryDetail = categoryDetailFilter.value;
  const q = searchQuery.value.trim().toLowerCase();

  if (
    activeSource === 'all' &&
    activeCategory === 'all' &&
    activeCategoryDetail === 'all' &&
    q === ''
  ) {
    return records.value;
  }

  return records.value.filter((item) => {
    if (activeSource !== 'all' && item.source !== activeSource) {
      return false;
    }
    if (activeCategory !== 'all' && (item.category?.trim() || '') !== activeCategory) {
      return false;
    }
    if (
      activeCategoryDetail !== 'all' &&
      (item.category_detail?.trim() || '') !== activeCategoryDetail
    ) {
      return false;
    }
    return q === '' || item._searchText.includes(q);
  });
});

const renderAttachmentChips = (label: string, items: MaintenanceAttachment[] = []) => {
  if (!items.length) return null;

  return h('div', { class: 'space-y-1' }, [
    h('span', { class: 'text-[10px] font-semibold uppercase tracking-wide text-muted-foreground block' }, label),
    ...items.map((att) =>
      att.url
        ? h(
            'a',
            {
              href: att.url,
              target: '_blank',
              rel: 'noopener noreferrer',
              class: 'inline-flex items-center gap-1 text-sm text-primary hover:underline max-w-[170px] truncate',
              title: att.name,
            },
            [h(ExternalLink, { class: 'h-3.5 w-3.5 shrink-0' }), h('span', { class: 'truncate' }, att.name || t('inventory.viewProof'))]
          )
        : h(
            'span',
            {
              class: 'inline-flex items-center gap-1 text-sm text-muted-foreground max-w-[170px] truncate',
              title: att.name,
            },
            [h(Paperclip, { class: 'h-3.5 w-3.5 shrink-0' }), h('span', { class: 'truncate' }, att.name)]
          )
    ),
  ]);
};

const columns = computed<ColumnDef<IndexedCorrectiveMaintenanceItem>[]>(() => [
  {
    accessorKey: 'maintained_at',
    size: 120,
    header: ({ column }) => sortableHeader(t('inventory.date'), column),
    cell: ({ row }) => h('div', { class: 'text-foreground truncate whitespace-nowrap' }, row.original.formatted_maintained_at || '-'),
  },
  {
    accessorKey: 'source',
    size: 100,
    header: ({ column }) => sortableHeader(t('inventory.source'), column),
    cell: ({ row }) =>
      h('div', { class: 'text-foreground whitespace-nowrap' }, formatSourceLabel(row.original.source)),
  },
  {
    accessorKey: 'code',
    size: 140,
    meta: { cellClass: 'text-center align-middle' },
    header: ({ column }) => sortableHeader(t('inventory.maintenanceCode'), column),
    cell: ({ row }) =>
      h('div', { class: 'text-muted-foreground font-mono text-sm font-medium whitespace-nowrap text-center' }, row.original.code || '-'),
  },
  {
    accessorKey: 'subject_problem',
    size: 340,
    header: () => h('div', { class: 'font-semibold text-foreground justify-start' }, `${t('inventory.problem')} & ${t('inventory.solution')}`),
    cell: ({ row }) => {
      const item = row.original;
      return h('div', { class: 'space-y-1.5 text-sm' }, [
        item.category || item.category_detail
          ? h('div', { class: 'flex flex-wrap gap-1' }, [
              item.category ? h(Badge, { variant: 'secondary', class: 'rounded-sm text-xs font-medium' }, () => item.category) : null,
              item.category_detail ? h(Badge, { variant: 'outline', class: 'rounded-sm text-xs font-normal' }, () => item.category_detail) : null,
            ])
          : null,
        h('div', { class: 'font-medium text-foreground whitespace-normal break-words leading-snug' }, item.subject_problem || '-'),
        h('div', { class: 'text-muted-foreground whitespace-normal break-words leading-snug' }, item.action_solution || '-'),
      ]);
    },
  },
  {
    accessorKey: 'cost',
    size: 120,
    header: ({ column }) => sortableHeader(t('inventory.cost'), column),
    cell: ({ row }) => h('div', { class: 'text-foreground font-medium whitespace-nowrap' }, formatCurrency(row.original.cost)),
  },
  {
    accessorKey: 'maintainer_name',
    size: 190,
    header: ({ column }) => sortableHeader(`${t('inventory.maintainer')} & ${t('inventory.maintenanceUser')}`, column),
    cell: ({ row }) => {
      const item = row.original;
      return h('div', { class: 'space-y-0.5 text-sm' }, [
        h('div', { class: 'text-foreground truncate', title: formatPerson(item.maintainer_name, item.maintainer_employee_id) }, formatPerson(item.maintainer_name, item.maintainer_employee_id)),
        h('div', { class: 'text-xs text-muted-foreground truncate', title: formatPerson(item.user_name, item.user_employee_id) }, `${t('inventory.maintenanceUser')}: ${formatPerson(item.user_name, item.user_employee_id)}`),
      ]);
    },
  },
  {
    id: 'attachments',
    size: 175,
    header: () => h('div', { class: 'font-semibold text-foreground justify-start' }, t('inventory.attachments')),
    cell: ({ row }) => {
      const before = renderAttachmentChips(t('inventory.beforeMaintenance'), row.original.problem_attachments || []);
      const after = renderAttachmentChips(t('inventory.afterMaintenance'), row.original.solution_attachments || []);
      if (!before && !after) {
        return h('span', { class: 'text-muted-foreground' }, '-');
      }
      return h('div', { class: 'space-y-1.5' }, [before, after]);
    },
  },
]);
</script>

<template>
  <div class="space-y-4">
    <div class="flex flex-wrap items-end gap-4">
      <div class="space-y-1.5 flex-1 min-w-[320px] max-w-[400px]">
        <label class="text-xs text-muted-foreground font-medium block ml-0.5">{{ t('common.filter') }}</label>
        <TableSearch
          v-model="searchQuery"
          :placeholder="t('inventory.searchMaintenancePlaceholder')"
          bg-class="bg-white"
        />
      </div>

      <DropdownMenu>
        <DropdownMenuTrigger asChild>
          <Button
            variant="outline"
            :class="[
              'w-[180px] justify-between rounded-[14px] font-normal bg-white',
              sourceFilter === 'all' ? 'text-muted-foreground' : 'text-foreground',
            ]"
          >
            <span class="truncate">
              {{ sourceFilter === 'all' ? t('inventory.allSources') : formatSourceLabel(sourceFilter) }}
            </span>
            <ChevronDown class="w-4 h-4 opacity-50 shrink-0" />
          </Button>
        </DropdownMenuTrigger>
        <DropdownMenuContent class="w-[180px] rounded-[14px] z-[110]" align="start" :side-offset="4">
          <DropdownMenuItem @select="sourceFilter = 'all'">{{ t('inventory.allSources') }}</DropdownMenuItem>
          <DropdownMenuItem @select="sourceFilter = 'smart'">{{ t('inventory.sourceSmart') }}</DropdownMenuItem>
          <DropdownMenuItem @select="sourceFilter = 'tisu'">{{ t('inventory.sourceTisu') }}</DropdownMenuItem>
          <DropdownMenuItem @select="sourceFilter = 'ams'">{{ t('inventory.sourceAms') }}</DropdownMenuItem>
        </DropdownMenuContent>
      </DropdownMenu>

      <DropdownMenu>
        <DropdownMenuTrigger asChild>
          <Button
            variant="outline"
            :class="[
              'w-[180px] justify-between rounded-[14px] font-normal bg-white',
              categoryFilter === 'all' ? 'text-muted-foreground' : 'text-foreground',
            ]"
          >
            <span class="truncate">
              {{ categoryFilter === 'all' ? t('inventory.allCategories') : categoryFilter }}
            </span>
            <ChevronDown class="w-4 h-4 opacity-50 shrink-0" />
          </Button>
        </DropdownMenuTrigger>
        <DropdownMenuContent class="w-[200px] max-h-[260px] overflow-y-auto rounded-[14px] z-[110]" align="start" :side-offset="4">
          <DropdownMenuItem @select="categoryFilter = 'all'">{{ t('inventory.allCategories') }}</DropdownMenuItem>
          <DropdownMenuItem
            v-for="cat in categoryOptions"
            :key="cat"
            @select="categoryFilter = cat"
          >
            {{ cat }}
          </DropdownMenuItem>
        </DropdownMenuContent>
      </DropdownMenu>

      <DropdownMenu>
        <DropdownMenuTrigger asChild>
          <Button
            variant="outline"
            :class="[
              'w-[200px] justify-between rounded-[14px] font-normal bg-white',
              categoryDetailFilter === 'all' ? 'text-muted-foreground' : 'text-foreground',
            ]"
          >
            <span class="truncate">
              {{ categoryDetailFilter === 'all' ? t('inventory.allCategoryDetails') : categoryDetailFilter }}
            </span>
            <ChevronDown class="w-4 h-4 opacity-50 shrink-0" />
          </Button>
        </DropdownMenuTrigger>
        <DropdownMenuContent class="w-[240px] max-h-[260px] overflow-y-auto rounded-[14px] z-[110]" align="start" :side-offset="4">
          <DropdownMenuItem @select="categoryDetailFilter = 'all'">{{ t('inventory.allCategoryDetails') }}</DropdownMenuItem>
          <DropdownMenuItem
            v-for="detail in categoryDetailOptions"
            :key="detail"
            @select="categoryDetailFilter = detail"
          >
            {{ detail }}
          </DropdownMenuItem>
        </DropdownMenuContent>
      </DropdownMenu>

      <div class="flex items-center gap-3 text-sm text-muted-foreground ml-auto">
        <span>{{ t('approvals.rowsPerPage') }}</span>
        <DropdownMenu>
          <DropdownMenuTrigger asChild>
            <Button
              variant="outline"
              :class="[
                'w-[100px] justify-between rounded-[14px] font-normal bg-white',
                rowsPerPage === 'all' ? 'text-muted-foreground' : 'text-foreground',
              ]"
            >
              {{ rowsPerPage === 'all' ? t('approvals.allRows') : rowsPerPage }}
              <ChevronDown class="w-4 h-4 opacity-50 shrink-0" />
            </Button>
          </DropdownMenuTrigger>
          <DropdownMenuContent class="w-[100px] rounded-[14px] z-[110]" align="start" :side-offset="4">
            <DropdownMenuItem @select="rowsPerPage = 'all'">{{ t('approvals.allRows') }}</DropdownMenuItem>
            <DropdownMenuItem @select="rowsPerPage = '10'">10</DropdownMenuItem>
            <DropdownMenuItem @select="rowsPerPage = '25'">25</DropdownMenuItem>
            <DropdownMenuItem @select="rowsPerPage = '50'">50</DropdownMenuItem>
          </DropdownMenuContent>
        </DropdownMenu>
      </div>
    </div>

    <div v-if="isLoading" class="py-12 flex items-center justify-center text-muted-foreground gap-2">
      <Loader2 class="w-5 h-5 animate-spin" />
      <span class="text-sm">{{ t('common.loading') || 'Loading...' }}</span>
    </div>

    <div v-else-if="filteredRecords.length === 0" class="py-10 text-center text-sm text-muted-foreground border border-dashed rounded-xl">
      {{ t('inventory.noMaintenanceRecords') }}
    </div>

    <div v-else class="pb-4">
      <DataTable
        class="mb-6"
        cell-class="py-2.5 align-top"
        :columns="columns"
        :data="filteredRecords"
        :page-size="computedPageSize"
        :show-selection-count="false"
        :default-sorting="[{ id: 'maintained_at', desc: true }]"
      />
    </div>
  </div>
</template>
