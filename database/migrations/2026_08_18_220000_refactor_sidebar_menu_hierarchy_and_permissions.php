<?php

use App\Models\MenuItem;
use App\Models\Module;
use App\Models\Permission;
use App\Models\PermissionGroup;
use App\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            // 1. Ensure required permissions and groups exist
            $rolesGroup = PermissionGroup::firstOrCreate(
                ['slug' => 'roles'],
                ['name' => 'Role Management', 'sort_order' => 11]
            );

            $portalGroup = PermissionGroup::firstOrCreate(
                ['slug' => 'portal'],
                ['name' => 'My Portal Access', 'sort_order' => 12]
            );

            $rolesViewPerm = Permission::firstOrCreate(
                ['slug' => 'roles.view'],
                ['name' => 'View role definitions and permissions', 'permission_group_id' => $rolesGroup->id]
            );
            Permission::firstOrCreate(
                ['slug' => 'roles.create'],
                ['name' => 'Create new custom roles', 'permission_group_id' => $rolesGroup->id]
            );
            Permission::firstOrCreate(
                ['slug' => 'roles.edit'],
                ['name' => 'Modify role permission matrix', 'permission_group_id' => $rolesGroup->id]
            );
            Permission::firstOrCreate(
                ['slug' => 'roles.delete'],
                ['name' => 'Remove custom roles', 'permission_group_id' => $rolesGroup->id]
            );

            $portalViewPerm = Permission::firstOrCreate(
                ['slug' => 'portal.view'],
                ['name' => 'Access personal employee portal', 'permission_group_id' => $portalGroup->id]
            );

            // Sync all permissions to Admin role
            $adminRole = Role::where('slug', 'admin')->first();
            if ($adminRole) {
                $allPermIds = Permission::pluck('id');
                $adminRole->permissions()->syncWithoutDetaching($allPermIds);
            }

            // Sync portal.view to standard roles
            foreach (['receptionist', 'technician', 'pathologist'] as $roleSlug) {
                $r = Role::where('slug', $roleSlug)->first();
                if ($r && $portalViewPerm) {
                    $r->permissions()->syncWithoutDetaching([$portalViewPerm->id]);
                }
            }

            // 2. Restructure Modules (13 Top-Level Functional Areas)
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

            // Map old module slugs to new slugs
            $slugAliases = [
                'patients' => 'front_desk',
                'referrals' => 'referral_partner',
                'reports' => 'reports_analytics',
                'audit' => 'audit_logs',
            ];

            foreach ($slugAliases as $oldSlug => $newSlug) {
                Module::where('slug', $oldSlug)->update(['slug' => $newSlug]);
            }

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

            // Deactivate or remove unused obsolete modules
            Module::whereNotIn('slug', array_column($modulesConfig, 'slug'))->delete();

            // 3. Restructure Menu Items
            // Remove obsolete intermediate Laboratory parent item if present
            $oldLabParent = MenuItem::where('label', 'Laboratory')->whereNull('route_name')->first();
            if ($oldLabParent) {
                // Point children to top-level Lab Operations module
                MenuItem::where('parent_id', $oldLabParent->id)->update([
                    'module_id' => $moduleMap['lab_operations']->id,
                    'parent_id' => null,
                ]);
                $oldLabParent->delete();
            }

            $menuHierarchy = [
                // 1. Dashboard
                'dashboard' => [
                    ['label' => 'Dashboard', 'route_name' => 'dashboard', 'icon' => 'fas fa-chart-line', 'permission_slug' => 'dashboard.view', 'sort_order' => 1],
                ],
                // 2. Front Desk
                'front_desk' => [
                    ['label' => 'New Test Request', 'route_name' => 'registration.create', 'icon' => 'fas fa-user-plus', 'permission_slug' => 'orders.create', 'sort_order' => 1],
                    ['label' => 'Test Requests List', 'route_name' => 'orders.index', 'icon' => 'fas fa-file-medical', 'permission_slug' => 'orders.view', 'sort_order' => 2],
                    ['label' => 'Patient List', 'route_name' => 'patients.index', 'icon' => 'fas fa-list', 'permission_slug' => 'patients.view', 'sort_order' => 3],
                ],
                // 3. Lab Operations
                'lab_operations' => [
                    ['label' => 'Result Entry', 'route_name' => 'results.entry', 'icon' => 'fas fa-keyboard', 'permission_slug' => 'results.enter', 'sort_order' => 1],
                    ['label' => 'Verification Queue', 'route_name' => 'reports.verification', 'icon' => 'fas fa-check-double', 'permission_slug' => 'reports.verify', 'sort_order' => 2],
                    ['label' => 'Reports Queue', 'route_name' => 'reports.index', 'icon' => 'fas fa-print', 'permission_slug' => 'reports.view', 'sort_order' => 3],
                ],
                // 4. Billing
                'billing' => [
                    ['label' => 'Invoices', 'route_name' => 'invoices.index', 'icon' => 'fas fa-file-invoice', 'permission_slug' => 'billing.view', 'sort_order' => 1],
                    ['label' => 'Collection', 'route_name' => 'payments.index', 'icon' => 'fas fa-hand-holding-usd', 'permission_slug' => 'billing.view', 'sort_order' => 2],
                    ['label' => 'Refunds', 'route_name' => 'refunds.index', 'icon' => 'fas fa-undo', 'permission_slug' => 'billing.refund', 'sort_order' => 3],
                ],
                // 5. Referral Partner
                'referral_partner' => [
                    ['label' => 'Partners', 'route_name' => 'partners.index', 'icon' => 'fas fa-handshake', 'permission_slug' => 'referrals.view', 'sort_order' => 1],
                    ['label' => 'Settlements', 'route_name' => 'settlements.index', 'icon' => 'fas fa-wallet', 'permission_slug' => 'referrals.manage', 'sort_order' => 2],
                ],
                // 6. Inventory
                'inventory' => [
                    ['label' => 'Items Master', 'route_name' => 'inventory.items.index', 'icon' => 'fas fa-box-open', 'permission_slug' => 'inventory.view', 'sort_order' => 1],
                    ['label' => 'Stock Status', 'route_name' => 'inventory.stock.index', 'icon' => 'fas fa-warehouse', 'permission_slug' => 'inventory.view', 'sort_order' => 2],
                    ['label' => 'Purchase Orders', 'route_name' => 'inventory.purchases.index', 'icon' => 'fas fa-truck-loading', 'permission_slug' => 'inventory.purchase', 'sort_order' => 3],
                    ['label' => 'Consumptions', 'route_name' => 'inventory.consumptions.index', 'icon' => 'fas fa-dolly-flatbed', 'permission_slug' => 'inventory.consume', 'sort_order' => 4],
                ],
                // 7. Expenses
                'expenses' => [
                    ['label' => 'New Expense', 'route_name' => 'expenses.create', 'icon' => 'fas fa-plus-circle', 'permission_slug' => 'expenses.create', 'sort_order' => 1],
                    ['label' => 'Expense List', 'route_name' => 'expenses.index', 'icon' => 'fas fa-list-alt', 'permission_slug' => 'expenses.view', 'sort_order' => 2],
                ],
                // 8. Employees
                'employees' => [
                    ['label' => 'All Employees', 'route_name' => 'employees.index', 'icon' => 'fas fa-id-card-alt', 'permission_slug' => 'employees.view', 'sort_order' => 1],
                    ['label' => 'Add Employee', 'route_name' => 'employees.create', 'icon' => 'fas fa-user-plus', 'permission_slug' => 'employees.create', 'sort_order' => 2],
                    ['label' => 'Attendance Management', 'route_name' => 'attendance.manage', 'icon' => 'fas fa-calendar-check', 'permission_slug' => 'employees.attendance.manage', 'sort_order' => 3],
                    ['label' => 'Leave Requests', 'route_name' => 'leaves.manage', 'icon' => 'fas fa-umbrella-beach', 'permission_slug' => 'employees.leave.approve', 'sort_order' => 4],
                ],
                // 9. Reports & Analytics
                'reports_analytics' => [
                    ['label' => 'LIS Lab Reports', 'route_name' => 'reports.analytics.lab', 'icon' => 'fas fa-microscope', 'permission_slug' => 'reports.view', 'sort_order' => 1],
                    ['label' => 'Revenue Reports', 'route_name' => 'reports.analytics.revenue', 'icon' => 'fas fa-chart-pie', 'permission_slug' => 'billing.view', 'sort_order' => 2],
                ],
                // 10. My Portal
                'my_portal' => [
                    ['label' => 'My Dashboard', 'route_name' => 'portal.dashboard', 'icon' => 'fas fa-home', 'permission_slug' => 'portal.view', 'sort_order' => 1],
                    ['label' => 'My Profile', 'route_name' => 'portal.profile', 'icon' => 'fas fa-id-card', 'permission_slug' => 'portal.view', 'sort_order' => 2],
                    ['label' => 'My Attendance', 'route_name' => 'portal.attendance', 'icon' => 'fas fa-user-clock', 'permission_slug' => 'portal.view', 'sort_order' => 3],
                    ['label' => 'My Leave', 'route_name' => 'portal.leave', 'icon' => 'fas fa-plane-departure', 'permission_slug' => 'employees.leave.apply', 'sort_order' => 4],
                    ['label' => 'My ID Card', 'route_name' => 'portal.idcard', 'icon' => 'fas fa-address-card', 'permission_slug' => 'portal.view', 'sort_order' => 5],
                ],
                // 11. Users & Access
                'users_access' => [
                    ['label' => 'Role Management', 'route_name' => 'roles.index', 'icon' => 'fas fa-user-tag', 'permission_slug' => 'roles.view', 'sort_order' => 1],
                ],
                // 12. Settings
                'settings' => [
                    ['label' => 'Lab Configurations', 'route_name' => 'settings.index', 'icon' => 'fas fa-sliders-h', 'permission_slug' => 'settings.view', 'sort_order' => 1],
                    ['label' => 'Test Master UI', 'route_name' => 'tests.index', 'icon' => 'fas fa-vial', 'permission_slug' => 'settings.view', 'sort_order' => 2],
                ],
                // 13. Audit Logs
                'audit_logs' => [
                    ['label' => 'System Audit Logs', 'route_name' => 'audit.logs', 'icon' => 'fas fa-history', 'permission_slug' => 'audit.view', 'sort_order' => 1],
                ],
            ];

            $allNewRoutes = [];

            foreach ($menuHierarchy as $moduleSlug => $items) {
                $mod = $moduleMap[$moduleSlug] ?? null;
                if (!$mod) continue;

                foreach ($items as $item) {
                    $allNewRoutes[] = $item['route_name'];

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

            // Remove any orphaned or obsolete menu items with null route_name or invalid routes
            MenuItem::whereNotIn('route_name', $allNewRoutes)->whereNull('route_name')->delete();
        });
    }

    public function down(): void
    {
        // Non-destructive rollback: keep data intact
    }
};
