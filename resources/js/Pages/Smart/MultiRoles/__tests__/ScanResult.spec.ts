import { describe, it, expect, beforeEach, vi } from 'vitest';
import { reactive } from 'vue';
import { flushPromises, mount } from '@vue/test-utils';
import { i18n, setI18nLanguage } from '@/locales';
import ScanResult from '../ScanResult.vue';
import ScanAssetDetailTab from '../ScanResult/ScanAssetDetailTab.vue';
import ScanEditAssetTab from '../ScanResult/ScanEditAssetTab.vue';
import ScanAssignmentTab from '../ScanResult/ScanAssignmentTab.vue';
import ScanCorrectiveMaintenanceTab from '../ScanResult/ScanCorrectiveMaintenanceTab.vue';
import { resetCorrectiveMaintenanceFormCache } from '@/composables/useCorrectiveMaintenanceForm';

const { mockRouterPost, mockUseFormPost, mockUseFormTransform, mockAxiosPost } = vi.hoisted(() => ({
  mockRouterPost: vi.fn(),
  mockUseFormPost: vi.fn(),
  mockUseFormTransform: vi.fn(),
  mockAxiosPost: vi.fn(),
}));

vi.mock('axios', () => ({
  default: {
    post: mockAxiosPost,
  },
}));

vi.mock('@inertiajs/vue3', async (importOriginal) => {
  const actual: any = await importOriginal();
  return {
    ...actual,
    router: {
      post: mockRouterPost,
      visit: vi.fn(),
    },
    useForm: (initialData: any) => {
      const formObj = reactive({
        ...initialData,
        errors: {},
        processing: false,
        transform: (fn: any) => {
          mockUseFormTransform(fn);
          return formObj;
        },
        post: (url: string, opts: any) => mockUseFormPost(url, opts, formObj),
        reset: vi.fn(),
        clearErrors: vi.fn(),
      });
      return formObj;
    },
    usePage: () => ({
      props: {
        auth: {
          permissions: [
            'inventory.view',
            'inventory.manage',
            'inventory.opname.perform',
            'inventory.maintenance',
            'inventory.preventive_maintenance.manage',
            'requests.inbox.view',
          ],
        },
        flash: {},
      },
    }),
  };
});

vi.mock('@/composables/usePermissions', () => ({
  usePermissions: () => ({
    can: (perm: string) => true,
    hasRole: () => true,
    hasAnyRole: () => true,
  }),
}));

