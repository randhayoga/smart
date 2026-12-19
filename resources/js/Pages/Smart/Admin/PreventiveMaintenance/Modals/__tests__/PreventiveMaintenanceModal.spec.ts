import { describe, it, expect, vi, beforeEach } from 'vitest';
import { mount, flushPromises } from '@vue/test-utils';
import axios from 'axios';
import { i18n, setI18nLanguage } from '@/locales';
import PreventiveMaintenanceModal from '../PreventiveMaintenanceModal.vue';
import AssetLifecycleTab from '@/Pages/Smart/MultiRoles/Tabs/AssetLifecycleTab.vue';
import CorrectiveMaintenanceTab from '@/Pages/Smart/Admin/StockManagement/Modals/CorrectiveMaintenanceTab.vue';

vi.mock('axios', () => ({
  default: {
    get: vi.fn(),
    post: vi.fn(),
  },
}));

vi.mock('@/Components/DataTable.vue', () => ({
  default: {
    name: 'DataTable',
    props: ['columns', 'data', 'pageSize', 'showSelectionCount', 'defaultSorting', 'cellClass'],
    template: '<div data-testid="data-table"></div>',
  },
}));

vi.mock('@/Components/TableSearch.vue', () => ({
  default: {
    name: 'TableSearch',
    props: ['modelValue', 'placeholder', 'bgClass'],
    template: '<input data-testid="table-search" :value="modelValue" />',
  },
}));

const sampleAsset = {
  id: 101,
  asset_id: 101,
  asset_number: 'AST-001',
  number: 'AST-001',
  category_name: 'Electronic',
  type_name: 'PDGR',
  brand_name: 'Siemens',
  model_name: 'PDGR Pro',
  specification: '24V DC',
  asset_status: 'tersedia',
  asset_active_status: 'aktif',
  condition: 'bagus',
  organizer_name: 'CFS',
  location: 'Building A',
};

const sampleSummaryWithChecklist = [
  {
    id: 11,
    schedule_id: 11,
    is_asset_specific: true,
    interval_value: 1,
    interval_unit: 'month',
    due_day: 15,
    due_month: null,
    instruction: 'Verify voltage reading.',
    reminder_days_before: 3,
    is_active: true,
    last_performed_at: null,
    last_performed_at_formatted: '-',
    last_result: null,
    next_due_at: '2026-12-18T00:00:00Z',
    next_due_at_formatted: '18-12-2026',
    due_state: 'overdue',
    checklist_items: [
      { id: 101, schedule_id: 11, label: 'Voltage 24V', sort_order: 1, is_active: true },
    ],
  },
  {
    id: 12,
    schedule_id: 12,
    is_asset_specific: false,
    interval_value: 1,
    interval_unit: 'day',
    due_day: null,
    due_month: null,
    instruction: null,
    reminder_days_before: 0,
    is_active: true,
    last_performed_at: null,
    last_performed_at_formatted: '-',
    last_result: null,
    next_due_at: '2026-12-18T00:00:00Z',
    next_due_at_formatted: '18-12-2026',
    due_state: 'up_to_date',
    checklist_items: [],
  },
];

const sampleLifecycles = [
  {
    waktu: '17-12-2026 10:00:00',
    status: 'tersedia',
    condition: 'bagus',
    action_type: 'perawatan_preventif',
    aktor: 'Org CFS',
    catatan: 'Preventive maintenance dilakukan, hasil: OK.',
    proof_url: 'inventory/preventive-maintenance/proof.jpg',
    request_id: null,
    request_number: null,
  },
];

function mountModal(open = true) {
  return mount(PreventiveMaintenanceModal, {
    props: {
      open,
      asset: { ...sampleAsset },
      initialScheduleId: 11,
    },
    global: {
      plugins: [i18n],
      stubs: {
        Teleport: true,
      },
    },
  });
}

