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
            template: '<button @click="$emit(\'select\')"><slot /></button>',
          },
          NonConsumableByLocationExportPanel: {
            name: 'NonConsumableByLocationExportPanel',
            template: '<div data-testid="non-consumable-panel"></div>',
          },
          PreventiveMaintenanceExportPanel: {
            name: 'PreventiveMaintenanceExportPanel',
            template: '<div data-testid="pm-panel"></div>',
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

  it('starts with unselected template, shows filters placeholder, and hides document preview', () => {
    const wrapper = mountPage('en');

    expect(wrapper.get('[data-testid="template-dropdown-trigger"]').text()).toContain('Select export template...');
    expect(wrapper.get('[data-testid="filters-placeholder-card"]').text()).toContain(
      'Select an export template above to configure filters'
    );
    expect(wrapper.find('[data-testid="preview-placeholder-card"]').exists()).toBe(false);
    expect(wrapper.text()).not.toContain('Document Preview');
    expect(wrapper.find('[data-testid="non-consumable-panel"]').exists()).toBe(false);
  });

  it('renders default placeholder reset item and mounts/unmounts panel on selection', async () => {
    const wrapper = mountPage('en');
    const resetItem = wrapper.get('[data-testid="template-dropdown-reset"]');
    const items = wrapper.findAll('[data-testid="template-dropdown-item"]');

    expect(resetItem.text()).toBe('Select export template...');
    expect(items).toHaveLength(2);
    expect(items[0].text()).toBe('Non-Consumable Assets by Location');
    expect(items[1].text()).toBe('Preventive Maintenance');

    await items[0].trigger('click');

    expect(wrapper.find('[data-testid="filters-placeholder-card"]').exists()).toBe(false);
    expect(wrapper.find('[data-testid="preview-placeholder-card"]').exists()).toBe(false);
    expect(wrapper.find('[data-testid="non-consumable-panel"]').exists()).toBe(true);

    await items[1].trigger('click');
    expect(wrapper.find('[data-testid="non-consumable-panel"]').exists()).toBe(false);
    expect(wrapper.find('[data-testid="pm-panel"]').exists()).toBe(true);

    await resetItem.trigger('click');

    expect(wrapper.get('[data-testid="template-dropdown-trigger"]').text()).toContain('Select export template...');
    expect(wrapper.find('[data-testid="filters-placeholder-card"]').exists()).toBe(true);
    expect(wrapper.find('[data-testid="non-consumable-panel"]').exists()).toBe(false);
    expect(wrapper.find('[data-testid="pm-panel"]').exists()).toBe(false);
  });
});