describe('ScanResult Componentization, Maintenance Tab, and Parity', () => {
  beforeEach(() => {
    setI18nLanguage('id');
    vi.clearAllMocks();
  });

  const mockAsset = {
    id: 10,
    number: 'AST-2026-0001',
    legacy_number: 'LEGACY-999',
    status: 'tersedia',
    condition: 'bagus',
    qc_pass: true,
    last_qc: '2026-11-01 10:00',
    location: 'Gudang Utama',
    location_id: 1,
    floor: null,
    room: null,
    price: 15000000,
    borrowing_type: 'lt',
    type: 'lt',
    classification: 'aset',
    lot_organizer: 'IT Dept',
    burden: 'project',
    project_id: 101,
    project_no: 'PRJ-101',
    project_name: 'Alpha Project',
    updated_at: '06-11-2026 15:30',
    barang_brand: 'Lenovo',
    barang_nama: 'ThinkPad T14',
    barang_category: 'Komputer',
    barang_category_code: 'COMP',
    barang_subcategory: 'Laptop',
    specification: 'Intel Core i7 16GB RAM 512GB SSD',
    active_borrowing: {
      user_id: 42,
    },
  };

  const mockLocations = [
    { id: 1, name: 'Gudang Utama', is_active: true },
  ];

  const mockProjects = [
    { id: 101, no_project: 'PRJ-101', project_name: 'Alpha Project' },
  ];

  describe('ScanResult.vue - Icon-Only Tab Bar and Order', () => {
    it('renders icon-only tabs in order Detail -> Edit -> Opname -> Assignment -> Maintain', async () => {
      const wrapper = mount(ScanResult, {
        props: {
          asset: mockAsset,
          locations: mockLocations,
          projects: mockProjects,
          users: [{ id: 1, name: 'Admin' }],
        },
        global: {
          plugins: [i18n],
          stubs: {
            AppLayout: { template: '<div><slot /></div>' },
            Breadcrumb: { template: '<div><slot /></div>' },
            BreadcrumbList: { template: '<div><slot /></div>' },
            BreadcrumbItem: { template: '<div><slot /></div>' },
            BreadcrumbLink: { template: '<a><slot /></a>' },
            BreadcrumbSeparator: { template: '<span>/</span>' },
            BreadcrumbPage: { template: '<span><slot /></span>' },
          },
        },
      });

      const tabButtons = wrapper.findAll('[role="tab"]');
      expect(tabButtons.map((b) => b.attributes('data-testid'))).toEqual([
        'scan-tab-detail',
        'scan-tab-edit',
        'scan-tab-opname',
        'scan-tab-assignment',
        'scan-tab-maintain',
      ]);

      // Icon-only: buttons render no visible text labels, relying on aria-label and title
      expect(tabButtons.map((b) => b.text().trim())).toEqual(['', '', '', '', '']);
      expect(tabButtons.map((b) => b.attributes('aria-label'))).toEqual([
        'Detail',
        'Ubah',
        'Opname',
        'Assignment',
        'Perawatan Korektif',
      ]);

      setI18nLanguage('en');
      await wrapper.vm.$nextTick();
      expect(tabButtons.map((b) => b.attributes('aria-label'))).toEqual([
        'Details',
        'Edit',
        'Opname',
        'Assignment',
        'Corrective Maintenance',
      ]);

      wrapper.unmount();
    });

    it('renders ShieldCogCorner tab icon for Preventive Maintenance when schedules are present', async () => {
      setI18nLanguage('en');
      const wrapper = mount(ScanResult, {
        props: {
          asset: {
            ...mockAsset,
            active_status: 'aktif',
            condition: 'bagus',
            allows_preventive_maintenance: true,
            preventive_maintenance_schedules_summary: [
              {
                id: 1,
                schedule_id: 1,
                interval_unit: 'month',
                interval_value: 1,
                due_day: 15,
                due_month: null,
                instruction: null,
                reminder_days_before: 3,
                is_active: true,
                last_performed_at: null,
                last_performed_at_formatted: '-',
                last_result: null,
                next_due_at: '2026-12-20T00:00:00Z',
                next_due_at_formatted: '20-12-2026',
              },
            ],
          },
          locations: mockLocations,
          projects: mockProjects,
          users: [{ id: 1, name: 'Admin' }],
        },
        global: {
          plugins: [i18n],
          stubs: {
            AppLayout: { template: '<div><slot /></div>' },
            Breadcrumb: { template: '<div><slot /></div>' },
            BreadcrumbList: { template: '<div><slot /></div>' },
            BreadcrumbItem: { template: '<div><slot /></div>' },
            BreadcrumbLink: { template: '<a><slot /></a>' },
            BreadcrumbSeparator: { template: '<span>/</span>' },
            BreadcrumbPage: { template: '<span><slot /></span>' },
          },
        },
      });

      const pmTab = wrapper.find('[data-testid="scan-tab-preventive"]');
      expect(pmTab.exists()).toBe(true);
      expect(pmTab.attributes('title')).toBe('Preventive Maintenance');
      expect(pmTab.find('svg').exists()).toBe(true);
      wrapper.unmount();
    });
  });

  describe('ScanEditAssetTab.vue', () => {
    it('enforces desktop Edit Asset restrictions including assignment_tak_valid, collapses More Info by default, and submits PUT payload', async () => {
      setI18nLanguage('en');
      const wrapper = mount(ScanEditAssetTab, {
        props: {
          asset: {
            ...mockAsset,
            status: 'assignment_tak_valid',
            active_status: 'aktif',
          },
          locations: mockLocations,
          projects: mockProjects,
          users: [{ id: 42, name: 'Budi Santoso' }],
        },
        global: { plugins: [i18n] },
      });

      expect(wrapper.text()).toContain('Status cannot be changed manually');
      expect(wrapper.find('#scan-edit-camera-upload').attributes('capture')).toBe('environment');

      // More Info is collapsed by default
      expect(wrapper.find('[data-testid="scan-edit-borrowing-type-disabled"]').exists()).toBe(false);

      // Expand More Info accordion via header toggle
      await wrapper.find('[data-testid="scan-edit-more-info-toggle"]').trigger('click');
      expect(wrapper.find('[data-testid="scan-edit-borrowing-type-disabled"]').exists()).toBe(true);
      expect(wrapper.text()).toContain('Borrowing type cannot be changed while asset is borrowed or assigned');

      await wrapper.find('form').trigger('submit.prevent');
      await flushPromises();

      expect(mockUseFormTransform).toHaveBeenCalled();
      expect(mockUseFormPost).toHaveBeenCalledWith(
        `/smart/stock-management/assets/${mockAsset.id}`,
        expect.objectContaining({ preserveScroll: true }),
        expect.anything()
      );
      wrapper.unmount();
    });

    it('renders software license fields and hides location/condition for SOFT assets', () => {
      setI18nLanguage('en');
      const wrapper = mount(ScanEditAssetTab, {
        props: {
          asset: {
            ...mockAsset,
            barang_category_code: 'SOFT',
            model_category_code: 'SOFT',
            barang_category: 'Software',
            license_exp_date: '2027-01-15',
            renewal_reminder: 30,
          },
          locations: mockLocations,
          projects: mockProjects,
          users: [],
        },
        global: { plugins: [i18n] },
      });

      expect(wrapper.find('#scan-edit-exp-date').exists()).toBe(true);
      expect(wrapper.find('#scan-edit-renewal-reminder').exists()).toBe(true);
      expect(wrapper.text()).not.toContain('Quality Control');
      wrapper.unmount();
    });

    it('renders ShieldCogCorner tab icon for Preventive Maintenance when schedules are present', async () => {
      setI18nLanguage('en');
      const wrapper = mount(ScanResult, {
        props: {
          asset: {
            ...mockAsset,
            active_status: 'aktif',
            condition: 'bagus',
            allows_preventive_maintenance: true,
            preventive_maintenance_schedules_summary: [
              {
                id: 1,
                schedule_id: 1,
                interval_unit: 'month',
                interval_value: 1,
                due_day: 15,
                due_month: null,
                instruction: null,
                reminder_days_before: 3,
                is_active: true,
                last_performed_at: null,
                last_performed_at_formatted: '-',
                last_result: null,
                next_due_at: '2026-12-20T00:00:00Z',
                next_due_at_formatted: '20-12-2026',
              },
            ],
          },
          locations: mockLocations,
          projects: mockProjects,
          users: [{ id: 1, name: 'Admin' }],
        },
        global: {
          plugins: [i18n],
          stubs: {
            AppLayout: { template: '<div><slot /></div>' },
            Breadcrumb: { template: '<div><slot /></div>' },
            BreadcrumbList: { template: '<div><slot /></div>' },
            BreadcrumbItem: { template: '<div><slot /></div>' },
            BreadcrumbLink: { template: '<a><slot /></a>' },
            BreadcrumbSeparator: { template: '<span>/</span>' },
            BreadcrumbPage: { template: '<span><slot /></span>' },
          },
        },
      });

      const pmTab = wrapper.find('[data-testid="scan-tab-preventive"]');
      expect(pmTab.exists()).toBe(true);
      expect(pmTab.attributes('title')).toBe('Preventive Maintenance');
      expect(pmTab.find('svg').exists()).toBe(true);
      wrapper.unmount();
    });
  });

  describe('ScanAssignmentTab.vue', () => {
    it('shows ineligibility notice when asset is not tersedia or not LT', () => {
      setI18nLanguage('en');
      const wrapper = mount(ScanAssignmentTab, {
        props: {
          asset: {
            ...mockAsset,
            active_status: 'aktif',
            status: 'di_assign_lt',
            borrowing_type: 'lt',
          },
          locations: mockLocations,
          users: [{ id: 42, name: 'Budi Santoso' }],
        },
        global: { plugins: [i18n] },
      });

      expect(wrapper.text()).toContain('Manual LT assignment is only available when the asset status is Available.');
      expect(wrapper.find('form').exists()).toBe(false);
    });

    it('renders locked scanned asset and submits LT manual assignment without opname_id', async () => {
      setI18nLanguage('en');
      const fetchMock = vi.fn().mockResolvedValue({
        ok: true,
        json: async () => ({
          departments: [{ id: 5, name: 'IT Dept' }],
          projects: [],
          auto_approver_id: 99,
          approver_candidates: [{ id: 99, name: 'DM IT' }],
          default_asset_location_id: 1,
        }),
      });
      vi.stubGlobal('fetch', fetchMock);

      const wrapper = mount(ScanAssignmentTab, {
        props: {
          asset: {
            ...mockAsset,
            active_status: 'aktif',
            status: 'tersedia',
            approval_status: null,
            borrowing_type: 'lt',
          },
          locations: mockLocations,
          users: [{ id: 42, name: 'Budi Santoso' }, { id: 99, name: 'DM IT' }],
        },
        global: { plugins: [i18n] },
      });

      expect(wrapper.text()).toContain('Scanned Asset');
      expect(wrapper.text()).toContain('AST-2026-0001');
      expect(wrapper.find('#scan-assignment-proof-camera').attributes('capture')).toBe('environment');
      expect(wrapper.text()).not.toContain('Type*');

      // Trigger user change via exposed handleUserChange
      await (wrapper.vm as any).handleUserChange(42);
      await flushPromises();

      await wrapper.find('form').trigger('submit.prevent');
      await flushPromises();

      expect(mockRouterPost).toHaveBeenCalledWith(
        '/smart/requests/manual',
        expect.objectContaining({
          request_type: 'lt',
          user_id: 42,
          approver_id: 99,
          org_id: 5,
          handover_location_id: 1,
          asset_location_id: 1,
          items: [{ asset_id: mockAsset.id, reasoning: null }],
        }),
        expect.anything()
      );
      const sentPayload = mockRouterPost.mock.calls[0][1];
      expect(sentPayload).not.toHaveProperty('opname_id');

      vi.unstubAllGlobals();
    });
  });

  describe('ScanAssetDetailTab.vue', () => {
    it('renders first card with <brand> <name>, pure spec, and no category/type', () => {
      const wrapper = mount(ScanAssetDetailTab, {
        props: {
          asset: mockAsset,
        },
        global: {
          plugins: [i18n],
        },
      });

      expect(wrapper.text()).toContain('Lenovo ThinkPad T14');
      expect(wrapper.text()).toContain('LEGACY-999');
      expect(wrapper.text()).toContain('Intel Core i7 16GB RAM 512GB SSD');
      expect(wrapper.find('img').exists()).toBe(true);
    });

    it('renders Quality Control using the datatable format with status and formatted date', () => {
      const wrapper = mount(ScanAssetDetailTab, {
        props: {
          asset: {
            ...mockAsset,
            qc_pass: true,
            last_qc: '2026-11-01',
          },
        },
        global: {
          plugins: [i18n],
        },
      });

      expect(wrapper.text()).toContain('QC Pass');
      expect(wrapper.text()).toContain('01-11-2026');
      expect(wrapper.text()).toContain('Opname Terakhir');
      expect(wrapper.text()).not.toContain('Ubah Lokasi & Detail Aset');
    });

    it('omits preventive maintenance summary information in Details tab', () => {
      setI18nLanguage('en');
      const wrapper = mount(ScanAssetDetailTab, {
        props: {
          asset: {
            ...mockAsset,
            preventive_maintenance_schedules_summary: [
              {
                schedule_id: 1,
                interval_unit: 'month',
                interval_value: 1,
                is_asset_specific: true,
                last_performed_at_formatted: '10-12-2026',
                last_result: 'ok',
              },
            ],
          },
        },
        global: {
          plugins: [i18n],
        },
      });

      expect(wrapper.text()).not.toContain('Preventive Maintenance');
      expect(wrapper.text()).not.toContain('10-12-2026');
      expect(wrapper.text()).not.toContain('Asset-Specific');
    });

    it('renders third card collapsed by default and expands on click to show collapsible info', async () => {
      const wrapper = mount(ScanAssetDetailTab, {
        props: {
          asset: mockAsset,
        },
        global: {
          plugins: [i18n],
        },
      });

      expect(wrapper.text()).not.toContain('Rp15.000.000');
      const moreInfoBtn = wrapper.findAll('button').find(b => b.text().includes('Info Lebih Lanjut') || b.text().includes('MORE INFO'));
      expect(moreInfoBtn).toBeDefined();
      await moreInfoBtn!.trigger('click');

      expect(wrapper.text()).toContain('Rp15.000.000');
      expect(wrapper.text()).toContain('LT');
      expect(wrapper.text()).toContain('Aset');
      expect(wrapper.text()).toContain('IT Dept');
    });
  });

  describe('ScanCorrectiveMaintenanceTab.vue', () => {
    it('renders corrective maintenance inputs without source/type dropdowns and submits properly', async () => {
      resetCorrectiveMaintenanceFormCache();

      const fetchSpy = vi.fn().mockResolvedValue({
        ok: true,
        json: async () => ({
          users: [
            { id: 42, name: 'Budi Santoso' },
            { id: 99, name: 'Siti Rahma' },
          ],
          categories: [
            {
              id: 1,
              name: 'Hardware',
              details: [{ id: 8, category_id: 1, name: 'Troubleshoot dan Perbaikan Hardware' }],
            },
          ],
        }),
      });
      vi.stubGlobal('fetch', fetchSpy);

      try {
        const mockUsers = [
          { id: 42, name: 'Budi Santoso' },
          { id: 99, name: 'Siti Rahma' },
        ];

        const wrapper = mount(ScanCorrectiveMaintenanceTab, {
          props: {
            asset: { ...mockAsset, lot_organizer: 'ICT' },
            users: mockUsers,
          },
          global: {
            plugins: [i18n],
          },
        });

        await flushPromises();

        expect(wrapper.text()).not.toContain('Tipe Perawatan');
        expect(wrapper.text()).toContain('Kode / Referensi');
        expect(wrapper.text()).toContain('Kategori');
        expect(wrapper.text()).toContain('Detail Kategori');
        expect(wrapper.text()).toContain('User');
        expect(wrapper.text()).toContain('Kondisi Setelah Perawatan');
        expect(wrapper.text()).toContain('Tanggal');
        expect(wrapper.text()).toContain('Biaya');
        expect(wrapper.text()).toContain('Lampiran Sebelum (Masalah)');
        expect(wrapper.text()).toContain('Lampiran Setelah (Solusi)');
        expect(wrapper.text()).toContain('Permasalahan');
        expect(wrapper.text()).toContain('Solusi');
        expect(wrapper.text()).toContain('Pilih File');
        expect(wrapper.text()).toContain('Ambil Foto');
        expect(wrapper.text()).toContain('*Wajib diisi');

        const textareas = wrapper.findAll('textarea');
        await textareas[0].setValue('Keyboard tombol spasi macet');
        await textareas[1].setValue('Dibersihkan dan diberi pelumas khusus');

        const submitBtn = wrapper.findAll('button').find(b => b.text().includes('Simpan Korektif') || b.text().includes('Save Corrective'));
        expect(submitBtn).toBeDefined();
        await submitBtn!.trigger('click');

        expect(mockRouterPost).toHaveBeenCalledWith(
          `/smart/stock-management/assets/${mockAsset.id}/corrective-maintenances`,
          expect.objectContaining({
            user_id: 42,
            subject_problem: 'Keyboard tombol spasi macet',
            action_solution: 'Dibersihkan dan diberi pelumas khusus',
            condition: 'tidak_berubah',
          }),
          expect.anything()
        );
      } finally {
        vi.unstubAllGlobals();
      }
    });

    it('shows Auto-OK Preventive toggle when post-condition is bagus and schedule falls within 7-day/overdue window and submits auto_ok_preventive=1', async () => {
      setI18nLanguage('en');
      resetCorrectiveMaintenanceFormCache();

      vi.stubGlobal('fetch', vi.fn().mockResolvedValue({
        ok: true,
        json: async () => ({
          users: [{ id: 42, name: 'Budi Santoso' }],
          categories: [],
        }),
      }));

      try {
        const wrapper = mount(ScanCorrectiveMaintenanceTab, {
          props: {
            asset: {
              ...mockAsset,
              condition: 'rusak',
              lot_organizer: 'CFS',
              preventive_maintenance_schedules_summary: [
                {
                  id: 5,
                  schedule_id: 5,
                  interval_value: 1,
                  interval_unit: 'month',
                  due_day: 20,
                  due_month: null,
                  instruction: null,
                  reminder_days_before: 3,
                  is_active: true,
                  last_performed_at: '2026-12-10T10:00:00+07:00',
                  last_result: 'not_ok',
                  next_due_at: '2026-12-20T00:00:00+07:00',
                  next_due_at_formatted: '20-12-2026',
                  due_state: 'paused',
                },
              ],
            },
            users: [{ id: 42, name: 'Budi Santoso' }],
          },
          global: { plugins: [i18n] },
        });

        await flushPromises();

        const dateInput = wrapper.find('input[type="date"]');
        await dateInput.setValue('2026-12-15');

        // Condition starts as tidak_berubah on a rusak asset -> toggle must be hidden
        expect(wrapper.find('[data-testid="auto-ok-preventive-card"]').exists()).toBe(false);

        // Select 'Good' condition via DropdownMenuItem or trigger
        const condBtn = wrapper.findAll('button').find((b) => b.text().includes('Unchanged'))!;
        await condBtn.trigger('click');
        await flushPromises();
        const goodItem = wrapper.findAll('[role="menuitem"]').find((m) => m.text().includes('Good'));
        if (goodItem) {
          await goodItem.trigger('click');
        } else {
          // Fallback when menu portal isn't open in happy-dom: directly click menuitem in body if teleported
          const bodyItems = Array.from(document.body.querySelectorAll('[role="menuitem"]'));
          const bodyGood = bodyItems.find((el) => el.textContent?.includes('Good')) as HTMLElement | undefined;
          bodyGood?.click();
        }
        await flushPromises();

        expect(wrapper.find('[data-testid="auto-ok-preventive-card"]').exists()).toBe(true);
        expect(wrapper.text()).toContain('Auto-OK Preventive Maintenance');
        expect(wrapper.text()).toContain('Automatically mark eligible preventive schedules as OK.');
        expect(wrapper.text()).toContain('20-12-2026');

        const toggleSwitch = wrapper.find('[data-testid="auto-ok-preventive-switch"]');
        expect(toggleSwitch.classes()).toContain('data-[state=checked]:bg-[#66BB6A]');
        expect(toggleSwitch.attributes('data-state')).toBe('unchecked');
        await toggleSwitch.trigger('click');
        await flushPromises();
        expect(toggleSwitch.attributes('data-state')).toBe('checked');

        const textareas = wrapper.findAll('textarea');
        await textareas[0].setValue('Power supply rusak');
        await textareas[1].setValue('Diganti baru dan normal');

        const submitBtn = wrapper.findAll('button').find((b) => b.text().includes('Save Corrective'))!;
        await submitBtn.trigger('click');

        expect(mockRouterPost).toHaveBeenCalledWith(
          `/smart/stock-management/assets/${mockAsset.id}/corrective-maintenances`,
          expect.objectContaining({
            condition: 'bagus',
            maintained_at: '2026-12-15',
            auto_ok_preventive: 1,
          }),
          expect.anything()
        );
        wrapper.unmount();
      } finally {
        vi.unstubAllGlobals();
      }
    });
  });

  describe('Serial Number and Warranty Date Parity', () => {
    it('renders serial_number and conditional warranty_date in ScanAssetDetailTab', async () => {
      const wrapper = mount(ScanAssetDetailTab, {
        props: {
          asset: {
            ...mockAsset,
            serial_number: 'SN-SCAN-01',
            warranty_date: '2099-12-31',
            is_non_owned: true,
            lot_age: 3,
          },
          locations: mockLocations,
        },
        global: { plugins: [i18n] },
      });

      expect(wrapper.text()).toContain('Tanggal Akhir Garansi');
      expect(wrapper.text()).toContain('31-12-2099');
      expect(wrapper.text()).toContain('Umur');
      expect(wrapper.text()).toContain('3 tahun');

      // Expand More Info to verify Serial Number is above Last Update and Ownership is above Organizer
      const moreBtn = wrapper.findAll('button').find(b => b.text().toLowerCase().includes('info lebih lanjut'));
      await moreBtn?.trigger('click');
      const text = wrapper.text();
      expect(text).toContain('Nomor Seri');
      expect(text).toContain('SN-SCAN-01');
      expect(text.indexOf('Nomor Seri')).toBeLessThan(text.indexOf('Pembaruan Terakhir'));
      expect(text).toContain('Kepemilikan');
      expect(text).toContain('Hanya Dikelola');
      expect(text.indexOf('Kepemilikan')).toBeLessThan(text.indexOf('Organizer'));
    });
  });

  describe('Preventive Maintenance Damaged Transition & Tab Lock', () => {
    const mountScanWithPm = () => {
      const asset = reactive({
        ...mockAsset,
        active_status: 'aktif',
        condition: 'bagus',
        allows_preventive_maintenance: true,
        preventive_maintenance_schedules_summary: [
          {
            id: 1,
            schedule_id: 1,
            interval_unit: 'day',
            interval_value: 1,
            due_day: null,
            due_month: null,
            instruction: null,
            reminder_days_before: 0,
            is_active: true,
            last_performed_at: null,
            last_performed_at_formatted: '-',
            last_result: null,
            next_due_at: '2026-12-20T00:00:00Z',
            next_due_at_formatted: '20-12-2026',
            due_state: 'overdue',
            checklist_items: [],
          },
        ],
      });

      const wrapper = mount(ScanResult, {
        props: {
          asset,
          locations: mockLocations,
          projects: mockProjects,
          users: [{ id: 42, name: 'Budi Santoso' }],
        },
        global: {
          plugins: [i18n],
          stubs: {
            AppLayout: { template: '<div><slot /></div>' },
            Breadcrumb: { template: '<div><slot /></div>' },
            BreadcrumbList: { template: '<div><slot /></div>' },
            BreadcrumbItem: { template: '<div><slot /></div>' },
            BreadcrumbLink: { template: '<a><slot /></a>' },
            BreadcrumbSeparator: { template: '<span>/</span>' },
            BreadcrumbPage: { template: '<span><slot /></span>' },
          },
        },
      });

      return { wrapper, asset };
    };

    const submitNotOkDamaged = async (wrapper: any) => {
      await wrapper.find('[data-testid="scan-tab-preventive"]').trigger('click');
      await vi.dynamicImportSettled();
      await flushPromises();

      const pmTabComp = wrapper.findComponent({ name: 'ScanPreventiveMaintenanceTab' });
      expect(pmTabComp.exists()).toBe(true);

      await pmTabComp.findAll('button').find((b: any) => b.text().trim() === 'Not OK')!.trigger('click');
      await pmTabComp.find('textarea').setValue('Power supply faulty');
      const formBody = pmTabComp.findComponent({ name: 'PreventiveMaintenanceFormBody' });
      formBody.vm.$emit('update:condition', 'rusak');
      await wrapper.vm.$nextTick();

      await pmTabComp.find('form').trigger('submit.prevent');
      await flushPromises();
    };

    it('keeps Preventive Maintenance tab visible, disables tab switching during corrective prompt, and opens Maintain on confirm', async () => {
      setI18nLanguage('en');
      mockAxiosPost.mockResolvedValueOnce({
        data: {
          preventive_maintenance: { id: 77, note: 'Power supply faulty' },
          asset_condition: 'rusak',
          prompt_corrective_maintenance: true,
          summary: [
            {
              id: 1,
              schedule_id: 1,
              interval_unit: 'day',
              interval_value: 1,
              due_day: null,
              due_month: null,
              instruction: null,
              reminder_days_before: 0,
              is_active: true,
              last_performed_at: '2026-12-18T11:00:00Z',
              last_performed_at_formatted: '18-12-2026',
              last_result: 'not_ok',
              next_due_at: '2026-12-20T00:00:00Z',
              next_due_at_formatted: '20-12-2026',
              due_state: 'paused',
              checklist_items: [],
            },
          ],
          history: [],
        },
      });
      vi.stubGlobal('fetch', vi.fn().mockResolvedValue({
        ok: true,
        json: async () => ({ users: [{ id: 42, name: 'Budi Santoso' }], categories: [] }),
      }));

      try {
        const { wrapper, asset } = mountScanWithPm();
        await submitNotOkDamaged(wrapper);

        expect(asset.condition).toBe('rusak');
        expect(wrapper.find('[data-testid="scan-tab-preventive"]').exists()).toBe(true);
        expect(wrapper.text()).toContain('Create Corrective Maintenance?');

        const tabButtons = wrapper.findAll('[role="tab"]');
        expect(tabButtons.every((b) => b.attributes('disabled') !== undefined)).toBe(true);

        await wrapper.find('[data-testid="scan-tab-detail"]').trigger('click');
        expect(wrapper.find('[data-testid="scan-tab-preventive"]').attributes('aria-selected')).toBe('true');

        const confirmBtn = wrapper.findAll('button').find((b) => b.text().includes('Create Corrective Now'))!;
        expect(confirmBtn.classes()).toContain('bg-amber-500');
        await confirmBtn.trigger('click');
        await vi.dynamicImportSettled();
        await flushPromises();

        expect(wrapper.find('[data-testid="scan-tab-preventive"]').exists()).toBe(false);
        expect(wrapper.find('[data-testid="scan-tab-maintain"]').attributes('aria-selected')).toBe('true');
        expect(wrapper.findAll('[role="tab"]').every((b) => b.attributes('disabled') === undefined)).toBe(true);
        wrapper.unmount();
      } finally {
        vi.unstubAllGlobals();
      }
    });

    it('returns to Details, re-enables tabs, and hides Preventive Maintenance tab when clicking Later', async () => {
      setI18nLanguage('en');
      mockAxiosPost.mockResolvedValueOnce({
        data: {
          preventive_maintenance: { id: 78, note: 'Power supply faulty' },
          asset_condition: 'rusak',
          prompt_corrective_maintenance: true,
          summary: [
            {
              id: 1,
              schedule_id: 1,
              interval_unit: 'day',
              interval_value: 1,
              due_day: null,
              due_month: null,
              instruction: null,
              reminder_days_before: 0,
              is_active: true,
              last_performed_at: '2026-12-18T11:00:00Z',
              last_performed_at_formatted: '18-12-2026',
              last_result: 'not_ok',
              next_due_at: '2026-12-20T00:00:00Z',
              next_due_at_formatted: '20-12-2026',
              due_state: 'paused',
              checklist_items: [],
            },
          ],
          history: [],
        },
      });

      const { wrapper } = mountScanWithPm();
      await submitNotOkDamaged(wrapper);

      expect(wrapper.text()).toContain('Create Corrective Maintenance?');
      const laterBtn = wrapper.findAll('button').find((b) => b.text().trim() === 'Later')!;
      await laterBtn.trigger('click');
      await flushPromises();

      expect(wrapper.find('[data-testid="scan-tab-preventive"]').exists()).toBe(false);
      expect(wrapper.find('[data-testid="scan-tab-detail"]').attributes('aria-selected')).toBe('true');
      expect(wrapper.findAll('[role="tab"]').every((b) => b.attributes('disabled') === undefined)).toBe(true);
      wrapper.unmount();
    });
  });
});
