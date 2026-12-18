import { describe, expect, it, vi, beforeEach } from 'vitest';
import { mount } from '@vue/test-utils';
import { i18n, setI18nLanguage } from '@/locales';
import ScanPreventiveMaintenanceTab from '../ScanPreventiveMaintenanceTab.vue';

vi.mock('axios', () => ({
  default: {
    post: vi.fn(),
  },
}));

describe('ScanPreventiveMaintenanceTab', () => {
  beforeEach(() => {
    setI18nLanguage('en');
  });

  const baseSchedule = {
    id: 1,
    schedule_id: 1,
    is_asset_specific: true,
    interval_unit: 'day',
    interval_value: 1,
    due_day: null,
    due_month: null,
    instruction: 'Pastikan tegangan DC stabil 24V.',
    reminder_days_before: 0,
    is_active: true,
    last_performed_at: '2026-12-10T00:00:00Z',
    last_performed_at_formatted: '10-12-2026',
    last_result: 'ok',
    next_due_at: '2026-12-17T00:00:00Z',
    next_due_at_formatted: '17-12-2026',
    due_state: 'overdue',
    checklist_items: [
      { id: 101, label: 'Voltase (DC 24 V)', is_active: true },
      { id: 102, label: 'AC (220/380)', is_active: true },
    ],
  };

  it('renders instruction helper and standardized checklist items when configured', () => {
    const wrapper = mount(ScanPreventiveMaintenanceTab, {
      props: {
        asset: {
          id: 10,
          condition: 'bagus',
          preventive_maintenance_schedules_summary: [baseSchedule],
        },
      },
      global: { plugins: [i18n] },
    });

    expect(wrapper.text()).toContain('Pastikan tegangan DC stabil 24V.');
    expect(wrapper.text()).toContain('Voltase (DC 24 V)');
    expect(wrapper.text()).toContain('AC (220/380)');
  });

  it('renders Primary Information card styling, inline result/due badges without scope badge, single-column form, green camera button, *Required, and footer actions outside card', () => {
    const wrapper = mount(ScanPreventiveMaintenanceTab, {
      props: {
        asset: {
          id: 10,
          condition: 'bagus',
          preventive_maintenance_schedules_summary: [baseSchedule],
        },
      },
      global: { plugins: [i18n] },
    });

    // Card 1 matches Primary Information header style
    const header = wrapper.find('.border-b.border-border.bg-muted\\/20 h3');
    expect(header.exists()).toBe(true);
    expect(header.classes()).toContain('text-xs');
    expect(header.classes()).toContain('font-bold');
    expect(header.classes()).toContain('uppercase');

    // No From Type / Asset-Specific badges
    expect(wrapper.text()).not.toContain('Asset-Specific');
    expect(wrapper.text()).not.toContain('From Type');

    // Frequency uses 14px medium, details use 12px (text-xs)
    const freqLabel = wrapper.find('p.text-sm.font-medium');
    expect(freqLabel.exists()).toBe(true);
    expect(freqLabel.text()).toBe('Daily');

    const detailRows = wrapper.findAll('.flex.items-center.gap-1\\.5.text-xs');
    expect(detailRows).toHaveLength(2);
    expect(detailRows[0].text()).toContain('Last Check:');
    expect(detailRows[0].text()).toContain('OK');
    expect(detailRows[0].text()).toContain('10-12-2026');
    expect(detailRows[0].text().indexOf('OK')).toBeGreaterThan(detailRows[0].text().indexOf('Last Check:'));
    expect(detailRows[0].text().indexOf('OK')).toBeLessThan(detailRows[0].text().indexOf('10-12-2026'));

    expect(detailRows[1].text()).toContain('Next Due:');
    expect(detailRows[1].text()).toContain('Overdue');
    expect(detailRows[1].text()).toContain('17-12-2026');
    expect(detailRows[1].text().indexOf('Overdue')).toBeGreaterThan(detailRows[1].text().indexOf('Next Due:'));
    expect(detailRows[1].text().indexOf('Overdue')).toBeLessThan(detailRows[1].text().indexOf('17-12-2026'));

    // Single-column form (no md:grid-cols-2)
    const form = wrapper.find('form');
    expect(form.find('.md\\:grid-cols-2').exists()).toBe(false);

    // Green camera button
    const cameraBtn = form.findAll('button').find((b) => b.text().includes('Take Photo'));
    expect(cameraBtn).toBeDefined();
    expect(cameraBtn!.classes()).toContain('bg-emerald-600');

    // *Required and Cancel / Save Preventive outside the form card
    const formCard = form.find('.bg-card.rounded-2xl');
    expect(formCard.exists()).toBe(true);
    expect(formCard.text()).not.toContain('*Required');
    expect(formCard.text()).not.toContain('Save Preventive');
    expect(form.text()).toContain('*Required');

    const footerActions = form.find('.border-t.border-border');
    expect(footerActions.exists()).toBe(true);
    expect(footerActions.text()).toContain('Cancel');
    expect(footerActions.text()).toContain('Save Preventive');

    // Indonesian localization check
    setI18nLanguage('id');
    return wrapper.vm.$nextTick().then(() => {
      expect(footerActions.text()).toContain('Simpan Preventif');
      expect(form.text()).toContain('*Wajib diisi');
    });
  });

  it('omits result badge on Last Check when last_result is null', () => {
    const wrapper = mount(ScanPreventiveMaintenanceTab, {
      props: {
        asset: {
          id: 10,
          condition: 'bagus',
          preventive_maintenance_schedules_summary: [
            {
              ...baseSchedule,
              last_performed_at: null,
              last_performed_at_formatted: '-',
              last_result: null,
            },
          ],
        },
      },
      global: { plugins: [i18n] },
    });

    const detailRows = wrapper.findAll('.flex.items-center.gap-1\\.5.text-xs');
    expect(detailRows[0].findAll('span').map((s) => s.text())).toEqual(['Last Check:', '-']);
    expect(detailRows[0].find('.rounded-full').exists()).toBe(false);
    expect(detailRows[1].find('.rounded-full').text()).toBe('Overdue');
  });

  it('previews the selected attachment when clicking the filename hyperlink', async () => {
    const createObjectURLSpy = vi.spyOn(URL, 'createObjectURL').mockReturnValue('blob:mock-pm-url');
    const openSpy = vi.spyOn(window, 'open').mockImplementation(() => null);

    try {
      const wrapper = mount(ScanPreventiveMaintenanceTab, {
        props: {
          asset: {
            id: 10,
            condition: 'bagus',
            preventive_maintenance_schedules_summary: [baseSchedule],
          },
        },
        global: { plugins: [i18n] },
      });

      const vm = wrapper.vm as any;
      const file = new File(['img'], 'snapped-photo.jpg', { type: 'image/jpeg' });
      vm.setAttachmentFile(file);
      await wrapper.vm.$nextTick();

      const filePreview = wrapper.findAll('div.truncate').find((d) => d.text().trim() === 'snapped-photo.jpg');
      expect(filePreview).toBeDefined();
      expect(filePreview!.classes()).toContain('underline');
      expect(filePreview!.classes()).toContain('cursor-pointer');

      await filePreview!.trigger('click');
      expect(createObjectURLSpy).toHaveBeenCalledWith(file);
      expect(openSpy).toHaveBeenCalledWith('blob:mock-pm-url', '_blank');
    } finally {
      createObjectURLSpy.mockRestore();
      openSpy.mockRestore();
    }
  });
});
