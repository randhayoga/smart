import { describe, it, expect, beforeEach, vi } from 'vitest';
import { mount, flushPromises } from '@vue/test-utils';
import { ref } from 'vue';
import DetailAssetModal from '../DetailAssetModal.vue';
import CorrectiveMaintenanceHistoryTab from '../CorrectiveMaintenanceHistoryTab.vue';
import { useCorrectiveMaintenanceForm, resetCorrectiveMaintenanceFormCache } from '@/composables/useCorrectiveMaintenanceForm';
import { isScheduleEligibleForCorrectiveAutoOk } from '@/lib/preventiveMaintenance';
import { i18n, setI18nLanguage } from '@/locales';

vi.mock('@inertiajs/vue3', async (importOriginal) => {
  const actual: any = await importOriginal();
  return {
    ...actual,
    router: {
      post: vi.fn(),
    },
    usePage: () => ({
      props: {
        auth: {
          permissions: ['inventory.view', 'inventory.manage', 'inventory.status_approval.request'],
        },
      },
    }),
  };
});

vi.mock('../CorrectiveMaintenanceTab.vue', () => ({
  __esModule: true,
  default: { name: 'CorrectiveMaintenanceTab', template: '<div />' },
}));

vi.mock('../InvalidAssignmentFollowUpTab.vue', () => ({
  __esModule: true,
  default: { name: 'InvalidAssignmentFollowUpTab', template: '<div />' },
}));

vi.mock('../EditAsset/EditAssetForm.vue', () => ({
  __esModule: true,
  default: { name: 'EditAssetForm', template: '<div />' },
}));

vi.mock('@/composables/usePermissions', () => ({
  usePermissions: () => ({
    can: (perm: string) => true,
    hasRole: () => true,
    hasAnyRole: () => true,
  }),
}));

