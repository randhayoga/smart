import { describe, expect, it, vi } from 'vitest';
import { ref } from 'vue';
import { mount } from '@vue/test-utils';
import ScanPreventiveMaintenanceTab from '../ScanPreventiveMaintenanceTab.vue';

vi.mock('vue-i18n', async (importOriginal) => {
  const actual = await importOriginal<typeof import('vue-i18n')>();
  return {
    ...actual,
    useI18n: () => ({
      t: (key: string) => key,
      locale: ref('id'),
    }),
  };
});

vi.mock('axios', () => ({
  default: {
    post: vi.fn(),
  },
}));

describe('ScanPreventiveMaintenanceTab', () => {
  it('renders instruction helper and standardized checklist items when configured', () => {
    const wrapper = mount(ScanPreventiveMaintenanceTab, {
      props: {
        asset: {
          id: 10,
          condition: 'bagus',
          preventive_maintenance_schedules_summary: [
            {
              id: 1,
              schedule_id: 1,
              interval_unit: 'day',
              interval_value: 1,
              due_day: null,
              due_month: null,
              instruction: 'Pastikan tegangan DC stabil 24V.',
              reminder_days_before: 0,
              is_active: true,
              last_performed_at: null,
              last_performed_at_formatted: '-',
              last_result: null,
              next_due_at: '2026-12-17T00:00:00Z',
              next_due_at_formatted: '17-12-2026',
              checklist_items: [
                { id: 101, label: 'Voltase (DC 24 V)', is_active: true },
                { id: 102, label: 'AC (220/380)', is_active: true },
              ],
            },
          ],
        },
      },
    });

    expect(wrapper.text()).toContain('Pastikan tegangan DC stabil 24V.');
    expect(wrapper.text()).toContain('Voltase (DC 24 V)');
    expect(wrapper.text()).toContain('AC (220/380)');
  });
});
