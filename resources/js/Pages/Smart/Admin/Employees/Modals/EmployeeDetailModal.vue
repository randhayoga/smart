<script setup lang="ts">
/**
 * Detail Karyawan Modal component displaying employee information,
 * active borrowed assets (Peminjaman Aktif), and historical loans (Peminjaman Historis).
 * Adheres to Cruddy by Design, KISS, and DRY principles.
 */
import { ref, computed, watch, onMounted, onUnmounted, h } from 'vue';
import { useI18n } from 'vue-i18n';
import { getConditionLabel } from '@/lib/assetStatus';
import { useModalLock } from '@/composables/useModalLock';
import { toast } from 'vue-sonner';
import axios from 'axios';
import { Button } from '@/Components/ui/button';
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuTrigger,
} from "@/Components/ui/dropdown-menu";
import TableSearch from '@/Components/TableSearch.vue';
import Combobox from '@/Components/Combobox.vue';
import DataTable from '@/Components/DataTable.vue';
import ResetFilterButton from '@/Components/ResetFilterButton.vue';
import Tabs from '@/Components/Tabs.vue';
import DetailAssetModal from '@/Pages/Smart/Admin/StockManagement/Modals/DetailAssetModal.vue';
import EmployeeFacilitiesTab from '../Tabs/EmployeeFacilitiesTab.vue';
import type { EmployeeFacilityItem } from './FacilityFormModal.vue';
import type { ColumnDef } from '@tanstack/vue-table';
import { X, ArrowUpDown, Loader2, ChevronDown, Eye } from 'lucide-vue-next';

const { t, te } = useI18n();

export interface EmployeeData {
  id: number;
  user_id?: number | null;
  employee_id: string;
  name: string;
  email?: string;
  department: string;
  active_assets_count?: number;
  facilities_count?: number;
  is_active?: boolean;
}

export interface LoanItem {
  id: number;
  unit_id: number;
  unit_number: string;
  barang_nama: string;
  brand: string;
  condition: string;
  location: string;
  start_date: string;
  start_date_raw?: string | null;
  due_date?: string;
  due_date_raw?: string | null;
  return_date?: string;
  return_date_raw?: string | null;
  asset?: any;
}

interface Props {
  open: boolean;
  employee: EmployeeData | null;
}

const props = defineProps<Props>();
const emit = defineEmits<{
  (e: 'update:open', val: boolean): void;
  (e: 'facilities-updated', payload: { employeeId: number; count: number }): void;
}>();

useModalLock(computed(() => props.open));

// --- View Asset Modal Setup ---
const isViewAssetModalOpen = ref(false);
const selectedAssetForView = ref<any>(null);

const openViewAssetModal = (rowOriginal: any) => {
  selectedAssetForView.value = rowOriginal.asset || rowOriginal;
  isViewAssetModalOpen.value = true;
};

// --- Active Tab State ---
const activeTab = ref<'active' | 'history' | 'pic_active' | 'pic_history' | 'facilities'>('active');
const isLoading = ref(false);
const activeLoans = ref<LoanItem[]>([]);
const historicalLoans = ref<LoanItem[]>([]);
const activeLocationAssignments = ref<LoanItem[]>([]);
const historicalLocationAssignments = ref<LoanItem[]>([]);
const facilities = ref<EmployeeFacilityItem[]>([]);

// --- Filters for Peminjaman Aktif ---
const activeSearchQuery = ref('');
const activeBrandFilter = ref('');
const activeConditionFilter = ref('');
const activeLocationFilter = ref('');
const activeRowsPerPage = ref('50');

// --- Filters for Peminjaman Historis ---
const historySearchQuery = ref('');
const historyBrandFilter = ref('');
const historyConditionFilter = ref('');
const historyLocationFilter = ref('');
const historyRowsPerPage = ref('50');

// --- Filters for PIC Location Assignment & PIC Location History ---
const picSearchQuery = ref('');
const picBrandFilter = ref('');
const picConditionFilter = ref('');
const picLocationFilter = ref('');
const picRowsPerPage = ref('50');

// Dynamic tab labels with counters
const tabLabels = computed(() => [
  `${t('admin.activeLoansTab')} (${activeLoans.value.length})`,
  `${t('admin.historicalLoansTab')} (${historicalLoans.value.length})`,
  `${t('admin.picLocationAssignmentTab')} (${activeLocationAssignments.value.length})`,
  `${t('admin.picLocationHistoryTab')} (${historicalLocationAssignments.value.length})`,
  `${t('admin.facilitiesTab')} (${facilities.value.filter(f => f.is_active).length})`,
]);

const currentTabName = computed({
  get() {
    if (activeTab.value === 'active') return tabLabels.value[0];
    if (activeTab.value === 'history') return tabLabels.value[1];
    if (activeTab.value === 'pic_active') return tabLabels.value[2];
    if (activeTab.value === 'pic_history') return tabLabels.value[3];
    return tabLabels.value[4];
  },
  set(val: string) {
    if (val === tabLabels.value[0]) {
      activeTab.value = 'active';
    } else if (val === tabLabels.value[1]) {
      activeTab.value = 'history';
    } else if (val === tabLabels.value[2]) {
      activeTab.value = 'pic_active';
    } else if (val === tabLabels.value[3]) {
      activeTab.value = 'pic_history';
    } else {
      activeTab.value = 'facilities';
    }
    clearPicFilters();
  }
});

