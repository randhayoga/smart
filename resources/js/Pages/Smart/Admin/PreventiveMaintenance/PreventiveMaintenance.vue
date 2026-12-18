<script setup lang="ts">
/**
 * Exclusive Preventive Maintenance workspace for organizer_* and admin_* roles.
 * Delivers the 365-day schedule window with instant client-side filtering and native DataTable pagination/sorting.
 */
import { computed, defineAsyncComponent, h, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import axios from 'axios';
import type { Column, ColumnDef } from '@tanstack/vue-table';
import { ArrowUpDown, ChevronDown, ClipboardCheck } from 'lucide-vue-next';
import AppLayout from '@/Layouts/AppLayout.vue';
import Combobox from '@/Components/Combobox.vue';
import DataTable from '@/Components/DataTable.vue';
import ResetFilterButton from '@/Components/ResetFilterButton.vue';
import TableSearch from '@/Components/TableSearch.vue';
import { Button } from '@/Components/ui/button';
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuTrigger,
} from '@/Components/ui/dropdown-menu';
import {
  formatPreventiveMaintenanceFrequency,
  getPreventiveMaintenanceDueDotClass,
  getPreventiveMaintenanceResultDotClass,
} from '@/lib/preventiveMaintenance';

const PreventiveMaintenanceModal = defineAsyncComponent(
  () => import('./Modals/PreventiveMaintenanceModal.vue')
);

interface Props {
  initialData: {
    rows: any[];
    pagination: { current_page: number; per_page: number; total: number; last_page: number };
  };
  filterOptions: {
    organizers: { id: number; name: string }[];
    types: { id: number; name: string; code: string }[];
    schedules: any[];
  };
  organizerScope?: string | null;
  initialFilters?: Record<string, any>;
}

const props = defineProps<Props>();
const { t, locale } = useI18n();

const allRows = ref<any[]>(props.initialData?.rows || []);
watch(
  () => props.initialData?.rows,
  (next) => {
    allRows.value = next || [];
  }
);

const isFetching = ref(false);
const dataTableRef = ref<any>(null);

const search = ref(String(props.initialFilters?.search || ''));
const typeId = ref<string | number | null>(
  props.initialFilters?.type_id ? Number(props.initialFilters.type_id) : ''
);
const scheduleId = ref<number | null>(
  props.initialFilters?.schedule_id ? Number(props.initialFilters.schedule_id) : null
);
const dueState = ref<string>(String(props.initialFilters?.due_state || 'all'));
const lastResult = ref<string>(String(props.initialFilters?.last_result || 'all'));
const rowsPerPage = ref('50');

const isModalOpen = ref(false);
const hasOpenedModal = ref(false);
const selectedRow = ref<any>(null);

const filteredRows = computed(() => {
  const list = allRows.value || [];
  const q = search.value.trim().toLowerCase();
  const typeFilter = typeId.value !== '' && typeId.value !== null ? Number(typeId.value) : null;
  const schedFilter = scheduleId.value;
  const dueFilter = dueState.value;
  const resultFilter = lastResult.value;

  if (!q && !typeFilter && !schedFilter && dueFilter === 'all' && resultFilter === 'all') {
    return list;
  }

  return list.filter((row) => {
    if (typeFilter && row.type_id !== typeFilter) return false;
    if (schedFilter && row.schedule_id !== schedFilter) return false;
    if (dueFilter !== 'all' && row.due_state !== dueFilter) return false;

    if (resultFilter !== 'all') {
      if (resultFilter === 'never') {
        if (row.last_performed_at) return false;
      } else if (row.last_result !== resultFilter) {
        return false;
      }
    }

    if (q) {
      const assetNum = row.asset_number ? String(row.asset_number).toLowerCase() : '';
      const brand = row.brand_name ? String(row.brand_name).toLowerCase() : '';
      const model = row.model_name ? String(row.model_name).toLowerCase() : '';
      const typeName = row.type_name ? String(row.type_name).toLowerCase() : '';
      const loc = row.location ? String(row.location).toLowerCase() : '';
      if (
        !assetNum.includes(q) &&
        !brand.includes(q) &&
        !model.includes(q) &&
        !typeName.includes(q) &&
        !loc.includes(q)
      ) {
        return false;
      }
    }

    return true;
  });
});

const hasActiveFilters = computed(() => {
  return Boolean(
    search.value ||
      (typeId.value !== '' && typeId.value !== null) ||
      scheduleId.value !== null ||
      dueState.value !== 'all' ||
      lastResult.value !== 'all'
  );
});

const clearFilters = () => {
  search.value = '';
  typeId.value = '';
  scheduleId.value = null;
  dueState.value = 'all';
  lastResult.value = 'all';
};

