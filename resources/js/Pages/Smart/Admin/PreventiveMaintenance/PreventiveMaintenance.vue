<script setup lang="ts">
/**
 * Exclusive Preventive Maintenance workspace for organizer_* and admin_* roles.
 * Server-side paginated and filtered via PreventiveMaintenanceQueryService for optimal performance.
 */
import { computed, h, ref, watch } from 'vue';
import { Head } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import axios from 'axios';
import type { ColumnDef } from '@tanstack/vue-table';
import { ChevronDown, ChevronLeft, ChevronRight, ClipboardCheck } from 'lucide-vue-next';
import AppLayout from '@/Layouts/AppLayout.vue';
import DataTable from '@/Components/DataTable.vue';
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
  getPreventiveMaintenanceDueBadgeClass,
  getPreventiveMaintenanceResultClass,
} from '@/lib/preventiveMaintenance';
import PreventiveMaintenanceModal from './Modals/PreventiveMaintenanceModal.vue';

interface Props {
  initialData: {
    rows: any[];
    pagination: { current_page: number; per_page: number; total: number; last_page: number };
    kpis: { total_count: number; overdue_count: number; due_soon_count: number; paused_count: number; completed_today_count: number };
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

const rows = ref<any[]>(props.initialData?.rows || []);
const pagination = ref(props.initialData?.pagination || { current_page: 1, per_page: 25, total: 0, last_page: 1 });
const kpis = ref(props.initialData?.kpis || { total_count: 0, overdue_count: 0, due_soon_count: 0, paused_count: 0, completed_today_count: 0 });
const isFetching = ref(false);

const defaultOrganizerId = props.organizerScope
  ? props.filterOptions.organizers.find((o) => o.name.toUpperCase() === props.organizerScope)?.id ?? null
  : null;

const search = ref(String(props.initialFilters?.search || ''));
const organizerId = ref<number | null>(props.initialFilters?.organizer_id ? Number(props.initialFilters.organizer_id) : defaultOrganizerId);
const typeId = ref<number | null>(props.initialFilters?.type_id ? Number(props.initialFilters.type_id) : null);
const scheduleId = ref<number | null>(props.initialFilters?.schedule_id ? Number(props.initialFilters.schedule_id) : null);
const dueState = ref<string>(String(props.initialFilters?.due_state || 'all'));
const lastResult = ref<string>(String(props.initialFilters?.last_result || 'all'));
const perPage = ref<number | 'all'>(25);
const page = ref(1);

const isModalOpen = ref(false);
const selectedRow = ref<any>(null);

const availableSchedules = computed(() => {
  if (!typeId.value) return props.filterOptions.schedules;
  return props.filterOptions.schedules.filter((s) => s.type_id === typeId.value);
});

let fetchTimeout: ReturnType<typeof setTimeout> | null = null;

const fetchTable = async (resetPage = false) => {
  if (resetPage) page.value = 1;
  isFetching.value = true;
  try {
    const res = await axios.get('/smart/preventive-maintenance', {
      params: {
        search: search.value || undefined,
        organizer_id: organizerId.value || undefined,
        type_id: typeId.value || undefined,
        schedule_id: scheduleId.value || undefined,
        due_state: dueState.value !== 'all' ? dueState.value : undefined,
        last_result: lastResult.value !== 'all' ? lastResult.value : undefined,
        page: page.value,
        per_page: perPage.value,
      },
      headers: { Accept: 'application/json' },
    });
    rows.value = res.data?.rows || [];
    pagination.value = res.data?.pagination || pagination.value;
    kpis.value = res.data?.kpis || kpis.value;
  } finally {
    isFetching.value = false;
  }
};

watch(search, () => {
  if (fetchTimeout) clearTimeout(fetchTimeout);
  fetchTimeout = setTimeout(() => void fetchTable(true), 250);
});

watch([organizerId, typeId, scheduleId, dueState, lastResult, perPage], () => {
  if (typeId.value && scheduleId.value && !availableSchedules.value.some((s) => s.id === scheduleId.value)) {
    scheduleId.value = null;
  }
  void fetchTable(true);
});

const goToPage = (target: number) => {
  if (target < 1 || target > pagination.value.last_page || target === page.value) return;
  page.value = target;
  void fetchTable(false);
};

const openRecordModal = (row: any) => {
  selectedRow.value = {
    ...row,
    id: row.asset_id,
    number: row.asset_number,
    condition: row.asset_condition,
  };
  isModalOpen.value = true;
};

const columns = computed<ColumnDef<any>[]>(() => [
  {
    accessorKey: 'asset_number',
    header: () => h('div', { class: 'font-semibold text-foreground' }, t('inventory.assetCode')),
    cell: ({ row }) =>
      h('div', { class: 'space-y-0.5' }, [
        h('div', { class: 'font-mono font-semibold text-foreground text-sm' }, row.original.asset_number),
        h('div', { class: 'text-xs text-muted-foreground truncate max-w-[220px]' }, `${row.original.brand_name} ${row.original.model_name}`),
      ]),
  },
  {
    accessorKey: 'type_name',
    header: () => h('div', { class: 'font-semibold text-foreground' }, t('inventory.type')),
    cell: ({ row }) => h('div', { class: 'text-sm text-foreground' }, row.original.type_name),
  },
  {
    id: 'frequency',
    header: () => h('div', { class: 'font-semibold text-foreground' }, t('inventory.preventiveMaintenance.frequency')),
    cell: ({ row }) =>
      h('div', { class: 'flex items-center gap-1.5 flex-wrap' }, [
        h('span', { class: 'text-sm font-medium text-foreground' }, formatPreventiveMaintenanceFrequency(row.original, locale.value)),
        row.original.is_asset_specific
          ? h(
              'span',
              { class: 'inline-flex items-center px-1.5 py-0.5 rounded-full text-[10px] font-medium bg-sky-100 text-sky-700 dark:bg-sky-950/60 dark:text-sky-300' },
              t('inventory.preventiveMaintenance.scopeAssetBadge')
            )
          : null,
      ]),
  },
  {
    accessorKey: 'organizer_name',
    header: () => h('div', { class: 'font-semibold text-foreground' }, t('inventory.organizer')),
    cell: ({ row }) => h('div', { class: 'text-sm text-muted-foreground' }, row.original.organizer_name),
  },
  {
    accessorKey: 'location',
    header: () => h('div', { class: 'font-semibold text-foreground' }, t('inventory.location')),
    cell: ({ row }) =>
      h('div', { class: 'text-sm text-muted-foreground truncate max-w-[200px]', title: row.original.location }, row.original.location || '-'),
  },
  {
    id: 'last_check',
    header: () => h('div', { class: 'font-semibold text-foreground' }, t('inventory.preventiveMaintenance.lastCheck')),
    cell: ({ row }) => {
      const r = row.original;
      if (!r.last_performed_at) {
        return h('span', { class: 'text-sm text-muted-foreground' }, '-');
      }
      return h('div', { class: 'flex items-center gap-2' }, [
        h('span', { class: 'text-xs text-muted-foreground' }, r.last_performed_at_formatted),
        h(
          'span',
          { class: `inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold ${getPreventiveMaintenanceResultClass(r.last_result)}` },
          r.last_result === 'ok' ? t('inventory.preventiveMaintenance.resultOk') : t('inventory.preventiveMaintenance.resultNotOk')
        ),
      ]);
    },
  },
  {
    id: 'next_due',
    header: () => h('div', { class: 'font-semibold text-foreground' }, t('inventory.preventiveMaintenance.nextDue')),
    cell: ({ row }) => {
      const r = row.original;
      return h('div', { class: 'flex items-center gap-2' }, [
        h('span', { class: 'text-xs text-foreground font-medium' }, r.next_due_at_formatted),
        h(
          'span',
          { class: `inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold ${getPreventiveMaintenanceDueBadgeClass(r.due_state)}` },
          t(`inventory.preventiveMaintenance.dueState.${r.due_state}`)
        ),
      ]);
    },
  },
  {
    id: 'actions',
    header: () => h('div', { class: 'text-right font-semibold text-foreground' }, t('common.actions')),
    cell: ({ row }) =>
      h('div', { class: 'flex justify-end' }, [
        h(
          Button,
          { size: 'sm', variant: 'outline', class: 'rounded-xl h-8', onClick: () => openRecordModal(row.original) },
          () => [h(ClipboardCheck, { class: 'w-3.5 h-3.5 mr-1.5' }), t('inventory.preventiveMaintenance.recordTab')]
        ),
      ]),
  },
]);
</script>

<template>
  <AppLayout :title="t('inventory.preventiveMaintenance.pageTitle')">
    <Head :title="t('inventory.preventiveMaintenance.pageTitle')" />

    <div class="space-y-6">
      <!-- Page Header -->
      <div>
        <h1 class="text-2xl font-bold text-foreground">{{ t('inventory.preventiveMaintenance.pageTitle') }}</h1>
        <p class="text-sm text-muted-foreground mt-1">{{ t('inventory.preventiveMaintenance.pageSubtitle') }}</p>
      </div>

      <!-- KPI Summary Cards -->
      <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
        <div class="rounded-2xl border border-border bg-card p-4">
          <p class="text-xs text-muted-foreground">{{ t('inventory.preventiveMaintenance.kpiTotal') }}</p>
          <p class="text-2xl font-bold text-foreground mt-1">{{ kpis.total_count }}</p>
        </div>
        <div class="rounded-2xl border border-rose-200 dark:border-rose-900/50 bg-card p-4">
          <p class="text-xs text-rose-600 dark:text-rose-400">{{ t('inventory.preventiveMaintenance.kpiOverdue') }}</p>
          <p class="text-2xl font-bold text-rose-600 dark:text-rose-400 mt-1">{{ kpis.overdue_count }}</p>
        </div>
        <div class="rounded-2xl border border-amber-200 dark:border-amber-900/50 bg-card p-4">
          <p class="text-xs text-amber-700 dark:text-amber-400">{{ t('inventory.preventiveMaintenance.kpiDueSoon') }}</p>
          <p class="text-2xl font-bold text-amber-700 dark:text-amber-400 mt-1">{{ kpis.due_soon_count }}</p>
        </div>
        <div class="rounded-2xl border border-border bg-card p-4">
          <p class="text-xs text-muted-foreground">{{ t('inventory.preventiveMaintenance.kpiPaused') }}</p>
          <p class="text-2xl font-bold text-muted-foreground mt-1">{{ kpis.paused_count }}</p>
        </div>
        <div class="rounded-2xl border border-emerald-200 dark:border-emerald-900/50 bg-card p-4">
          <p class="text-xs text-emerald-600 dark:text-emerald-400">{{ t('inventory.preventiveMaintenance.kpiCompletedToday') }}</p>
          <p class="text-2xl font-bold text-emerald-600 dark:text-emerald-400 mt-1">{{ kpis.completed_today_count }}</p>
        </div>
      </div>

      <!-- Filters -->
      <div class="flex flex-wrap items-center gap-3">
        <TableSearch v-model="search" :placeholder="t('inventory.preventiveMaintenance.searchPlaceholder')" class="w-full sm:w-64" />

        <!-- Organizer Filter (hidden/locked only if user doesn't care; allowed to inspect) -->
        <DropdownMenu v-if="!organizerScope">
          <DropdownMenuTrigger as-child>
            <Button variant="outline" class="rounded-[14px] justify-between w-[160px] font-normal bg-card">
              <span class="truncate">{{ filterOptions.organizers.find(o => o.id === organizerId)?.name || t('inventory.preventiveMaintenance.allOrganizers') }}</span>
              <ChevronDown class="w-4 h-4 opacity-50 shrink-0" />
            </Button>
          </DropdownMenuTrigger>
          <DropdownMenuContent class="rounded-[14px]">
            <DropdownMenuItem @select="organizerId = null">{{ t('inventory.preventiveMaintenance.allOrganizers') }}</DropdownMenuItem>
            <DropdownMenuItem v-for="org in filterOptions.organizers" :key="org.id" @select="organizerId = org.id">{{ org.name }}</DropdownMenuItem>
          </DropdownMenuContent>
        </DropdownMenu>

        <!-- Type Filter -->
        <DropdownMenu>
          <DropdownMenuTrigger as-child>
            <Button variant="outline" class="rounded-[14px] justify-between w-[180px] font-normal bg-card">
              <span class="truncate">{{ filterOptions.types.find(tp => tp.id === typeId)?.name || t('inventory.preventiveMaintenance.allTypes') }}</span>
              <ChevronDown class="w-4 h-4 opacity-50 shrink-0" />
            </Button>
          </DropdownMenuTrigger>
          <DropdownMenuContent class="rounded-[14px] max-h-60 overflow-y-auto">
            <DropdownMenuItem @select="typeId = null">{{ t('inventory.preventiveMaintenance.allTypes') }}</DropdownMenuItem>
            <DropdownMenuItem v-for="tp in filterOptions.types" :key="tp.id" @select="typeId = tp.id">{{ tp.name }}</DropdownMenuItem>
          </DropdownMenuContent>
        </DropdownMenu>

        <!-- Due State Filter -->
        <DropdownMenu>
          <DropdownMenuTrigger as-child>
            <Button variant="outline" class="rounded-[14px] justify-between w-[170px] font-normal bg-card">
              <span class="truncate">
                {{ dueState === 'all' ? t('inventory.preventiveMaintenance.allDueStates') : t(`inventory.preventiveMaintenance.dueState.${dueState}`) }}
              </span>
              <ChevronDown class="w-4 h-4 opacity-50 shrink-0" />
            </Button>
          </DropdownMenuTrigger>
          <DropdownMenuContent class="rounded-[14px]">
            <DropdownMenuItem @select="dueState = 'all'">{{ t('inventory.preventiveMaintenance.allDueStates') }}</DropdownMenuItem>
            <DropdownMenuItem @select="dueState = 'overdue'">{{ t('inventory.preventiveMaintenance.dueState.overdue') }}</DropdownMenuItem>
            <DropdownMenuItem @select="dueState = 'due_soon'">{{ t('inventory.preventiveMaintenance.dueState.due_soon') }}</DropdownMenuItem>
            <DropdownMenuItem @select="dueState = 'up_to_date'">{{ t('inventory.preventiveMaintenance.dueState.up_to_date') }}</DropdownMenuItem>
            <DropdownMenuItem @select="dueState = 'paused'">{{ t('inventory.preventiveMaintenance.dueState.paused') }}</DropdownMenuItem>
          </DropdownMenuContent>
        </DropdownMenu>

        <!-- Last Result Filter -->
        <DropdownMenu>
          <DropdownMenuTrigger as-child>
            <Button variant="outline" class="rounded-[14px] justify-between w-[155px] font-normal bg-card">
              <span class="truncate">
                {{
                  lastResult === 'all'
                    ? t('inventory.preventiveMaintenance.allResults')
                    : lastResult === 'never'
                      ? t('inventory.preventiveMaintenance.neverPerformed')
                      : lastResult === 'ok'
                        ? t('inventory.preventiveMaintenance.resultOk')
                        : t('inventory.preventiveMaintenance.resultNotOk')
                }}
              </span>
              <ChevronDown class="w-4 h-4 opacity-50 shrink-0" />
            </Button>
          </DropdownMenuTrigger>
          <DropdownMenuContent class="rounded-[14px]">
            <DropdownMenuItem @select="lastResult = 'all'">{{ t('inventory.preventiveMaintenance.allResults') }}</DropdownMenuItem>
            <DropdownMenuItem @select="lastResult = 'ok'">{{ t('inventory.preventiveMaintenance.resultOk') }}</DropdownMenuItem>
            <DropdownMenuItem @select="lastResult = 'not_ok'">{{ t('inventory.preventiveMaintenance.resultNotOk') }}</DropdownMenuItem>
            <DropdownMenuItem @select="lastResult = 'never'">{{ t('inventory.preventiveMaintenance.neverPerformed') }}</DropdownMenuItem>
          </DropdownMenuContent>
        </DropdownMenu>
      </div>

      <!-- DataTable -->
      <DataTable
        :columns="columns"
        :data="rows"
        :page-size="rows.length || 25"
        :preserve-initial-order="true"
        :loading="isFetching"
      />

      <!-- Server Pagination Controls -->
      <div v-if="pagination.last_page > 1" class="flex items-center justify-between text-sm text-muted-foreground">
        <span>{{ pagination.current_page }} / {{ pagination.last_page }} ({{ pagination.total }})</span>
        <div class="flex items-center gap-2">
          <Button variant="outline" size="sm" :disabled="pagination.current_page <= 1" @click="goToPage(pagination.current_page - 1)">
            <ChevronLeft class="w-4 h-4" />
          </Button>
          <Button variant="outline" size="sm" :disabled="pagination.current_page >= pagination.last_page" @click="goToPage(pagination.current_page + 1)">
            <ChevronRight class="w-4 h-4" />
          </Button>
        </div>
      </div>
    </div>

    <PreventiveMaintenanceModal
      v-model:open="isModalOpen"
      :asset="selectedRow"
      :initial-schedule-id="selectedRow?.schedule_id"
      @saved="fetchTable(false)"
    />
  </AppLayout>
</template>
