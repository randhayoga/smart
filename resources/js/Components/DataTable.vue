<script setup lang="ts" generic="TData, TValue">
/**
 * Generic TanStack Table wrapper component providing sorting, pagination, global filtering, and row selection.
 */
import type { 
  ColumnDef, 
  ColumnFiltersState, 
  SortingState,
  VisibilityState,
} from '@tanstack/vue-table'
import {
  FlexRender,
  getCoreRowModel,
  getFilteredRowModel,
  getPaginationRowModel,
  getSortedRowModel,
  useVueTable,
} from '@tanstack/vue-table'
import { ref, watch, computed, onMounted, onUnmounted } from 'vue'

import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from '@/Components/ui/table'
import { Button } from '@/Components/ui/button'
import { ChevronLeft, ChevronRight } from 'lucide-vue-next'
import { cn } from '@/lib/utils'
import { Skeleton } from '@/Components/ui/skeleton'
import { useTableSearch } from '@/composables/useTableSearch'

const props = withDefaults(defineProps<{
  columns: ColumnDef<TData, TValue>[]
  data: TData[]
  filterValue?: string
  filterKey?: string
  pageSize?: number
  showSelectionCount?: boolean
  defaultSorting?: SortingState
  defaultColumnVisibility?: VisibilityState
  /**
   * When true, skips automatic fallback sorting on mount so pre-sorted server arrays
   * render in O(1) without running 80,000+ comparator calls, while keeping header sorting interactive.
   */
  preserveInitialOrder?: boolean
  cellClass?: string
  rowClass?: string | ((row: TData) => string)
  /**
   * Optional container class for scrollable tables (e.g. `table-container-class="max-h-[400px]"`).
   * When set:
   * 1. Enables scrolling via inner Table container (relative w-full overflow-auto + tableContainerClass).
   * 2. Automatically makes TableHeader sticky (`sticky top-0 z-10`) with solid `bg-muted/90` background.
   * 3. Outer card maintains `overflow-hidden` so all 4 rounded corners (`rounded-xl`) & borders stay intact.
   * Note: Do NOT use `backdrop-blur-*` on header cells, as Blink/Chromium compositing bleeds over ancestor border-radius.
   */
  tableContainerClass?: string
  /**
   * Whether the table is in a loading state, rendering pulsing skeleton rows.
   */
  loading?: boolean
  /**
   * Number of skeleton rows to render when loading is true (default: 5).
   */
  skeletonRows?: number
  /**
   * Threshold of rows above which table searching triggers pulsing skeleton rows (default: 50).
   */
  skeletonThreshold?: number
}>(), {
  pageSize: 50,
  showSelectionCount: true,
  defaultSorting: () => [],
  defaultColumnVisibility: () => ({}),
  preserveInitialOrder: false,
  tableContainerClass: '',
  loading: false,
  skeletonRows: 5,
  skeletonThreshold: 50,
})

const getRowClass = (row: any) => {
  if (typeof props.rowClass === 'function') {
    return props.rowClass(row.original)
  }
  return props.rowClass || ''
}

const isCodeIdentifier = (id: string): boolean => {
  const lower = id.toLowerCase()
  if (lower.includes('phone') || lower.includes('count')) return false
  if (['code', 'number', 'employee_id', 'nik', 'asset_code', 'assetcode', 'lot_code', 'lotcode', 'unit_number', 'kode_aset', 'nomor_aset', 'po_number', 'vehicle_registration', 'nopol'].includes(lower)) return true
  if (/^(.*_)?(code|kode)(_.*)?$/i.test(id)) return true
  if (/^(.*_)?number$/i.test(id)) return true
  return false
}

const isStatusIdentifier = (id: string): boolean => {
  const lower = id.toLowerCase()
  return ['status', 'approval_status', 'proposed_status', 'decision', 'approvalstatus'].includes(lower)
}

const isFitHeader = (header: any): boolean => {
  const id = header.id
  if (id === 'select' || id === 'actions') return true
  if (isStatusIdentifier(id) || isCodeIdentifier(id)) return true
  const meta = header.column?.columnDef?.meta as any
  if (meta?.fit) return true
  return false
}

const isFitCell = (cell: any): boolean => {
  const id = cell.column?.id
  if (id === 'select' || id === 'actions') return true
  if (isStatusIdentifier(id) || isCodeIdentifier(id)) return true
  const meta = cell.column?.columnDef?.meta as any
  if (meta?.fit) return true
  return false
}

const getCellClass = (cell: any) => {
  if (isFitCell(cell)) {
    return 'w-px whitespace-nowrap shrink-0'
  }
  return 'break-words align-middle'
}

