import { describe, it, expect } from 'vitest';
import { mount } from '@vue/test-utils';
import { createI18n } from 'vue-i18n';
import en from '@/locales/en';
import id from '@/locales/id';
import DataExport from '../DataExport.vue';

const createTestI18n = (locale: 'en' | 'id' = 'en') =>
  createI18n({
    legacy: false,
    locale,
    messages: { en, id },
  });

const locations = [
  { id: 10, name: 'Graha RE 1, Lantai 2, Ruang Server', short_name: 'Ruang Server', full_name: 'Graha RE 1, Lantai 2, Ruang Server' },
];

const organizers = [
  { id: 1, name: 'ICT' },
  { id: 2, name: 'CFS' },
];

describe('DataExport.vue', () => {
  const mountPage = (locale: 'en' | 'id' = 'en') =>
    mount(DataExport, {
      props: { terminal_locations: locations, organizers },
      global: {
        plugins: [createTestI18n(locale)],
        stubs: {
          AppLayout: { template: '<div><slot /></div>' },
          DropdownMenu: { template: '<div><slot /></div>' },
          DropdownMenuTrigger: { template: '<div><slot /></div>' },
          DropdownMenuContent: { template: '<div><slot /></div>' },
          DropdownMenuItem: {
            emits: ['select'],
            template: '<button data-testid="dropdown-item" @click="$emit(\'select\')"><slot /></button>',
          },
          NonConsumableByLocationExportPanel: {
            name: 'NonConsumableByLocationExportPanel',
            template: '<div data-testid="non-consumable-panel"></div>',
          },
        },
      },
    });

  it('renders plain page title without icon or description subtitle', () => {
    const wrapper = mountPage('en');
    const heading = wrapper.get('h1');

    expect(heading.text()).toBe('Data Export');
    expect(heading.find('svg').exists()).toBe(false);
    expect(wrapper.find('p').exists()).toBe(false);
  });

  it('starts with unselected template and renders placeholder cards 2 and 3', () => {
    const wrapper = mountPage('en');

    expect(wrapper.get('[data-testid="template-dropdown-trigger"]').text()).toContain('Select export template...');
    expect(wrapper.get('[data-testid="filters-placeholder-card"]').text()).toContain(
      'Select an export template above to configure filters'
    );
    expect(wrapper.get('[data-testid="preview-placeholder-card"]').text()).toContain(
      'Select an export template and configure filters above to preview'
    );
    expect(wrapper.find('[data-testid="non-consumable-panel"]').exists()).toBe(false);
  });

  it('renders template dropdown item title only and mounts panel on selection', async () => {
    const wrapper = mountPage('en');
    const items = wrapper.findAll('[data-testid="template-dropdown-item"]');

    expect(items).toHaveLength(1);
    expect(items[0].text()).toBe('Non-Consumable Assets by Location');

    await items[0].trigger('click');

    expect(wrapper.find('[data-testid="filters-placeholder-card"]').exists()).toBe(false);
    expect(wrapper.find('[data-testid="preview-placeholder-card"]').exists()).toBe(false);
    expect(wrapper.find('[data-testid="non-consumable-panel"]').exists()).toBe(true);
  });
});