// Condition styling helper matching DaftarAsetTab.vue
const renderConditionBadge = (condition: string) => {
  const cond = condition || '';
  let textClass = 'text-foreground text-sm';
  if (cond === 'bagus') textClass = 'text-emerald-600 font-semibold text-sm';
  else if (cond === 'rusak' || cond === 'ditandai_rusak_total' || cond === 'rusak_total' || cond === 'hilang') textClass = 'text-rose-600 font-semibold text-sm';

  return h('span', { class: textClass }, getConditionLabel(cond, t, te) || '-');
};

// --- Active Tab Filtering ---
const hasActiveLoansFilters = computed(() => {
  return !!(
    activeSearchQuery.value ||
    activeBrandFilter.value ||
    activeConditionFilter.value ||
    activeLocationFilter.value
  );
});

const clearActiveFilters = () => {
  activeSearchQuery.value = '';
  activeBrandFilter.value = '';
  activeConditionFilter.value = '';
  activeLocationFilter.value = '';
};

const availableActiveBrands = computed(() => {
  const brands = activeLoans.value.map(i => i.brand).filter(Boolean);
  return [...new Set(brands)].sort();
});

const availableActiveLocations = computed(() => {
  const locs = activeLoans.value.map(i => i.location).filter(Boolean);
  return [...new Set(locs)].sort();
});

const filteredActiveLoans = computed(() => {
  let list = activeLoans.value;

  if (activeSearchQuery.value) {
    const q = activeSearchQuery.value.toLowerCase();
    list = list.filter(item =>
      (item.unit_number && item.unit_number.toLowerCase().includes(q)) ||
      (item.barang_nama && item.barang_nama.toLowerCase().includes(q))
    );
  }

  if (activeBrandFilter.value) {
    list = list.filter(item => item.brand === activeBrandFilter.value);
  }

  if (activeConditionFilter.value) {
    list = list.filter(item => item.condition === activeConditionFilter.value);
  }

  if (activeLocationFilter.value) {
    list = list.filter(item => item.location === activeLocationFilter.value);
  }

  return list;
});

// --- Historical Tab Filtering ---
const hasHistoryLoansFilters = computed(() => {
  return !!(
    historySearchQuery.value ||
    historyBrandFilter.value ||
    historyConditionFilter.value ||
    historyLocationFilter.value
  );
});

const clearHistoryFilters = () => {
  historySearchQuery.value = '';
  historyBrandFilter.value = '';
  historyConditionFilter.value = '';
  historyLocationFilter.value = '';
};

const availableHistoryBrands = computed(() => {
  const brands = historicalLoans.value.map(i => i.brand).filter(Boolean);
  return [...new Set(brands)].sort();
});

const availableHistoryLocations = computed(() => {
  const locs = historicalLoans.value.map(i => i.location).filter(Boolean);
  return [...new Set(locs)].sort();
});

const filteredHistoricalLoans = computed(() => {
  let list = historicalLoans.value;

  if (historySearchQuery.value) {
    const q = historySearchQuery.value.toLowerCase();
    list = list.filter(item =>
      (item.unit_number && item.unit_number.toLowerCase().includes(q)) ||
      (item.barang_nama && item.barang_nama.toLowerCase().includes(q))
    );
  }

  if (historyBrandFilter.value) {
    list = list.filter(item => item.brand === historyBrandFilter.value);
  }

  if (historyConditionFilter.value) {
    list = list.filter(item => item.condition === historyConditionFilter.value);
  }

  if (historyLocationFilter.value) {
    list = list.filter(item => item.location === historyLocationFilter.value);
  }

  return list;
});

const conditionOptions = ['bagus', 'rusak', 'rusak_total', 'hilang'];

// --- PIC Location Tabs Filtering (shared for pic_active & pic_history) ---
const currentPicSource = computed(() =>
  activeTab.value === 'pic_active' ? activeLocationAssignments.value : historicalLocationAssignments.value
);

const hasPicFilters = computed(() => !!(
  picSearchQuery.value ||
  picBrandFilter.value ||
  picConditionFilter.value ||
  picLocationFilter.value
));

const clearPicFilters = () => {
  picSearchQuery.value = '';
  picBrandFilter.value = '';
  picConditionFilter.value = '';
  picLocationFilter.value = '';
};

const availablePicBrands = computed(() => {
  const brands = currentPicSource.value.map(i => i.brand).filter(b => b && b !== '-');
  return [...new Set(brands)].sort();
});

const availablePicLocations = computed(() => {
  const locs = currentPicSource.value.map(i => i.location).filter(Boolean);
  return [...new Set(locs)].sort();
});

const filteredPicAssignments = computed(() => {
  let list = currentPicSource.value;

  if (picSearchQuery.value) {
    const q = picSearchQuery.value.toLowerCase();
    list = list.filter(item =>
      (item.unit_number && item.unit_number.toLowerCase().includes(q)) ||
      (item.barang_nama && item.barang_nama.toLowerCase().includes(q))
    );
  }
  if (picBrandFilter.value) {
    list = list.filter(item => item.brand === picBrandFilter.value);
  }
  if (picConditionFilter.value) {
    list = list.filter(item => item.condition === picConditionFilter.value);
  }
  if (picLocationFilter.value) {
    list = list.filter(item => item.location === picLocationFilter.value);
  }
  return list;
});

const picPageSizeNumber = computed(() => {
  if (picRowsPerPage.value === 'Semua baris' || !picRowsPerPage.value) {
    return 999999;
  }
  return parseInt(picRowsPerPage.value, 10) || 50;
});