describe('DetailAssetModal.vue - Status, BoD/BoC Buttons, and Deletion Note', () => {
  beforeEach(() => {
    setI18nLanguage('id');
    vi.clearAllMocks();
  });

  const baseProps = {
    open: true,
    lot: { id: 1, number: 'LOT-001', vendor: 'Vendor A' },
    users: [],
  };

  const mountModal = (asset: any) => {
    return mount(DetailAssetModal, {
      props: {
        ...baseProps,
        asset,
      },
      global: {
        plugins: [i18n],
        stubs: {
          Teleport: true,
          Transition: false,
          Tabs: { template: '<div><slot /></div>' },
          AssetLifecycleTab: { template: '<div></div>' },
        },
      },
    });
  };

  it('renders status and approval_status badges in a single line', () => {
    const asset = {
      id: 1,
      number: 'AST-001',
      status: 'tidak_aktif',
      approval_status: 'pending_bod_boc',
      condition: 'rusak_total',
    };

    const wrapper = mountModal(asset);
    const text = wrapper.text();

    expect(text).toContain('Status');
    expect(text).toContain('Tidak Aktif');
    expect(text).toContain('Pending: BoD/BoC');
  });

  it('renders deletion note (admin_note) immediately below Condition', async () => {
    const asset = {
      id: 1,
      number: 'AST-001',
      status: 'tidak_aktif',
      approval_status: 'pending_bod_boc',
      condition: 'rusak_total',
      admin_note: 'Unit terbakar di generator room',
      price: 15000000,
    };

    const wrapper = mountModal(asset);
    
    // Expand More Info collapsible to expose Nilai
    const moreInfoBtn = wrapper.findAll('button').find(b => b.text().includes('Info Lebih Lanjut'));
    await moreInfoBtn?.trigger('click');

    const html = wrapper.html();

    const conditionIndex = html.indexOf('Kondisi:');
    const adminNoteIndex = html.indexOf('Catatan penghapusan:');
    const valueIndex = html.indexOf('Nilai:');

    expect(conditionIndex).toBeGreaterThan(-1);
    expect(adminNoteIndex).toBeGreaterThan(-1);
    expect(valueIndex).toBeGreaterThan(-1);

    // Assert admin note appears AFTER Condition and BEFORE Value/Price
    expect(adminNoteIndex).toBeGreaterThan(conditionIndex);
    expect(adminNoteIndex).toBeLessThan(valueIndex);
    expect(wrapper.text()).toContain('Unit terbakar di generator room');
  });

  it('renders green and red BoD/BoC document upload buttons when approval_status is pending_bod_boc', () => {
    const asset = {
      id: 1,
      number: 'AST-001',
      status: 'tidak_aktif',
      approval_status: 'pending_bod_boc',
      condition: 'rusak_total',
    };

    const wrapper = mountModal(asset);
    const text = wrapper.text();

    // In Indonesian locale
    expect(text).toContain('Persetujuan BoD/C');
    expect(text).toContain('Penolakan BoD/C');
  });

  it('does not render BoD/BoC upload buttons when asset is not pending_bod_boc', () => {
    const asset = {
      id: 1,
      number: 'AST-001',
      status: 'tersedia',
      approval_status: null,
      condition: 'bagus',
    };

    const wrapper = mountModal(asset);
    const text = wrapper.text();

    expect(text).not.toContain('Persetujuan BoD/C');
    expect(text).not.toContain('Penolakan BoD/C');
  });

  it('renders document view buttons when bod_boc_approval_url or bod_boc_disapproval_url exist', () => {
    const asset = {
      id: 1,
      number: 'AST-001',
      status: 'Dihapus',
      approval_status: null,
      condition: 'Rusak Total',
      bod_boc_approval_url: 'bod_approvals/doc1.pdf',
      bod_boc_disapproval_url: 'bod_disapprovals/doc2.pdf',
    };

    const wrapper = mountModal(asset);
    const text = wrapper.text();

    expect(text).toContain('Persetujuan BoD/C');
    expect(text).toContain('Penolakan BoD/C');
  });

  it('fetches lifecycles on-demand when switching to Jejak Audit tab with an asset missing lifecycles array', async () => {
    const mockLifecycles = [
      { id: 101, action_type: 'Pendaftaran', actor_name: 'Admin', created_at: '01/01/2026' },
    ];
    const fetchSpy = vi.spyOn(globalThis, 'fetch').mockResolvedValue({
      ok: true,
      json: async () => ({
        id: 42,
        lifecycles: mockLifecycles,
      }),
    } as Response);

    const asset: any = {
      id: 42,
      number: 'AST-042',
      status: 'Tersedia',
      condition: 'Bagus',
    };

    const wrapper = mountModal(asset);
    expect(fetchSpy).not.toHaveBeenCalled();

    (wrapper.vm as any).detailActiveTab = 'Asset Lifecycle';
    await new Promise((r) => setTimeout(r, 10));

    expect(fetchSpy).toHaveBeenCalledWith('/smart/stock-management/assets/42', {
      headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
    });
    expect(asset.lifecycles).toEqual(mockLifecycles);

    fetchSpy.mockRestore();
  });

  it('hides Perawatan tab if asset status is tidak_aktif, belum_diverifikasi, verifikasi_ditolak, or lisensi_kedaluwarsa', () => {
    const disallowed = ['tidak_aktif', 'belum_diverifikasi', 'verifikasi_ditolak', 'lisensi_kedaluwarsa'];

    for (const status of disallowed) {
      const wrapper = mountModal({
        id: 1,
        number: 'AST-001',
        status,
        condition: 'bagus',
      });
      const tabIds = (wrapper.vm as any).tabs.map((t: any) => t.id);
      expect(tabIds).not.toContain('Perawatan');
    }

    // When status is allowed, Perawatan tab is present
    const allowedWrapper = mountModal({
      id: 2,
      number: 'AST-002',
      status: 'tersedia',
      condition: 'bagus',
    });
    const allowedTabIds = (allowedWrapper.vm as any).tabs.map((t: any) => t.id);
    expect(allowedTabIds).toContain('Perawatan');
  });

  describe('New Single-Column Asset Detail Layout & Dynamic Fields', () => {
    it('renders legacy_number ONLY when it differs from number', () => {
      // 1. Same number -> legacy number NOT rendered
      const wrapperSame = mountModal({
        id: 1,
        number: 'AST-001',
        legacy_number: 'AST-001',
        status: 'Tersedia',
        condition: 'Bagus',
      });
      expect(wrapperSame.text()).not.toContain('Nomor Aset Lama:');

      // 2. Different number -> legacy number rendered
      const wrapperDiff = mountModal({
        id: 2,
        number: 'AST-002',
        legacy_number: 'LEGACY-999',
        status: 'Tersedia',
        condition: 'Bagus',
      });
      expect(wrapperDiff.text()).toContain('Nomor Aset Lama:');
      expect(wrapperDiff.text()).toContain('LEGACY-999');
    });

    it('renders category and type together as Category (Type)', () => {
      const wrapper = mountModal({
        id: 1,
        number: 'AST-001',
        barang_category: 'Komputer',
        barang_subcategory: 'Laptop',
        status: 'Tersedia',
        condition: 'Bagus',
      });
      expect(wrapper.text()).toContain('Kategori:');
      expect(wrapper.text()).toContain('Komputer (Laptop)');
    });

    it('renders asset specification for all non-consumables and deduplicates brand equal to name', () => {
      // COMP category uses asset.specification
      const compWrapper = mountModal({
        id: 1,
        number: 'AST-COMP-01',
        barang_brand: 'Lenovo',
        barang_nama: 'ThinkPad T14',
        barang_specification: 'Base Model Spec',
        specification: 'Core i7 32GB 1TB SSD',
        barang_category_code: 'COMP',
        status: 'Tersedia',
        condition: 'Bagus',
      });
      expect(compWrapper.text()).toContain('Model:');
      expect(compWrapper.text()).toContain('Lenovo ThinkPad T14 Core i7 32GB 1TB SSD');
      expect(compWrapper.text()).not.toContain('Base Model Spec');

      // Non-COMP category also uses asset.specification
      const nonCompWrapper = mountModal({
        id: 2,
        number: 'AST-FURN-01',
        barang_brand: 'Informa',
        barang_nama: 'Ergonomic Chair',
        specification: 'Black Mesh Hydraulic',
        barang_category_code: 'FURN',
        status: 'Tersedia',
        condition: 'Bagus',
      });
      expect(nonCompWrapper.text()).toContain('Informa Ergonomic Chair Black Mesh Hydraulic');

      // Brand === Name deduplication (e.g., ETAP ETAP -> ETAP)
      const etapWrapper = mountModal({
        id: 3,
        number: 'AST-SOFT-01',
        barang_brand: 'ETAP',
        barang_nama: 'ETAP',
        specification: '20.6 Enterprise',
        barang_category_code: 'SOFT',
        status: 'Tersedia',
      });
      expect(etapWrapper.text()).toContain('ETAP 20.6 Enterprise');
      expect(etapWrapper.text()).not.toContain('ETAP ETAP');
    });

    it('renders Nopol for vehicle category only', () => {
      const vehicleWrapper = mountModal({
        id: 1,
        number: 'AST-VEH-01',
        barang_category: 'Kendaraan',
        vehicle_registration: 'B 1234 XYZ',
        status: 'Tersedia',
        condition: 'Bagus',
      });
      expect(vehicleWrapper.text()).toContain('Nopol:');
      expect(vehicleWrapper.text()).toContain('B 1234 XYZ');

      const nonVehicleWrapper = mountModal({
        id: 2,
        number: 'AST-NON-01',
        barang_category: 'Elektronik',
        vehicle_registration: 'B 1234 XYZ',
        status: 'Tersedia',
        condition: 'Bagus',
      });
      expect(nonVehicleWrapper.text()).not.toContain('Nopol:');
    });

    it('renders external link icon next to status when Dipinjam or Di-assign and valid request_id exists', () => {
      // Dipinjam with active_borrowing.request_number
      const borrowedWrapper = mountModal({
        id: 1,
        number: 'AST-001',
        status: 'Dipinjam (ST)',
        condition: 'Bagus',
        active_borrowing: { request_id: 123, request_number: 'REQ-0000123' },
      });
      const borrowLink = borrowedWrapper.find('a[href="/smart/requests/REQ-0000123"]');
      expect(borrowLink.exists()).toBe(true);
      expect(borrowLink.attributes('target')).toBe('_blank');

      // Di-assign with request_number -> now correctly routes to /smart/requests/REQ-0000200
      const assignedWrapper = mountModal({
        id: 2,
        number: 'AST-002',
        status: 'di_assign_lt',
        condition: 'bagus',
        active_borrowing: { user_id: 45, request_id: 200, request_number: 'REQ-0000200' },
      });
      const assignLink = assignedWrapper.find('a[href="/smart/requests/REQ-0000200"]');
      expect(assignLink.exists()).toBe(true);
      expect(assignLink.attributes('target')).toBe('_blank');

      // Di-assign resolving request_number via lifecycles FK
      const assignedWithLifecycleWrapper = mountModal({
        id: 4,
        number: 'AST-004',
        status: 'di_assign_lt',
        condition: 'bagus',
        lifecycles: [
          { id: 10, request_id: 300, request_number: 'REQ-0000300', action_type: 'assignment', status: 'di_assign_lt' }
        ],
      });
      const lifecycleLink = assignedWithLifecycleWrapper.find('a[href="/smart/requests/REQ-0000300"]');
      expect(lifecycleLink.exists()).toBe(true);
      expect(lifecycleLink.attributes('target')).toBe('_blank');

      // Di-assign without request_id -> external link is NOT rendered (only when valid)
      const invalidAssignedWrapper = mountModal({
        id: 5,
        number: 'AST-005',
        status: 'di_assign_lt',
        condition: 'bagus',
      });
      expect(invalidAssignedWrapper.find('a[title="Buka Halaman Peminjaman / Assignment"]').exists()).toBe(false);

      // tersedia -> No external link icon
      const availableWrapper = mountModal({
        id: 3,
        number: 'AST-003',
        status: 'tersedia',
        condition: 'bagus',
      });
      expect(availableWrapper.find('a[title="Buka Halaman Peminjaman / Assignment"]').exists()).toBe(false);
    });

    it('renders label Lokasi (not Lokasi Penyimpanan) and Jenis Peminjaman', async () => {
      const wrapper = mountModal({
        id: 1,
        number: 'AST-001',
        status: 'tersedia',
        condition: 'bagus',
        location: 'Gd. Utama Lt. 2',
        borrowing_type: 'lt',
      });

      expect(wrapper.text()).toContain('Lokasi:');
      expect(wrapper.text()).not.toContain('Lokasi Penyimpanan:');

      // Hidden initially under More Info
      expect(wrapper.text()).not.toContain('Jenis Peminjaman:');

      // Click More Info to reveal
      const moreInfoBtn = wrapper.findAll('button').find(b => b.text().includes('Info Lebih Lanjut'));
      expect(moreInfoBtn?.exists()).toBe(true);
      await moreInfoBtn?.trigger('click');

      expect(wrapper.text()).toContain('Jenis Peminjaman:');
      expect(wrapper.text()).toContain('LT');
    });

    it('formats project burden with project number', async () => {
      const wrapper = mountModal({
        id: 1,
        number: 'AST-001',
        status: 'tersedia',
        condition: 'bagus',
        burden: 'project',
        project_no: 'PRJ-2026-001',
        project_name: 'Smart Office Implementation',
      });

      // Expand More Info collapsible
      const moreInfoBtn = wrapper.findAll('button').find(b => b.text().includes('Info Lebih Lanjut'));
      await moreInfoBtn?.trigger('click');

      expect(wrapper.text()).toContain('Pembebanan:');
      expect(wrapper.text()).toContain('Project [PRJ-2026-001] Smart Office Implementation');
    });

    it('renders Category in bold and toggles collapsible More Info', async () => {
      const wrapper = mountModal({
        id: 1,
        number: 'AST-001',
        status: 'Tersedia',
        condition: 'Bagus',
        barang_category: 'Hardware',
        barang_subcategory: 'Laptop',
        price: 20000000,
        classification: 'Aset',
      });

      // Check Category is rendered bold
      const categoryParagraph = wrapper.findAll('p').find(p => p.text().includes('Kategori:'));
      expect(categoryParagraph?.classes()).toContain('font-bold');

      // Initial state: More Info hidden
      expect(wrapper.text()).not.toContain('Nilai:');
      expect(wrapper.text()).not.toContain('Klasifikasi:');

      // Click to expand
      const moreInfoBtn = wrapper.findAll('button').find(b => b.text().includes('Info Lebih Lanjut'));
      await moreInfoBtn?.trigger('click');

      expect(wrapper.text()).toContain('Nilai:');
      expect(wrapper.text()).toContain('Rp20.000.000');
      expect(wrapper.text()).toContain('Klasifikasi:');
    });

    it('renders active warranty in green below location, and expired/null warranty + serial_number in More Info above Last Update', async () => {
      setI18nLanguage('en');

      // 1. Active warranty (future date) -> primary section with emerald class
      const activeWrapper = mountModal({
        id: 1,
        number: 'AST-W1',
        status: 'Tersedia',
        condition: 'Bagus',
        location: 'HQ',
        serial_number: 'SN-ACT-1',
        warranty_date: '2099-12-31',
        updated_at: '17-11-2026 10:00',
      });
      const activeWarrantyP = activeWrapper.findAll('p').find(p => p.text().includes('Warranty End Date:'));
      expect(activeWarrantyP).toBeDefined();
      expect(activeWarrantyP!.text()).toContain('31-12-2099');
      expect(activeWarrantyP!.find('span').classes()).toContain('text-emerald-600');

      const moreBtn1 = activeWrapper.findAll('button').find(b => b.text().includes('More Info'));
      await moreBtn1?.trigger('click');
      expect(activeWrapper.text()).toContain('Serial Number: SN-ACT-1');

      // 2. Expired warranty -> More Info below Serial Number, above Last Update, with text-destructive
      const expiredWrapper = mountModal({
        id: 2,
        number: 'AST-W2',
        status: 'Tersedia',
        condition: 'Bagus',
        location: 'HQ',
        serial_number: null,
        warranty_date: '2020-01-15',
        updated_at: '17-11-2026 10:00',
      });
      expect(expiredWrapper.text()).not.toContain('Warranty End Date:');
      const moreBtn2 = expiredWrapper.findAll('button').find(b => b.text().includes('More Info'));
      await moreBtn2?.trigger('click');

      const expiredText = expiredWrapper.text();
      expect(expiredText).toContain('Serial Number: -');
      expect(expiredText).toContain('Warranty End Date: 15-01-2020');
      expect(expiredText.indexOf('Serial Number:')).toBeLessThan(expiredText.indexOf('Warranty End Date:'));
      expect(expiredText.indexOf('Warranty End Date:')).toBeLessThan(expiredText.indexOf('Last Update:'));
      const expiredWarrantyP = expiredWrapper.findAll('p').find(p => p.text().includes('Warranty End Date:'));
      expect(expiredWarrantyP!.find('span').classes()).toContain('text-destructive');
    });

    it('renders Ownership in More Info above Organizer', async () => {
      setI18nLanguage('en');
      const wrapper = mountModal({
        id: 3,
        number: 'AST-OWN-1',
        status: 'Tersedia',
        condition: 'Bagus',
        is_non_owned: true,
        lot_organizer: 'IT Dept',
      });
      const moreBtn = wrapper.findAll('button').find(b => b.text().includes('More Info'));
      await moreBtn?.trigger('click');

      const text = wrapper.text();
      expect(text).toContain('Ownership: Managed Only');
      expect(text.indexOf('Ownership:')).toBeLessThan(text.indexOf('Organizer:'));
    });

    it('displays Location Assignment PIC in User field without external request link', () => {
      setI18nLanguage('en');
      const wrapper = mountModal({
        id: 4,
        number: 'AST-LOC-PIC-1',
        status: 'di_assign_lt',
        condition: 'bagus',
        is_assigned_to_location: true,
        location_pic_id: 10,
        active_borrowing: {
          assignment_id: null,
          request_id: null,
          request_number: null,
          user_id: 10,
          user_name: 'Budi PIC',
          is_location_assignment: true,
        },
      });

      expect(wrapper.text()).toContain('User: Budi PIC');
      expect(wrapper.find('a[href*="/smart/requests/"]').exists()).toBe(false);
    });

    it('resolves Location Assignment PIC immediately from props.users with zero fetch calls', () => {
      setI18nLanguage('en');
      const fetchSpy = vi.fn();
      vi.stubGlobal('fetch', fetchSpy);

      try {
        const wrapper = mount(DetailAssetModal, {
          props: {
            open: true,
            asset: {
              id: 5,
              number: 'AST-LOC-PIC-2',
              status: 'di_assign_lt',
              condition: 'bagus',
              is_assigned_to_location: true,
              location_pic_id: 10,
            },
            users: [
              { id: 10, name: 'Budi PIC (99001)', employee_name: 'Budi PIC' },
            ],
          },
          global: {
            plugins: [i18n],
            stubs: { Teleport: true },
          },
        });

        expect(wrapper.text()).toContain('User: Budi PIC');
        expect(fetchSpy).not.toHaveBeenCalled();
      } finally {
        vi.unstubAllGlobals();
      }
    });

    it('updates User immediately on Detail Aset tab when fetched asynchronously without switching tabs', async () => {
      setI18nLanguage('en');
      const fetchSpy = vi.fn().mockResolvedValue({
        ok: true,
        json: async () => ({
          active_borrowing: {
            assignment_id: null,
            request_id: null,
            request_number: null,
            user_id: 11,
            user_name: 'Siti PIC',
            is_location_assignment: true,
          },
        }),
      });
      vi.stubGlobal('fetch', fetchSpy);

      try {
        const wrapper = mountModal({
          id: 6,
          number: 'AST-LOC-PIC-3',
          status: 'di_assign_lt',
          condition: 'bagus',
          is_assigned_to_location: true,
          location_pic_id: 11,
        });

        await Promise.resolve();
        await Promise.resolve();
        await wrapper.vm.$nextTick();

        expect(fetchSpy).toHaveBeenCalledTimes(1);
        expect(wrapper.text()).toContain('User: Siti PIC');
      } finally {
        vi.unstubAllGlobals();
      }
    });

    it('places Edit Detail Aset tab immediately after Detail Aset and removes the Edit footer button', async () => {
      setI18nLanguage('en');
      const asset = {
        id: 7,
        number: 'AST-EDIT-TAB-1',
        status: 'Tersedia',
        condition: 'Bagus',
      };
      const wrapper = mountModal(asset);
      const vm = wrapper.vm as any;

      const tabIds = vm.tabs.map((t: any) => t.id);
      expect(tabIds[0]).toBe('Detail Aset');
      expect(tabIds[1]).toBe('Edit Detail Aset');

      const footerEditBtn = wrapper.findAll('button').find(b => b.text().includes('Edit Asset Detail'));
      expect(footerEditBtn).toBeUndefined();
    });

    it('lazy-loads edit options only when switching to Edit Detail Aset tab when props are missing', async () => {
      const fetchSpy = vi.fn().mockResolvedValue({
        ok: true,
        json: async () => ({
          locations: [{ id: 1, name: 'HQ' }],
          projects: [{ id: 2, no_project: 'PRJ-1', project_name: 'Alpha' }],
          users: [{ id: 3, name: 'Admin' }],
        }),
      });
      vi.stubGlobal('fetch', fetchSpy);

      try {
        const asset = { id: 7, number: 'AST-LAZY-1', status: 'Tersedia', condition: 'Bagus' };
        const wrapper = mountModal(asset);
        const vm = wrapper.vm as any;

        expect(fetchSpy).not.toHaveBeenCalled();

        vm.detailActiveTab = 'Edit Detail Aset';
        await wrapper.vm.$nextTick();
        await Promise.resolve();
        await Promise.resolve();

        expect(wrapper.emitted('request-edit-options')).toBeTruthy();
        expect(fetchSpy).toHaveBeenCalledWith(
          '/smart/stock-management/assets/edit-options',
          expect.objectContaining({ headers: expect.any(Object) })
        );
      } finally {
        vi.unstubAllGlobals();
      }
    });

    it('keeps modal open, refreshes asset data, and switches to Detail Aset after saving on Edit, Maintenance, or Follow-Up tabs', async () => {
      const makeFetchFor = (updatedNumber: string, updatedCondition: string, updatedStatus: string) =>
        vi.fn().mockResolvedValue({
          ok: true,
          json: async () => ({
            id: 7,
            number: updatedNumber,
            status: updatedStatus,
            condition: updatedCondition,
            location: 'Ruang Baru',
            lifecycles: [{ id: 99, action_type: 'Updated' }],
          }),
        });

      // 1. Edit tab save
      vi.stubGlobal('fetch', makeFetchFor('AST-UPDATED-1', 'Rusak', 'Tersedia'));
      try {
        const wrapper = mountModal({ id: 7, number: 'AST-OLD-1', status: 'Tersedia', condition: 'Bagus', location: 'Gudang' });
        const vm = wrapper.vm as any;

        vm.detailActiveTab = 'Edit Detail Aset';
        await vm.handleEditSaved();
        await wrapper.vm.$nextTick();

        expect(wrapper.emitted('update:open')).toBeUndefined();
        expect(vm.detailActiveTab).toBe('Detail Aset');
        expect(wrapper.text()).toContain('AST-UPDATED-1');
        expect(wrapper.text()).toContain('Ruang Baru');
        await flushPromises();
        wrapper.unmount();
      } finally {
        vi.unstubAllGlobals();
      }

      // 2. Maintenance tab save
      vi.stubGlobal('fetch', makeFetchFor('AST-MAINT-1', 'Bagus', 'Tersedia'));
      try {
        const wrapper = mountModal({ id: 7, number: 'AST-MAINT-1', status: 'Tersedia', condition: 'Rusak', location: 'Gudang' });
        const vm = wrapper.vm as any;

        vm.detailActiveTab = 'Perawatan';
        await vm.handleMaintenanceSaved({ maintenance: {}, assetCondition: 'Bagus' });
        await wrapper.vm.$nextTick();

        expect(wrapper.emitted('update:open')).toBeUndefined();
        expect(vm.detailActiveTab).toBe('Detail Aset');
        expect(wrapper.text()).toContain('Bagus');
        await flushPromises();
        wrapper.unmount();
      } finally {
        vi.unstubAllGlobals();
      }

      // 3. Invalid Assignment Follow-Up tab save
      vi.stubGlobal('fetch', makeFetchFor('AST-FOLLOWUP-1', 'Bagus', 'Tersedia'));
      try {
        const wrapper = mountModal({ id: 7, number: 'AST-FOLLOWUP-1', status: 'Assignment Tak Valid', condition: 'Bagus' });
        const vm = wrapper.vm as any;

        vm.detailActiveTab = 'Tindak Lanjut';
        await vm.handleFollowUpSaved();
        await wrapper.vm.$nextTick();

        expect(wrapper.emitted('update:open')).toBeUndefined();
        expect(vm.detailActiveTab).toBe('Detail Aset');
        expect(wrapper.text()).toContain('Tersedia');
        await flushPromises();
        wrapper.unmount();
      } finally {
        vi.unstubAllGlobals();
      }
    });

    it('renders CorrectiveMaintenanceHistoryTab with SMART, AMS, and TiSu records including categories and attachments', async () => {
      const mockHistory = [
        {
          id: 1,
          asset_id: 42,
          source: 'smart',
          code: 'SMART-01',
          category: 'Hardware',
          category_detail: 'Troubleshoot dan Perbaikan Hardware',
          subject_problem: 'Kipas berisik',
          action_solution: 'Ganti thermal paste',
          cost: 150000,
          maintained_at: '2026-12-01',
          formatted_maintained_at: '01/12/2026',
          maintainer_name: 'Admin ICT',
          maintainer_employee_id: '306117',
          user_name: 'User A',
          user_employee_id: '245382',
          problem_attachments: [{ name: 'before.jpg', url: '/media/inventory/maintenance/before.jpg' }],
          solution_attachments: [{ name: 'after.jpg', url: '/media/inventory/maintenance/after.jpg' }],
        },
        {
          id: 'tisu-3593',
          asset_id: 42,
          source: 'tisu',
          code: '0089-1126',
          category: 'Hardware',
          category_detail: 'Maintenance Hardware',
          subject_problem: 'Permintaan penggantian baterai',
          action_solution: 'Penggantian baterai baru',
          cost: 650000,
          maintained_at: '2026-11-25',
          formatted_maintained_at: '25/11/2026',
          maintainer_name: 'Tech Closer',
          maintainer_employee_id: '225164',
          user_name: '-',
          user_employee_id: '265668',
          problem_attachments: [{ name: 'battery.png', url: 'https://tisu.example.com/storage/battery.png' }],
          solution_attachments: [],
        },
        {
          id: 2,
          asset_id: 42,
          source: 'ams',
          code: 'AMS-2022',
          category: null,
          category_detail: null,
          subject_problem: 'Layar berkedip',
          action_solution: 'Ganti panel LCD',
          cost: 850000,
          maintained_at: '2022-08-15',
          formatted_maintained_at: '15/08/2022',
          maintainer_name: '-',
          maintainer_employee_id: '-',
          user_name: '-',
          user_employee_id: '-',
          problem_attachments: [],
          solution_attachments: [],
        },
      ];

      vi.stubGlobal('fetch', vi.fn().mockResolvedValue({
        ok: true,
        json: async () => ({ maintenances: mockHistory, users: [], categories: [] }),
      }));

      try {
        const modalWrapper = mountModal({ id: 42, number: 'AST-042', status: 'tersedia', condition: 'bagus' });
        const tabIds = (modalWrapper.vm as any).tabs.map((t: any) => t.id);
        expect(tabIds).toContain('Riwayat Perawatan');

        const histWrapper = mount(CorrectiveMaintenanceHistoryTab, {
          props: { asset: { id: 42 }, refreshKey: 0 },
          global: { plugins: [i18n] },
        });
        await flushPromises();

        const text = histWrapper.text();
        expect(text).toContain('SMART-01');
        expect(text).toContain('0089-1126');
        expect(text).toContain('AMS-2022');
        expect(text).toContain('Permintaan penggantian baterai');
        expect(text).toContain('Penggantian baterai baru');
        expect(text).toContain('Hardware');
        expect(text).toContain('before.jpg');
        expect(text).toContain('after.jpg');
        expect(text).toContain('battery.png');
        expect(text).toContain('265668');
        expect(text).toContain('Petugas/Admin & User');

        const searchInput = histWrapper.find('input');
        expect(searchInput.attributes('placeholder')).toContain('petugas/admin');
        expect(searchInput.attributes('placeholder')).not.toContain('kategori');

        // Plaintext source formatting (no badge pill classes)
        expect(histWrapper.html()).not.toContain('bg-sky-50');
        expect(histWrapper.html()).not.toContain('bg-amber-50');
        expect(histWrapper.html()).not.toContain('bg-emerald-50');

        // Code/Reference cell centered on X and Y axes
        const codeCell = histWrapper.findAll('td').find((td) => td.text().trim() === 'SMART-01');
        expect(codeCell).toBeDefined();
        expect(codeCell!.classes()).toContain('text-center');
        expect(codeCell!.classes()).toContain('align-middle');

        // Search matches maintainer_name, but does NOT match category/category_detail
        (histWrapper.vm as any).searchQuery = 'Tech Closer';
        await flushPromises();
        expect(histWrapper.text()).toContain('0089-1126');
        expect(histWrapper.text()).not.toContain('SMART-01');

        (histWrapper.vm as any).searchQuery = 'Troubleshoot dan Perbaikan Hardware';
        await flushPromises();
        expect(histWrapper.text()).not.toContain('SMART-01');

        (histWrapper.vm as any).searchQuery = '';
        await flushPromises();

        // Filter by Category and Category Detail
        (histWrapper.vm as any).categoryFilter = 'Hardware';
        await flushPromises();
        expect(histWrapper.text()).toContain('SMART-01');
        expect(histWrapper.text()).toContain('0089-1126');
        expect(histWrapper.text()).not.toContain('AMS-2022');

        (histWrapper.vm as any).categoryDetailFilter = 'Maintenance Hardware';
        await flushPromises();
        expect(histWrapper.text()).toContain('0089-1126');
        expect(histWrapper.text()).not.toContain('SMART-01');

        // English locale header & placeholder check
        setI18nLanguage('en');
        await flushPromises();
        expect(histWrapper.text()).toContain('Maintainer & User');
        expect(histWrapper.find('input').attributes('placeholder')).toContain('maintainer');
        expect(histWrapper.find('input').attributes('placeholder')).not.toContain('category');
        setI18nLanguage('id');
      } finally {
        vi.unstubAllGlobals();
      }
    });

    it('auto-selects current borrower/assignee user_id when activeBorrowing resolves asynchronously', async () => {
      resetCorrectiveMaintenanceFormCache();
      vi.stubGlobal('fetch', vi.fn().mockResolvedValue({
        ok: true,
        json: async () => ({ users: [{ id: 42, name: 'Budi (245382)' }], categories: [] }),
      }));

      try {
        const assetRef = ref<any>({ id: 99, status: 'di_assign_lt', lot_organizer: 'ICT' });
        const activeBorrowingRef = ref<any>(undefined);

        let composableApi: ReturnType<typeof useCorrectiveMaintenanceForm> | null = null;
        const Harness = {
          template: '<div />',
          setup() {
            composableApi = useCorrectiveMaintenanceForm(
              () => assetRef.value,
              () => [{ id: 42, name: 'Budi (245382)' }],
              () => {},
              undefined,
              () => activeBorrowingRef.value
            );
            return {};
          },
        };

        const wrapper = mount(Harness, { global: { plugins: [i18n] } });
        expect(composableApi!.form.value.user_id).toBe('');

        // Simulate async DetailAssetModal fetchAssetDetailsIfNeeded resolving active_borrowing
        activeBorrowingRef.value = { user_id: 42, user_name: 'Budi' };
        await flushPromises();

        expect(composableApi!.form.value.user_id).toBe(42);
        wrapper.unmount();
      } finally {
        vi.unstubAllGlobals();
      }
    });

    it('computes Auto-OK preventive schedule eligibility across 7-day boundary, overdue, and short-interval guards', () => {
      const monthly = {
        interval_value: 1,
        interval_unit: 'month' as const,
        due_day: 15,
        next_due_at: '2026-12-15T00:00:00+07:00',
        next_due_at_formatted: '15-12-2026',
        is_active: true,
      };
      expect(isScheduleEligibleForCorrectiveAutoOk(monthly, '2026-12-07')).toBe(false);
      expect(isScheduleEligibleForCorrectiveAutoOk(monthly, '2026-12-08')).toBe(true);
      expect(isScheduleEligibleForCorrectiveAutoOk(monthly, '2026-12-15')).toBe(true);
      expect(isScheduleEligibleForCorrectiveAutoOk(monthly, '2026-12-25')).toBe(true);

      const weekly = {
        interval_value: 1,
        interval_unit: 'week' as const,
        due_day: null,
        next_due_at: '2026-12-20T00:00:00+07:00',
        next_due_at_formatted: '20-12-2026',
        is_active: true,
      };
      expect(isScheduleEligibleForCorrectiveAutoOk(weekly, '2026-12-13')).toBe(false);
      expect(isScheduleEligibleForCorrectiveAutoOk(weekly, '2026-12-14')).toBe(true);

      const daily = {
        interval_value: 1,
        interval_unit: 'day' as const,
        due_day: null,
        next_due_at: '2026-12-20T00:00:00+07:00',
        next_due_at_formatted: '20-12-2026',
        is_active: true,
      };
      expect(isScheduleEligibleForCorrectiveAutoOk(daily, '2026-12-19')).toBe(false);
      expect(isScheduleEligibleForCorrectiveAutoOk(daily, '2026-12-20')).toBe(true);
    });

    it('exposes eligibleAutoOkSchedules only when post-condition is bagus and resets auto_ok_preventive when ineligible', async () => {
      resetCorrectiveMaintenanceFormCache();
      vi.stubGlobal('fetch', vi.fn().mockResolvedValue({
        ok: true,
        json: async () => ({
          users: [{ id: 42, name: 'Budi (245382)' }],
          categories: [],
          preventive_maintenance_summaries: [
            {
              id: 10,
              schedule_id: 10,
              interval_value: 1,
              interval_unit: 'month',
              due_day: 15,
              due_month: null,
              instruction: null,
              reminder_days_before: 3,
              is_active: true,
              last_performed_at: null,
              last_result: 'not_ok',
              next_due_at: '2026-12-15T00:00:00+07:00',
              next_due_at_formatted: '15-12-2026',
            },
          ],
        }),
      }));

      try {
        const assetRef = ref<any>({ id: 99, condition: 'rusak', lot_organizer: 'CFS' });
        let composableApi: ReturnType<typeof useCorrectiveMaintenanceForm> | null = null;
        const Harness = {
          template: '<div />',
          setup() {
            composableApi = useCorrectiveMaintenanceForm(
              () => assetRef.value,
              () => [{ id: 42, name: 'Budi (245382)' }],
              () => {}
            );
            return {};
          },
        };

        const wrapper = mount(Harness, { global: { plugins: [i18n] } });
        await flushPromises();

        composableApi!.form.value.maintained_at = '2026-12-12';
        expect(composableApi!.canAutoOkPreventive.value).toBe(false);

        composableApi!.form.value.condition = 'bagus';
        await flushPromises();
        expect(composableApi!.canAutoOkPreventive.value).toBe(true);
        expect(composableApi!.form.value.auto_ok_preventive).toBe(false);

        composableApi!.form.value.auto_ok_preventive = true;
        composableApi!.form.value.condition = 'rusak';
        await flushPromises();
        expect(composableApi!.canAutoOkPreventive.value).toBe(false);
        expect(composableApi!.form.value.auto_ok_preventive).toBe(false);

        wrapper.unmount();
      } finally {
        vi.unstubAllGlobals();
      }
    });
  });
});
