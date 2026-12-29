import { describe, expect, it, vi, beforeEach } from 'vitest';
import { ref } from 'vue';
import { mount, flushPromises } from '@vue/test-utils';
import axios from 'axios';
import { toast } from 'vue-sonner';
import PreventiveMaintenanceScheduleManager from '../PreventiveMaintenanceScheduleManager.vue';

vi.mock('vue-i18n', async (importOriginal) => {
  const actual = await importOriginal<typeof import('vue-i18n')>();
  return {
    ...actual,
    useI18n: () => ({
      t: (key: string, params?: Record<string, any>) =>
        params ? `${key}:${Object.values(params).join(',')}` : key,
      locale: ref('id'),
    }),
  };
});

vi.mock('@inertiajs/vue3', () => ({
  router: {
    reload: vi.fn(),
  },
}));

vi.mock('vue-sonner', () => ({
  toast: {
    success: vi.fn(),
    error: vi.fn(),
  },
}));

vi.mock('axios', () => ({
  default: {
    get: vi.fn().mockResolvedValue({ data: { templates: [], checklist_labels: [] } }),
    post: vi.fn(),
    patch: vi.fn(),
    delete: vi.fn(),
  },
}));

describe('PreventiveMaintenanceScheduleManager', () => {
  beforeEach(() => {
    vi.clearAllMocks();
  });

  it('renders two-column split layout with fixed scrollable list and always-open form in asset scope', () => {
    const wrapper = mount(PreventiveMaintenanceScheduleManager, {
      props: {
        scope: 'asset',
        targetId: 42,
        inheritedSchedules: [
          {
            id: 1,
            type_id: 5,
            interval_value: 1,
            interval_unit: 'month',
            due_day: 15,
            due_month: null,
            instruction: 'Pembersihan standar bulanan.',
            reminder_days_before: 3,
            is_active: true,
          },
        ],
        schedules: [
          {
            id: 2,
            asset_id: 42,
            interval_value: 1,
            interval_unit: 'week',
            due_day: null,
            due_month: null,
            instruction: 'Pengecekan beban mingguan.',
            reminder_days_before: 1,
            is_active: true,
          },
        ],
      },
    });

    expect(wrapper.text()).not.toContain('masterData.preventiveMaintenance.assetSectionSubtitle');
    expect(wrapper.find('.lg\\:grid-cols-2').exists()).toBe(true);
    expect(wrapper.find('.lg\\:h-\\[470px\\]').exists()).toBe(true);
    expect(wrapper.text()).toContain('masterData.preventiveMaintenance.scopeTypeBadge');
    expect(wrapper.text()).toContain('masterData.preventiveMaintenance.scopeAssetBadge');
    expect(wrapper.text()).toContain('Bulanan (Tgl 15)');
    expect(wrapper.text()).toContain('Mingguan');
    expect(wrapper.text()).toContain('Pembersihan standar bulanan.');
    expect(wrapper.text()).toContain('Pengecekan beban mingguan.');
    expect(wrapper.text()).toContain('masterData.preventiveMaintenance.cardReminder');
    expect(wrapper.text()).toContain('masterData.preventiveMaintenance.cardInstruction');
    // Save button is visible immediately without clicking Add Schedule first
    expect(wrapper.findAll('button').some((b) => b.text().includes('common.save'))).toBe(true);
  });

  it('prevents duplicate inherited frequency and posts distinct asset schedules in always-open asset form', async () => {
    const mockedPost = vi.mocked(axios.post);
    mockedPost.mockResolvedValueOnce({
      data: {
        schedule: {
          id: 99,
          asset_id: 42,
          interval_value: 3,
          interval_unit: 'month',
          due_day: 15,
          due_month: 2,
          instruction: 'Kalibrasi triwulanan',
          reminder_days_before: 1,
          is_active: true,
          checklist_items: [],
        },
      },
    });

    const wrapper = mount(PreventiveMaintenanceScheduleManager, {
      props: {
        scope: 'asset',
        targetId: 42,
        inheritedSchedules: [
          {
            id: 1,
            type_id: 5,
            interval_value: 1,
            interval_unit: 'month',
            due_day: 15,
            due_month: null,
            instruction: null,
            reminder_days_before: 3,
            is_active: true,
          },
        ],
        schedules: [],
      },
    });

    // Always-open right form card has warning border and Save button immediately
    expect(wrapper.html()).toContain('border-amber-500/50');
    expect(wrapper.html()).toContain('focus:border-amber-500');
    expect(wrapper.html()).not.toContain('focus:border-primary');

    const saveBtn = wrapper.findAll('button').find((b) => b.text().includes('common.save'));
    expect(saveBtn).toBeDefined();
    expect(saveBtn!.classes()).toContain('bg-amber-500');
    await saveBtn!.trigger('click');

    expect(mockedPost).not.toHaveBeenCalled();
    expect(wrapper.text()).toContain('masterData.preventiveMaintenance.duplicateTypeFrequency');

    const numberInputs = wrapper.findAll('input[data-slot="input"]');
    await numberInputs[0].setValue('3');
    await numberInputs[0].trigger('blur');
    await saveBtn!.trigger('click');
    await flushPromises();

    expect(mockedPost).toHaveBeenCalledTimes(1);
    expect(mockedPost).toHaveBeenCalledWith(
      '/smart/stock-management/assets/42/preventive-maintenance-schedules',
      expect.objectContaining({
        interval_unit: 'month',
        interval_value: 3,
        reminder_days_before: 1,
      })
    );
    expect(wrapper.emitted('updated')).toHaveLength(1);
  });

  it('uses toggle form and warning Add Schedule button in type scope, and localizes schedule_has_history deletion error', async () => {
    const mockedDelete = vi.mocked(axios.delete);
    mockedDelete.mockRejectedValueOnce({
      response: {
        status: 422,
        data: {
          error_code: 'schedule_has_history',
          message: 'Backend message',
        },
      },
    });

    const wrapper = mount(PreventiveMaintenanceScheduleManager, {
      props: {
        scope: 'type',
        targetId: 7,
        schedules: [
          {
            id: 55,
            type_id: 7,
            interval_value: 1,
            interval_unit: 'day',
            due_day: null,
            due_month: null,
            instruction: null,
            reminder_days_before: 1,
            is_active: true,
          },
        ],
      },
    });

    expect(wrapper.find('h4').classes()).toContain('text-base');
    expect(wrapper.text()).not.toContain('masterData.preventiveMaintenance.sectionSubtitle');

    const addBtn = wrapper.findAll('button').find((b) => b.text().includes('addSchedule'));
    expect(addBtn?.classes()).toContain('bg-amber-500');

    const deleteBtn = wrapper.findAll('button').find((b) => b.classes().includes('text-destructive'));
    expect(deleteBtn).toBeDefined();
    await deleteBtn!.trigger('click');
    await flushPromises();

    expect(mockedDelete).toHaveBeenCalledWith('/smart/master/preventive-maintenance-schedules/55');
    expect(vi.mocked(toast.error)).toHaveBeenCalledWith('masterData.preventiveMaintenance.cannotDeleteWithHistory');
  });

  it('lazily fetches sibling schedule templates and checklist autocomplete suggestions in asset scope', async () => {
    const mockedGet = vi.mocked(axios.get);
    mockedGet.mockResolvedValueOnce({
      data: {
        templates: [
          {
            signature: 'sig-1',
            interval_value: 2,
            interval_unit: 'week',
            due_day: null,
            due_month: null,
            reminder_days_before: 2,
            instruction: 'Cek Suhu Ruang Server',
            checklist_items: ['Cek Suhu', 'Cek Pipa'],
            asset_count: 3,
          },
        ],
        checklist_labels: ['Cek Suhu', 'Cek Pipa', 'Filter Udara'],
      },
    });

    const wrapper = mount(PreventiveMaintenanceScheduleManager, {
      props: {
        scope: 'asset',
        targetId: 42,
        schedules: [],
        inheritedSchedules: [],
      },
    });

    await flushPromises();

    expect(mockedGet).toHaveBeenCalledWith(
      '/smart/stock-management/assets/42/preventive-maintenance-schedules/suggestions',
      expect.any(Object)
    );
    expect(wrapper.find('[data-testid="copy-schedule-trigger"]').exists()).toBe(true);
    const options = wrapper.findAll('datalist option').map((o) => o.attributes('value'));
    expect(options).toEqual(['Cek Suhu', 'Cek Pipa', 'Filter Udara']);
  });
});
