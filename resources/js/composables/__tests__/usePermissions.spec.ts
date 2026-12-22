import { describe, it, expect, vi, beforeEach } from 'vitest';
import { usePermissions } from '../usePermissions';
import { usePage } from '@inertiajs/vue3';

vi.mock('@inertiajs/vue3', () => ({
    usePage: vi.fn(),
}));

describe('usePermissions composable', () => {
    beforeEach(() => {
        vi.clearAllMocks();
    });

    it('returns empty roles and permissions for guest/unauthenticated user', () => {
        vi.mocked(usePage).mockReturnValue({
            props: {
                auth: {
                    user: null,
                    roles: [],
                    permissions: [],
                },
            },
        } as any);

        const { roles, permissions, isSuperadmin, isAdmin, defaultOrganizerName, can, canAll, hasRole } = usePermissions();

        expect(roles.value).toEqual([]);
        expect(permissions.value).toEqual([]);
        expect(isSuperadmin.value).toBe(false);
        expect(isAdmin.value).toBe(false);
        expect(defaultOrganizerName.value).toBe('');
        expect(can('inventory.view')).toBe(false);
        expect(canAll(['inventory.view', 'inventory.manage'])).toBe(false);
        expect(hasRole('admin_cfs')).toBe(false);
    });

    it('correctly evaluates permissions for regular user', () => {
        vi.mocked(usePage).mockReturnValue({
            props: {
                auth: {
                    user: { id: 10, name: 'Standard User', role: 'user' },
                    roles: ['user'],
                    permissions: ['dashboard.user.view', 'requests.create', 'requests.view_own'],
                },
            },
        } as any);

        const { can, canAll, hasRole, isSuperadmin, isAdmin } = usePermissions();

        expect(isSuperadmin.value).toBe(false);
        expect(isAdmin.value).toBe(false);
        expect(hasRole('user')).toBe(true);
        expect(hasRole('admin_cfs')).toBe(false);
        expect(hasRole(['manager', 'user'])).toBe(true);

        expect(can('requests.create')).toBe(true);
        expect(can(['inventory.manage', 'requests.create'])).toBe(true);
        expect(can('inventory.manage')).toBe(false);

        expect(canAll(['dashboard.user.view', 'requests.create'])).toBe(true);
        expect(canAll(['requests.create', 'master.manage'])).toBe(false);
    });

    it('grants full wildcard access to superadmin without requiring explicit permissions', () => {
        vi.mocked(usePage).mockReturnValue({
            props: {
                auth: {
                    user: { id: 1, name: 'Superadmin User', role: 'superadmin', employee_id: '265656' },
                    roles: ['superadmin'],
                    permissions: ['access.manage'],
                },
            },
        } as any);

        const { isSuperadmin, isAdmin, defaultOrganizerName, can, canAll, hasRole } = usePermissions();

        expect(isSuperadmin.value).toBe(true);
        expect(isAdmin.value).toBe(true);
        expect(defaultOrganizerName.value).toBe('');
        expect(hasRole('superadmin')).toBe(true);

        // Wildcard check: even permissions not listed in permissions array evaluate to true
        expect(can('access.manage')).toBe(true);
        expect(can('inventory.delete_everything')).toBe(true);
        expect(can(['unknown.perm1', 'unknown.perm2'])).toBe(true);
        expect(canAll(['inventory.view', 'nonexistent.perm'])).toBe(true);
    });

    it('evaluates admin_cfs and admin_ict roles and defaultOrganizerName correctly', () => {
        vi.mocked(usePage).mockReturnValue({
            props: {
                auth: {
                    user: { id: 2, name: 'Admin CFS User', role: 'admin_cfs', employee_id: '255578' },
                    roles: ['admin_cfs'],
                    permissions: ['inventory.view', 'inventory.manage', 'master.manage'],
                },
            },
        } as any);

        const cfsPerms = usePermissions();

        expect(cfsPerms.isSuperadmin.value).toBe(false);
        expect(cfsPerms.isAdmin.value).toBe(true);
        expect(cfsPerms.defaultOrganizerName.value).toBe('CFS');
        expect(cfsPerms.hasRole('admin_cfs')).toBe(true);
        expect(cfsPerms.hasRole('superadmin')).toBe(false);
        expect(cfsPerms.can('inventory.manage')).toBe(true);
        expect(cfsPerms.can('access.manage')).toBe(false);

        vi.mocked(usePage).mockReturnValue({
            props: {
                auth: {
                    user: { id: 3, name: 'Admin ICT User', role: 'admin_ict', employee_id: '053573' },
                    roles: ['admin_ict'],
                    permissions: ['inventory.view', 'inventory.manage', 'master.manage'],
                },
            },
        } as any);

        const ictPerms = usePermissions();

        expect(ictPerms.isSuperadmin.value).toBe(false);
        expect(ictPerms.isAdmin.value).toBe(true);
        expect(ictPerms.defaultOrganizerName.value).toBe('ICT');
        expect(ictPerms.hasRole('admin_ict')).toBe(true);
    });

    it('evaluates organizer_cfs and organizer_ict roles and defaultOrganizerName correctly', () => {
        vi.mocked(usePage).mockReturnValue({
            props: {
                auth: {
                    user: { id: 4, name: 'Organizer CFS User', role: 'organizer_cfs', employee_id: '140133' },
                    roles: ['organizer_cfs'],
                    permissions: [
                        'inventory.view',
                        'inventory.manage',
                        'inventory.maintenance',
                        'inventory.preventive_maintenance.manage',
                        'inventory.preventive_maintenance.notify',
                        'master.view',
                    ],
                },
            },
        } as any);

        const orgCfsPerms = usePermissions();

        expect(orgCfsPerms.isSuperadmin.value).toBe(false);
        expect(orgCfsPerms.isAdmin.value).toBe(true);
        expect(orgCfsPerms.defaultOrganizerName.value).toBe('CFS');
        expect(orgCfsPerms.hasRole('organizer_cfs')).toBe(true);
        expect(orgCfsPerms.can('inventory.maintenance')).toBe(true);
        expect(orgCfsPerms.can('inventory.preventive_maintenance.manage')).toBe(true);
        expect(orgCfsPerms.can('inventory.preventive_maintenance.notify')).toBe(true);
        expect(orgCfsPerms.can('inventory.borrow')).toBe(false);
        expect(orgCfsPerms.can('master.manage')).toBe(false);

        vi.mocked(usePage).mockReturnValue({
            props: {
                auth: {
                    user: { id: 5, name: 'Organizer ICT User', role: 'organizer_ict', employee_id: '999999' },
                    roles: ['organizer_ict'],
                    permissions: [
                        'inventory.view',
                        'inventory.manage',
                        'inventory.maintenance',
                        'inventory.preventive_maintenance.manage',
                        'inventory.preventive_maintenance.notify',
                        'master.view',
                    ],
                },
            },
        } as any);

        const orgIctPerms = usePermissions();

        expect(orgIctPerms.isSuperadmin.value).toBe(false);
        expect(orgIctPerms.isAdmin.value).toBe(true);
        expect(orgIctPerms.defaultOrganizerName.value).toBe('ICT');
        expect(orgIctPerms.hasRole('organizer_ict')).toBe(true);
    });
});
