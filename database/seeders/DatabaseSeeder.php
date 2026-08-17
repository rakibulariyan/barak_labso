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
        // 1. Create Roles
        $adminRole = Role::create([
            'name' => 'Administrator',
            'slug' => 'admin',
            'description' => 'Full administrative access',
            'is_system' => true
        ]);

        $receptionistRole = Role::create([
            'name' => 'Receptionist',
            'slug' => 'receptionist',
            'description' => 'Patient registration, billing, and lab orders',
            'is_system' => true
        ]);

        $technicianRole = Role::create([
            'name' => 'Technician',
            'slug' => 'technician',
            'description' => 'Result entry and inventory management',
            'is_system' => true
        ]);

        $pathologistRole = Role::create([
            'name' => 'Pathologist',
            'slug' => 'pathologist',
            'description' => 'Result verification and report release',
            'is_system' => true
        ]);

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
                ]
            ],
            'orders' => [
                'name' => 'Lab Orders',
                'permissions' => [
                    'orders.view' => 'View laboratory order list',
                    'orders.create' => 'Create new orders with test selections',
                    'orders.edit' => 'Edit pending orders',
                    'orders.cancel' => 'Cancel order registrations',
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
        ];

        $order = 1;
        foreach ($groups as $slug => $data) {
            $group = PermissionGroup::create([
                'name' => $data['name'],
                'slug' => $slug,
                'sort_order' => $order++
            ]);

            foreach ($data['permissions'] as $pSlug => $pName) {
                Permission::create([
                    'permission_group_id' => $group->id,
                    'name' => $pName,
                    'slug' => $pSlug
                ]);
            }
        }

        // 3. Assign Permissions to Roles
        // Admin gets all permissions
        $allPermissions = Permission::all();
        $adminRole->permissions()->sync($allPermissions->pluck('id'));

        // Receptionist permissions
        $receptionistPerms = Permission::whereIn('slug', [
            'dashboard.view',
            'patients.view', 'patients.create', 'patients.edit',
            'orders.view', 'orders.create', 'orders.edit', 'orders.cancel',
            'billing.view', 'billing.create', 'billing.edit',
            'employees.leave.apply', 'employees.leave.view'
        ])->get();
        $receptionistRole->permissions()->sync($receptionistPerms->pluck('id'));

        // Technician permissions
        $technicianPerms = Permission::whereIn('slug', [
            'dashboard.view',
            'results.view', 'results.enter', 'results.submit',
            'inventory.view', 'inventory.consume',
            'employees.leave.apply', 'employees.leave.view'
        ])->get();
        $technicianRole->permissions()->sync($technicianPerms->pluck('id'));

        // Pathologist permissions
        $pathologistPerms = Permission::whereIn('slug', [
            'dashboard.view',
            'results.view',
            'reports.view', 'reports.verify', 'reports.release', 'reports.download',
            'employees.leave.apply', 'employees.leave.view'
        ])->get();
        $pathologistRole->permissions()->sync($pathologistPerms->pluck('id'));

        // 4. Dynamic Modules & Menu Items
        $dashboardModule = Module::create(['name' => 'DASHBOARD', 'slug' => 'dashboard', 'icon' => 'fas fa-tachometer-alt', 'sort_order' => 1]);
        $patientsModule = Module::create(['name' => 'PATIENTS', 'slug' => 'patients', 'icon' => 'fas fa-user-injured', 'sort_order' => 2]);
        $ordersModule = Module::create(['name' => 'LAB OPERATIONS', 'slug' => 'lab_operations', 'icon' => 'fas fa-vials', 'sort_order' => 3]);
        $billingModule = Module::create(['name' => 'BILLING', 'slug' => 'billing', 'icon' => 'fas fa-file-invoice-dollar', 'sort_order' => 4]);
        $referralModule = Module::create(['name' => 'REFERRAL PARTNERS', 'slug' => 'referrals', 'icon' => 'fas fa-hands-helping', 'sort_order' => 5]);
        $inventoryModule = Module::create(['name' => 'INVENTORY', 'slug' => 'inventory', 'icon' => 'fas fa-boxes', 'sort_order' => 6]);
        $expensesModule = Module::create(['name' => 'EXPENSES', 'slug' => 'expenses', 'icon' => 'fas fa-receipt', 'sort_order' => 7]);
        $employeesModule = Module::create(['name' => 'EMPLOYEES', 'slug' => 'employees', 'icon' => 'fas fa-users', 'sort_order' => 8]);
        $reportsModule = Module::create(['name' => 'REPORTS & ANALYTICS', 'slug' => 'reports', 'icon' => 'fas fa-chart-bar', 'sort_order' => 9]);
        $myPortalModule = Module::create(['name' => 'MY PORTAL', 'slug' => 'my_portal', 'icon' => 'fas fa-user-circle', 'sort_order' => 10]);
        $accessModule = Module::create(['name' => 'USERS & ACCESS', 'slug' => 'users_access', 'icon' => 'fas fa-user-shield', 'sort_order' => 11]);
        $settingsModule = Module::create(['name' => 'SETTINGS', 'slug' => 'settings', 'icon' => 'fas fa-cogs', 'sort_order' => 12]);
        $auditModule = Module::create(['name' => 'AUDIT', 'slug' => 'audit', 'icon' => 'fas fa-history', 'sort_order' => 13]);

        // Add Menu Items
        // Dashboard
        MenuItem::create(['module_id' => $dashboardModule->id, 'label' => 'Dashboard', 'route_name' => 'dashboard', 'icon' => 'fas fa-chart-line', 'permission_slug' => 'dashboard.view', 'sort_order' => 1]);

        // Patients
        MenuItem::create(['module_id' => $patientsModule->id, 'label' => 'Patient List', 'route_name' => 'patients.index', 'icon' => 'fas fa-list', 'permission_slug' => 'patients.view', 'sort_order' => 1]);

        // Lab Operations (Laboratory Menu nested)
        MenuItem::create(['module_id' => $ordersModule->id, 'label' => 'New Test Request', 'route_name' => 'registration.create', 'icon' => 'fas fa-user-plus', 'permission_slug' => 'orders.create', 'sort_order' => 1]);
        MenuItem::create(['module_id' => $ordersModule->id, 'label' => 'Test Requests List', 'route_name' => 'orders.index', 'icon' => 'fas fa-file-medical', 'permission_slug' => 'orders.view', 'sort_order' => 2]);
        
        $labMenu = MenuItem::create(['module_id' => $ordersModule->id, 'label' => 'Laboratory', 'icon' => 'fas fa-flask', 'permission_slug' => 'results.view', 'sort_order' => 3]);
        MenuItem::create(['module_id' => $ordersModule->id, 'parent_id' => $labMenu->id, 'label' => 'Result Entry', 'route_name' => 'results.entry', 'icon' => 'fas fa-keyboard', 'permission_slug' => 'results.enter', 'sort_order' => 1]);
        MenuItem::create(['module_id' => $ordersModule->id, 'parent_id' => $labMenu->id, 'label' => 'Verification Queue', 'route_name' => 'reports.verification', 'icon' => 'fas fa-check-double', 'permission_slug' => 'reports.verify', 'sort_order' => 2]);
        MenuItem::create(['module_id' => $ordersModule->id, 'parent_id' => $labMenu->id, 'label' => 'Reports Queue', 'route_name' => 'reports.index', 'icon' => 'fas fa-print', 'permission_slug' => 'reports.view', 'sort_order' => 3]);

        // Billing
        MenuItem::create(['module_id' => $billingModule->id, 'label' => 'Invoices', 'route_name' => 'invoices.index', 'icon' => 'fas fa-file-invoice', 'permission_slug' => 'billing.view', 'sort_order' => 1]);
        MenuItem::create(['module_id' => $billingModule->id, 'label' => 'Collection', 'route_name' => 'payments.index', 'icon' => 'fas fa-hand-holding-usd', 'permission_slug' => 'billing.view', 'sort_order' => 2]);
        MenuItem::create(['module_id' => $billingModule->id, 'label' => 'Refunds', 'route_name' => 'refunds.index', 'icon' => 'fas fa-undo', 'permission_slug' => 'billing.refund', 'sort_order' => 3]);

        // Referral Partners
        MenuItem::create(['module_id' => $referralModule->id, 'label' => 'Partners', 'route_name' => 'partners.index', 'icon' => 'fas fa-handshake', 'permission_slug' => 'referrals.view', 'sort_order' => 1]);
        MenuItem::create(['module_id' => $referralModule->id, 'label' => 'Settlements', 'route_name' => 'settlements.index', 'icon' => 'fas fa-wallet', 'permission_slug' => 'referrals.manage', 'sort_order' => 2]);

        // Inventory
        MenuItem::create(['module_id' => $inventoryModule->id, 'label' => 'Items Master', 'route_name' => 'inventory.items.index', 'icon' => 'fas fa-box-open', 'permission_slug' => 'inventory.view', 'sort_order' => 1]);
        MenuItem::create(['module_id' => $inventoryModule->id, 'label' => 'Stock Status', 'route_name' => 'inventory.stock.index', 'icon' => 'fas fa-warehouse', 'permission_slug' => 'inventory.view', 'sort_order' => 2]);
        MenuItem::create(['module_id' => $inventoryModule->id, 'label' => 'Purchase Orders', 'route_name' => 'inventory.purchases.index', 'icon' => 'fas fa-truck-loading', 'permission_slug' => 'inventory.purchase', 'sort_order' => 3]);
        MenuItem::create(['module_id' => $inventoryModule->id, 'label' => 'Consumptions', 'route_name' => 'inventory.consumptions.index', 'icon' => 'fas fa-dolly-flatbed', 'permission_slug' => 'inventory.consume', 'sort_order' => 4]);

        // Expenses
        MenuItem::create(['module_id' => $expensesModule->id, 'label' => 'New Expense', 'route_name' => 'expenses.create', 'icon' => 'fas fa-plus-circle', 'permission_slug' => 'expenses.create', 'sort_order' => 1]);
        MenuItem::create(['module_id' => $expensesModule->id, 'label' => 'Expense List', 'route_name' => 'expenses.index', 'icon' => 'fas fa-list-alt', 'permission_slug' => 'expenses.view', 'sort_order' => 2]);

        // Employees
        MenuItem::create(['module_id' => $employeesModule->id, 'label' => 'All Employees', 'route_name' => 'employees.index', 'icon' => 'fas fa-id-card-alt', 'permission_slug' => 'employees.view', 'sort_order' => 1]);
        MenuItem::create(['module_id' => $employeesModule->id, 'label' => 'Add Employee', 'route_name' => 'employees.create', 'icon' => 'fas fa-user-plus', 'permission_slug' => 'employees.create', 'sort_order' => 2]);
        MenuItem::create(['module_id' => $employeesModule->id, 'label' => 'Attendance Management', 'route_name' => 'attendance.manage', 'icon' => 'fas fa-calendar-check', 'permission_slug' => 'employees.attendance.manage', 'sort_order' => 3]);
        MenuItem::create(['module_id' => $employeesModule->id, 'label' => 'Leave Requests', 'route_name' => 'leaves.manage', 'icon' => 'fas fa-umbrella-beach', 'permission_slug' => 'employees.leave.approve', 'sort_order' => 4]);

        // Reports
        MenuItem::create(['module_id' => $reportsModule->id, 'label' => 'LIS Lab Reports', 'route_name' => 'reports.analytics.lab', 'icon' => 'fas fa-microscope', 'permission_slug' => 'reports.view', 'sort_order' => 1]);
        MenuItem::create(['module_id' => $reportsModule->id, 'label' => 'Revenue Reports', 'route_name' => 'reports.analytics.revenue', 'icon' => 'fas fa-chart-pie', 'permission_slug' => 'billing.view', 'sort_order' => 2]);

        // My Portal (for all roles)
        MenuItem::create(['module_id' => $myPortalModule->id, 'label' => 'My Dashboard', 'route_name' => 'portal.dashboard', 'icon' => 'fas fa-home', 'sort_order' => 1]);
        MenuItem::create(['module_id' => $myPortalModule->id, 'label' => 'My Profile', 'route_name' => 'portal.profile', 'icon' => 'fas fa-id-card', 'sort_order' => 2]);
        MenuItem::create(['module_id' => $myPortalModule->id, 'label' => 'My Attendance', 'route_name' => 'portal.attendance', 'icon' => 'fas fa-user-clock', 'sort_order' => 3]);
        MenuItem::create(['module_id' => $myPortalModule->id, 'label' => 'My Leave', 'route_name' => 'portal.leave', 'icon' => 'fas fa-plane-departure', 'sort_order' => 4]);
        MenuItem::create(['module_id' => $myPortalModule->id, 'label' => 'My ID Card', 'route_name' => 'portal.idcard', 'icon' => 'fas fa-address-card', 'sort_order' => 5]);

        // Access
        MenuItem::create(['module_id' => $accessModule->id, 'label' => 'Role Management', 'route_name' => 'roles.index', 'icon' => 'fas fa-user-tag', 'permission_slug' => 'settings.view', 'sort_order' => 1]);

        // Settings
        MenuItem::create(['module_id' => $settingsModule->id, 'label' => 'Lab Configurations', 'route_name' => 'settings.index', 'icon' => 'fas fa-sliders-h', 'permission_slug' => 'settings.view', 'sort_order' => 1]);
        MenuItem::create(['module_id' => $settingsModule->id, 'label' => 'Test Master UI', 'route_name' => 'tests.index', 'icon' => 'fas fa-vial', 'permission_slug' => 'settings.view', 'sort_order' => 2]);

        // Audit
        MenuItem::create(['module_id' => $auditModule->id, 'label' => 'System Audit Logs', 'route_name' => 'audit.logs', 'icon' => 'fas fa-history', 'permission_slug' => 'audit.view', 'sort_order' => 1]);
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
        Setting::set('prefix_employee', 'EMP', 'general', 'text');
        Setting::set('prefix_order', 'ORD', 'general', 'text');
        Setting::set('prefix_invoice', 'INV', 'general', 'text');
        Setting::set('prefix_expense', 'EXP', 'general', 'text');
        Setting::set('prefix_partner', 'REF', 'general', 'text');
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
