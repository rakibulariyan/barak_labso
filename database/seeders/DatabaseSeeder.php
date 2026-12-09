<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Role;
use App\Models\Permission;
use App\Models\PermissionGroup;
use App\Models\Module;
use App\Models\MenuItem;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\AttendanceStatus;
use App\Models\LeaveType;
use App\Models\ExpenseCategory;
use App\Models\InventoryCategory;
use App\Models\ReferralPartnerType;
use App\Models\Setting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedRbac();
        $this->seedSettings();
        $this->seedMasters();
        $this->seedAdmin();
        $this->call([
            TestMasterSeeder::class,
            UrineTestSeeder::class,
            WidalTestSeeder::class,
            PriceListSeeder::class,
            MasterDataSeeder::class,
        ]);
    }

    private function seedRbac(): void
    {
        // 1. Create Roles (idempotent)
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

        // 2. Permission Groups & Permissions
        $groups = [
            'dashboard' => [
                'name' => 'Dashboard Access',
                'permissions' => [
                    'dashboard.view' => 'View default landing page metrics'
                ]
            ],
            'employees' => [
                'name' => 'Employee Management',
                'permissions' => [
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
                ]
            ],
            'patients' => [
                'name' => 'Patient Management',
                'permissions' => [
                    'patients.view' => 'View lists of registered patients',
                    'patients.create' => 'Register new patients',
                    'patients.edit' => 'Edit existing patient info',
                    'patients.delete' => 'Delete patient records with no dependent clinical history',
                ]
            ],
            'orders' => [
                'name' => 'Lab Orders',
                'permissions' => [
                    'orders.view' => 'View laboratory order list',
                    'orders.create' => 'Create new orders with test selections',
                    'orders.edit' => 'Edit pending orders',
                    'orders.cancel' => 'Cancel order registrations',
                    'orders.delete' => 'Delete test request registrations and unfinalized records',
                ]
            ],
            'billing' => [
                'name' => 'Billing & Invoice',
                'permissions' => [
                    'billing.view' => 'View invoices and payment receipts',
                    'billing.create' => 'Create bills, print lab copies and receipts',
                    'billing.edit' => 'Adjust pricing and apply discounts',
                    'billing.refund' => 'Approve customer refunds',
                ]
            ],
            'laboratory' => [
                'name' => 'Laboratory LIS',
                'permissions' => [
                    'results.view' => 'View result entries',
                    'results.enter' => 'Enter parameter values as technician',
                    'results.edit' => 'Correct/modify already submitted values',
                    'results.submit' => 'Submit values for verification',
                    'reports.view' => 'View reports queue',
                    'reports.verify' => 'Verify results as Pathologist',
                    'reports.release' => 'Sign and release versioned final reports',
                    'reports.download' => 'Export/print reports as PDF',
                ]
            ],
            'referrals' => [
                'name' => 'Referral Management',
                'permissions' => [
                    'referrals.view' => 'View referral partners and commissions',
                    'referrals.manage' => 'Add partners, settlements, and incentive rules',
                ]
            ],
            'inventory' => [
                'name' => 'Inventory System',
                'permissions' => [
                    'inventory.view' => 'View item stocks and batches',
                    'inventory.create' => 'Add new materials or suppliers',
                    'inventory.purchase' => 'Add purchases to increment inventory',
                    'inventory.consume' => 'Record usage of stock by department',
                ]
            ],
            'expenses' => [
                'name' => 'Expense Tracking',
                'permissions' => [
                    'expenses.view' => 'View administrative and clinic costs',
                    'expenses.create' => 'Log new expenses with invoices',
                    'expenses.edit' => 'Edit logged expenses',
                    'expenses.delete' => 'Remove expense items',
                ]
            ],
            'settings' => [
                'name' => 'System Settings',
                'permissions' => [
                    'settings.view' => 'View settings and test configuration masters',
                    'settings.edit' => 'Edit configuration, pricing, and system parameters',
                ]
            ],
            'audit' => [
                'name' => 'Audit Trails',
                'permissions' => [
                    'audit.view' => 'View logs of model modifications',
                ]
            ],
            'roles' => [
                'name' => 'Role Management',
                'permissions' => [
                    'roles.view' => 'View role definitions and permissions',
                    'roles.create' => 'Create new custom roles',
                    'roles.edit' => 'Modify role permission matrix',
                    'roles.delete' => 'Remove custom roles',
                ]
            ],
            'calculators' => [
                'name' => 'Laboratory Calculators',
                'permissions' => [
                    'calculators.view' => 'View configured calculators and dependency graph',
                    'calculators.create' => 'Create new dynamic test calculators',
                    'calculators.edit' => 'Edit formulas, rounding rules and calculation priority',
                    'calculators.test' => 'Test formulas with simulation values',
                    'calculators.activate' => 'Activate or deactivate laboratory calculators',
                    'calculators.history' => 'View formula version history and audit logs',
                ]
            ],
            'portal' => [
                'name' => 'My Portal Access',
                'permissions' => [
                    'portal.view' => 'Access personal employee portal',
                ]
            ],
        ];

        $order = 1;
        foreach ($groups as $slug => $data) {
            $group = PermissionGroup::updateOrCreate(
                ['slug' => $slug],
                ['name' => $data['name'], 'sort_order' => $order++]
            );

            foreach ($data['permissions'] as $pSlug => $pName) {
                Permission::updateOrCreate(
                    ['slug' => $pSlug],
                    ['permission_group_id' => $group->id, 'name' => $pName]
                );
            }
        }

        // 3. Assign Permissions to Roles (non-destructive on re-run)
        // Admin gets all permissions without detaching
        $allPermissions = Permission::all();
        $adminRole->permissions()->syncWithoutDetaching($allPermissions->pluck('id'));

        // Seed default permissions only for newly created system roles (never overwrite customized permissions)
        if ($receptionistRole->wasRecentlyCreated) {
            $receptionistPerms = Permission::whereIn('slug', [
                'dashboard.view',
                'patients.view', 'patients.create', 'patients.edit',
                'orders.view', 'orders.create', 'orders.edit', 'orders.cancel',
                'billing.view', 'billing.create', 'billing.edit',
                'portal.view',
                'employees.leave.apply', 'employees.leave.view'
            ])->get();
            $receptionistRole->permissions()->syncWithoutDetaching($receptionistPerms->pluck('id'));
        }

        if ($technicianRole->wasRecentlyCreated) {
            $technicianPerms = Permission::whereIn('slug', [
                'dashboard.view',
                'results.view', 'results.enter', 'results.submit',
                'inventory.view', 'inventory.consume',
                'portal.view',
                'employees.leave.apply', 'employees.leave.view'
            ])->get();
            $technicianRole->permissions()->syncWithoutDetaching($technicianPerms->pluck('id'));
        }

        if ($pathologistRole->wasRecentlyCreated) {
            $pathologistPerms = Permission::whereIn('slug', [
                'dashboard.view',
                'results.view',
                'reports.view', 'reports.verify', 'reports.release', 'reports.download',
                'portal.view',
                'employees.leave.apply', 'employees.leave.view'
            ])->get();
            $pathologistRole->permissions()->syncWithoutDetaching($pathologistPerms->pluck('id'));
        }

        // 4. Dynamic Modules & Menu Items (13 Top-Level Functional Areas)
        $modulesConfig = [
            ['name' => 'Dashboard', 'slug' => 'dashboard', 'icon' => 'fas fa-chart-line', 'sort_order' => 1],
            ['name' => 'Front Desk', 'slug' => 'front_desk', 'icon' => 'fas fa-desktop', 'sort_order' => 2],
            ['name' => 'Lab Operations', 'slug' => 'lab_operations', 'icon' => 'fas fa-vials', 'sort_order' => 3],
            ['name' => 'Billing', 'slug' => 'billing', 'icon' => 'fas fa-file-invoice-dollar', 'sort_order' => 4],
            ['name' => 'Referral Partner', 'slug' => 'referral_partner', 'icon' => 'fas fa-hands-helping', 'sort_order' => 5],
            ['name' => 'Inventory', 'slug' => 'inventory', 'icon' => 'fas fa-boxes', 'sort_order' => 6],
            ['name' => 'Expenses', 'slug' => 'expenses', 'icon' => 'fas fa-receipt', 'sort_order' => 7],
            ['name' => 'Employees', 'slug' => 'employees', 'icon' => 'fas fa-users', 'sort_order' => 8],
            ['name' => 'Reports & Analytics', 'slug' => 'reports_analytics', 'icon' => 'fas fa-chart-bar', 'sort_order' => 9],
            ['name' => 'My Portal', 'slug' => 'my_portal', 'icon' => 'fas fa-user-circle', 'sort_order' => 10],
            ['name' => 'Users & Access', 'slug' => 'users_access', 'icon' => 'fas fa-user-shield', 'sort_order' => 11],
            ['name' => 'Settings', 'slug' => 'settings', 'icon' => 'fas fa-cogs', 'sort_order' => 12],
            ['name' => 'Audit Logs', 'slug' => 'audit_logs', 'icon' => 'fas fa-history', 'sort_order' => 13],
        ];

        $moduleMap = [];
        foreach ($modulesConfig as $modData) {
            $mod = Module::updateOrCreate(
                ['slug' => $modData['slug']],
                [
                    'name' => $modData['name'],
                    'icon' => $modData['icon'],
                    'sort_order' => $modData['sort_order'],
                    'is_active' => true
                ]
            );
            $moduleMap[$modData['slug']] = $mod;
        }

        // Add Menu Items
        $menuHierarchy = [
            'dashboard' => [
                ['label' => 'Dashboard', 'route_name' => 'dashboard', 'icon' => 'fas fa-chart-line', 'permission_slug' => 'dashboard.view', 'sort_order' => 1],
            ],
            'front_desk' => [
                ['label' => 'New Test Request', 'route_name' => 'registration.create', 'icon' => 'fas fa-user-plus', 'permission_slug' => 'orders.create', 'sort_order' => 1],
                ['label' => 'Test Requests List', 'route_name' => 'orders.index', 'icon' => 'fas fa-file-medical', 'permission_slug' => 'orders.view', 'sort_order' => 2],
                ['label' => 'Patient List', 'route_name' => 'patients.index', 'icon' => 'fas fa-list', 'permission_slug' => 'patients.view', 'sort_order' => 3],
            ],
            'lab_operations' => [
                ['label' => 'Result Entry', 'route_name' => 'results.entry', 'icon' => 'fas fa-keyboard', 'permission_slug' => 'results.enter', 'sort_order' => 1],
                ['label' => 'Verification Queue', 'route_name' => 'reports.verification', 'icon' => 'fas fa-check-double', 'permission_slug' => 'reports.verify', 'sort_order' => 2],
                ['label' => 'Reports Queue', 'route_name' => 'reports.index', 'icon' => 'fas fa-print', 'permission_slug' => 'reports.view', 'sort_order' => 3],
            ],
            'billing' => [
                ['label' => 'Invoices', 'route_name' => 'invoices.index', 'icon' => 'fas fa-file-invoice', 'permission_slug' => 'billing.view', 'sort_order' => 1],
                ['label' => 'Collection', 'route_name' => 'payments.index', 'icon' => 'fas fa-hand-holding-usd', 'permission_slug' => 'billing.view', 'sort_order' => 2],
                ['label' => 'Refunds', 'route_name' => 'refunds.index', 'icon' => 'fas fa-undo', 'permission_slug' => 'billing.refund', 'sort_order' => 3],
            ],
            'referral_partner' => [
                ['label' => 'Partners', 'route_name' => 'partners.index', 'icon' => 'fas fa-handshake', 'permission_slug' => 'referrals.view', 'sort_order' => 1],
                ['label' => 'Settlements', 'route_name' => 'settlements.index', 'icon' => 'fas fa-wallet', 'permission_slug' => 'referrals.manage', 'sort_order' => 2],
            ],
            'inventory' => [
                ['label' => 'Items Master', 'route_name' => 'inventory.items.index', 'icon' => 'fas fa-box-open', 'permission_slug' => 'inventory.view', 'sort_order' => 1],
                ['label' => 'Suppliers', 'route_name' => 'inventory.suppliers.index', 'icon' => 'fas fa-truck', 'permission_slug' => 'inventory.view', 'sort_order' => 2],
                ['label' => 'Purchase Orders', 'route_name' => 'inventory.purchases.index', 'icon' => 'fas fa-truck-loading', 'permission_slug' => 'inventory.purchase', 'sort_order' => 3],
                ['label' => 'Consumptions', 'route_name' => 'inventory.consumptions.index', 'icon' => 'fas fa-dolly-flatbed', 'permission_slug' => 'inventory.consume', 'sort_order' => 4],
                ['label' => 'Stock Status', 'route_name' => 'inventory.stock.index', 'icon' => 'fas fa-warehouse', 'permission_slug' => 'inventory.view', 'sort_order' => 5],
            ],
            'expenses' => [
                ['label' => 'New Expense', 'route_name' => 'expenses.create', 'icon' => 'fas fa-plus-circle', 'permission_slug' => 'expenses.create', 'sort_order' => 1],
                ['label' => 'Expense List', 'route_name' => 'expenses.index', 'icon' => 'fas fa-list-alt', 'permission_slug' => 'expenses.view', 'sort_order' => 2],
            ],
            'employees' => [
                ['label' => 'All Employees', 'route_name' => 'employees.index', 'icon' => 'fas fa-id-card-alt', 'permission_slug' => 'employees.view', 'sort_order' => 1],
                ['label' => 'Add Employee', 'route_name' => 'employees.create', 'icon' => 'fas fa-user-plus', 'permission_slug' => 'employees.create', 'sort_order' => 2],
                ['label' => 'Attendance Management', 'route_name' => 'attendance.manage', 'icon' => 'fas fa-calendar-check', 'permission_slug' => 'employees.attendance.manage', 'sort_order' => 3],
                ['label' => 'Leave Requests', 'route_name' => 'leaves.manage', 'icon' => 'fas fa-umbrella-beach', 'permission_slug' => 'employees.leave.approve', 'sort_order' => 4],
            ],
            'reports_analytics' => [
                ['label' => 'LIS Lab Reports', 'route_name' => 'reports.analytics.lab', 'icon' => 'fas fa-microscope', 'permission_slug' => 'reports.view', 'sort_order' => 1],
                ['label' => 'Revenue Reports', 'route_name' => 'reports.analytics.revenue', 'icon' => 'fas fa-chart-pie', 'permission_slug' => 'billing.view', 'sort_order' => 2],
            ],
            'my_portal' => [
                ['label' => 'My Dashboard', 'route_name' => 'portal.dashboard', 'icon' => 'fas fa-home', 'permission_slug' => 'portal.view', 'sort_order' => 1],
                ['label' => 'My Profile', 'route_name' => 'portal.profile', 'icon' => 'fas fa-id-card', 'permission_slug' => 'portal.view', 'sort_order' => 2],
                ['label' => 'My Attendance', 'route_name' => 'portal.attendance', 'icon' => 'fas fa-user-clock', 'permission_slug' => 'portal.view', 'sort_order' => 3],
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
            if (!$mod) continue;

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

    private function seedSettings(): void
    {
        Setting::set('lab_name', 'Barak Pathology Lab', 'general', 'text');
        Setting::set('lab_email', 'contact@baraklab.com', 'general', 'text');
        Setting::set('lab_phone', '+91 98765 43210', 'general', 'text');
        Setting::set('lab_address', '123 Health Boulevard, Medical District, Delhi', 'general', 'textarea');
        Setting::set('lab_gstin', '07AAAAA0000A1Z2', 'general', 'text');
        Setting::set('timezone', 'Asia/Kolkata', 'general', 'text');
        Setting::set('currency', 'INR', 'billing', 'text');
        Setting::set('date_format', 'd-M-Y', 'general', 'text');
        
        Setting::set('prefix_patient', 'PAT', 'general', 'text');
        Setting::set('prefix_employee', 'E', 'general', 'text');
        Setting::set('prefix_order', 'ORD', 'general', 'text');
        Setting::set('prefix_invoice', 'INV', 'general', 'text');
        Setting::set('prefix_expense', 'EXP', 'general', 'text');
        Setting::set('prefix_partner', 'RF', 'general', 'text');
    }

    private function seedMasters(): void
    {
        // 1. Departments
        $lab = Department::create(['name' => 'Laboratory', 'code' => 'LAB', 'description' => 'Clinical testing and analysis']);
        $admin = Department::create(['name' => 'Administration', 'code' => 'ADMIN', 'description' => 'Business management & HR']);
        $billing = Department::create(['name' => 'Billing', 'code' => 'BILL', 'description' => 'Cash management & invoicing']);
        $reception = Department::create(['name' => 'Reception', 'code' => 'RECP', 'description' => 'Patient welcoming and registrations']);

        // 2. Designations
        Designation::create(['name' => 'Laboratory Technician', 'department_id' => $lab->id]);
        Designation::create(['name' => 'Pathologist', 'department_id' => $lab->id]);
        Designation::create(['name' => 'Receptionist', 'department_id' => $reception->id]);
        Designation::create(['name' => 'Administrator', 'department_id' => $admin->id]);

        // 3. Attendance Statuses
        AttendanceStatus::create(['name' => 'Present', 'code' => 'P', 'color' => 'success', 'counts_as_present' => true]);
        AttendanceStatus::create(['name' => 'Absent', 'code' => 'A', 'color' => 'danger', 'counts_as_present' => false]);
        AttendanceStatus::create(['name' => 'Half Day', 'code' => 'H', 'color' => 'warning', 'counts_as_present' => true]);
        AttendanceStatus::create(['name' => 'On Leave', 'code' => 'OL', 'color' => 'primary', 'counts_as_present' => false]);
        AttendanceStatus::create(['name' => 'Week Off', 'code' => 'WO', 'color' => 'secondary', 'counts_as_present' => true]);

        // 4. Leave Types
        LeaveType::create(['name' => 'Casual Leave', 'code' => 'CL', 'annual_allocation' => 12, 'is_paid' => true]);
        LeaveType::create(['name' => 'Sick Leave', 'code' => 'SL', 'annual_allocation' => 12, 'is_paid' => true, 'requires_attachment' => true]);
        LeaveType::create(['name' => 'Earned Leave', 'code' => 'EL', 'annual_allocation' => 15, 'is_paid' => true]);

        // 5. Expense Categories
        ExpenseCategory::create(['name' => 'Reagents and Supplies', 'code' => 'REAG']);
        ExpenseCategory::create(['name' => 'Clinic Rent', 'code' => 'RENT']);
        ExpenseCategory::create(['name' => 'Utilities (Electricity/Water)', 'code' => 'UTIL']);
        ExpenseCategory::create(['name' => 'Software Licences', 'code' => 'SOFT']);
        ExpenseCategory::create(['name' => 'Office Expense', 'code' => 'OFFI']);

        // 6. Inventory Categories
        InventoryCategory::create(['name' => 'Reagents', 'code' => 'REAG']);
        InventoryCategory::create(['name' => 'Test Kits', 'code' => 'KITS']);
        InventoryCategory::create(['name' => 'Consumables (Syringes, tubes)', 'code' => 'CONS']);
        InventoryCategory::create(['name' => 'PPE Items', 'code' => 'PPE']);

        // 7. Referral Partner Types
        ReferralPartnerType::create(['name' => 'Doctor']);
        ReferralPartnerType::create(['name' => 'Clinic']);
        ReferralPartnerType::create(['name' => 'Hospital']);
        ReferralPartnerType::create(['name' => 'Pharmacy']);

        // 8. Collection Centres
        \App\Models\CollectionCentre::create([
            'name' => 'Barak Pathology Lab — Main Centre',
            'is_active' => true,
        ]);
        \App\Models\CollectionCentre::create([
            'name' => 'Silchar Collection Centre',
            'is_active' => true,
        ]);
        \App\Models\CollectionCentre::create([
            'name' => 'Karimganj Collection Centre',
            'is_active' => true,
        ]);
    }

    private function seedAdmin(): void
    {
        // Generate EMP-2026-000001
        $empId = 'EMP-2026-000001';

        $user = User::create([
            'employee_id' => $empId,
            'name' => 'System Administrator',
            'email' => 'admin@baraklab.com',
            'password' => Hash::make('admin123'),
            'status' => 'active'
        ]);

        // Attach Admin Role
        $adminRole = Role::where('slug', 'admin')->first();
        $user->roles()->attach($adminRole->id);

        // Create HR profile details
        $adminDept = Department::where('code', 'ADMIN')->first();
        $adminDesg = Designation::where('name', 'Administrator')->first();

        Employee::create([
            'user_id' => $user->id,
            'department_id' => $adminDept->id,
            'designation_id' => $adminDesg->id,
            'full_name' => 'System Administrator',
            'gender' => 'male',
            'dob' => '1990-01-01',
            'mobile' => '9999999999',
            'address' => 'Lab HQ, Clinic Street',
            'city' => 'Delhi',
            'state' => 'Delhi',
            'pincode' => '110001',
            'joining_date' => '2026-01-01',
            'employment_type' => 'full_time'
        ]);
    }
}