const picRowsPerPageLabel = computed(() => {
  if (picRowsPerPage.value === 'Semua baris' || !picRowsPerPage.value) {
    return t('admin.allRows');
  }
  return picRowsPerPage.value;
});

// Fetch employee loans and facilities in parallel
const fetchEmployeeLoans = async () => {
  if (!props.employee) return;
  isLoading.value = true;

  try {
    const [loansResp, facilitiesResp] = await Promise.all([
      axios.get(`/smart/employee-list/${props.employee.id}/loans`),
      axios.get(`/smart/employee-list/${props.employee.id}/facilities`),
    ]);
    activeLoans.value = loansResp.data.active || [];
    historicalLoans.value = loansResp.data.history || [];
    activeLocationAssignments.value = loansResp.data.active_location_assignments || [];
    historicalLocationAssignments.value = loansResp.data.location_assignment_history || [];
    facilities.value = facilitiesResp.data.facilities || [];
  } catch (err: any) {
    console.error('Failed to fetch employee details:', err);
    toast.error(t('admin.loadLoansFailed'));
    activeLoans.value = [];
    historicalLoans.value = [];
    activeLocationAssignments.value = [];
    historicalLocationAssignments.value = [];
    facilities.value = [];
  } finally {
    isLoading.value = false;
  }
};

const handleFacilitiesUpdated = (nextFacilities: EmployeeFacilityItem[]) => {
  facilities.value = nextFacilities;
  if (props.employee) {
    emit('facilities-updated', {
      employeeId: props.employee.id,
      count: nextFacilities.filter(f => f.is_active).length,
    });
  }
};

watch(() => props.open, (isOpen) => {
  if (isOpen && props.employee) {
    activeTab.value = 'active';
    clearActiveFilters();
    clearHistoryFilters();
    clearPicFilters();
    activeRowsPerPage.value = '50';
    historyRowsPerPage.value = '50';
    picRowsPerPage.value = '50';
    fetchEmployeeLoans();
  } else {
    activeLoans.value = [];
    historicalLoans.value = [];
    activeLocationAssignments.value = [];
    historicalLocationAssignments.value = [];
    facilities.value = [];
  }
});

const closeModal = () => {
  emit('update:open', false);
};

const closeOnEscape = (e: KeyboardEvent) => {
  if (e.key === 'Escape' && props.open) {
    if (isViewAssetModalOpen.value) {
      isViewAssetModalOpen.value = false;
      return;
    }
    closeModal();
  }
};

onMounted(() => {
  document.addEventListener('keydown', closeOnEscape);
});

onUnmounted(() => {
  document.removeEventListener('keydown', closeOnEscape);
});

const activePageSizeNumber = computed(() => {
  if (activeRowsPerPage.value === 'Semua baris' || !activeRowsPerPage.value) {
    return 999999;
  }
  return parseInt(activeRowsPerPage.value, 10) || 50;
});

const historyPageSizeNumber = computed(() => {
  if (historyRowsPerPage.value === 'Semua baris' || !historyRowsPerPage.value) {
    return 999999;
  }
  return parseInt(historyRowsPerPage.value, 10) || 50;
});

const activeRowsPerPageLabel = computed(() => {
  if (activeRowsPerPage.value === 'Semua baris' || !activeRowsPerPage.value) {
    return t('admin.allRows');
  }
  return activeRowsPerPage.value;
});

const historyRowsPerPageLabel = computed(() => {
  if (historyRowsPerPage.value === 'Semua baris' || !historyRowsPerPage.value) {
    return t('admin.allRows');
  }
  return historyRowsPerPage.value;
});

