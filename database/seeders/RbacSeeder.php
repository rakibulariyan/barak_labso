<?php

namespace Database\Seeders;

use App\Models\MenuItem;
use App\Models\Module;
use App\Models\Permission;
use App\Models\PermissionGroup;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RbacSeeder extends Seeder
{
    /**
     * Production-safe, idempotent RBAC seeder.
     * Ensures roles, permission groups, permissions, modules, and menu items exist
     * without touching master/clinical/financial data or overwriting customized role permissions.
     */
    public function run(): void
    {
        // 1. Ensure System Roles exist (never overwrite existing names/descriptions/permissions)
        $adminRole = Role::firstOrCreate(
            ['slug' => 'admin'],
            ['name' => 'Administrator', 'description' => 'Full administrative access', 'is_system' => true]
        );

        $receptionistRole = Role::firstOrCreate(
            ['slug' => 'receptionist'],
            ['name' => 'Receptionist', 'description' => 'Patient registration, billing, and lab orders', 'is_system' => true]
        );

        $technicianRole = Role::firstOrCreate(
            ['slug' => 'technician'],
            ['name' => 'Technician', 'description' => 'Result entry and inventory management', 'is_system' => true]
        );

        $pathologistRole = Role::firstOrCreate(
            ['slug' => 'pathologist'],
            ['name' => 'Pathologist', 'description' => 'Result verification and report release', 'is_system' => true]
        );

        // 2. Ensure Permission Groups & Permissions exist
        $groups = [
            'dashboard' => [
                'name' => 'Dashboard Access',
                'perms' => [
                    'dashboard.view' => 'View default landing page metrics',
                ],
            ],
            'portal' => [
                'name' => 'My Portal Access',
                'perms' => [
                    'portal.view' => 'Access personal employee portal',
                ],
            ],
            'roles' => [
                'name' => 'Role Management',
                'perms' => [
                    'roles.view' => 'View role definitions and permissions',
                    'roles.create' => 'Create new custom roles',
                    'roles.edit' => 'Modify role permission matrix',
                    'roles.delete' => 'Remove custom roles',
                ],
            ],
            'employees' => [
                'name' => 'Employee Management',
                'perms' => [
                    'employees.view' => 'View all employees lists and profiles',
                    'employees.create' => 'Add new employees to HR records',
                    'employees.edit' => 'Edit employee employment profiles',
                    'employees.delete' => 'Delete/Deactivate employees',
                    'employees.salary.view' => 'View employee salary information',
                    'employees.salary.edit' => 'Configure basic, allowances & deductions',
                    'employees.attendance.view' => 'View daily attendances',
                    'employees.attendance.manage' => 'Log or change employee attendance',
                    'employees.leave.view' => 'View leave requests and remaining balances',
                    'employees.leave.apply' => 'Submit leave requests',
                    'employees.leave.approve' => 'Approve or reject leave requests',
                ],
            ],
            'patients' => [
                'name' => 'Patient Management',
                'perms' => [
                    'patients.view' => 'View lists of registered patients',
                    'patients.create' => 'Register new patients',
                    'patients.edit' => 'Edit existing patient info',
                    'patients.delete' => 'Delete patient records with no dependent clinical history',
                ],
            ],
            'orders' => [
                'name' => 'Lab Orders',
                'perms' => [
                    'orders.view' => 'View laboratory order list',
                    'orders.create' => 'Create new orders with test selections',
                    'orders.edit' => 'Edit pending orders',
                    'orders.cancel' => 'Cancel order registrations',
                    'orders.delete' => 'Delete test request registrations and unfinalized records',
                ],
            ],
            'billing' => [
                'name' => 'Billing & Invoice',
                'perms' => [
                    'billing.view' => 'View invoices and payment receipts',
                    'billing.create' => 'Create bills, print lab copies and receipts',
                    'billing.edit' => 'Adjust pricing and apply discounts',
                    'billing.refund' => 'Approve customer refunds',
                ],
            ],
            'lis' => [
                'name' => 'Laboratory LIS',
                'perms' => [
                    'results.view' => 'View result entries',
                    'results.enter' => 'Enter parameter values as technician',
                    'results.edit' => 'Correct/modify already submitted values',
                    'results.submit' => 'Submit values for verification',
                    'reports.view' => 'View reports queue',
                    'reports.verify' => 'Verify results as Pathologist',
                    'reports.release' => 'Sign and release versioned final reports',
                    'reports.download' => 'Export/print reports as PDF',
                    'reports.share' => 'Share released pathology reports',
                ],
            ],
            'calculators' => [
                'name' => 'Laboratory Calculators',
                'perms' => [
                    'calculators.view' => 'View configured calculators and dependency graph',
                    'calculators.create' => 'Create new dynamic test calculators',
                    'calculators.edit' => 'Edit formulas, rounding rules and calculation priority',
                    'calculators.test' => 'Test formulas with simulation values',
                    'calculators.activate' => 'Activate or deactivate laboratory calculators',
                    'calculators.history' => 'View formula version history and audit logs',
                ],
            ],
            'referrals' => [
                'name' => 'Referral Management',
                'perms' => [
                    'referrals.view' => 'View referral partners and commissions',
                    'referrals.manage' => 'Add partners, settlements, and incentive rules',
                ],
            ],
            'inventory' => [
                'name' => 'Inventory System',
                'perms' => [
                    'inventory.view' => 'View item stocks and batches',
                    'inventory.create' => 'Add new materials or suppliers',
                    'inventory.purchase' => 'Add purchases to increment inventory',
                    'inventory.consume' => 'Record usage of stock by department',
                ],
            ],
            'expenses' => [
                'name' => 'Expense Tracking',
                'perms' => [
                    'expenses.view' => 'View administrative and clinic costs',
                    'expenses.create' => 'Log new expenses with invoices',
                    'expenses.edit' => 'Edit logged expenses',
                    'expenses.delete' => 'Remove expense items',
                ],
            ],
            'settings' => [
                'name' => 'System Settings',
                'perms' => [
                    'settings.view' => 'View settings and test configuration masters',
                    'settings.edit' => 'Edit configuration, pricing, and system parameters',
                ],
            ],
            'audit' => [
                'name' => 'Audit Trails',
                'perms' => [
                    'audit.view' => 'View logs of model modifications',
                ],
            ],
        ];

        foreach ($groups as $gSlug => $gData) {
            $group = PermissionGroup::firstOrCreate(
                ['slug' => $gSlug],
                ['name' => $gData['name']]
            );

            foreach ($gData['perms'] as $pSlug => $pDesc) {
                Permission::firstOrCreate(
                    ['slug' => $pSlug],
                    [
                        'permission_group_id' => $group->id,
                        'name' => $pDesc,
                        'description' => $pDesc,
                    ]
                );
            }
        }

        // 3. Ensure Administrator role retains all permissions without detaching custom ones
        $allPermissions = Permission::pluck('id');
        $adminRole->permissions()->syncWithoutDetaching($allPermissions);

        // Seed defaults for other system roles ONLY if newly created
        if ($receptionistRole->wasRecentlyCreated) {
            $receptionistRole->permissions()->syncWithoutDetaching(
                Permission::whereIn('slug', [
                    'dashboard.view', 'portal.view',
                    'patients.view', 'patients.create', 'patients.edit',
                    'orders.view', 'orders.create', 'orders.edit', 'orders.cancel',
                    'billing.view', 'billing.create', 'billing.edit',
                    'reports.share',
                    'employees.leave.apply', 'employees.leave.view',
                ])->pluck('id')
            );
        }

        if ($technicianRole->wasRecentlyCreated) {
            $technicianRole->permissions()->syncWithoutDetaching(
                Permission::whereIn('slug', [
                    'dashboard.view', 'portal.view',
                    'results.view', 'results.enter', 'results.submit',
                    'inventory.view', 'inventory.consume',
                    'calculators.view', 'calculators.test',
                    'employees.leave.apply', 'employees.leave.view',
                ])->pluck('id')
            );
        }

        if ($pathologistRole->wasRecentlyCreated) {
            $pathologistRole->permissions()->syncWithoutDetaching(
                Permission::whereIn('slug', [
                    'dashboard.view', 'portal.view',
                    'results.view',
                    'reports.view', 'reports.verify', 'reports.release', 'reports.download', 'reports.share',
                    'calculators.view', 'calculators.create', 'calculators.edit', 'calculators.test', 'calculators.activate', 'calculators.history',
                    'employees.leave.apply', 'employees.leave.view',
                ])->pluck('id')
            );
        }

        // 4. Ensure Modules & Menu Items are up-to-date
        $modulesConfig = [
            ['name' => 'Dashboard', 'slug' => 'dashboard', 'icon' => 'fas fa-chart-line', 'sort_order' => 1],
            ['name' => 'Front Desk', 'slug' => 'front_desk', 'icon' => 'fas fa-desktop', 'sort_order' => 2],
            ['name' => 'Lab Operations', 'slug' => 'lab_operations', 'icon' => 'fas fa-vials', 'sort_order' => 3],
            ['name' => 'Billing', 'slug' => 'billing', 'icon' => 'fas fa-file-invoice-dollar', 'sort_order' => 4],
            ['name' => 'Referral Partner', 'slug' => 'referral_partner', 'icon' => 'fas fa-hands-helping', 'sort_order' => 5],
            ['name' => 'Inventory', 'slug' => 'inventory', 'icon' => 'fas fa-boxes', 'sort_order' => 6],
            ['name' => 'Expenses', 'slug' => 'expenses', 'icon' => 'fas fa-receipt', 'sort_order' => 7],
            ['name' => 'Employees & HR', 'slug' => 'employees_hr', 'icon' => 'fas fa-users-cog', 'sort_order' => 8],
            ['name' => 'Analytics & Reports', 'slug' => 'analytics_reports', 'icon' => 'fas fa-chart-pie', 'sort_order' => 9],
            ['name' => 'My Portal', 'slug' => 'my_portal', 'icon' => 'fas fa-user-circle', 'sort_order' => 10],
            ['name' => 'Users & Access', 'slug' => 'users_access', 'icon' => 'fas fa-user-shield', 'sort_order' => 11],
            ['name' => 'Settings', 'slug' => 'settings', 'icon' => 'fas fa-cogs', 'sort_order' => 12],
            ['name' => 'Audit Logs', 'slug' => 'audit_logs', 'icon' => 'fas fa-history', 'sort_order' => 13],
        ];

        $moduleMap = [];
        foreach ($modulesConfig as $m) {
            $moduleMap[$m['slug']] = Module::updateOrCreate(
                ['slug' => $m['slug']],
                ['name' => $m['name'], 'icon' => $m['icon'], 'sort_order' => $m['sort_order'], 'is_active' => true]
            );
        }

        $menuHierarchy = [
            'dashboard' => [
                ['label' => 'Dashboard', 'route_name' => 'dashboard', 'icon' => 'fas fa-tachometer-alt', 'permission_slug' => 'dashboard.view', 'sort_order' => 1],
            ],
            'front_desk' => [
                ['label' => 'New Test Request', 'route_name' => 'registration.create', 'icon' => 'fas fa-user-plus', 'permission_slug' => 'orders.create', 'sort_order' => 1],
                ['label' => 'Test Requests List', 'route_name' => 'orders.index', 'icon' => 'fas fa-clipboard-list', 'permission_slug' => 'orders.view', 'sort_order' => 2],
                ['label' => 'Patient List', 'route_name' => 'patients.index', 'icon' => 'fas fa-user-injured', 'permission_slug' => 'patients.view', 'sort_order' => 3],
            ],
            'lab_operations' => [
                ['label' => 'Result Entry', 'route_name' => 'results.entry', 'icon' => 'fas fa-microscope', 'permission_slug' => 'results.enter', 'sort_order' => 1],
                ['label' => 'Verification Queue', 'route_name' => 'reports.verification', 'icon' => 'fas fa-check-double', 'permission_slug' => 'reports.verify', 'sort_order' => 2],
                ['label' => 'Reports Queue', 'route_name' => 'reports.index', 'icon' => 'fas fa-file-medical', 'permission_slug' => 'reports.view', 'sort_order' => 3],
            ],
            'billing' => [
                ['label' => 'Invoices', 'route_name' => 'invoices.index', 'icon' => 'fas fa-file-invoice', 'permission_slug' => 'billing.view', 'sort_order' => 1],
                ['label' => 'Collection', 'route_name' => 'payments.index', 'icon' => 'fas fa-cash-register', 'permission_slug' => 'billing.view', 'sort_order' => 2],
                ['label' => 'Refunds', 'route_name' => 'refunds.index', 'icon' => 'fas fa-undo-alt', 'permission_slug' => 'billing.refund', 'sort_order' => 3],
            ],
            'referral_partner' => [
                ['label' => 'Partners', 'route_name' => 'partners.index', 'icon' => 'fas fa-user-md', 'permission_slug' => 'referrals.view', 'sort_order' => 1],
                ['label' => 'Settlements', 'route_name' => 'settlements.index', 'icon' => 'fas fa-hand-holding-usd', 'permission_slug' => 'referrals.manage', 'sort_order' => 2],
            ],
            'inventory' => [
                ['label' => 'Items Master', 'route_name' => 'inventory.items.index', 'icon' => 'fas fa-box', 'permission_slug' => 'inventory.view', 'sort_order' => 1],
                ['label' => 'Stock Status', 'route_name' => 'inventory.stock.index', 'icon' => 'fas fa-cubes', 'permission_slug' => 'inventory.view', 'sort_order' => 2],
                ['label' => 'Purchase Orders', 'route_name' => 'inventory.purchases.index', 'icon' => 'fas fa-shopping-cart', 'permission_slug' => 'inventory.purchase', 'sort_order' => 3],
                ['label' => 'Consumptions', 'route_name' => 'inventory.consumptions.index', 'icon' => 'fas fa-vial', 'permission_slug' => 'inventory.consume', 'sort_order' => 4],
            ],
            'expenses' => [
                ['label' => 'New Expense', 'route_name' => 'expenses.create', 'icon' => 'fas fa-plus-circle', 'permission_slug' => 'expenses.create', 'sort_order' => 1],
                ['label' => 'Expense List', 'route_name' => 'expenses.index', 'icon' => 'fas fa-list-alt', 'permission_slug' => 'expenses.view', 'sort_order' => 2],
            ],
            'employees_hr' => [
                ['label' => 'All Employees', 'route_name' => 'employees.index', 'icon' => 'fas fa-id-badge', 'permission_slug' => 'employees.view', 'sort_order' => 1],
                ['label' => 'Add Employee', 'route_name' => 'employees.create', 'icon' => 'fas fa-user-plus', 'permission_slug' => 'employees.create', 'sort_order' => 2],
                ['label' => 'Attendance Management', 'route_name' => 'attendance.manage', 'icon' => 'fas fa-calendar-check', 'permission_slug' => 'employees.attendance.manage', 'sort_order' => 3],
                ['label' => 'Leave Requests', 'route_name' => 'leaves.manage', 'icon' => 'fas fa-calendar-minus', 'permission_slug' => 'employees.leave.approve', 'sort_order' => 4],
            ],
            'analytics_reports' => [
                ['label' => 'LIS Lab Reports', 'route_name' => 'reports.analytics.lab', 'icon' => 'fas fa-flask', 'permission_slug' => 'reports.view', 'sort_order' => 1],
                ['label' => 'Revenue Reports', 'route_name' => 'reports.analytics.revenue', 'icon' => 'fas fa-coins', 'permission_slug' => 'billing.view', 'sort_order' => 2],
            ],
            'my_portal' => [
                ['label' => 'My Dashboard', 'route_name' => 'portal.dashboard', 'icon' => 'fas fa-home', 'permission_slug' => 'portal.view', 'sort_order' => 1],
                ['label' => 'My Profile', 'route_name' => 'portal.profile', 'icon' => 'fas fa-user', 'permission_slug' => 'portal.view', 'sort_order' => 2],
                ['label' => 'My Attendance', 'route_name' => 'portal.attendance', 'icon' => 'fas fa-clock', 'permission_slug' => 'portal.view', 'sort_order' => 3],
                ['label' => 'My Leave', 'route_name' => 'portal.leave', 'icon' => 'fas fa-plane-departure', 'permission_slug' => 'employees.leave.apply', 'sort_order' => 4],
                ['label' => 'My ID Card', 'route_name' => 'portal.idcard', 'icon' => 'fas fa-address-card', 'permission_slug' => 'portal.view', 'sort_order' => 5],
            ],
            'users_access' => [
                ['label' => 'Role Management', 'route_name' => 'roles.index', 'icon' => 'fas fa-user-tag', 'permission_slug' => 'roles.view', 'sort_order' => 1],
            ],
            'settings' => [
                ['label' => 'Lab Configurations', 'route_name' => 'settings.index', 'icon' => 'fas fa-sliders-h', 'permission_slug' => 'settings.view', 'sort_order' => 1],
                ['label' => 'Test Master', 'route_name' => 'tests.index', 'icon' => 'fas fa-vial', 'permission_slug' => 'settings.view', 'sort_order' => 2],
            ],
            'audit_logs' => [
                ['label' => 'System Audit Logs', 'route_name' => 'audit.logs', 'icon' => 'fas fa-history', 'permission_slug' => 'audit.view', 'sort_order' => 1],
            ],
        ];

        foreach ($menuHierarchy as $moduleSlug => $items) {
            $mod = $moduleMap[$moduleSlug] ?? null;
            if (!$mod) {
                continue;
            }

            foreach ($items as $item) {
                MenuItem::updateOrCreate(
                    ['route_name' => $item['route_name']],
                    [
                        'module_id' => $mod->id,
                        'parent_id' => null,
                        'label' => $item['label'],
                        'icon' => $item['icon'],
                        'permission_slug' => $item['permission_slug'],
                        'sort_order' => $item['sort_order'],
                        'is_active' => true,
                    ]
                );
            }
        }
    }
}
