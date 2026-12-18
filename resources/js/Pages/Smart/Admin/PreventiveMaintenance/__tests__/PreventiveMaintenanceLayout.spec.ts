import { describe, it, expect, vi, beforeEach } from 'vitest';
import { mount, flushPromises } from '@vue/test-utils';
import { h } from 'vue';
import axios from 'axios';
import { i18n, setI18nLanguage } from '@/locales';
import PreventiveMaintenance from '../PreventiveMaintenance.vue';

vi.mock('axios', () => ({
  default: {
    get: vi.fn(),
  },
}));

vi.mock('@inertiajs/vue3', () => ({
  Head: { name: 'Head', template: '<div />' },
}));

vi.mock('@/Layouts/AppLayout.vue', () => ({
  default: {
    name: 'AppLayout',
    template: '<div><slot /></div>',
  },
}));

vi.mock('@/Components/DataTable.vue', () => ({
  default: {
    name: 'DataTable',
    props: ['columns', 'data', 'pageSize', 'showSelectionCount', 'preserveInitialOrder', 'loading'],
    template: '<div data-testid="data-table"></div>',
  },
}));

vi.mock('@/Components/Combobox.vue', () => ({
  default: {
    name: 'Combobox',
    props: ['modelValue', 'options', 'placeholder', 'defaultLabel', 'searchPlaceholder', 'widthClass', 'bgClass'],
    template: '<div data-testid="combobox" :data-bg-class="bgClass"></div>',
  },
}));

vi.mock('@/Components/TableSearch.vue', () => ({
  default: {
    name: 'TableSearch',
    props: ['modelValue', 'placeholder', 'bgClass', 'id', 'name'],
    template: '<input data-testid="table-search" :value="modelValue" :data-bg-class="bgClass" />',
  },
}));

vi.mock('../Modals/PreventiveMaintenanceModal.vue', () => ({
  __esModule: true,
  __isTeleport: false,
  default: {
    name: 'PreventiveMaintenanceModal',
    props: ['open', 'asset', 'initialScheduleId'],
    emits: ['update:open', 'saved'],
    template: '<div data-testid="pm-modal"></div>',
  },
}));

const sampleRows = [
  {
    id: 1,
    asset_id: 101,
    schedule_id: 11,
    is_asset_specific: true,
    asset_number: 'AST-001',
    asset_condition: 'bagus',
    brand_name: 'Daikin',
    model_name: 'Split 2PK',
    type_id: 5,
    type_name: 'AC',
    organizer_id: 1,
    organizer_name: 'CFS',
    location: 'Building A - Floor 1',
    interval_value: 1,
    interval_unit: 'month',
    due_day: 15,
    due_month: null,
    last_performed_at: '2026-11-15T09:00:00+07:00',
    last_performed_at_formatted: '15-11-2026 09:00:00',
    last_result: 'ok',
    next_due_at: '2026-12-15T00:00:00+07:00',
    next_due_at_formatted: '15-12-2026',
    due_state: 'overdue',
  },
  {
    id: 2,
    asset_id: 102,
    schedule_id: 12,
    is_asset_specific: false,
    asset_number: 'AST-002',
    asset_condition: 'bagus',
    brand_name: 'APC',
    model_name: 'Smart-UPS',
    type_id: 6,
    type_name: 'UPS',
    organizer_id: 2,
    organizer_name: 'ICT',
    location: 'Server Room',
    interval_value: 3,
    interval_unit: 'month',
    due_day: 10,
    due_month: 1,
    last_performed_at: null,
    last_performed_at_formatted: '-',
    last_result: null,
    next_due_at: '2027-01-10T00:00:00+07:00',
    next_due_at_formatted: '10-01-2027',
    due_state: 'up_to_date',
  },
];

const defaultFilterOptions = {
  organizers: [
    { id: 1, name: 'CFS' },
    { id: 2, name: 'ICT' },
  ],
  types: [
    { id: 5, name: 'AC', code: 'AC' },
    { id: 6, name: 'UPS', code: 'UPS' },
  ],
  schedules: [],
};

function mountPage(overrides: Record<string, any> = {}) {
  return mount(PreventiveMaintenance, {
    props: {
      initialData: {
        rows: sampleRows,
        pagination: { current_page: 1, per_page: 5000, total: 2, last_page: 1 },
      },
      filterOptions: defaultFilterOptions,
      organizerScope: null,
      initialFilters: {},
      ...overrides,
    },
    global: {
      plugins: [i18n],
    },
  });
}