// --- Table Columns: Peminjaman Aktif ---
// Kode Aset | Nama | Merek | Kondisi | Lokasi | Waktu Mulai | Waktu Tenggat
const activeColumns = computed<ColumnDef<LoanItem>[]>(() => [
  {
    accessorKey: 'unit_number',
    header: ({ column }) => h(Button, {
      variant: 'ghost',
      onClick: () => column.toggleSorting(column.getIsSorted() === 'asc'),
      class: 'p-0 hover:bg-transparent font-semibold text-foreground justify-start'
    }, () => [
      t('admin.assetCode'),
      h(ArrowUpDown, { class: 'ml-2 h-3.5 w-3.5 text-muted-foreground' }),
    ]),
    cell: ({ row }) => h('div', { class: 'font-mono text-muted-foreground font-medium text-sm select-none' }, row.getValue('unit_number'))
  },
  {
    accessorKey: 'barang_nama',
    header: ({ column }) => h(Button, {
      variant: 'ghost',
      onClick: () => column.toggleSorting(column.getIsSorted() === 'asc'),
      class: 'p-0 hover:bg-transparent font-semibold text-foreground justify-start'
    }, () => [
      t('inventory.name'),
      h(ArrowUpDown, { class: 'ml-2 h-3.5 w-3.5 text-muted-foreground' }),
    ]),
    cell: ({ row }) => h('div', { class: 'font-medium text-foreground text-sm' }, row.getValue('barang_nama'))
  },
  {
    accessorKey: 'brand',
    header: ({ column }) => h(Button, {
      variant: 'ghost',
      onClick: () => column.toggleSorting(column.getIsSorted() === 'asc'),
      class: 'p-0 hover:bg-transparent font-semibold text-foreground justify-start'
    }, () => [
      t('admin.brand'),
      h(ArrowUpDown, { class: 'ml-2 h-3.5 w-3.5 text-muted-foreground' }),
    ]),
    cell: ({ row }) => h('div', { class: 'text-foreground text-sm' }, row.getValue('brand') || '-')
  },
  {
    accessorKey: 'condition',
    header: ({ column }) => h(Button, {
      variant: 'ghost',
      onClick: () => column.toggleSorting(column.getIsSorted() === 'asc'),
      class: 'p-0 hover:bg-transparent font-semibold text-foreground justify-start'
    }, () => [
      t('admin.condition'),
      h(ArrowUpDown, { class: 'ml-2 h-3.5 w-3.5 text-muted-foreground' }),
    ]),
    cell: ({ row }) => renderConditionBadge(row.getValue('condition') as string)
  },
  {
    accessorKey: 'location',
    header: ({ column }) => h(Button, {
      variant: 'ghost',
      onClick: () => column.toggleSorting(column.getIsSorted() === 'asc'),
      class: 'p-0 hover:bg-transparent font-semibold text-foreground justify-start'
    }, () => [
      t('admin.location'),
      h(ArrowUpDown, { class: 'ml-2 h-3.5 w-3.5 text-muted-foreground' }),
    ]),
    cell: ({ row }) => h('div', { class: 'text-muted-foreground text-sm' }, row.getValue('location') || '-')
  },
  {
    accessorKey: 'start_date_raw',
    id: 'start_date',
    header: ({ column }) => h(Button, {
      variant: 'ghost',
      onClick: () => column.toggleSorting(column.getIsSorted() === 'asc'),
      class: 'p-0 hover:bg-transparent font-semibold text-foreground justify-start'
    }, () => [
      t('admin.startTime'),
      h(ArrowUpDown, { class: 'ml-2 h-3.5 w-3.5 text-muted-foreground' }),
    ]),
    cell: ({ row }) => h('div', { class: 'text-foreground text-sm whitespace-nowrap' }, row.original.start_date || '-')
  },
  {
    accessorKey: 'due_date_raw',
    id: 'due_date',
    header: ({ column }) => h(Button, {
      variant: 'ghost',
      onClick: () => column.toggleSorting(column.getIsSorted() === 'asc'),
      class: 'p-0 hover:bg-transparent font-semibold text-foreground justify-start'
    }, () => [
      t('admin.dueDate'),
      h(ArrowUpDown, { class: 'ml-2 h-3.5 w-3.5 text-muted-foreground' }),
    ]),
    cell: ({ row }) => h('div', { class: 'text-muted-foreground text-sm whitespace-nowrap' }, row.original.due_date || '-')
  },
  {
    id: 'actions',
    size: 80,
    header: () => h('div', { class: 'text-center font-semibold text-foreground no-print' }, t('common.actions')),
    cell: ({ row }) => {
      return h('div', { class: 'flex items-center justify-center gap-2 no-print' }, [
        h(Button, {
          variant: 'table-view',
          size: 'icon-sm',
          title: t('admin.viewDetail'),
          onClick: () => openViewAssetModal(row.original)
        }, () => [
          h(Eye),
          h('span', { class: 'sr-only' }, t('admin.viewDetail'))
        ])
      ]);
    }
  },
]);

