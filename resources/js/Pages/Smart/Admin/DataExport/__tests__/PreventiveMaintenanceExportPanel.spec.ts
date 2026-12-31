import { describe, it, expect, vi, beforeEach } from 'vitest';
import { mount, flushPromises } from '@vue/test-utils';
import { createI18n } from 'vue-i18n';
import axios from 'axios';
import en from '@/locales/en';
import id from '@/locales/id';
import PreventiveMaintenanceExportPanel from '../Variants/PreventiveMaintenanceExportPanel.vue';
import type { PmTypeIntervalOption } from '../DataExport.vue';

vi.mock('axios', () => ({
  default: {
    get: vi.fn(),
  },
}));

vi.mock('vue-sonner', () => ({
  toast: {
    success: vi.fn(),
    error: vi.fn(),
  },
}));

const createTestI18n = (locale: 'en' | 'id' = 'en') =>
  createI18n({
    legacy: false,
    locale,
    messages: { en, id },
  });

const typeIntervals: PmTypeIntervalOption[] = [
  {
    id: 1,
    name: 'Electronic — AC Split',
    type_name: 'AC Split',
    category_name: 'Electronic',
    label: 'Electronic — AC Split',
    intervals: [
      { value: 3, unit: 'day', key: '3:day', mode: 'daily' },
      { value: 1, unit: 'month', key: '1:month', mode: 'monthly' },
    ],
  },
  {
    id: 2,
    name: 'Electronic — Genset',
    type_name: 'Genset',
    category_name: 'Electronic',
    label: 'Electronic — Genset',
    intervals: [{ value: 24, unit: 'month', key: '24:month', mode: 'yearly' }],
  },
];