const pageSizeNumber = computed(() => {
  if (rowsPerPage.value === 'all' || !rowsPerPage.value) {
    return 999999;
  }
  return parseInt(rowsPerPage.value, 10) || 50;
});

const rowsPerPageLabel = computed(() => {
  if (rowsPerPage.value === 'all' || !rowsPerPage.value) {
    return t('inventory.allRows');
  }
  return rowsPerPage.value;
});

const selectedDueStateLabel = computed(() => {
  if (dueState.value === 'all') return t('inventory.preventiveMaintenance.allDueStates');
  return t(`inventory.preventiveMaintenance.dueState.${dueState.value}`);
});

const selectedLastResultLabel = computed(() => {
  if (lastResult.value === 'all') return t('inventory.preventiveMaintenance.allResults');
  if (lastResult.value === 'never') return t('inventory.preventiveMaintenance.neverPerformed');
  if (lastResult.value === 'ok') return t('inventory.preventiveMaintenance.resultOk');
  return t('inventory.preventiveMaintenance.resultNotOk');
});

const refreshTable = async () => {
  isFetching.value = true;
  try {
    const res = await axios.get('/smart/preventive-maintenance', {
      params: {
        per_page: 'all',
        include_kpis: 0,
      },
      headers: { Accept: 'application/json' },
    });
    allRows.value = res.data?.rows || [];
  } finally {
    isFetching.value = false;
  }
};

const openRecordModal = (row: any) => {
  hasOpenedModal.value = true;
  selectedRow.value = {
    ...row,
    id: row.asset_id,
    number: row.asset_number,
    condition: row.asset_condition,
  };
  isModalOpen.value = true;
};

const sortableHeader = (label: string) => ({ column }: { column: Column<any, unknown> }) =>
  h(
    Button,
    {
      variant: 'ghost',
      onClick: () => column.toggleSorting(column.getIsSorted() === 'asc'),
      class: 'p-0 hover:bg-transparent font-semibold text-foreground justify-start',
    },
    () => [label, h(ArrowUpDown, { class: 'ml-2 h-3.5 w-3.5 text-muted-foreground' })]
  );

const renderDateTimeBlock = (formatted: string) => {
  if (!formatted || formatted === '-') {
    return h('span', { class: 'text-sm text-muted-foreground' }, '-');
  }
  if (!formatted.includes(' ')) {
    return h('div', { class: 'text-foreground leading-tight font-medium whitespace-nowrap' }, formatted);
  }
  const [datePart, timePart] = formatted.split(' ');
  return h('div', { class: 'text-foreground leading-tight space-y-0.5 whitespace-nowrap' }, [
    h('div', { class: 'font-medium' }, datePart),
    h('div', { class: 'text-muted-foreground text-xs' }, timePart),
  ]);
};

const renderColorDot = (colorClass: string, label: string) => [
  h('span', {
    class: `inline-block w-2.5 h-2.5 rounded-full shrink-0 ${colorClass}`,
    title: label,
    'aria-label': label,
  }),
  h('span', { class: 'sr-only' }, label),
];