// --- Table Columns: Peminjaman Historis ---
// Kode Aset | Nama | Merek | Kondisi | Lokasi | Waktu Mulai | Waktu Selesai | Aksi
const historyColumns = computed<ColumnDef<LoanItem>[]>(() => [
  {
    accessorKey: 'unit_number',
    header: ({ column }) => h(Button, {
      variant: 'ghost',
      onClick: () => column.toggleSorting(column.getIsSorted() === 'asc'),
      class: 'p-0 hover:bg-transparent font-semibold text-foreground justify-start'
    }, () => [
      t('admin.assetCode'),
      h(ArrowUpDown, { class: 'ml-2 h-3.5 w-3.5 text-muted-foreground' }),
    ]),
    cell: ({ row }) => h('div', { class: 'font-mono text-muted-foreground font-medium text-sm select-none' }, row.getValue('unit_number'))
  },
  {
    accessorKey: 'barang_nama',
    header: ({ column }) => h(Button, {
      variant: 'ghost',
      onClick: () => column.toggleSorting(column.getIsSorted() === 'asc'),
      class: 'p-0 hover:bg-transparent font-semibold text-foreground justify-start'
    }, () => [
      t('inventory.name'),
      h(ArrowUpDown, { class: 'ml-2 h-3.5 w-3.5 text-muted-foreground' }),
    ]),
    cell: ({ row }) => h('div', { class: 'font-medium text-foreground text-sm' }, row.getValue('barang_nama'))
  },
  {
    accessorKey: 'brand',
    header: ({ column }) => h(Button, {
      variant: 'ghost',
      onClick: () => column.toggleSorting(column.getIsSorted() === 'asc'),
      class: 'p-0 hover:bg-transparent font-semibold text-foreground justify-start'
    }, () => [
      t('admin.brand'),
      h(ArrowUpDown, { class: 'ml-2 h-3.5 w-3.5 text-muted-foreground' }),
    ]),
    cell: ({ row }) => h('div', { class: 'text-foreground text-sm' }, row.getValue('brand') || '-')
  },
  {
    accessorKey: 'condition',
    header: ({ column }) => h(Button, {
      variant: 'ghost',
      onClick: () => column.toggleSorting(column.getIsSorted() === 'asc'),
      class: 'p-0 hover:bg-transparent font-semibold text-foreground justify-start'
    }, () => [
      t('admin.condition'),
      h(ArrowUpDown, { class: 'ml-2 h-3.5 w-3.5 text-muted-foreground' }),
    ]),
    cell: ({ row }) => renderConditionBadge(row.getValue('condition') as string)
  },
  {
    accessorKey: 'location',
    header: ({ column }) => h(Button, {
      variant: 'ghost',
      onClick: () => column.toggleSorting(column.getIsSorted() === 'asc'),
      class: 'p-0 hover:bg-transparent font-semibold text-foreground justify-start'
    }, () => [
      t('admin.location'),
      h(ArrowUpDown, { class: 'ml-2 h-3.5 w-3.5 text-muted-foreground' }),
    ]),
    cell: ({ row }) => h('div', { class: 'text-muted-foreground text-sm' }, row.getValue('location') || '-')
  },
  {
    accessorKey: 'start_date_raw',
    id: 'start_date',
    header: ({ column }) => h(Button, {
      variant: 'ghost',
      onClick: () => column.toggleSorting(column.getIsSorted() === 'asc'),
      class: 'p-0 hover:bg-transparent font-semibold text-foreground justify-start'
    }, () => [
      t('admin.startTime'),
      h(ArrowUpDown, { class: 'ml-2 h-3.5 w-3.5 text-muted-foreground' }),
    ]),
    cell: ({ row }) => h('div', { class: 'text-foreground text-sm whitespace-nowrap' }, row.original.start_date || '-')
  },
  {
    accessorKey: 'return_date_raw',
    id: 'return_date',
    header: ({ column }) => h(Button, {
      variant: 'ghost',
      onClick: () => column.toggleSorting(column.getIsSorted() === 'asc'),
      class: 'p-0 hover:bg-transparent font-semibold text-foreground justify-start'
    }, () => [
      t('admin.endTime'),
      h(ArrowUpDown, { class: 'ml-2 h-3.5 w-3.5 text-muted-foreground' }),
    ]),
    cell: ({ row }) => h('div', { class: 'text-muted-foreground text-sm whitespace-nowrap' }, row.original.return_date || '-')
  },
  {
    id: 'actions',
    size: 80,
    header: () => h('div', { class: 'text-center font-semibold text-foreground no-print' }, t('common.actions')),
    cell: ({ row }) => {
      return h('div', { class: 'flex items-center justify-center gap-2 no-print' }, [
        h(Button, {
          variant: 'table-view',
          size: 'icon-sm',
          title: t('admin.viewDetail'),
          onClick: () => openViewAssetModal(row.original)
        }, () => [
          h(Eye),
          h('span', { class: 'sr-only' }, t('admin.viewDetail'))
        ])
      ]);
    }
  },
]);

// --- Table Columns: PIC Location Assignment (active only, without End Time) ---
const activeAssignmentColumns = computed<ColumnDef<LoanItem>[]>(() =>
  historyColumns.value.filter(col => col.id !== 'return_date')
);
</script>