describe('PreventiveMaintenance Layout & Behavior Tests', () => {
  beforeEach(() => {
    setI18nLanguage('en');
    vi.clearAllMocks();
  });

  it('renders h1 matching employee-list without subtitle, KPI cards, or custom server pagination', () => {
    const wrapper = mountPage();

    const h1 = wrapper.find('h1');
    expect(h1.exists()).toBe(true);
    expect(h1.classes()).toContain('text-xl');
    expect(h1.classes()).toContain('font-bold');
    expect(h1.text()).toBe('Preventive Maintenance');

    // Subtitle and KPI cards must be removed
    expect(wrapper.text()).not.toContain('Monitor routine asset inspection schedules');
    expect(wrapper.text()).not.toContain('Total Scheduled');
    expect(wrapper.text()).not.toContain('Completed Today');

    // Custom server pagination controls must not exist
    expect(wrapper.text()).not.toContain('1 / 1 (2)');
  });

  it('uses TableSearch and Combobox with bg-white and configures DataTable like employee-list', () => {
    const wrapper = mountPage();

    const search = wrapper.find('[data-testid="table-search"]');
    expect(search.exists()).toBe(true);
    expect(search.attributes('data-bg-class')).toBe('bg-white');

    const combobox = wrapper.find('[data-testid="combobox"]');
    expect(combobox.exists()).toBe(true);
    expect(combobox.attributes('data-bg-class')).toBe('bg-white');

    const dataTable = wrapper.findComponent({ name: 'DataTable' });
    expect(dataTable.exists()).toBe(true);
    expect(dataTable.props('pageSize')).toBe(50);
    expect(dataTable.props('showSelectionCount')).toBe(false);
    expect(dataTable.props('preserveInitialOrder')).toBe(true);
    expect(wrapper.text()).not.toContain('All Organizers');
    expect(wrapper.text()).toContain('Due Status');
  });

  it('renders frequency without badges, pure-color dot badges in last check & next due, and table-primary clipboard icon button', () => {
    const wrapper = mountPage();
    const dataTable = wrapper.findComponent({ name: 'DataTable' });
    const columns = dataTable.props('columns') as any[];

    const freqCol = columns.find((c) => c.id === 'frequency');
    const freqVNode = freqCol.cell({ row: { original: sampleRows[0] } });
    const freqMounted = mount({ render: () => freqVNode });
    expect(freqMounted.text()).toContain('Monthly');
    expect(freqMounted.text()).not.toContain('Asset-Specific');
    expect(freqMounted.text()).not.toContain('From Type');

    // Organizer column is removed, and Asset Number & Location are not truncated
    expect(columns.find((c) => c.accessorKey === 'organizer_name')).toBeUndefined();

    const assetCol = columns.find((c) => c.accessorKey === 'asset_number');
    const assetMounted = mount({ render: () => assetCol.cell({ row: { original: sampleRows[0] } }) });
    expect(assetMounted.find('.truncate').exists()).toBe(false);

    const locCol = columns.find((c) => c.accessorKey === 'location');
    const locMounted = mount({ render: () => locCol.cell({ row: { original: sampleRows[0] } }) });
    expect(locMounted.find('.truncate').exists()).toBe(false);
    expect(locMounted.text()).toBe('Building A - Floor 1');

    const lastCheckCol = columns.find((c) => c.id === 'last_check');
    const lastCheckVNode = lastCheckCol.cell({ row: { original: sampleRows[0] } });
    const lastCheckMounted = mount({ render: () => lastCheckVNode });
    expect(lastCheckMounted.find('.font-medium').text()).toBe('15-11-2026');
    expect(lastCheckMounted.find('.text-xs').text()).toBe('09:00:00');
    const lastDot = lastCheckMounted.find('span.rounded-full');
    expect(lastDot.exists()).toBe(true);
    expect(lastDot.text()).toBe('');
    expect(lastDot.classes()).toContain('border-emerald-500');
    expect(lastDot.classes()).toContain('bg-transparent');
    expect(lastDot.attributes('title')).toBe('OK');
    expect(lastCheckMounted.element.firstElementChild?.classList.contains('rounded-full')).toBe(true);

    const nextDueCol = columns.find((c) => c.id === 'next_due');
    const nextDueVNode = nextDueCol.cell({ row: { original: sampleRows[0] } });
    const nextDueMounted = mount({ render: () => nextDueVNode });
    expect(nextDueMounted.find('.font-medium').text()).toBe('15-12-2026');
    const nextDot = nextDueMounted.find('span.rounded-full');
    expect(nextDot.exists()).toBe(true);
    expect(nextDot.text()).toBe('');
    expect(nextDot.classes()).toContain('bg-rose-500');
    expect(nextDot.attributes('title')).toBe('Overdue');
    expect(nextDueMounted.element.firstElementChild?.classList.contains('rounded-full')).toBe(true);

    const actionsCol = columns.find((c) => c.id === 'actions');
    const actionsVNode = actionsCol.cell({ row: { original: sampleRows[0] } });
    const actionsMounted = mount({ render: () => actionsVNode });
    const btn = actionsMounted.findComponent({ name: 'Button' });
    expect(btn.exists()).toBe(true);
    expect(btn.props('variant')).toBe('table-primary');
    expect(btn.props('size')).toBe('icon-sm');
    expect(actionsMounted.find('span.sr-only').text()).toBe('Preventive Check');
    expect(actionsMounted.find('svg').exists()).toBe(true);
  });

  it('filters rows client-side instantaneously without calling axios.get, and refreshes from server only on modal saved', async () => {
    const wrapper = mountPage();
    const vm = wrapper.vm as any;
    const dataTable = wrapper.findComponent({ name: 'DataTable' });

    expect(dataTable.props('data')).toHaveLength(2);

    vm.search = 'AST-001';
    await wrapper.vm.$nextTick();
    expect(dataTable.props('data')).toHaveLength(1);
    expect(dataTable.props('data')[0].asset_number).toBe('AST-001');
    expect(axios.get).not.toHaveBeenCalled();

    vm.clearFilters();
    await wrapper.vm.$nextTick();
    expect(dataTable.props('data')).toHaveLength(2);

    vm.dueState = 'up_to_date';
    await wrapper.vm.$nextTick();
    expect(dataTable.props('data')).toHaveLength(1);
    expect(dataTable.props('data')[0].asset_number).toBe('AST-002');
    expect(axios.get).not.toHaveBeenCalled();

    (axios.get as any).mockResolvedValueOnce({ data: { rows: [sampleRows[0]] } });
    vm.openRecordModal(sampleRows[0]);
    await flushPromises();
    const modal = wrapper.findComponent({ name: 'PreventiveMaintenanceModal' });
    modal.vm.$emit('saved');
    await flushPromises();

    expect(axios.get).toHaveBeenCalledWith('/smart/preventive-maintenance', {
      params: { per_page: 'all', include_kpis: 0 },
      headers: { Accept: 'application/json' },
    });
  });

  it('disables record button when asset_condition is not bagus or asset_active_status is tidak_aktif', async () => {
    const wrapper = mount(PreventiveMaintenance, {
      props: {
        initialData: {
          rows: [
            { ...sampleRows[0], asset_condition: 'rusak', asset_active_status: 'aktif' },
            { ...sampleRows[1], asset_condition: 'bagus', asset_active_status: 'tidak_aktif' },
          ],
          pagination: { current_page: 1, per_page: 50, total: 2, last_page: 1 },
        },
        filterOptions: { organizers: [], types: [], schedules: [] },
      },
      global: { plugins: [i18n] },
    });

    const vm = wrapper.vm as any;
    const actionsCol = vm.columns.find((c: any) => c.id === 'actions');
    expect(actionsCol).toBeDefined();

    const cellRusak = actionsCol.cell({ row: { original: { ...sampleRows[0], asset_condition: 'rusak', asset_active_status: 'aktif' } } });
    expect(cellRusak.children[0].props.disabled).toBe(true);

    const cellInactive = actionsCol.cell({ row: { original: { ...sampleRows[1], asset_condition: 'bagus', asset_active_status: 'tidak_aktif' } } });
    expect(cellInactive.children[0].props.disabled).toBe(true);

    const cellEligible = actionsCol.cell({ row: { original: { ...sampleRows[0], asset_condition: 'bagus', asset_active_status: 'aktif' } } });
    expect(cellEligible.children[0].props.disabled).toBe(false);
  });
});
