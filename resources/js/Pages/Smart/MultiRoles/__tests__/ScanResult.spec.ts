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

const { mockRouterPost, mockUseFormPost, mockUseFormTransform } = vi.hoisted(() => ({
  mockRouterPost: vi.fn(),
  mockUseFormPost: vi.fn(),
  mockUseFormTransform: vi.fn(),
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
        'Perawatan',
      ]);

      setI18nLanguage('en');
      await wrapper.vm.$nextTick();
      expect(tabButtons.map((b) => b.attributes('aria-label'))).toEqual([
        'Details',
        'Edit',
        'Opname',
        'Assignment',
        'Maintain',
      ]);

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

        const textareas = wrapper.findAll('textarea');
        await textareas[0].setValue('Keyboard tombol spasi macet');
        await textareas[1].setValue('Dibersihkan dan diberi pelumas khusus');

        const submitBtn = wrapper.findAll('button').find(b => b.text().includes('Simpan Perawatan') || b.text().includes('Save'));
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
});