const isDateIdentifier = (id: string): boolean => {
  const lower = id.toLowerCase()
  if (lower === 'durasi' || lower === 'duration') return false
  if (['waktu', 'lastupdate', 'created_at', 'updated_at', 'time'].includes(lower)) return true
  if (/(date|time)$/i.test(id)) return true
  if (/(^|_)(date|time)(_|$)/i.test(id)) return true
  return false
}

const getColId = (col: any): string => {
  return (col.id || (typeof col.accessorKey === 'string' ? col.accessorKey : '')) as string
}

const resolveDefaultSorting = (): SortingState => {
  if (props.defaultSorting && props.defaultSorting.length > 0) {
    return props.defaultSorting
  }

  if (props.preserveInitialOrder) {
    return []
  }

  // 1. Code (if exists): descending (exception: employee_id is sorted ascending)
  for (const col of props.columns) {
    if (col.enableSorting === false) continue
    const colId = getColId(col)
    const accessorKey = typeof (col as any).accessorKey === 'string' ? (col as any).accessorKey : ''
    if ((colId && isCodeIdentifier(colId)) || (accessorKey && isCodeIdentifier(accessorKey))) {
      const targetId = colId || accessorKey
      const isAscendingCode = targetId.toLowerCase() === 'employee_id' || targetId.toLowerCase() === 'nik'
      return [{ id: targetId, desc: !isAscendingCode }]
    }
  }

  // 2. Date (if exists): newest (descending)
  for (const col of props.columns) {
    if (col.enableSorting === false) continue
    const colId = getColId(col)
    const accessorKey = typeof (col as any).accessorKey === 'string' ? (col as any).accessorKey : ''
    if ((colId && isDateIdentifier(colId)) || (accessorKey && isDateIdentifier(accessorKey))) {
      return [{ id: colId || accessorKey, desc: true }]
    }
  }

  // 3. If both doesn't exists, keep the current default sort
  return props.defaultSorting || []
}

const sorting = ref<SortingState>(resolveDefaultSorting())
const columnFilters = ref<ColumnFiltersState>([])
const columnVisibility = ref<VisibilityState>({ ...(props.defaultColumnVisibility || {}) })
const rowSelection = ref({})

watch(() => props.defaultColumnVisibility, (newVal) => {
  if (newVal) {
    columnVisibility.value = { ...newVal }
  }
}, { deep: true })
const pagination = ref({
  pageIndex: 0,
  pageSize: props.pageSize,
})

const table = useVueTable({
  get data() { return props.data },
  get columns() { return props.columns },
  getCoreRowModel: getCoreRowModel(),
  getPaginationRowModel: getPaginationRowModel(),
  getSortedRowModel: getSortedRowModel(),
  getFilteredRowModel: getFilteredRowModel(),
  autoResetPageIndex: false,
  onSortingChange: updaterOrValue => {
    sorting.value = typeof updaterOrValue === 'function' ? updaterOrValue(sorting.value) : updaterOrValue
  },
  onColumnFiltersChange: updaterOrValue => {
    columnFilters.value = typeof updaterOrValue === 'function' ? updaterOrValue(columnFilters.value) : updaterOrValue
  },
  onColumnVisibilityChange: updaterOrValue => {
    columnVisibility.value = typeof updaterOrValue === 'function' ? updaterOrValue(columnVisibility.value) : updaterOrValue
  },
  onRowSelectionChange: updaterOrValue => {
    rowSelection.value = typeof updaterOrValue === 'function' ? updaterOrValue(rowSelection.value) : updaterOrValue
  },
  onPaginationChange: updaterOrValue => {
    pagination.value = typeof updaterOrValue === 'function' ? updaterOrValue(pagination.value) : updaterOrValue
  },
  state: {
    get sorting() { return sorting.value },
    get columnFilters() { return columnFilters.value },
    get columnVisibility() { return columnVisibility.value },
    get rowSelection() { return rowSelection.value },
    get pagination() { return pagination.value },
  },
})

// Update pagination when pageSize prop changes
const isPageSizeChanging = ref(false)
let pageSizeTimeout: ReturnType<typeof setTimeout> | null = null

const isAllRowsSize = (size?: number): boolean => {
  if (size === undefined || size === null) return false
  return size >= 9999 || ((props.data?.length || 0) > 0 && size >= props.data.length && size > 50)
}