const columns = computed<ColumnDef<any>[]>(() => [
  {
    accessorKey: 'asset_number',
    header: sortableHeader(t('inventory.assetCode')),
    cell: ({ row }) =>
      h('div', { class: 'space-y-0.5 whitespace-nowrap' }, [
        h('div', { class: 'font-mono font-semibold text-foreground text-sm' }, row.original.asset_number),
        h(
          'div',
          { class: 'text-xs text-muted-foreground' },
          `${row.original.brand_name} ${row.original.model_name}`
        ),
      ]),
  },
  {
    accessorKey: 'type_name',
    header: sortableHeader(t('inventory.type')),
    cell: ({ row }) => h('div', { class: 'text-sm text-foreground' }, row.original.type_name),
  },
  {
    id: 'frequency',
    accessorFn: (row) => formatPreventiveMaintenanceFrequency(row, locale.value),
    header: sortableHeader(t('inventory.preventiveMaintenance.frequency')),
    cell: ({ row }) =>
      h(
        'span',
        { class: 'text-sm font-medium text-foreground' },
        formatPreventiveMaintenanceFrequency(row.original, locale.value)
      ),
  },
  {
    accessorKey: 'location',
    header: sortableHeader(t('inventory.location')),
    cell: ({ row }) =>
      h(
        'div',
        { class: 'text-sm text-muted-foreground' },
        row.original.location || '-'
      ),
  },
  {
    id: 'last_check',
    accessorFn: (row) => row.last_performed_at || '',
    header: sortableHeader(t('inventory.preventiveMaintenance.lastCheck')),
    cell: ({ row }) => {
      const r = row.original;
      if (!r.last_performed_at) {
        return h('span', { class: 'text-sm text-muted-foreground' }, '-');
      }
      const resultLabel =
        r.last_result === 'ok'
          ? t('inventory.preventiveMaintenance.resultOk')
          : t('inventory.preventiveMaintenance.resultNotOk');
      return h('div', { class: 'flex items-center gap-2' }, [
        ...renderColorDot(getPreventiveMaintenanceResultDotClass(r.last_result), resultLabel),
        renderDateTimeBlock(r.last_performed_at_formatted),
      ]);
    },
  },
  {
    id: 'next_due',
    accessorFn: (row) => row.next_due_at || '',
    header: sortableHeader(t('inventory.preventiveMaintenance.nextDue')),
    cell: ({ row }) => {
      const r = row.original;
      const dueLabel = t(`inventory.preventiveMaintenance.dueState.${r.due_state}`);
      return h('div', { class: 'flex items-center gap-2' }, [
        ...renderColorDot(getPreventiveMaintenanceDueDotClass(r.due_state), dueLabel),
        renderDateTimeBlock(r.next_due_at_formatted),
      ]);
    },
  },
  {
    id: 'actions',
    size: 80,
    meta: { fit: true },
    header: () => h('div', { class: 'text-center font-semibold text-foreground no-print' }, t('common.actions')),
    cell: ({ row }) => {
      const isDisabled =
        row.original.asset_condition !== 'bagus' ||
        row.original.asset_active_status === 'tidak_aktif';

      return h('div', { class: 'flex items-center justify-center gap-2 no-print' }, [
        h(
          Button,
          {
            variant: 'table-primary',
            size: 'icon-sm',
            disabled: isDisabled,
            title: t('inventory.preventiveMaintenance.recordTab'),
            onClick: () => {
              if (!isDisabled) {
                openRecordModal(row.original);
              }
            },
          },
          () => [
            h(ClipboardCheck, { class: 'w-4 h-4' }),
            h('span', { class: 'sr-only' }, t('inventory.preventiveMaintenance.recordTab')),
          ]
        ),
      ]);
    },
  },
]);
</script>