describe('PreventiveMaintenanceModal & FormBody Tests', () => {
  beforeEach(() => {
    setI18nLanguage('en');
    vi.clearAllMocks();
  });

  it('places tabs in top header, keeps static Asset Details across tabs, and shows *Required in footer', async () => {
    (axios.get as any)
      .mockResolvedValueOnce({ data: { summary: sampleSummaryWithChecklist } })
      .mockResolvedValueOnce({ data: { lifecycles: sampleLifecycles } });

    const wrapper = mountModal();
    await flushPromises();

    // Only summary is fetched on open (lazy lifecycles)
    expect(axios.get).toHaveBeenCalledTimes(1);
    expect(axios.get).toHaveBeenCalledWith(
      '/smart/stock-management/assets/101/preventive-maintenances',
      { params: { include: 'summary' } }
    );

    // Top tabs localized to Preventive Check & Preventive History
    const tabs = wrapper.findComponent({ name: 'Tabs' });
    expect(tabs.exists()).toBe(true);
    expect(tabs.text()).toContain('Preventive Check');
    expect(tabs.text()).toContain('Preventive History');

    // Static Asset Details section formatted with merged Model & Category, Status, and Condition
    expect(wrapper.text()).toContain('Asset Number: AST-001');
    expect(wrapper.text()).toContain('Model & Category: Siemens PDGR Pro 24V DC (Electronic (PDGR))');
    expect(wrapper.text()).not.toContain('Status:');
    expect(wrapper.text()).toContain('Condition:');
    expect(wrapper.text()).toContain('Good');
    expect(wrapper.text()).toContain('Location: Building A');
    expect(wrapper.find('.max-w-5xl').exists()).toBe(true);
    const detailContainer = wrapper.find('.text-sm.border-b');
    expect(detailContainer.exists()).toBe(true);
    expect(detailContainer.find('.font-bold').exists()).toBe(false);

    // Footer displays *Required on record tab
    expect(wrapper.text()).toContain('*Required');

    // Switch to Preventive History tab
    tabs.vm.$emit('update:modelValue', 'history');
    await flushPromises();

    expect(axios.get).toHaveBeenCalledTimes(2);
    expect(axios.get).toHaveBeenLastCalledWith(
      '/smart/stock-management/assets/101/preventive-maintenances',
      { params: { include: 'lifecycles' } }
    );

    // Asset Details remain static on History tab, while *Required hides
    expect(wrapper.text()).toContain('Asset Number: AST-001');
    expect(wrapper.text()).toContain('Model & Category: Siemens PDGR Pro 24V DC (Electronic (PDGR))');
    expect(wrapper.text()).not.toContain('*Required');

    // AssetLifecycleTab receives hideAction=true and filtered lifecycles
    const lifecycleTab = wrapper.findComponent(AssetLifecycleTab);
    expect(lifecycleTab.exists()).toBe(true);
    expect(lifecycleTab.props('hideAction')).toBe(true);
    expect(lifecycleTab.props('lifecycles')).toHaveLength(1);
  });

  it('formats form body labels, OK/Not OK button variants, regular instruction text, and checklist row alignment', async () => {
    (axios.get as any).mockResolvedValueOnce({ data: { summary: sampleSummaryWithChecklist } });

    const wrapper = mountModal();
    await flushPromises();

    // No Asset-Specific badges and no (Optional) in titles
    expect(wrapper.text()).not.toContain('Asset-Specific');
    expect(wrapper.text()).not.toContain('(Optional)');
    expect(wrapper.text()).toContain('Summary Note');
    expect(wrapper.text()).toContain('Attachment');

    // Instruction box uses regular text-sm and label "Instruction" (not "Inspection Instruction")
    expect(wrapper.text()).toContain('Instruction');
    expect(wrapper.text()).not.toContain('Inspection Instruction');
    expect(wrapper.text()).toContain('Overdue : 18-12-2026');
    const dueCard = wrapper.find('[title="Overdue : 18-12-2026"]');
    expect(dueCard.exists()).toBe(true);
    expect(dueCard.text().trim()).toBe('Overdue : 18-12-2026');
    expect(dueCard.classes()).toContain('h-10');
    expect(dueCard.classes()).toContain('border-rose-200');
    const instructionText = wrapper.find('p.whitespace-pre-line');
    expect(instructionText.exists()).toBe(true);
    expect(instructionText.element.parentElement?.classList.contains('text-sm')).toBe(true);
    expect(wrapper.find('textarea').classes()).toContain('resize-y');

    // Checklist buttons are placed to the left of the text-sm h-9 note input
    const noteInput = wrapper.find('input[placeholder="Optional note / reading..."]');
    expect(noteInput.exists()).toBe(true);
    expect(noteInput.classes()).toContain('text-sm');
    expect(noteInput.classes()).toContain('h-9');

    const rowContainer = noteInput.element.parentElement!;
    const buttonsInRow = Array.from(rowContainer.querySelectorAll('button'));
    expect(buttonsInRow.map((b) => b.textContent?.trim())).toEqual(['OK', 'Not OK']);
    expect(rowContainer.firstElementChild?.contains(buttonsInRow[0])).toBe(true);
    expect(rowContainer.lastElementChild).toBe(noteInput.element);
    expect(buttonsInRow[0].classList.contains('h-9')).toBe(true);

    // Clicking OK uses success variant and Not OK uses destructive variant
    await wrapper.findAll('button').find((b) => b.text().trim() === 'OK')!.trigger('click');
    const okBtn = wrapper.findAllComponents({ name: 'Button' }).find((b) => b.text().trim() === 'OK')!;
    expect(okBtn.props('variant')).toBe('success');

    await wrapper.findAll('button').find((b) => b.text().trim() === 'Not OK')!.trigger('click');
    const notOkBtn = wrapper.findAllComponents({ name: 'Button' }).find((b) => b.text().trim() === 'Not OK')!;
    expect(notOkBtn.props('variant')).toBe('destructive');
  });

  it('AssetLifecycleTab omits Action column and Action filter when hideAction is true', () => {
    const wrapper = mount(AssetLifecycleTab, {
      props: {
        lifecycles: sampleLifecycles,
        hideAction: true,
      },
      global: {
        plugins: [i18n],
      },
    });

    const dataTable = wrapper.findComponent({ name: 'DataTable' });
    const cols = dataTable.props('columns') as any[];
    expect(cols.find((c) => c.accessorKey === 'action_type')).toBeUndefined();
    expect(cols.find((c) => c.accessorKey === 'waktu')).toBeDefined();
    expect(cols.find((c) => c.accessorKey === 'status')).toBeDefined();
    expect(cols.find((c) => c.accessorKey === 'condition')).toBeDefined();
    expect(cols.find((c) => c.accessorKey === 'aktor')).toBeDefined();
    expect(cols.find((c) => c.accessorKey === 'catatan')).toBeDefined();
    expect(cols.find((c) => c.id === 'link')).toBeDefined();
    expect(wrapper.text()).not.toContain('All Actions');
    expect(wrapper.find('.sm\\:w-\\[210px\\]').exists()).toBe(true);
  });

  it('uses Riwayat Preventif in Indonesian and colon instead of em dash in corrective prompt', () => {
    setI18nLanguage('id');
    expect(i18n.global.t('inventory.preventiveMaintenance.historyTab')).toBe('Riwayat Preventif');
    expect(i18n.global.t('inventory.preventiveMaintenance.promptCorrectiveBody')).not.toContain('—');
    expect(i18n.global.t('inventory.preventiveMaintenance.promptCorrectiveBody')).toContain('Opsional:');
    setI18nLanguage('en');
    expect(i18n.global.t('inventory.preventiveMaintenance.promptCorrectiveBody')).not.toContain('—');
    expect(i18n.global.t('inventory.preventiveMaintenance.promptCorrectiveBody')).toContain('Optional:');
  });

  it('locks modal tabs on prompt card and corrective tab, sizes prompt text, and pre-fills Problem & Before Attachment', async () => {
    setI18nLanguage('en');
    const summaryNoChecklist = [sampleSummaryWithChecklist[1]];
    (axios.get as any).mockResolvedValueOnce({ data: { summary: summaryNoChecklist } });
    (axios.post as any).mockResolvedValueOnce({
      data: {
        preventive_maintenance: {
          id: 99,
          note: 'Freon empty causing high temp',
        },
        asset_condition: 'rusak',
        prompt_corrective_maintenance: true,
        summary: summaryNoChecklist,
        lifecycles: [],
      },
    });

    const wrapper = mountModal();
    await flushPromises();

    // Fill PM form with Not OK, Damaged, Summary Note, and Attachment
    await wrapper.findAll('button').find((b) => b.text().trim() === 'Not OK')!.trigger('click');
    await wrapper.find('textarea').setValue('Freon empty causing high temp');

    const vm = wrapper.vm as any;
    const pmFile = new File(['proof-bytes'], 'pm-proof.png', { type: 'image/png' });
    vm.setAttachmentFile(pmFile);
    vm.condition = 'rusak';

    await wrapper.findAll('button').find((b) => b.text().trim() === 'Save Preventive')!.trigger('click');
    await flushPromises();

    // Prompt card should be visible with text-lg title, text-sm description, and disabled Tabs
    const promptTitle = wrapper.find('h4');
    expect(promptTitle.exists()).toBe(true);
    expect(promptTitle.classes()).toContain('text-lg');
    const promptDesc = promptTitle.element.nextElementSibling as HTMLElement;
    expect(promptDesc.classList.contains('text-sm')).toBe(true);

    const tabsComponent = wrapper.findComponent({ name: 'Tabs' });
    expect(tabsComponent.props('disabled')).toBe(true);

    // Confirm "Create Corrective Maintenance"
    const skipBtn = wrapper.findAll('button').find((b) => b.text().includes('Later'))!;
    const confirmBtn = wrapper.findAll('button').find((b) => b.text().includes('Create Corrective'))!;
    expect(skipBtn.classes()).toContain('text-sm');
    expect(confirmBtn.classes()).toContain('text-sm');
    expect(confirmBtn.classes()).toContain('bg-amber-500');
    await confirmBtn.trigger('click');
    await vi.dynamicImportSettled();
    await flushPromises();

    // Modal tabs remain disabled on Corrective Maintenance tab
    expect(tabsComponent.props('disabled')).toBe(true);

    // CorrectiveMaintenanceTab receives pre-filled Problem and Before Attachment
    const correctiveTab = wrapper.findComponent(CorrectiveMaintenanceTab);
    expect(correctiveTab.exists()).toBe(true);
    expect(correctiveTab.props('initialProblem')).toBe('Freon empty causing high temp');
    expect(correctiveTab.props('initialProblemAttachment')).toBeInstanceOf(File);
    expect((correctiveTab.props('initialProblemAttachment') as File).name).toBe('pm-proof.png');
    expect((correctiveTab.find('textarea').element as HTMLTextAreaElement).value).toBe('Freon empty causing high temp');
    expect(correctiveTab.text()).toContain('pm-proof.png');
    expect(wrapper.findAll('button').some((b) => b.text().trim() === 'Save Corrective')).toBe(true);
  });

  it('renders Already Checked Recently warning card matching instruction card style without confirmation checkbox', async () => {
    setI18nLanguage('en');
    const summaryWithEarlyWarning = [
      {
        ...sampleSummaryWithChecklist[1],
        last_performed_at: '2026-12-01T10:00:00Z',
        last_performed_at_formatted: '01-12-2026 10:00:00',
        last_result: 'ok',
        is_recently_completed: true,
      },
    ];
    (axios.get as any).mockResolvedValueOnce({ data: { summary: summaryWithEarlyWarning } });

    const wrapper = mountModal();
    await flushPromises();

    expect(wrapper.text()).toContain('Already Checked Recently');
    expect(wrapper.find('input[type="checkbox"]').exists()).toBe(false);
    expect(wrapper.find('[role="checkbox"]').exists()).toBe(false);
    expect(wrapper.find('.rounded-\\[14px\\].border-amber-300').exists()).toBe(true);
  });

  it('previews the selected attachment when clicking the filename hyperlink in desktop modal', async () => {
    setI18nLanguage('en');
    const createObjectURLSpy = vi.spyOn(URL, 'createObjectURL').mockReturnValue('blob:mock-desktop-pm-url');
    const openSpy = vi.spyOn(window, 'open').mockImplementation(() => null);
    (axios.get as any).mockResolvedValueOnce({ data: { summary: sampleSummaryWithChecklist } });

    try {
      const wrapper = mountModal();
      await flushPromises();

      const vm = wrapper.vm as any;
      const file = new File(['pdf'], 'inspection.pdf', { type: 'application/pdf' });
      vm.setAttachmentFile(file);
      await wrapper.vm.$nextTick();

      const filePreview = wrapper.findAll('div').find((d) => d.text().trim() === 'inspection.pdf');
      expect(filePreview).toBeDefined();
      expect(filePreview!.classes()).toContain('underline');
      expect(filePreview!.classes()).toContain('cursor-pointer');

      await filePreview!.trigger('click');
      expect(createObjectURLSpy).toHaveBeenCalledWith(file);
      expect(openSpy).toHaveBeenCalledWith('blob:mock-desktop-pm-url', '_blank');
    } finally {
      createObjectURLSpy.mockRestore();
      openSpy.mockRestore();
    }
  });

  it('immediately updates displayed condition to Damaged in modal header when saved as rusak on a row using asset_condition', async () => {
    setI18nLanguage('en');
    (axios.get as any).mockResolvedValueOnce({ data: { summary: sampleSummaryWithChecklist } });
    (axios.post as any).mockResolvedValueOnce({
      data: {
        preventive_maintenance: { id: 99, result: 'not_ok', note: 'Damaged fan' },
        asset_condition: 'rusak',
        prompt_corrective_maintenance: true,
        summary: sampleSummaryWithChecklist,
        lifecycles: sampleLifecycles,
      },
    });

    const rowAsset = {
      ...sampleAsset,
      asset_condition: 'bagus',
    };
    delete (rowAsset as any).condition;

    const wrapper = mount(PreventiveMaintenanceModal, {
      props: {
        open: true,
        asset: rowAsset,
        initialScheduleId: 11,
      },
      global: {
        plugins: [i18n],
        stubs: { Teleport: true },
      },
    });
    await flushPromises();

    expect(wrapper.text()).toMatch(/Condition:\s*Good/);

    await wrapper.findAll('button').find((b) => b.text().trim() === 'Not OK')!.trigger('click');
    await wrapper.find('textarea').setValue('Damaged fan');
    const vm = wrapper.vm as any;
    vm.condition = 'rusak';

    await wrapper.findAll('button').find((b) => b.text().trim() === 'Save Preventive')!.trigger('click');
    await flushPromises();

    expect(wrapper.text()).toMatch(/Condition:\s*Damaged/);
    expect(wrapper.text()).not.toMatch(/Condition:\s*Good/);
    expect(rowAsset.asset_condition).toBe('rusak');
  });
});