watch(() => props.pageSize, (newSize, oldSize) => {
  if (oldSize !== undefined && (props.data?.length || 0) > 0) {
    const wasAllRows = isAllRowsSize(oldSize)
    const isNowAllRows = isAllRowsSize(newSize)

    // Trigger skeleton if switching from allRows or to allRows
    if (wasAllRows !== isNowAllRows) {
      if (pageSizeTimeout) clearTimeout(pageSizeTimeout)
      isPageSizeChanging.value = true

      if (table.getState().pagination.pageIndex > 0) {
        table.setPageIndex(0)
      }
      table.setPageSize(newSize || 50)

      pageSizeTimeout = setTimeout(() => {
        isPageSizeChanging.value = false
        pageSizeTimeout = null
      }, 200)
      return
    }
  }

  table.setPageSize(newSize || 50)
})

// Ensure pageIndex does not exceed available pages when data shrinks
watch(() => table.getPageCount(), (pageCount) => {
  if (pageCount > 0 && pagination.value.pageIndex >= pageCount) {
    table.setPageIndex(pageCount - 1)
  }
})

const isSameSorting = (a?: SortingState, b?: SortingState): boolean => {
  if (a === b) return true
  if (!a && !b) return true
  if (!a || !b) return false
  if (a.length !== b.length) return false
  return a.every((item, i) => item.id === b[i]?.id && item.desc === b[i]?.desc)
}

// Update sorting when defaultSorting or columns change
watch(() => props.defaultSorting, (newVal, oldVal) => {
  if (isSameSorting(newVal, oldVal)) {
    return
  }
  if (newVal && newVal.length > 0) {
    sorting.value = [...newVal]
  } else {
    sorting.value = resolveDefaultSorting()
  }
}, { deep: true })

watch(() => props.columns, () => {
  if (!props.defaultSorting || props.defaultSorting.length === 0) {
    sorting.value = resolveDefaultSorting()
  }
})

// Expose internal table for external filter control if needed
defineExpose({
  table
})

// Coordinate with TableSearch and internal filtering
const { isTableSearching } = useTableSearch()

// Determine if this is a large dataset exceeding the threshold (e.g. > 50 rows)
const isLargeDataset = computed(() => (props.data?.length || 0) > (props.skeletonThreshold ?? 50))

// Progressive row rendering cap when "all rows" (999999) is active on large datasets
const INITIAL_ALL_ROWS_LIMIT = 100
const ALL_ROWS_BATCH_SIZE = 150
const visibleRowLimit = ref(INITIAL_ALL_ROWS_LIMIT)
const loadMoreSentinelRef = ref<HTMLElement | null>(null)
let sentinelObserver: IntersectionObserver | null = null

const setupSentinelObserver = () => {
  if (sentinelObserver) {
    sentinelObserver.disconnect()
    sentinelObserver = null
  }
  if (typeof IntersectionObserver === 'undefined' || !loadMoreSentinelRef.value) return

  sentinelObserver = new IntersectionObserver(
    (entries) => {
      if (entries.some((e) => e.isIntersecting)) {
        const totalRows = table.getRowModel().rows.length
        if (visibleRowLimit.value < totalRows) {
          visibleRowLimit.value = Math.min(totalRows, visibleRowLimit.value + ALL_ROWS_BATCH_SIZE)
        }
      }
    },
    { rootMargin: '300px' }
  )
  sentinelObserver.observe(loadMoreSentinelRef.value)
}

watch(
  () => [pagination.value.pageSize, props.data?.length, sorting.value] as const,
  () => {
    visibleRowLimit.value = INITIAL_ALL_ROWS_LIMIT
  }
)

watch(loadMoreSentinelRef, (el) => {
  if (el) {
    setupSentinelObserver()
  } else if (sentinelObserver) {
    sentinelObserver.disconnect()
    sentinelObserver = null
  }
})

const renderedRows = computed(() => {
  const rows = table.getRowModel().rows
  if (isAllRowsSize(pagination.value.pageSize) && rows.length > visibleRowLimit.value) {
    return rows.slice(0, visibleRowLimit.value)
  }
  return rows
})

const hasMoreUnrenderedRows = computed(() => {
  const rows = table.getRowModel().rows
  return isAllRowsSize(pagination.value.pageSize) && rows.length > visibleRowLimit.value
})

// Show skeleton when explicitly loading or when switching to/from allRows
const showSkeleton = computed(() => {
  return props.loading ||
         isPageSizeChanging.value ||
         (isLargeDataset.value && isTableSearching.value && (props.data?.length || 0) > 5000)
})

// Watch for filter changes from parent
watch(() => props.filterValue, (val) => {
  // Reset pagination index when search query changes
  if (pagination.value.pageIndex > 0) {
    table.setPageIndex(0)
  }

  if (props.filterKey) {
    table.getColumn(props.filterKey)?.setFilterValue(val)
  } else {
    table.setGlobalFilter(val)
  }
})

