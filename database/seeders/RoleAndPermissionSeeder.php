<?php

namespace Database\Seeders;

use App\Models\Auth\Permission;
use App\Models\Auth\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class RoleAndPermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Roles definition
        $rolesData = [
            'superadmin' => [
                'label' => 'Superadmin',
                'description' => 'System super administrator with full unrestricted access.',
            ],
            'admin_cfs' => [
                'label' => 'Admin CFS',
                'description' => 'CFS administrative user with full inventory, request, and master data management privileges.',
            ],
            'admin_ict' => [
                'label' => 'Admin ICT',
                'description' => 'ICT administrative user with full inventory, request, and master data management privileges.',
            ],
            'organizer_cfs' => [
                'label' => 'Organizer CFS',
                'description' => 'CFS technician/support organizer handling inventory maintenance, status changes, and stock monitoring without borrowing or request management.',
            ],
            'organizer_ict' => [
                'label' => 'Organizer ICT',
                'description' => 'ICT technician/support organizer handling inventory maintenance, status changes, and stock monitoring without borrowing or request management.',
            ],
            'ifs_manager' => [
                'label' => 'IFS Manager',
                'description' => 'IFS Department Manager handling inventory audits, asset status approvals, and department approvals.',
            ],
            'manager' => [
                'label' => 'DM/PM',
                'description' => 'Managers approving requisitions and managing project allocations.',
            ],
            'user' => [
                'label' => 'Employee',
                'description' => 'Standard employee with catalog browsing, cart management, and request tracking capabilities.',
            ],
        ];

        $roles = [];
        foreach ($rolesData as $name => $data) {
            $roles[$name] = Role::updateOrCreate(
                ['name' => $name],
                [
                    'label' => $data['label'],
                    'description' => $data['description'],
                ]
            );
        }

        // Remove legacy 'admin' role and migrate any attached users to 'admin_cfs'
        $legacyAdminRole = Role::where('name', 'admin')->first();
        if ($legacyAdminRole) {
            $legacyAdminUserIds = \Illuminate\Support\Facades\DB::connection('SMART')
                ->table('user_roles')
                ->where('role_id', $legacyAdminRole->id)
                ->pluck('user_id')
                ->all();

            foreach ($legacyAdminUserIds as $uid) {
                \Illuminate\Support\Facades\DB::connection('SMART')
                    ->table('user_roles')
                    ->updateOrInsert(
                        ['user_id' => $uid, 'role_id' => $roles['admin_cfs']->id],
                        ['created_at' => now(), 'updated_at' => now()]
                    );
            }

            \Illuminate\Support\Facades\DB::connection('SMART')->table('user_roles')->where('role_id', $legacyAdminRole->id)->delete();
            \Illuminate\Support\Facades\DB::connection('SMART')->table('role_permissions')->where('role_id', $legacyAdminRole->id)->delete();
            $legacyAdminRole->delete();
        }

        // 2. Granular Permissions definition
        $permissionsData = [
            // Dashboard
            ['name' => 'dashboard.admin.view', 'label' => 'View Admin Dashboard', 'group' => 'dashboard'],
            ['name' => 'dashboard.user.view', 'label' => 'View User Dashboard', 'group' => 'dashboard'],

            // Master Data
            ['name' => 'master.view', 'label' => 'View Master Data', 'group' => 'master'],
            ['name' => 'master.manage', 'label' => 'Manage Master Data (Categories, Locations, etc.)', 'group' => 'master'],

            // Inventory
            ['name' => 'inventory.view', 'label' => 'View Inventory Catalog, Lots & Assets', 'group' => 'inventory'],
            ['name' => 'inventory.manage', 'label' => 'Manage Inventory Items, Lots, and Units', 'group' => 'inventory'],
            ['name' => 'inventory.borrow', 'label' => 'Perform Direct Unit Borrow & Return', 'group' => 'inventory'],
            ['name' => 'inventory.manual_request', 'label' => 'Create Manual Stock Requests', 'group' => 'inventory'],
            ['name' => 'inventory.status_approval.request', 'label' => 'Submit Unit Status Change Requests', 'group' => 'inventory'],
            ['name' => 'inventory.status_approval.decide', 'label' => 'Approve or Reject Unit Status Changes', 'group' => 'inventory'],
            ['name' => 'inventory.opname.perform', 'label' => 'Perform Asset Opname Verification and Follow-Ups', 'group' => 'inventory'],
            ['name' => 'inventory.maintenance', 'label' => 'Record and Manage Asset Maintenance History', 'group' => 'inventory'],
            ['name' => 'inventory.preventive_maintenance.manage', 'label' => 'Manage Preventive Maintenance Schedules and Records', 'group' => 'inventory'],
            ['name' => 'inventory.preventive_maintenance.notify', 'label' => 'Receive Preventive Maintenance Digest Reminders', 'group' => 'inventory'],
            ['name' => 'inventory.export', 'label' => 'Export Inventory Data (Excel & PDF)', 'group' => 'inventory'],

            // Requests / Requisitions
            ['name' => 'requests.create', 'label' => 'Create and Submit Requisitions (Cart)', 'group' => 'requests'],
            ['name' => 'requests.view_own', 'label' => 'View Own Requisition History & Cancel', 'group' => 'requests'],
            ['name' => 'requests.approve', 'label' => 'Approve or Reject Subordinate Requisitions', 'group' => 'requests'],
            ['name' => 'requests.inbox.view', 'label' => 'View Approved Requests Inbox', 'group' => 'requests'],
            ['name' => 'requests.confirm', 'label' => 'Confirm and Review Requisitions', 'group' => 'requests'],
            ['name' => 'requests.fulfill', 'label' => 'Allocate Units/Lots and Confirm Fulfillment', 'group' => 'requests'],
            ['name' => 'requests.handover', 'label' => 'Schedule and Process Item Handovers', 'group' => 'requests'],
            ['name' => 'requests.returns', 'label' => 'Process and Confirm Item Returns', 'group' => 'requests'],
            ['name' => 'requests.archive.view', 'label' => 'View Requisition Archive', 'group' => 'requests'],

            // Directory / Karyawan
            ['name' => 'karyawan.view', 'label' => 'View Employee Directory and Active Loans', 'group' => 'karyawan'],

            // Logs
            ['name' => 'log.view', 'label' => 'View Inventory Activity Logs and Asset Logs', 'group' => 'log'],

            // Notifications
            ['name' => 'notifications.manage', 'label' => 'View and Manage Personal Notifications', 'group' => 'notifications'],

            // Access Management (Exclusive to Superadmin)
            ['name' => 'access.manage', 'label' => 'Manage System Roles and Permissions', 'group' => 'access'],
        ];

        // Cleanup old granular access permissions if previously seeded
        $obsoleteAccessPermissions = ['access.view', 'access.users.manage', 'access.roles.manage', 'access.permissions.manage', 'access.sync'];
        $obsoleteIds = Permission::whereIn('name', $obsoleteAccessPermissions)->pluck('id');
        if ($obsoleteIds->isNotEmpty()) {
            \Illuminate\Support\Facades\DB::connection('SMART')->table('role_permissions')->whereIn('permission_id', $obsoleteIds)->delete();
            Permission::whereIn('id', $obsoleteIds)->delete();
        }

        $permissions = [];
        foreach ($permissionsData as $pData) {
            $permissions[$pData['name']] = Permission::firstOrCreate(
                ['name' => $pData['name']],
                [
                    'label' => $pData['label'],
                    'group' => $pData['group'],
                ]
            );
        }

        // 3. Map permissions to roles
        $isProduction = app()->isProduction();
        $isAlreadySeeded = $this->isAlreadySeeded();
        $shouldSyncPermissions = !$isProduction || !$isAlreadySeeded || $this->shouldForceSync();

        if ($shouldSyncPermissions) {
            $allPermissionIds = collect($permissions)->pluck('id')->all();

            // Superadmin gets all permissions (including access.manage)
            $roles['superadmin']->permissions()->sync($allPermissionIds);

            // Admin CFS & Admin ICT get all permissions EXCEPT access management (exclusive to superadmin),
            // manager approval decisions (exclusive to IFS Manager / superadmin),
            // and preventive maintenance digest notifications (exclusive to organizer_* by default).
            $adminPermissionIds = collect($permissions)
                ->filter(fn($p) => $p->group !== 'access'
                    && $p->name !== 'inventory.status_approval.decide'
                    && $p->name !== 'inventory.preventive_maintenance.notify')
                ->pluck('id')
                ->all();
            $roles['admin_cfs']->permissions()->sync($adminPermissionIds);
            $roles['admin_ict']->permissions()->sync($adminPermissionIds);

            // Organizer CFS & Organizer ICT get admin permissions EXCEPT borrowing, requests, opname, export, and master data mutations
            $organizerExcludedPermissions = [
                'inventory.borrow',
                'inventory.export',
                'inventory.manual_request',
                'inventory.status_approval.request',
                'inventory.opname.perform',
                'master.manage',
                'requests.archive.view',
                'requests.confirm',
                'requests.fulfill',
                'requests.handover',
                'requests.inbox.view',
                'requests.returns',
            ];
            $organizerPermissionIds = collect($permissions)
                ->filter(fn($p) => $p->group !== 'access'
                    && $p->name !== 'inventory.status_approval.decide'
                    && !in_array($p->name, $organizerExcludedPermissions, true))
                ->pluck('id')
                ->all();
            $roles['organizer_cfs']->permissions()->sync($organizerPermissionIds);
            $roles['organizer_ict']->permissions()->sync($organizerPermissionIds);

            // IFS Manager permissions
            $ifsManagerPermissions = [
                'dashboard.admin.view',
                'dashboard.user.view',
                'inventory.view',
                'inventory.status_approval.decide',
                'requests.create',
                'requests.view_own',
                'requests.approve',
                'karyawan.view',
                'log.view',
                'notifications.manage',
            ];
            $roles['ifs_manager']->permissions()->sync(
                collect($ifsManagerPermissions)->map(fn($name) => $permissions[$name]->id)->all()
            );

            // Manager permissions
            $managerPermissions = [
                'dashboard.user.view',
                'requests.create',
                'requests.view_own',
                'requests.approve',
                'notifications.manage',
            ];
            $roles['manager']->permissions()->sync(
                collect($managerPermissions)->map(fn($name) => $permissions[$name]->id)->all()
            );

            // Regular User permissions
            $userPermissions = [
                'dashboard.user.view',
                'requests.create',
                'requests.view_own',
                'notifications.manage',
            ];
            $roles['user']->permissions()->sync(
                collect($userPermissions)->map(fn($name) => $permissions[$name]->id)->all()
            );

            if ($isProduction && $isAlreadySeeded) {
                $this->command?->warn('FORCE_ROLE_SEED detected: Reset all role permissions to factory defaults in production.');
            }
        } else {
            // Ensure newly added organizer roles still receive factory permissions if unseeded in production
            $organizerExcludedPermissions = [
                'inventory.borrow',
                'inventory.export',
                'inventory.manual_request',
                'inventory.status_approval.request',
                'inventory.opname.perform',
                'master.manage',
                'requests.archive.view',
                'requests.confirm',
                'requests.fulfill',
                'requests.handover',
                'requests.inbox.view',
                'requests.returns',
            ];
            $organizerPermissionIds = collect($permissions)
                ->filter(fn($p) => $p->group !== 'access'
                    && $p->name !== 'inventory.status_approval.decide'
                    && !in_array($p->name, $organizerExcludedPermissions, true))
                ->pluck('id')
                ->all();
            foreach (['organizer_cfs', 'organizer_ict'] as $organizerRoleName) {
                if (!$roles[$organizerRoleName]->permissions()->exists()) {
                    $roles[$organizerRoleName]->permissions()->sync($organizerPermissionIds);
                }
            }

            // Safely attach newly introduced Opname permissions to factory roles without resetting custom role grants
            if ($permissions['inventory.opname.perform']->wasRecentlyCreated) {
                $roles['superadmin']->permissions()->syncWithoutDetaching([$permissions['inventory.opname.perform']->id]);
                $roles['admin_cfs']->permissions()->syncWithoutDetaching([$permissions['inventory.opname.perform']->id]);
                $roles['admin_ict']->permissions()->syncWithoutDetaching([$permissions['inventory.opname.perform']->id]);
            }

            // Safely attach newly introduced Preventive Maintenance manage permission to admin and organizer roles
            if ($permissions['inventory.preventive_maintenance.manage']->wasRecentlyCreated) {
                $roles['superadmin']->permissions()->syncWithoutDetaching([$permissions['inventory.preventive_maintenance.manage']->id]);
                $roles['admin_cfs']->permissions()->syncWithoutDetaching([$permissions['inventory.preventive_maintenance.manage']->id]);
                $roles['admin_ict']->permissions()->syncWithoutDetaching([$permissions['inventory.preventive_maintenance.manage']->id]);
                $roles['organizer_cfs']->permissions()->syncWithoutDetaching([$permissions['inventory.preventive_maintenance.manage']->id]);
                $roles['organizer_ict']->permissions()->syncWithoutDetaching([$permissions['inventory.preventive_maintenance.manage']->id]);
            }

            // Safely attach newly introduced Preventive Maintenance digest notification permission to organizer roles
            if ($permissions['inventory.preventive_maintenance.notify']->wasRecentlyCreated) {
                $roles['superadmin']->permissions()->syncWithoutDetaching([$permissions['inventory.preventive_maintenance.notify']->id]);
                $roles['organizer_cfs']->permissions()->syncWithoutDetaching([$permissions['inventory.preventive_maintenance.notify']->id]);
                $roles['organizer_ict']->permissions()->syncWithoutDetaching([$permissions['inventory.preventive_maintenance.notify']->id]);
            }

            // Safely attach newly introduced Data Export permission to superadmin and admin_* roles
            if ($permissions['inventory.export']->wasRecentlyCreated) {
                $roles['superadmin']->permissions()->syncWithoutDetaching([$permissions['inventory.export']->id]);
                $roles['admin_cfs']->permissions()->syncWithoutDetaching([$permissions['inventory.export']->id]);
                $roles['admin_ict']->permissions()->syncWithoutDetaching([$permissions['inventory.export']->id]);
            }

            $this->command?->warn('RoleAndPermissionSeeder: Default permission sync skipped to protect active permissions. (Use FORCE_ROLE_SEED=true to override).');
        }

        // 4. Initial User Assignment for Superadmin, Admin, and Organizer rosters
        $superadminUsers = User::whereIn('employee_id', User::SUPERADMIN_EMPLOYEE_IDS)->get();
        foreach ($superadminUsers as $superadminUser) {
            if (!$superadminUser->hasRole('superadmin')) {
                $superadminUser->syncRoles(['superadmin']);
            }
        }

        $adminCfsUsers = User::whereIn('employee_id', User::ADMIN_CFS_EMPLOYEE_IDS)->get();
        foreach ($adminCfsUsers as $adminCfsUser) {
            if (!$adminCfsUser->hasRole('admin_cfs')) {
                $adminCfsUser->syncRoles(['admin_cfs']);
            }
        }

        $adminIctUsers = User::whereIn('employee_id', User::ADMIN_ICT_EMPLOYEE_IDS)->get();
        foreach ($adminIctUsers as $adminIctUser) {
            if (!$adminIctUser->hasRole('admin_ict')) {
                $adminIctUser->syncRoles(['admin_ict']);
            }
        }

        $organizerCfsUsers = User::whereIn('employee_id', User::ORGANIZER_CFS_EMPLOYEE_IDS)->get();
        foreach ($organizerCfsUsers as $organizerCfsUser) {
            if (!$organizerCfsUser->hasRole('organizer_cfs')) {
                $organizerCfsUser->syncRoles(['organizer_cfs']);
            }
        }

        $organizerIctUsers = User::whereIn('employee_id', User::ORGANIZER_ICT_EMPLOYEE_IDS)->get();
        foreach ($organizerIctUsers as $organizerIctUser) {
            if (!$organizerIctUser->hasRole('organizer_ict')) {
                $organizerIctUser->syncRoles(['organizer_ict']);
            }
        }

        if (!$isProduction) {
            $dummyOrganizer = User::where('employee_id', '999994')->first();
            if ($dummyOrganizer && !$dummyOrganizer->hasRole('organizer_cfs')) {
                $dummyOrganizer->syncRoles(['organizer_cfs']);
            }
        }
    }

    /**
     * Determine if roles and permissions have already been seeded in the database.
     */
    protected function isAlreadySeeded(): bool
    {
        return Role::where('name', 'superadmin')->exists()
            && Role::where('name', 'admin_cfs')->exists()
            && Role::where('name', 'admin_ict')->exists()
            && !Role::where('name', 'admin')->exists()
            && \Illuminate\Support\Facades\DB::connection('SMART')->table('role_permissions')->exists();
    }

    /**
     * Determine if an intentional force override has been requested for production reseeding.
     */
    protected function shouldForceSync(): bool
    {
        if (filter_var(env('FORCE_ROLE_SEED', false), FILTER_VALIDATE_BOOLEAN)) {
            return true;
        }

        if ($this->command && !app()->runningUnitTests()) {
            try {
                return $this->command->confirm(
                    'Roles and permissions already exist in production. Reseeding will overwrite all custom permissions. Do you wish to continue?',
                    false
                );
            } catch (\Throwable) {
                return false;
            }
        }

        return false;
    }
}