<template>
  <AppLayout :title="t('inventory.preventiveMaintenance.pageTitle')">
    <!-- ── Title Halaman ── -->
    <div class="mb-6">
      <h1 class="text-xl font-bold text-gray-900 leading-none">{{ t('inventory.preventiveMaintenance.pageTitle') }}</h1>
    </div>

    <!-- Filters & Actions -->
    <div class="space-y-4 mb-6 no-print">
      <!-- Row 1: Filters & Rows Per Page -->
      <div class="flex flex-wrap items-end justify-between gap-4">
        <div class="flex flex-wrap items-end gap-3 flex-1">
          <!-- Search -->
          <div class="space-y-1.5 w-full sm:w-[350px] shrink-0">
            <label for="search-preventive-maintenance" class="text-xs text-muted-foreground font-medium block">{{ t('inventory.filter') }}</label>
            <TableSearch
              id="search-preventive-maintenance"
              name="search"
              v-model="search"
              :placeholder="t('inventory.preventiveMaintenance.searchPlaceholder')"
              bg-class="bg-white"
            />
          </div>

          <!-- Type Combobox Filter -->
          <div class="space-y-1.5 w-full sm:w-[240px]">
            <span class="text-xs text-muted-foreground font-medium block">{{ t('inventory.type') }}</span>
            <Combobox
              v-model="typeId"
              :options="filterOptions.types"
              :placeholder="t('inventory.preventiveMaintenance.allTypes')"
              :default-label="t('inventory.preventiveMaintenance.allTypes')"
              :search-placeholder="t('inventory.searchTypePlaceholder')"
              width-class="w-full sm:w-[240px]"
              bg-class="bg-white"
            />
          </div>

          <!-- Due State Dropdown Filter -->
          <div class="space-y-1.5 w-full sm:w-[170px]">
            <span class="text-xs text-muted-foreground font-medium block">{{ t('inventory.preventiveMaintenance.dueStatus') }}</span>
            <DropdownMenu>
              <DropdownMenuTrigger asChild>
                <Button
                  variant="outline"
                  :class="['w-full justify-between rounded-[14px] font-normal bg-white', dueState === 'all' ? 'text-muted-foreground' : 'text-foreground']"
                >
                  <span class="truncate">{{ selectedDueStateLabel }}</span>
                  <ChevronDown class="w-4 h-4 opacity-50 shrink-0 ml-2" />
                </Button>
              </DropdownMenuTrigger>
              <DropdownMenuContent class="w-[170px] rounded-[14px]" align="start" :side-offset="4">
                <DropdownMenuItem @select="dueState = 'all'">{{ t('inventory.preventiveMaintenance.allDueStates') }}</DropdownMenuItem>
                <DropdownMenuItem @select="dueState = 'overdue'">{{ t('inventory.preventiveMaintenance.dueState.overdue') }}</DropdownMenuItem>
                <DropdownMenuItem @select="dueState = 'due_soon'">{{ t('inventory.preventiveMaintenance.dueState.due_soon') }}</DropdownMenuItem>
                <DropdownMenuItem @select="dueState = 'up_to_date'">{{ t('inventory.preventiveMaintenance.dueState.up_to_date') }}</DropdownMenuItem>
                <DropdownMenuItem @select="dueState = 'paused'">{{ t('inventory.preventiveMaintenance.dueState.paused') }}</DropdownMenuItem>
              </DropdownMenuContent>
            </DropdownMenu>
          </div>

          <!-- Last Result Dropdown Filter -->
          <div class="space-y-1.5 w-full sm:w-[160px]">
            <span class="text-xs text-muted-foreground font-medium block">{{ t('inventory.preventiveMaintenance.lastResult') }}</span>
            <DropdownMenu>
              <DropdownMenuTrigger asChild>
                <Button
                  variant="outline"
                  :class="['w-full justify-between rounded-[14px] font-normal bg-white', lastResult === 'all' ? 'text-muted-foreground' : 'text-foreground']"
                >
                  <span class="truncate">{{ selectedLastResultLabel }}</span>
                  <ChevronDown class="w-4 h-4 opacity-50 shrink-0 ml-2" />
                </Button>
              </DropdownMenuTrigger>
              <DropdownMenuContent class="w-[160px] rounded-[14px]" align="start" :side-offset="4">
                <DropdownMenuItem @select="lastResult = 'all'">{{ t('inventory.preventiveMaintenance.allResults') }}</DropdownMenuItem>
                <DropdownMenuItem @select="lastResult = 'ok'">{{ t('inventory.preventiveMaintenance.resultOk') }}</DropdownMenuItem>
                <DropdownMenuItem @select="lastResult = 'not_ok'">{{ t('inventory.preventiveMaintenance.resultNotOk') }}</DropdownMenuItem>
                <DropdownMenuItem @select="lastResult = 'never'">{{ t('inventory.preventiveMaintenance.neverPerformed') }}</DropdownMenuItem>
              </DropdownMenuContent>
            </DropdownMenu>
          </div>

          <!-- Reset Filters Button -->
          <div class="pb-0.5">
            <Transition
              enter-active-class="transition ease-out duration-200"
              enter-from-class="transform scale-95 opacity-0"
              enter-to-class="transform scale-100 opacity-100"
              leave-active-class="transition ease-in duration-150"
              leave-from-class="transform scale-100 opacity-100"
              leave-to-class="transform scale-95 opacity-0"
            >
              <ResetFilterButton
                v-if="hasActiveFilters"
                @click="clearFilters"
              />
            </Transition>
          </div>
        </div>

        <!-- Right: Rows Per Page -->
        <div class="flex items-center gap-3 text-sm text-muted-foreground shrink-0 pb-1">
          <span class="whitespace-nowrap">{{ t('inventory.rowsPerPage') }}</span>
          <DropdownMenu>
            <DropdownMenuTrigger asChild>
              <Button variant="outline" :class="['w-[100px] justify-between rounded-[14px] font-normal bg-white', (rowsPerPage === 'all' || !rowsPerPage) ? 'text-muted-foreground' : 'text-foreground']">
                {{ rowsPerPageLabel }}
                <ChevronDown class="w-4 h-4 opacity-50 shrink-0" />
              </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent class="w-[100px] rounded-[14px]" align="end" :side-offset="4">
              <DropdownMenuItem @select="rowsPerPage = 'all'">{{ t('inventory.allRows') }}</DropdownMenuItem>
              <DropdownMenuItem @select="rowsPerPage = '10'">10</DropdownMenuItem>
              <DropdownMenuItem @select="rowsPerPage = '25'">25</DropdownMenuItem>
              <DropdownMenuItem @select="rowsPerPage = '50'">50</DropdownMenuItem>
            </DropdownMenuContent>
          </DropdownMenu>
        </div>
      </div>
    </div>

    <!-- DataTable -->
    <div class="pb-4">
      <DataTable
        ref="dataTableRef"
        :columns="columns"
        :data="filteredRows"
        :page-size="pageSizeNumber"
        :show-selection-count="false"
        :preserve-initial-order="true"
        :loading="isFetching"
      />
    </div>

    <PreventiveMaintenanceModal
      v-if="hasOpenedModal"
      v-model:open="isModalOpen"
      :asset="selectedRow"
      :initial-schedule-id="selectedRow?.schedule_id"
      @saved="refreshTable"
    />
  </AppLayout>
</template>