onUnmounted(() => {
  if (pageSizeTimeout) clearTimeout(pageSizeTimeout)
  if (sentinelObserver) {
    sentinelObserver.disconnect()
    sentinelObserver = null
  }
})
</script>

<template>
  <!-- Outer card frame always preserves rounded-xl, border, and overflow-hidden -->
  <div class="rounded-xl border border-border shadow-sm overflow-hidden bg-card">
    <!-- Inner Table handles horizontal & vertical scrolling when tableContainerClass (e.g. max-h-[400px]) is passed -->
    <Table :container-class="tableContainerClass">
      <TableHeader :class="['bg-muted/50', tableContainerClass ? 'sticky top-0 z-10' : '']">
        <TableRow v-for="headerGroup in table.getHeaderGroups()" :key="headerGroup.id" class="hover:bg-transparent">
          <TableHead 
            v-for="header in headerGroup.headers" 
            :key="header.id" 
            :class="[
              'h-10 font-semibold text-foreground text-left',
              tableContainerClass ? 'bg-muted/90 border-b border-border' : '',
              isFitHeader(header)
                ? 'w-px whitespace-nowrap shrink-0 [&_button]:whitespace-nowrap'
                : 'break-words [&_button]:whitespace-normal [&_button]:h-auto [&_button]:min-h-8 [&_button]:text-left'
            ]"
            :style="{ width: !isFitHeader(header) && header.getSize() !== 150 ? `${header.getSize()}px` : undefined }"
          >
            <FlexRender
              v-if="!header.isPlaceholder"
              :render="header.column.columnDef.header"
              :props="header.getContext()"
            />
          </TableHead>
        </TableRow>
      </TableHeader>
      <TableBody>
        <!-- Skeleton Loading State (Triggered on initial load or searching large datasets > 50 rows) -->
        <template v-if="showSkeleton">
          <TableRow
            v-for="r in (props.skeletonRows || 5)"
            :key="`skeleton-row-${r}`"
            class="border-b border-border last:border-none"
          >
            <TableCell
              v-for="header in (table.getHeaderGroups()[0]?.headers || [])"
              :key="`skeleton-cell-${header.id}`"
              :class="['text-left py-3.5', props.cellClass, isFitHeader(header) ? 'w-px whitespace-nowrap shrink-0' : '']"
            >
              <Skeleton class="h-4 w-full max-w-[160px] rounded" />
            </TableCell>
          </TableRow>
        </template>
        <template v-else-if="renderedRows?.length">
          <TableRow
            v-for="row in renderedRows"
            :key="row.id"
            :data-state="row.getIsSelected() ? 'selected' : undefined"
            :class="['border-b border-border hover:bg-muted/30 transition-colors last:border-none', getRowClass(row)]"
          >
            <TableCell 
              v-for="cell in row.getVisibleCells()" 
              :key="cell.id" 
              :class="['text-left', props.cellClass, getCellClass(cell), (cell.column.columnDef.meta as any)?.cellClass]"
            >
              <FlexRender :render="cell.column.columnDef.cell" :props="cell.getContext()" />
            </TableCell>
          </TableRow>
          <tr v-if="hasMoreUnrenderedRows" ref="loadMoreSentinelRef" class="h-1">
            <td :colspan="columns.length" class="p-0" />
          </tr>
        </template>
        <template v-else>
          <TableRow>
            <TableCell :colspan="columns.length" class="h-24 text-center text-muted-foreground">
              {{ $t('common.noData') }}
            </TableCell>
          </TableRow>
        </template>
      </TableBody>
    </Table>
  </div>

  <!-- Pagination UI -->
  <div v-if="table.getPageCount() > 1" class="flex items-center justify-end space-x-2 pt-4 px-2">
    <div v-if="showSelectionCount" class="flex-1 text-sm text-muted-foreground">
      {{ $t('common.pagination.rowsSelected', { selected: table.getFilteredSelectedRowModel().rows.length, total: table.getFilteredRowModel().rows.length }) }}
    </div>
    <div class="flex items-center space-x-2">
      <Button
        variant="outline"
        :disabled="!table.getCanPreviousPage()"
        @click="table.previousPage()"
        class="rounded-[14px]"
      >
        <ChevronLeft class="w-4 h-4 mr-1" />
        {{ $t('common.pagination.previous') }}
      </Button>
      <Button
        variant="outline"
        :disabled="!table.getCanNextPage()"
        @click="table.nextPage()"
        class="rounded-[14px]"
      >
        {{ $t('common.pagination.next') }}
        <ChevronRight class="w-4 h-4 ml-1" />
      </Button>
    </div>
  </div>
</template>
