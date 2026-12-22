import { describe, it, expect, vi, beforeEach } from 'vitest';
import { mount, flushPromises } from '@vue/test-utils';
import { createI18n } from 'vue-i18n';
import axios from 'axios';
import en from '@/locales/en';
import id from '@/locales/id';
import NonConsumableByLocationExportPanel from '../Variants/NonConsumableByLocationExportPanel.vue';

vi.mock('axios', () => ({
  default: {
    get: vi.fn(),
    isCancel: vi.fn(() => false),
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

const locations = [
  { id: 10, name: 'Graha RE 1, Lantai 2, Ruang Server', short_name: 'Ruang Server', full_name: 'Graha RE 1, Lantai 2, Ruang Server' },
  { id: 11, name: 'Graha RE 1, Lantai 2, Ruang Arsip', short_name: 'Ruang Arsip', full_name: 'Graha RE 1, Lantai 2, Ruang Arsip' },
];

const organizers = [
  { id: 1, name: 'ICT' },
  { id: 2, name: 'CFS' },
];

describe('NonConsumableByLocationExportPanel', () => {
  beforeEach(() => {
    vi.clearAllMocks();
  });

  const mountPanel = (locale: 'en' | 'id' = 'en') =>
    mount(NonConsumableByLocationExportPanel, {
      props: { locations, organizers },
      global: {
        plugins: [createTestI18n(locale)],
        stubs: {
          Combobox: {
            name: 'Combobox',
            props: ['modelValue', 'options', 'placeholder', 'widthClass'],
            emits: ['update:modelValue'],
            template: '<div data-testid="location-combobox">{{ placeholder }}</div>',
          },
          DropdownMenu: { template: '<div><slot /></div>' },
          DropdownMenuTrigger: { template: '<div><slot /></div>' },
          DropdownMenuContent: { template: '<div><slot /></div>' },
          DropdownMenuItem: {
            emits: ['select'],
            template: '<button data-testid="organizer-dropdown-item" @click="$emit(\'select\')"><slot /></button>',
          },
          DataTable: {
            name: 'DataTable',
            props: ['data', 'columns', 'loading'],
            template: '<div data-testid="preview-datatable"><span v-for="row in data" :key="row.no">{{ row.number }}</span></div>',
          },
          ResetFilterButton: {
            template: '<button data-testid="reset-btn" @click="$emit(\'click\')">Reset</button>',
          },
        },
      },
    });

  it('uses updated EN/ID copy, omits organizer-note sentence, and removes preview prompt description', () => {
    const enWrapper = mountPanel('en');
    expect(enWrapper.get('[data-testid="location-combobox"]').text()).toBe('Select room');
    expect(enWrapper.get('[data-testid="required-marker"]').text()).toBe('*Required');
    expect(enWrapper.get('[data-testid="filters-card"]').text()).toContain('Location*');
    expect(enWrapper.get('[data-testid="filters-card"]').text()).toContain('Only active (Aktif) non-consumable assets are included.');
    expect(enWrapper.get('[data-testid="filters-card"]').text()).not.toContain('Optional organizer filter is not displayed');
    expect(enWrapper.get('[data-testid="preview-empty-prompt"]').text()).toBe('Select a room to export and preview');
    expect(enWrapper.get('[data-testid="preview-card"]').text()).not.toContain('Choose a terminal location above');

    const idWrapper = mountPanel('id');
    expect(idWrapper.get('[data-testid="location-combobox"]').text()).toBe('Pilih ruangan');
    expect(idWrapper.get('[data-testid="required-marker"]').text()).toBe('*Wajib diisi');
    expect(idWrapper.get('[data-testid="filters-card"]').text()).not.toContain('Filter penyelenggara opsional tidak ditampilkan');
    expect(idWrapper.get('[data-testid="preview-empty-prompt"]').text()).toBe('Pilih ruangan untuk melakukan ekspor dan melihat pratinjau');
  });

  it('renders All Organizers only once in organizer dropdown and disables downloads initially', () => {
    const wrapper = mountPanel('en');
    const vm = wrapper.vm as any;
    const organizerItems = wrapper.findAll('[data-testid="organizer-dropdown-item"]').map((w) => w.text());

    expect(organizerItems).toEqual(['All Organizers', 'ICT', 'CFS']);
    expect(vm.locationId).toBeNull();
    expect(vm.organizerId).toBe('');
    expect(wrapper.get('[data-testid="download-excel-btn"]').attributes('disabled')).toBeDefined();
    expect(wrapper.get('[data-testid="download-pdf-btn"]').attributes('disabled')).toBeDefined();
  });

  it('fetches preview on room selection, renders active-assets badge inside Card 3, and enables downloads', async () => {
    (axios.get as any).mockResolvedValueOnce({
      data: {
        header: {
          title: 'DAFTAR ASSET & INVENTARIS PT REKAYASA ENGINEERING',
          subtitle_room: 'Ruang Server',
          subtitle_location: 'Graha RE 1 - Lantai 2',
          subtitle_period: 'Periode Januari 2026 s.d. Desember 2026',
          lowest_location_name: 'Ruang Server',
          location_full_name: 'Graha RE 1, Lantai 2, Ruang Server',
        },
        total_count: 1,
        preview_rows: [
          {
            no: 1,
            number: 'AST-0001',
            name: 'ThinkPad T14',
            brand: 'Lenovo',
            category: 'Computer: Laptop',
            location: 'Ruang Server',
            status: 'Aktif',
          },
        ],
        truncated: false,
      },
    });

    const wrapper = mountPanel('en');
    const combobox = wrapper.findComponent({ name: 'Combobox' });
    await combobox.vm.$emit('update:modelValue', 10);
    await flushPromises();

    expect(axios.get).toHaveBeenCalledWith(
      '/smart/data-export/non-consumables-by-location/preview',
      expect.objectContaining({
        params: { location_id: 10 },
      })
    );

    expect(wrapper.get('[data-testid="filters-card"]').find('[data-testid="active-assets-badge"]').exists()).toBe(false);
    expect(wrapper.get('[data-testid="preview-card"]').get('[data-testid="active-assets-badge"]').text()).toBe('1 active assets');
    expect(wrapper.get('[data-testid="preview-datatable"]').text()).toContain('AST-0001');
    expect(wrapper.get('[data-testid="download-excel-btn"]').attributes('disabled')).toBeUndefined();
    expect(wrapper.get('[data-testid="download-pdf-btn"]').attributes('disabled')).toBeUndefined();
  });

  it('includes organizer_id in preview query when optional organizer dropdown item is selected', async () => {
    (axios.get as any).mockResolvedValue({
      data: {
        header: {
          title: 'DAFTAR ASSET & INVENTARIS PT REKAYASA ENGINEERING',
          subtitle_room: 'Ruang Server',
          subtitle_location: 'Graha RE 1 - Lantai 2',
          subtitle_period: 'Periode Januari 2026 s.d. Desember 2026',
          lowest_location_name: 'Ruang Server',
          location_full_name: 'Graha RE 1, Lantai 2, Ruang Server',
        },
        total_count: 0,
        preview_rows: [],
        truncated: false,
      },
    });

    const wrapper = mountPanel('en');
    const combobox = wrapper.findComponent({ name: 'Combobox' });
    await combobox.vm.$emit('update:modelValue', 10);
    await flushPromises();

    const organizerItems = wrapper.findAll('[data-testid="organizer-dropdown-item"]');
    await organizerItems[1].trigger('click'); // ICT
    await flushPromises();

    expect(axios.get).toHaveBeenLastCalledWith(
      '/smart/data-export/non-consumables-by-location/preview',
      expect.objectContaining({
        params: { location_id: 10, organizer_id: 1 },
      })
    );
    expect(wrapper.get('[data-testid="download-excel-btn"]').attributes('disabled')).toBeDefined();
  });
});