<template>
  <Teleport to="body">
    <Transition
      enter-active-class="ease-out duration-200"
      enter-from-class="opacity-0"
      enter-to-class="opacity-100"
      leave-active-class="ease-in duration-150"
      leave-from-class="opacity-100"
      leave-to-class="opacity-0"
    >
      <div v-if="open" @click="closeModal" class="fixed inset-0 z-[100] flex items-center justify-center bg-black/40 backdrop-blur-sm p-4 overscroll-contain">
        <Transition
          enter-active-class="ease-out duration-200"
          enter-from-class="opacity-0 scale-95"
          enter-to-class="opacity-100 scale-100"
          leave-active-class="ease-in duration-150"
          leave-from-class="opacity-100 scale-100"
          leave-to-class="opacity-0 scale-95"
        >
          <div 
            v-if="open" 
            class="bg-card w-[95vw] max-w-[95vw] rounded-[14px] shadow-2xl overflow-hidden flex flex-col max-h-[90vh]" 
            @click.stop
          >
            <!-- Modal Header -->
            <div class="flex items-center justify-between pt-3 pb-2 px-4 border-b border-border">
              <h3 class="text-lg font-bold text-foreground">
                {{ t('admin.employeeDetail') }}
              </h3>
              <button @click="closeModal" class="p-2 hover:bg-muted rounded-full transition-colors">
                <X class="w-5 h-5 text-muted-foreground cursor-pointer" />
              </button>
            </div>

            <!-- Modal Body -->
            <div class="p-6 overflow-y-auto max-h-[75vh] space-y-4 overscroll-contain">
              <!-- Static Employee Info Section -->
              <div class="bg-muted/30 rounded-xl p-4 border border-border/60">
                <div class="space-y-1 text-sm">
                  <p class="font-bold text-foreground"><span class="text-foreground">{{ t('admin.employeeName') }}:</span> {{ props.employee?.name || '-' }}</p>
                  <p class="font-bold text-foreground"><span class="text-foreground">{{ t('admin.employeeId') }}:</span> {{ props.employee?.employee_id || '-' }}</p>
                  <p class="font-bold text-foreground"><span class="text-foreground">{{ t('admin.employeeEmail') }}:</span> {{ props.employee?.email || '-' }}</p>
                  <p class="text-foreground">{{ t('admin.employeeDepartment') }}: {{ props.employee?.department || '-' }}</p>
                  <p class="text-foreground">{{ t('admin.employeeWorkStatus') }}: {{ props.employee?.is_active ? t('admin.statusActive') : t('status.tidakAktif') }}</p>
                </div>
              </div>

              <!-- Tabs Navigation -->
              <div class="pt-1">
                <Tabs
                  v-model="currentTabName"
                  :tabs="tabLabels"
                  class="mb-2"
                />
              </div>

              <!-- Loading State -->
              <div v-if="isLoading" class="py-16 flex flex-col items-center justify-center gap-3">
                <Loader2 class="w-8 h-8 animate-spin text-primary" />
                <span class="text-sm text-muted-foreground">{{ t('admin.loadingLoans') }}</span>
              </div>

              <!-- Tab 1: Peminjaman Aktif -->
              <div v-else-if="activeTab === 'active'" class="space-y-4">
                <!-- Toolbar: Search + Filters & Rows per page -->
                <div v-if="activeLoans.length > 0" class="flex items-center justify-between gap-4 flex-wrap">
                  <div class="flex items-center gap-3 flex-wrap flex-grow">
                    <!-- Search Input -->
                    <div class="w-full sm:w-72">
                      <TableSearch 
                        v-model="activeSearchQuery" 
                        :placeholder="t('admin.searchAssetLoanPlaceholder')" 
                        bg-class="bg-background"
                      />
                    </div>

                    <!-- Merek Filter Combobox -->
                    <div v-if="availableActiveBrands.length > 0" class="w-full sm:w-48">
                      <Combobox
                        v-model="activeBrandFilter"
                        :options="availableActiveBrands"
                        :placeholder="t('admin.allBrands')"
                        :default-label="t('admin.allBrands')"
                        :search-placeholder="t('admin.searchBrandPlaceholder')"
                        width-class="w-full sm:w-48"
                      />
                    </div>

                    <!-- Kondisi Filter Dropdown -->
                    <DropdownMenu>
                      <DropdownMenuTrigger asChild>
                        <Button variant="outline" :class="['w-[160px] justify-between rounded-[14px] font-normal', !activeConditionFilter ? 'text-muted-foreground' : 'text-foreground']">
                          <span class="truncate">{{ getConditionLabel(activeConditionFilter, t, te) || t('admin.allConditions') }}</span>
                          <ChevronDown class="w-4 h-4 opacity-50 shrink-0" />
                        </Button>
                      </DropdownMenuTrigger>
                      <DropdownMenuContent class="w-[160px] rounded-[14px] max-h-60 overflow-y-auto" align="start" :side-offset="4">
                        <DropdownMenuItem @select="activeConditionFilter = ''">{{ t('admin.allConditions') }}</DropdownMenuItem>
                        <DropdownMenuItem v-for="cond in conditionOptions" :key="cond" @select="activeConditionFilter = cond">
                          {{ getConditionLabel(cond, t, te) }}
                        </DropdownMenuItem>
                      </DropdownMenuContent>
                    </DropdownMenu>

                    <!-- Lokasi Filter Combobox -->
                    <div v-if="availableActiveLocations.length > 0" class="w-full sm:w-56">
                      <Combobox
                        v-model="activeLocationFilter"
                        :options="availableActiveLocations"
                        :placeholder="t('admin.allLocations')"
                        :default-label="t('admin.allLocations')"
                        :search-placeholder="t('admin.searchLocationPlaceholder')"
                        width-class="w-full sm:w-56"
                      />
                    </div>

                    <!-- Reset Filters Button -->
                    <Transition
                      enter-active-class="transition ease-out duration-200"
                      enter-from-class="transform scale-95 opacity-0"
                      enter-to-class="transform scale-100 opacity-100"
                      leave-active-class="transition ease-in duration-150"
                      leave-from-class="transform scale-100 opacity-100"
                      leave-to-class="transform scale-95 opacity-0"
                    >
                      <ResetFilterButton 
                        v-if="hasActiveLoansFilters"
                        @click="clearActiveFilters"
                      />
                    </Transition>
                  </div>

                  <!-- Right: Baris per Halaman -->
                  <div class="flex items-center gap-2 text-sm text-muted-foreground shrink-0">
                    <span class="whitespace-nowrap">{{ t('admin.rowsPerPage') }}</span>
                    <DropdownMenu>
                      <DropdownMenuTrigger asChild>
                        <Button variant="outline" :class="['w-[100px] justify-between rounded-[14px] font-normal', (activeRowsPerPage === 'Semua baris' || !activeRowsPerPage) ? 'text-muted-foreground' : 'text-foreground']">
                          {{ activeRowsPerPageLabel }}
                          <ChevronDown class="w-4 h-4 opacity-50 shrink-0" />
                        </Button>
                      </DropdownMenuTrigger>
                      <DropdownMenuContent class="w-[100px] rounded-[14px]" align="end" :side-offset="4">
                        <DropdownMenuItem @select="activeRowsPerPage = 'Semua baris'">{{ t('admin.allRows') }}</DropdownMenuItem>
                        <DropdownMenuItem @select="activeRowsPerPage = '10'">10</DropdownMenuItem>
                        <DropdownMenuItem @select="activeRowsPerPage = '25'">25</DropdownMenuItem>
                        <DropdownMenuItem @select="activeRowsPerPage = '50'">50</DropdownMenuItem>
                      </DropdownMenuContent>
                    </DropdownMenu>
                  </div>
                </div>

                <!-- DataTable Peminjaman Aktif -->
                <div class="pb-1">
                  <DataTable
                    :columns="activeColumns"
                    :data="filteredActiveLoans"
                    :page-size="activePageSizeNumber"
                    :show-selection-count="false"
                    :default-sorting="[{ id: 'start_date', desc: true }]"
                    table-container-class="max-h-[360px]"
                  />
                </div>
              </div>

              <!-- Tab 2: Peminjaman Historis -->
              <div v-else-if="activeTab === 'history'" class="space-y-4">
                <!-- Toolbar: Search + Filters & Rows per page (hidden if no entry) -->
                <div v-if="historicalLoans.length > 0" class="flex items-center justify-between gap-4 flex-wrap">
                  <div class="flex items-center gap-3 flex-wrap flex-grow">
                    <!-- Search Input -->
                    <div class="w-full sm:w-72">
                      <TableSearch 
                        v-model="historySearchQuery" 
                        :placeholder="t('admin.searchAssetLoanPlaceholder')" 
                        bg-class="bg-background"
                      />
                    </div>

                    <!-- Merek Filter Combobox -->
                    <div v-if="availableHistoryBrands.length > 0" class="w-full sm:w-48">
                      <Combobox
                        v-model="historyBrandFilter"
                        :options="availableHistoryBrands"
                        :placeholder="t('admin.allBrands')"
                        :default-label="t('admin.allBrands')"
                        :search-placeholder="t('admin.searchBrandPlaceholder')"
                        width-class="w-full sm:w-48"
                      />
                    </div>

                    <!-- Kondisi Filter Dropdown -->
                    <DropdownMenu>
                      <DropdownMenuTrigger asChild>
                        <Button variant="outline" :class="['w-[160px] justify-between rounded-[14px] font-normal', !historyConditionFilter ? 'text-muted-foreground' : 'text-foreground']">
                          <span class="truncate">{{ getConditionLabel(historyConditionFilter, t, te) || t('admin.allConditions') }}</span>
                          <ChevronDown class="w-4 h-4 opacity-50 shrink-0" />
                        </Button>
                      </DropdownMenuTrigger>
                      <DropdownMenuContent class="w-[160px] rounded-[14px] max-h-60 overflow-y-auto" align="start" :side-offset="4">
                        <DropdownMenuItem @select="historyConditionFilter = ''">{{ t('admin.allConditions') }}</DropdownMenuItem>
                        <DropdownMenuItem v-for="cond in conditionOptions" :key="cond" @select="historyConditionFilter = cond">
                          {{ getConditionLabel(cond, t, te) }}
                        </DropdownMenuItem>
                      </DropdownMenuContent>
                    </DropdownMenu>

                    <!-- Lokasi Filter Combobox -->
                    <div v-if="availableHistoryLocations.length > 0" class="w-full sm:w-56">
                      <Combobox
                        v-model="historyLocationFilter"
                        :options="availableHistoryLocations"
                        :placeholder="t('admin.allLocations')"
                        :default-label="t('admin.allLocations')"
                        :search-placeholder="t('admin.searchLocationPlaceholder')"
                        width-class="w-full sm:w-56"
                      />
                    </div>

                    <!-- Reset Filters Button -->
                    <Transition
                      enter-active-class="transition ease-out duration-200"
                      enter-from-class="transform scale-95 opacity-0"
                      enter-to-class="transform scale-100 opacity-100"
                      leave-active-class="transition ease-in duration-150"
                      leave-from-class="transform scale-100 opacity-100"
                      leave-to-class="transform scale-95 opacity-0"
                    >
                      <ResetFilterButton 
                        v-if="hasHistoryLoansFilters"
                        @click="clearHistoryFilters"
                      />
                    </Transition>
                  </div>

                  <!-- Right: Baris per Halaman -->
                  <div class="flex items-center gap-2 text-sm text-muted-foreground shrink-0">
                    <span class="whitespace-nowrap">{{ t('admin.rowsPerPage') }}</span>
                    <DropdownMenu>
                      <DropdownMenuTrigger asChild>
                        <Button variant="outline" :class="['w-[100px] justify-between rounded-[14px] font-normal', (historyRowsPerPage === 'Semua baris' || !historyRowsPerPage) ? 'text-muted-foreground' : 'text-foreground']">
                          {{ historyRowsPerPageLabel }}
                          <ChevronDown class="w-4 h-4 opacity-50 shrink-0" />
                        </Button>
                      </DropdownMenuTrigger>
                      <DropdownMenuContent class="w-[100px] rounded-[14px]" align="end" :side-offset="4">
                        <DropdownMenuItem @select="historyRowsPerPage = 'Semua baris'">{{ t('admin.allRows') }}</DropdownMenuItem>
                        <DropdownMenuItem @select="historyRowsPerPage = '10'">10</DropdownMenuItem>
                        <DropdownMenuItem @select="historyRowsPerPage = '25'">25</DropdownMenuItem>
                        <DropdownMenuItem @select="historyRowsPerPage = '50'">50</DropdownMenuItem>
                      </DropdownMenuContent>
                    </DropdownMenu>
                  </div>
                </div>

                <!-- DataTable Peminjaman Historis -->
                <div class="pb-1">
                  <DataTable
                    :columns="historyColumns"
                    :data="filteredHistoricalLoans"
                    :page-size="historyPageSizeNumber"
                    :show-selection-count="false"
                    :default-sorting="[{ id: 'return_date', desc: true }]"
                    table-container-class="max-h-[360px]"
                  />
                </div>
              </div>

              <!-- Tab 3 & 4: PIC Location Assignment (active) & PIC Location History (completed) -->
              <div v-else-if="activeTab === 'pic_active' || activeTab === 'pic_history'" class="space-y-4">
                <div v-if="currentPicSource.length > 0" class="flex items-center justify-between gap-4 flex-wrap">
                  <div class="flex items-center gap-3 flex-wrap flex-grow">
                    <div class="w-full sm:w-72">
                      <TableSearch
                        v-model="picSearchQuery"
                        :placeholder="t('admin.searchAssetLoanPlaceholder')"
                        bg-class="bg-background"
                      />
                    </div>

                    <div v-if="availablePicBrands.length > 0" class="w-full sm:w-48">
                      <Combobox
                        v-model="picBrandFilter"
                        :options="availablePicBrands"
                        :placeholder="t('admin.allBrands')"
                        :default-label="t('admin.allBrands')"
                        :search-placeholder="t('admin.searchBrandPlaceholder')"
                        width-class="w-full sm:w-48"
                      />
                    </div>

                    <DropdownMenu>
                      <DropdownMenuTrigger asChild>
                        <Button variant="outline" :class="['w-[160px] justify-between rounded-[14px] font-normal', !picConditionFilter ? 'text-muted-foreground' : 'text-foreground']">
                          <span class="truncate">{{ getConditionLabel(picConditionFilter, t, te) || t('admin.allConditions') }}</span>
                          <ChevronDown class="w-4 h-4 opacity-50 shrink-0" />
                        </Button>
                      </DropdownMenuTrigger>
                      <DropdownMenuContent class="w-[160px] rounded-[14px] max-h-60 overflow-y-auto" align="start" :side-offset="4">
                        <DropdownMenuItem @select="picConditionFilter = ''">{{ t('admin.allConditions') }}</DropdownMenuItem>
                        <DropdownMenuItem v-for="cond in conditionOptions" :key="cond" @select="picConditionFilter = cond">
                          {{ getConditionLabel(cond, t, te) }}
                        </DropdownMenuItem>
                      </DropdownMenuContent>
                    </DropdownMenu>

                    <div v-if="availablePicLocations.length > 0" class="w-full sm:w-56">
                      <Combobox
                        v-model="picLocationFilter"
                        :options="availablePicLocations"
                        :placeholder="t('admin.allLocations')"
                        :default-label="t('admin.allLocations')"
                        :search-placeholder="t('admin.searchLocationPlaceholder')"
                        width-class="w-full sm:w-56"
                      />
                    </div>

                    <Transition
                      enter-active-class="transition ease-out duration-200"
                      enter-from-class="transform scale-95 opacity-0"
                      enter-to-class="transform scale-100 opacity-100"
                      leave-active-class="transition ease-in duration-150"
                      leave-from-class="transform scale-100 opacity-100"
                      leave-to-class="transform scale-95 opacity-0"
                    >
                      <ResetFilterButton
                        v-if="hasPicFilters"
                        @click="clearPicFilters"
                      />
                    </Transition>
                  </div>

                  <div class="flex items-center gap-2 text-sm text-muted-foreground shrink-0">
                    <span class="whitespace-nowrap">{{ t('admin.rowsPerPage') }}</span>
                    <DropdownMenu>
                      <DropdownMenuTrigger asChild>
                        <Button variant="outline" :class="['w-[100px] justify-between rounded-[14px] font-normal', (picRowsPerPage === 'Semua baris' || !picRowsPerPage) ? 'text-muted-foreground' : 'text-foreground']">
                          {{ picRowsPerPageLabel }}
                          <ChevronDown class="w-4 h-4 opacity-50 shrink-0" />
                        </Button>
                      </DropdownMenuTrigger>
                      <DropdownMenuContent class="w-[100px] rounded-[14px]" align="end" :side-offset="4">
                        <DropdownMenuItem @select="picRowsPerPage = 'Semua baris'">{{ t('admin.allRows') }}</DropdownMenuItem>
                        <DropdownMenuItem @select="picRowsPerPage = '10'">10</DropdownMenuItem>
                        <DropdownMenuItem @select="picRowsPerPage = '25'">25</DropdownMenuItem>
                        <DropdownMenuItem @select="picRowsPerPage = '50'">50</DropdownMenuItem>
                      </DropdownMenuContent>
                    </DropdownMenu>
                  </div>
                </div>

                <div class="pb-1">
                  <DataTable
                    :columns="activeTab === 'pic_active' ? activeAssignmentColumns : historyColumns"
                    :data="filteredPicAssignments"
                    :page-size="picPageSizeNumber"
                    :show-selection-count="false"
                    :default-sorting="activeTab === 'pic_active' ? [{ id: 'start_date', desc: true }] : [{ id: 'return_date', desc: true }]"
                    table-container-class="max-h-[360px]"
                  />
                </div>
              </div>

              <!-- Tab 5: Facilities -->
              <EmployeeFacilitiesTab
                v-if="activeTab === 'facilities'"
                :employee-id="employee?.id ?? null"
                :employee-email="employee?.email ?? null"
                :facilities="facilities"
                @updated="handleFacilitiesUpdated"
              />
            </div>

            <!-- Modal Footer -->
            <div class="flex items-center justify-end gap-2 py-3 px-6 border-t border-border bg-muted/20">
              <Button variant="outline" @click="closeModal" class="rounded-[14px]">
                {{ t('common.close') }}
              </Button>
            </div>
          </div>
        </Transition>
      </div>
    </Transition>
  </Teleport>

  <!-- Detail Asset Modal (Units) -->
  <DetailAssetModal
    v-model:open="isViewAssetModalOpen"
    :asset="selectedAssetForView"
  />
</template>