describe('PreventiveMaintenanceExportPanel.vue', () => {
  beforeEach(() => {
    vi.clearAllMocks();
  });

  const mountPanel = (locale: 'en' | 'id' = 'en', items = typeIntervals) =>
    mount(PreventiveMaintenanceExportPanel, {
      props: { typeIntervals: items },
      global: {
        plugins: [createTestI18n(locale)],
        stubs: {
          Combobox: {
            name: 'Combobox',
            props: ['modelValue', 'options', 'placeholder'],
            emits: ['update:modelValue'],
            template: '<div data-testid="type-combobox">{{ placeholder }}</div>',
          },
          DropdownMenu: { template: '<div><slot /></div>' },
          DropdownMenuTrigger: { template: '<div><slot /></div>' },
          DropdownMenuContent: { template: '<div><slot /></div>' },
          DropdownMenuItem: {
            emits: ['select'],
            template: '<button @click="$emit(\'select\')"><slot /></button>',
          },
          ResetFilterButton: {
            template: '<button data-testid="reset-btn" @click="$emit(\'click\')">Reset</button>',
          },
        },
      },
    });

  it('starts with downloads disabled, shows only current and previous year, and hides document preview', () => {
    const wrapper = mountPanel('en');
    const currentYear = new Date().getFullYear();

    expect(wrapper.get('[data-testid="download-excel-btn"]').attributes('disabled')).toBeDefined();
    expect(wrapper.get('[data-testid="download-pdf-btn"]').attributes('disabled')).toBeDefined();
    expect(wrapper.get('[data-testid="required-marker"]').text()).toBe('*Required');
    expect(wrapper.find('[data-testid="month-filter-wrap"]').exists()).toBe(false);

    const years = wrapper.findAll('[data-testid="year-dropdown-item"]').map((el) => el.text());
    expect(years).toEqual([String(currentYear), String(currentYear - 1)]);
  });

  it('shows month filter for daily/weekly intervals and hides it for monthly intervals', async () => {
    const wrapper = mountPanel('en');
    const combobox = wrapper.findComponent({ name: 'Combobox' });

    await combobox.vm.$emit('update:modelValue', 1);
    await flushPromises();

    const intervalItems = wrapper.findAll('[data-testid="interval-dropdown-item"]');
    expect(intervalItems.map((el) => el.text())).toEqual(['Every 3 Day(s)', 'Every 1 Month(s)']);

    // Select 3:day -> month filter appears & download enables
    await intervalItems[0].trigger('click');
    await flushPromises();
    expect(wrapper.find('[data-testid="month-filter-wrap"]').exists()).toBe(true);
    expect(wrapper.get('[data-testid="download-excel-btn"]').attributes('disabled')).toBeUndefined();

    // Switch to 1:month -> month filter hides
    await intervalItems[1].trigger('click');
    await flushPromises();
    expect(wrapper.find('[data-testid="month-filter-wrap"]').exists()).toBe(false);
  });

  it('auto-selects single interval and displays multi-year span for >12 month intervals', async () => {
    const wrapper = mountPanel('id');
    const currentYear = new Date().getFullYear();
    const combobox = wrapper.findComponent({ name: 'Combobox' });

    await combobox.vm.$emit('update:modelValue', 2);
    await flushPromises();

    expect(wrapper.get('[data-testid="interval-dropdown-trigger"]').text()).toContain('Setiap 24 Bulan');
    expect(wrapper.get('[data-testid="year-dropdown-trigger"]').text()).toContain(`${currentYear}–${currentYear + 1}`);
    expect(wrapper.get('[data-testid="download-pdf-btn"]').attributes('disabled')).toBeUndefined();
  });

  it('triggers download endpoint with exact filter params for xlsx and pdf', async () => {
    const createObjectUrl = vi.fn(() => 'blob:mock');
    const revokeObjectUrl = vi.fn();
    window.URL.createObjectURL = createObjectUrl;
    window.URL.revokeObjectURL = revokeObjectUrl;

    (axios.get as any).mockResolvedValue({
      data: new Blob(['mock']),
      headers: { 'content-disposition': 'attachment; filename="checklist_maintenance.xlsx"' },
    });

    const wrapper = mountPanel('en');
    const currentYear = new Date().getFullYear();
    const currentMonth = new Date().getMonth() + 1;

    await wrapper.findComponent({ name: 'Combobox' }).vm.$emit('update:modelValue', 1);
    await flushPromises();
    await wrapper.findAll('[data-testid="interval-dropdown-item"]')[0].trigger('click');
    await flushPromises();

    await wrapper.get('[data-testid="download-excel-btn"]').trigger('click');
    await flushPromises();

    expect(axios.get).toHaveBeenCalledWith(
      '/smart/data-export/preventive-maintenance/download',
      expect.objectContaining({
        params: {
          type_id: 1,
          interval_value: 3,
          interval_unit: 'day',
          year: currentYear,
          month: currentMonth,
          format: 'xlsx',
        },
        responseType: 'blob',
      })
    );
  });

  it('caps month options to current month for current year and restores all 12 months for previous year', async () => {
    vi.useFakeTimers();
    vi.setSystemTime(new Date(2026, 6, 15, 10, 0, 0)); // July 15, 2026

    try {
      const wrapper = mountPanel('en');
      await wrapper.findComponent({ name: 'Combobox' }).vm.$emit('update:modelValue', 1);
      await flushPromises();
      await wrapper.findAll('[data-testid="interval-dropdown-item"]')[0].trigger('click');
      await flushPromises();

      // Current year (2026): only Jan..Jul (7 months)
      expect(wrapper.findAll('[data-testid="month-dropdown-item"]')).toHaveLength(7);

      // Switch to previous year (2025): all 12 months available
      await wrapper.findAll('[data-testid="year-dropdown-item"]')[1].trigger('click');
      await flushPromises();
      expect(wrapper.findAll('[data-testid="month-dropdown-item"]')).toHaveLength(12);

      // Pick December 2025, then switch back to 2026 -> auto-clamps to July
      await wrapper.findAll('[data-testid="month-dropdown-item"]')[11].trigger('click');
      await flushPromises();
      expect(wrapper.get('[data-testid="month-dropdown-trigger"]').text()).toContain('December');

      await wrapper.findAll('[data-testid="year-dropdown-item"]')[0].trigger('click');
      await flushPromises();
      expect(wrapper.get('[data-testid="month-dropdown-trigger"]').text()).toContain('July');
    } finally {
      vi.useRealTimers();
    }
  });
});
